<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * What every CRM record repository offers. Which rows the caller may see is decided by the models' owner scope
 * (App\Support\CrmAccess), never here.
 */
interface CrmListing extends Repository
{
    /**
     * One list page. Shared $filters keys: q (free text), owner_id, active ("active" default / "inactive" / "all"),
     * sort (a column the repository allows, else its default order) and direction ("asc" / "desc"). Each module
     * documents its own extra keys on its interface.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listing(array $filters, int $perPage): LengthAwarePaginator;

    /** Active records (id, name) for a picker, plus $includeId when given (the record's current choice), by name. */
    public function pickList(?int $includeId = null): Collection;

    /** Columns the list may be sorted by. @return list<string> */
    public function sorts(): array;
}
