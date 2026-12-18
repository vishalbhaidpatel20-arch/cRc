<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/** CRM contacts. Extra listing filter: account_id. */
interface CrmContactRepository extends CrmListing
{
    /** Active contacts of one account (id, name), plus $includeId, for the deal form's contact picker. */
    public function forAccount(int $accountId, ?int $includeId = null): Collection;
}
