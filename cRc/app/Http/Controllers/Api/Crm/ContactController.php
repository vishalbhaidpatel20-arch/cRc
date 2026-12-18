<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Requests\Crm\ContactRequest;
use App\Models\CrmContact;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Http\JsonResponse;

/** /api/crm/contacts (see RecordController for the shared rules and list parameters). */
class ContactController extends RecordController
{
    public function __construct(CrmRecordSaver $saver, private readonly CrmContactRepository $contacts)
    {
        parent::__construct($saver);
    }

    protected function repository(): CrmListing
    {
        return $this->contacts;
    }

    protected function singular(): string
    {
        return 'contact';
    }

    protected function filterKeys(): array
    {
        return ['account_id'];
    }

    protected function detailRelations(): array
    {
        return ['owner', 'account'];
    }

    public function store(ContactRequest $request): JsonResponse
    {
        return $this->storeRecord($request);
    }

    public function show(CrmContact $contact): JsonResponse
    {
        return $this->showRecord($contact);
    }

    public function update(ContactRequest $request, CrmContact $contact): JsonResponse
    {
        return $this->updateRecord($request, $contact);
    }

    public function toggleActive(CrmContact $contact): JsonResponse
    {
        return $this->toggleRecord($contact);
    }
}
