<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Requests\Crm\AccountRequest;
use App\Models\CrmAccount;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Http\JsonResponse;

/** /api/crm/accounts (see RecordController for the shared rules and list parameters). */
class AccountController extends RecordController
{
    public function __construct(CrmRecordSaver $saver, private readonly CrmAccountRepository $accounts)
    {
        parent::__construct($saver);
    }

    protected function repository(): CrmListing
    {
        return $this->accounts;
    }

    protected function singular(): string
    {
        return 'account';
    }

    protected function filterKeys(): array
    {
        return ['industry', 'city'];
    }

    protected function detailRelations(): array
    {
        return ['owner'];
    }

    public function store(AccountRequest $request): JsonResponse
    {
        return $this->storeRecord($request);
    }

    public function show(CrmAccount $account): JsonResponse
    {
        return $this->showRecord($account);
    }

    public function update(AccountRequest $request, CrmAccount $account): JsonResponse
    {
        return $this->updateRecord($request, $account);
    }

    public function toggleActive(CrmAccount $account): JsonResponse
    {
        return $this->toggleRecord($account);
    }
}
