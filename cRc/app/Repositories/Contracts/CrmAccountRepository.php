<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/** CRM accounts. Extra listing filters: industry, city (exact values from filterValues()). */
interface CrmAccountRepository extends CrmListing
{
    /** Distinct industries and cities of the accounts the caller can see, for the list filters. @return array{industry: list<string>, city: list<string>} */
    public function filterValues(): array;

    /** Every distinct industry, for the form's suggestions. */
    public function industries(): Collection;
}
