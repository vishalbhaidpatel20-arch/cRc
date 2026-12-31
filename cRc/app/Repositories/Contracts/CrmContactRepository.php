<?php

namespace App\Repositories\Contracts;

use App\Models\CrmContact;
use Illuminate\Support\Collection;

/** CRM contacts. Extra listing filter: account_id. */
interface CrmContactRepository extends CrmListing
{
    /** Active contacts of one account (id, name), plus $includeId, for the deal form's contact picker. */
    public function forAccount(int $accountId, ?int $includeId = null): Collection;

    /** Previous and next active contacts in name order. @return array{0: ?CrmContact, 1: ?CrmContact} */
    public function adjacentActive(int $contactId): array;
}
