<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\CrmRecordRequest;
use App\Http\Resources\Crm\RecordResource;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Shared API flow for CRM records with an owner (the web rules: owner scope 404s, the module's policy and Form Request,
 * App\Services\CrmRecordSaver). Records are never deleted: POST {id}/active deactivates or activates. A module controller
 * keeps thin actions with its own model type (route binding needs it).
 *
 * GET list: search, active=active|inactive|all, owner_id (admins), sort (repository's sorts()), direction, per_page <= 100,
 * plus the module's own filters.
 */
abstract class RecordController extends Controller
{
    use ApiResponse;

    public function __construct(protected readonly CrmRecordSaver $saver) {}

    abstract protected function repository(): CrmListing;

    /** "account", "contact"... for messages and notifications. */
    abstract protected function singular(): string;

    /** Relations shown on one record. @return list<string> */
    protected function detailRelations(): array
    {
        return ['owner'];
    }

    /** @return list<string> */
    protected function filterKeys(): array
    {
        return [];
    }

    public function index(Request $request): JsonResponse
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $perPage = ctype_digit($text('per_page')) ? (int) $text('per_page') : 20;

        $filters = ['q' => $text('search'), 'sort' => $text('sort') ?: null, 'direction' => $text('direction') ?: null,
            'active' => in_array($text('active'), ['active', 'inactive', 'all'], true) ? $text('active') : 'active',
            'owner_id' => $request->user()->isAdmin() ? $text('owner_id') : ''];
        foreach ($this->filterKeys() as $key) {
            $filters[$key] = $text($key);
        }

        $page = $this->repository()->listing($filters, min(max($perPage, 1), 100))->withQueryString();

        return $this->success(RecordResource::collection($page)->response()->getData(true), ucfirst($this->singular()).'s retrieved.');
    }

    protected function showRecord(Model $record): JsonResponse
    {
        Gate::authorize('view', $record);

        return $this->success(new RecordResource($record->load($this->detailRelations())), ucfirst($this->singular()).' retrieved.');
    }

    protected function storeRecord(CrmRecordRequest $request): JsonResponse
    {
        $record = $this->saver->save($this->singular(), $this->repository(), $request, null);

        return $this->created(new RecordResource($record->refresh()->load($this->detailRelations())), ucfirst($this->singular()).' created.');
    }

    /** PATCH: send only the fields that change. */
    protected function updateRecord(CrmRecordRequest $request, Model $record): JsonResponse
    {
        $record = $this->saver->save($this->singular(), $this->repository(), $request, $record);

        return $this->success(new RecordResource($record->refresh()->load($this->detailRelations())), ucfirst($this->singular()).' updated.');
    }

    protected function toggleRecord(Model $record): JsonResponse
    {
        Gate::authorize('toggle', $record);
        $active = $record->toggleActive();

        return $this->success(new RecordResource($record->load('owner')), ucfirst($this->singular()).($active ? ' activated.' : ' deactivated.'));
    }
}
