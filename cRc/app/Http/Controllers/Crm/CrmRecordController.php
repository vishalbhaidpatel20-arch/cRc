<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\CrmRecordRequest;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use App\Support\DeskPage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Shared web flow for CRM records with an owner (accounts, contacts, deals, campaigns): a filtered grid with a create
 * pop-up, a detail page with an edit pop-up, deactivate instead of delete. Who sees what is the owner scope's job
 * (anything not yours is a 404 at route binding) plus the module's policy. A module only says what differs, and keeps
 * thin actions with its own model type (route binding needs it): show(CrmAccount $account) => showRecord($account).
 */
abstract class CrmRecordController extends Controller
{
    public function __construct(
        protected readonly CrmLeadRepository $leads,
        protected readonly CrmRecordSaver $saver,
    ) {}

    abstract protected function repository(): CrmListing;

    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** Route and view folder ("accounts") and the record's name in messages ("account"). */
    abstract protected function slug(): string;

    abstract protected function singular(): string;

    /** Defaults for a new record's form. @return array<string, mixed> */
    protected function blank(Request $request): array
    {
        return ['is_active' => true, 'owner_id' => $request->user()->user_id];
    }

    /** The module's own filter keys, read from the query string as plain strings. @return list<string> */
    protected function filterKeys(): array
    {
        return [];
    }

    /** What the list page needs besides the rows. @return array<string, mixed> */
    protected function listData(Request $request): array
    {
        return [];
    }

    /** What the detail page needs besides the record. @return array<string, mixed> */
    protected function showData(Model $record): array
    {
        return [];
    }

    /** What the form needs (pickers). @return array<string, mixed> */
    protected function formData(Model $record): array
    {
        return [];
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $filters = ['q' => $text('q'), 'sort' => $text('sort') ?: null, 'direction' => $text('direction') ?: null,
            'active' => in_array($text('status'), ['active', 'inactive', 'all'], true) ? $text('status') : 'active',
            'owner_id' => $user->isAdmin() ? $text('owner_id') : ''];
        foreach ($this->filterKeys() as $key) {
            $filters[$key] = $text($key);
        }

        $blank = new ($this->modelClass())($this->blank($request));

        return DeskPage::render('crm.'.$this->slug().'.index', [
            'records' => $this->repository()->listing($filters, config('crc.per_page'))->withQueryString(),
            'filters' => $filters,
            'blank' => $blank,
            'owners' => $user->isAdmin() ? $this->leads->owners() : collect(),
        ] + $this->listData($request) + $this->sharedFormData($blank));
    }

    protected function showRecord(Model $record): Response
    {
        Gate::authorize('view', $record);
        $record->loadMissing('owner');

        return DeskPage::render('crm.'.$this->slug().'.show', ['record' => $record] + $this->showData($record) + $this->sharedFormData($record));
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', $this->modelClass());
        $record = new ($this->modelClass())($this->blank($request));

        return $this->formPage($record);
    }

    protected function editRecord(Model $record): Response
    {
        Gate::authorize('update', $record);

        return $this->formPage($record);
    }

    protected function toggleRecord(Model $record): RedirectResponse
    {
        Gate::authorize('toggle', $record);
        $label = ucfirst($this->singular());

        return back()->with('status', $record->toggleActive() ? "{$label} activated." : "{$label} deactivated.");
    }

    /** Saves a new record (the request decided the owner) and tells the owner if someone else gave it to them. */
    protected function storeRecord(CrmRecordRequest $request): RedirectResponse
    {
        $record = $this->persist($request, null);

        return redirect()->route('crm.'.$this->slug().'.show', $record)->with('status', ucfirst($this->singular()).' created.');
    }

    protected function updateRecord(CrmRecordRequest $request, Model $record): RedirectResponse
    {
        $this->persist($request, $record);

        return redirect()->route('crm.'.$this->slug().'.show', $record)->with('status', ucfirst($this->singular()).' updated.');
    }

    /** Create or update (App\Services\CrmRecordSaver: stage history for deals, then the notifications). */
    protected function persist(CrmRecordRequest $request, ?Model $record): Model
    {
        return $this->saver->save($this->singular(), $this->repository(), $request, $record);
    }

    /** The stand-alone create/edit page (without JavaScript; the pop-ups are the normal way). */
    private function formPage(Model $record): Response
    {
        return DeskPage::render('crm.record-form', ['record' => $record, 'slug' => $this->slug(), 'singular' => $this->singular()] + $this->sharedFormData($record));
    }

    /** @return array<string, mixed> */
    private function sharedFormData(Model $record): array
    {
        return ['formOwners' => auth()->user()->isAdmin() ? $this->leads->owners() : collect()] + $this->formData($record);
    }
}
