<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CrmLeadRepository extends Repository
{
    /** Columns a list may be sorted by (anything else falls back to the newest first). */
    public const SORTS = ['created_at', 'name', 'score', 'status'];

    /**
     * Leads for a list, newest first unless $sortBy (one of SORTS) and $direction ("asc" / "desc") say otherwise.
     * $search looks at name, company, email and phone; $leadStatus is one of CrmLead::STATUSES (anything else = all);
     * $active is "active" / "inactive" / any other value = all.
     * Which rows the caller may see is decided by the model's `crm_owner_visibility` scope, not here.
     */
    public function listing(?string $search, ?string $leadStatus, ?int $sourceId, ?int $ownerId, string $active, int $perPage,
        ?string $sortBy = null, string $direction = 'desc'): LengthAwarePaginator;

    /** Previous and next visible active leads in the default list order. */
    public function adjacentActive(int $leadId): array;

    /** Active sources (id, name) plus the lead's current one, for the form and the list filter. */
    public function sources(?int $includeId = null): Collection;

    /** Active people who can own a lead (user_id, full_name), for an admin's owner picker and filter. */
    public function owners(): Collection;

    /**
     * Active leads the caller can see, per status card: all, new, contacted, qualified, converted (any status), lost.
     *
     * @return array{all: int, new: int, contacted: int, qualified: int, converted: int, lost: int}
     */
    public function statusCounts(): array;

    public function sourceCounts(): Collection;

    /** Active, not yet converted leads (id, name) for pickers (campaign members, planned work), by name. */
    public function pickList(): Collection;

    /**
     * Per owner: active leads in total and per status, and the activities logged on them. One row per owner who has
     * leads, by name. Goes through the lead scope, so an agent only ever gets their own row.
     *
     * @return Collection<int, object{owner_id: int, owner_name: string, total: int, new: int, contacted: int, qualified: int, lost: int, activities: int}>
     */
    public function ownerReport(): Collection;
}
