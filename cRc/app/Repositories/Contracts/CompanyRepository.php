<?php

namespace App\Repositories\Contracts;

use App\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CompanyRepository extends Repository
{
    /**
     * Companies for the list page: contact count, search, "active" / "inactive" / any other value = all, by name.
     * $filters (optional): city, industry (exact values).
     *
     * @param  array<string, ?string>  $filters
     */
    public function listing(?string $search, string $status, int $perPage, array $filters = []): LengthAwarePaginator;

    /**
     * The cities and industries in use, for the filter dropdowns (only among companies the user can see).
     *
     * @return array{city: string[], industry: string[]}
     */
    public function filterValues(): array;

    /** A company's contacts, primary first, then by name. */
    public function contactsOf(Company $company): Collection;

    /** Creates the company and sets its CMP### code from the new id, in one transaction. */
    public function createWithCode(array $data): Company;

    /** The list page (1-based) where an active company named $name sits, the list being ordered by name. */
    public function pageOf(string $name, int $perPage): int;
}
