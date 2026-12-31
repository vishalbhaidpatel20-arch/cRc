<?php

namespace App\Http\Controllers\Crm;

use App\Http\Requests\Crm\AccountRequest;
use App\Models\CrmAccount;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** CRM accounts: the companies the sales team works with (never the support desk's companies). */
class CrmAccountController extends CrmRecordController
{
    public function __construct(
        CrmLeadRepository $leads,
        CrmRecordSaver $saver,
        private readonly CrmAccountRepository $accounts,
        private readonly CrmActivityRepository $activities,
    ) {
        parent::__construct($leads, $saver);
    }

    protected function repository(): CrmListing
    {
        return $this->accounts;
    }

    protected function modelClass(): string
    {
        return CrmAccount::class;
    }

    protected function slug(): string
    {
        return 'accounts';
    }

    protected function singular(): string
    {
        return 'account';
    }

    protected function blank(Request $request): array
    {
        return parent::blank($request) + ['country' => 'India'];
    }

    protected function filterKeys(): array
    {
        return ['industry', 'city'];
    }

    protected function listData(Request $request): array
    {
        return ['filterValues' => $this->accounts->filterValues()];
    }

    /** @param  CrmAccount  $record */
    protected function showData(Model $record): array
    {
        return [
            'adjacentAccounts' => $this->accounts->adjacentActive($record->getKey()),
            'contacts' => $record->contacts()->orderBy('name')->limit(100)->get(),
            'deals' => $record->deals()->with('contact:crm_contact_id,name')->orderByDesc('crm_deal_id')->limit(100)->get(),
            'activities' => $this->activities->forRecord('crm_account_id', $record->crm_account_id),
        ];
    }

    public function show(CrmAccount $account): Response
    {
        return $this->showRecord($account);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        return $this->storeRecord($request);
    }

    public function edit(CrmAccount $account): Response
    {
        return $this->editRecord($account);
    }

    public function update(AccountRequest $request, CrmAccount $account): RedirectResponse
    {
        return $this->updateRecord($request, $account);
    }

    public function toggleActive(CrmAccount $account): RedirectResponse
    {
        return $this->toggleRecord($account);
    }
}
