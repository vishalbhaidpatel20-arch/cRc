<?php

namespace App\Http\Controllers\Crm;

use App\Http\Requests\Crm\ContactRequest;
use App\Models\CrmContact;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** CRM contacts: people at CRM accounts (never the support desk's contacts). */
class CrmContactController extends CrmRecordController
{
    public function __construct(
        CrmLeadRepository $leads,
        CrmRecordSaver $saver,
        private readonly CrmContactRepository $contacts,
        private readonly CrmAccountRepository $accounts,
        private readonly CrmActivityRepository $activities,
    ) {
        parent::__construct($leads, $saver);
    }

    protected function repository(): CrmListing
    {
        return $this->contacts;
    }

    protected function modelClass(): string
    {
        return CrmContact::class;
    }

    protected function slug(): string
    {
        return 'contacts';
    }

    protected function singular(): string
    {
        return 'contact';
    }

    /** ?account_id= preselects the account (the "+ Add contact" button on an account page). */
    protected function blank(Request $request): array
    {
        return parent::blank($request) + ['crm_account_id' => $request->integer('account_id') ?: null];
    }

    protected function filterKeys(): array
    {
        return ['account_id'];
    }

    protected function listData(Request $request): array
    {
        return ['filterAccounts' => $this->accounts->pickList()];
    }

    /** @param  CrmContact  $record */
    protected function formData(Model $record): array
    {
        return ['accounts' => $this->accounts->pickList($record->crm_account_id)];
    }

    /** @param  CrmContact  $record */
    protected function showData(Model $record): array
    {
        $record->loadMissing('account');

        return [
            'adjacentContacts' => $this->contacts->adjacentActive($record->getKey()),
            'deals' => $record->deals()->orderByDesc('crm_deal_id')->limit(100)->get(),
            'activities' => $this->activities->forRecord('crm_contact_id', $record->crm_contact_id),
        ];
    }

    public function show(CrmContact $contact): Response
    {
        return $this->showRecord($contact);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        return $this->storeRecord($request);
    }

    public function edit(CrmContact $contact): Response
    {
        return $this->editRecord($contact);
    }

    public function update(ContactRequest $request, CrmContact $contact): RedirectResponse
    {
        return $this->updateRecord($request, $contact);
    }

    public function toggleActive(CrmContact $contact): RedirectResponse
    {
        return $this->toggleRecord($contact);
    }
}
