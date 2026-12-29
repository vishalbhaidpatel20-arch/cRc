<?php

namespace App\Http\Controllers;

use App\Http\Requests\TenantCsvImportCancelRequest;
use App\Http\Requests\TenantCsvImportConfirmRequest;
use App\Http\Requests\TenantCsvImportMappingRequest;
use App\Http\Requests\TenantCsvImportRequest;
use App\Models\User;
use App\Services\GeminiTenantImportReviewer;
use App\Services\TenantCsvColumnMapper;
use App\Services\TenantCsvImporter;
use App\Services\TenantCsvMetadataAnalyzer;
use App\Services\TenantImportCatalog;
use App\Services\TenantImportPendingUpload;
use App\Services\TenantImportReviewException;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantImportController extends Controller
{
    public function index(
        TenantImportCatalog $catalog,
        TenantCsvColumnMapper $mapper,
        TenantImportPendingUpload $pending,
    ): Response {
        $entities = $catalog->forPlan(tenant('plan') ?: 'complete');
        $result = session('import_result');
        $review = session('import_review');
        if (! is_array($review)
            || ($review['tenant_key_hash'] ?? null) !== hash('sha256', (string) tenant()->getTenantKey())
            || ($review['admin_key_hash'] ?? null) !== hash('sha256', (string) request()->user()->getKey())) {
            session()->forget('import_review');
            $review = null;
        }
        $previewRows = [];
        $canConfirm = false;
        $mappingNeedsRefresh = old('mapping') !== null;
        $missingRequired = [];
        $reviewMappingError = null;
        if ($review !== null) {
            $file = $pending->uploadedFile(request()->user(), $review['token']);
            if ($file === null) {
                session()->forget('import_review');
                $review = null;
                $reviewMappingError = 'This private review upload is missing or expired. Analyze the CSV again.';
            } else {
                try {
                    $definition = $catalog->get($review['entity_key']);
                    $review['mapping'] = $mapper->validateMapping($review['mapping'], count($review['columns']), $definition, false);
                    $previewRows = $mapper->preview($file, $review['mapping'], $definition);
                    $missingRequired = $mapper->missingRequired($review['mapping'], $definition);
                    $canConfirm = $missingRequired === [] && ! $mappingNeedsRefresh;
                } catch (TenantImportReviewException $exception) {
                    $reviewMappingError = $exception->getMessage();
                }
            }
        }
        $requestedKey = old('entity');
        $selectedKey = isset($entities[$requestedKey])
            ? $requestedKey
            : ($review['entity_key'] ?? $result['entity_key'] ?? null);

        return DeskPage::render('setup.import', [
            'entities' => $entities,
            'selectedEntity' => $entities[$selectedKey] ?? null,
            'selectedEntityKey' => $selectedKey,
            'review' => $review,
            'previewRows' => $previewRows,
            'canConfirm' => $canConfirm,
            'mappingNeedsRefresh' => $mappingNeedsRefresh,
            'missingRequired' => $missingRequired,
            'reviewMappingError' => $reviewMappingError,
        ]);
    }

    public function analyze(
        TenantCsvImportRequest $request,
        TenantCsvMetadataAnalyzer $analyzer,
        TenantCsvColumnMapper $mapper,
        GeminiTenantImportReviewer $reviewer,
        TenantImportCatalog $catalog,
        TenantImportPendingUpload $pending,
    ): RedirectResponse {
        $entity = $request->string('entity')->toString();
        $file = $request->file('file');
        $admin = $request->user();

        try {
            $metadata = $analyzer->analyze($file);
        } catch (TenantImportReviewException $exception) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['file' => $exception->getMessage()]);
        }

        try {
            $analysis = $reviewer->review($metadata, $catalog->forPlan(tenant('plan') ?: 'complete'));
            $definition = $catalog->get($analysis['entity_key']);
            $mapping = $analysis['mapping'];
            try {
                $mapping = $mapper->validateMapping($mapping, count($metadata['columns']), $definition, false);
                $mapper->preview($file, $mapping, $definition);
            } catch (TenantImportReviewException) {
                // Keep the constrained AI proposal in the review so the admin can correct duplicate targets locally.
            }
            $token = $pending->createToken();
            if (! $pending->store($file, $admin, $token)) {
                throw new TenantImportReviewException('The private review upload could not be stored. No import was run; retry or contact your administrator.');
            }
        } catch (TenantImportReviewException $exception) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['review' => $exception->getMessage()]);
        }

        $review = [
            'token' => $token,
            'entity_key' => $analysis['entity_key'],
            'label' => $definition['label'],
            'mapping' => $mapping,
            'row_count' => $metadata['row_count'],
            'columns' => $metadata['columns'],
            'tenant_key_hash' => hash('sha256', (string) tenant()->getTenantKey()),
            'admin_key_hash' => hash('sha256', (string) $admin->getKey()),
        ];

        $previousReview = session('import_review');
        if ($this->reviewBelongsTo($previousReview, $admin)) {
            $pending->delete($admin, $previousReview['token']);
        }
        session()->put('import_review', $review);

        return redirect()->route('setup.import.index')
            ->withInput(['entity' => $analysis['entity_key']]);
    }

    public function previewMapping(
        TenantCsvImportMappingRequest $request,
        TenantImportCatalog $catalog,
        TenantCsvColumnMapper $mapper,
        TenantImportPendingUpload $pending,
    ): RedirectResponse {
        $entity = $request->string('entity')->toString();
        $token = $request->string('token')->toString();
        $admin = $request->user();
        $review = session('import_review');
        if (! $this->reviewMatches($review, $token, $admin)) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['token' => 'This review does not belong to your current tenant and admin. Analyze the CSV again.']);
        }

        $file = $pending->uploadedFile($admin, $token);
        if ($file === null) {
            session()->forget('import_review');

            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['token' => 'This private review upload is missing or expired. Analyze the CSV again.']);
        }

        try {
            $definition = $catalog->get($entity);
            $mapping = $mapper->validateMapping($request->input('mapping'), count($review['columns']), $definition);
            $mapper->preview($file, $mapping, $definition);
        } catch (TenantImportReviewException $exception) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity, 'mapping' => $request->input('mapping')])
                ->withErrors(['mapping' => $exception->getMessage()]);
        }

        $review['entity_key'] = $entity;
        $review['label'] = $definition['label'];
        $review['mapping'] = $mapping;
        session()->put('import_review', $review);

        return redirect()->route('setup.import.index')
            ->withInput(['entity' => $entity]);
    }

    public function cancelReview(
        TenantCsvImportCancelRequest $request,
        TenantImportPendingUpload $pending,
    ): RedirectResponse {
        $token = $request->string('token')->toString();
        $admin = $request->user();
        $review = session('import_review');
        if (! $this->reviewMatches($review, $token, $admin)) {
            return redirect()->route('setup.import.index')
                ->withErrors(['token' => 'This review does not belong to your current tenant and admin.']);
        }

        $pending->delete($admin, $token);
        session()->forget('import_review');

        return redirect()->route('setup.import.index')
            ->with('import_cancelled', 'CSV review cancelled. No data was imported.');
    }

    public function confirm(
        TenantCsvImportConfirmRequest $request,
        TenantCsvImporter $importer,
        TenantImportPendingUpload $pending,
        TenantImportCatalog $catalog,
        TenantCsvColumnMapper $mapper,
    ): RedirectResponse {
        $entity = $request->string('entity')->toString();
        $token = $request->string('token')->toString();
        $admin = $request->user();
        $review = session('import_review');
        if (! $this->reviewMatches($review, $token, $admin) || $review['entity_key'] !== $entity) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['token' => 'This confirmation does not match the reviewed file and target. Analyze the CSV again.']);
        }

        try {
            $mapping = $mapper->validateMapping($review['mapping'], count($review['columns']), $catalog->get($entity));
        } catch (TenantImportReviewException $exception) {
            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['mapping' => $exception->getMessage()]);
        }

        $file = $pending->uploadedFile($admin, $token);

        if ($file === null) {
            session()->forget('import_review');

            return redirect()->route('setup.import.index')
                ->withInput(['entity' => $entity])
                ->withErrors(['token' => 'This private review upload is missing or expired. Upload and analyze the CSV again.']);
        }

        try {
            $result = $importer->import($file, $entity, $admin, $mapping);
        } finally {
            $pending->delete($admin, $token);
            session()->forget('import_review');
        }

        return redirect()->route('setup.import.index')
            ->withInput(['entity' => $entity])
            ->with('import_result', $result);
    }

    public function template(string $entity, TenantImportCatalog $catalog): StreamedResponse
    {
        abort_unless(array_key_exists($entity, $catalog->forPlan(tenant('plan') ?: 'complete')), 404);
        $definition = $catalog->get($entity);

        return response()->streamDownload(function () use ($definition): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $definition['headers'], ',', '"', '');
            fclose($output);
        }, "{$entity}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function reviewMatches(mixed $review, string $token, User $admin): bool
    {
        return $this->reviewBelongsTo($review, $admin)
            && hash_equals((string) $review['token'], $token);
    }

    private function reviewBelongsTo(mixed $review, User $admin): bool
    {
        return is_array($review)
            && is_string($review['token'] ?? null)
            && ($review['tenant_key_hash'] ?? null) === hash('sha256', (string) tenant()->getTenantKey())
            && ($review['admin_key_hash'] ?? null) === hash('sha256', (string) $admin->getKey());
    }
}
