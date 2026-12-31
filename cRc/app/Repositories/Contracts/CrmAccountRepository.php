<?php

namespace App\Repositories\Contracts;

use App\Models\CrmAccount;
use Illuminate\Support\Collection;

/** CRM accounts. Extra listing filters: industry, city (exact values from filterValues()). */
interface CrmAccountRepository extends CrmListing
{
    /** Distinct industries and cities of the accounts the caller can see, for the list filters. @return array{industry: list<string>, city: list<string>} */
    public function filterValues(): array;

    /** Every distinct industry, for the form's suggestions. */
    public function industries(): Collection;

    /** The previous and next active accounts in the account list's newest-first order. @return array{0: ?CrmAccount, 1: ?CrmAccount} */
    public function adjacentActive(int $accountId): array;
}
