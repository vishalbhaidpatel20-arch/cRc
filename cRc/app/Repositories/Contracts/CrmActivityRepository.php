<?php

namespace App\Repositories\Contracts;

use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * CRM activities. LOG entries (on a lead) are append-only: logged once, never changed. PLANNED work (Tasks, Meetings,
 * Calls) can be changed while open, then finished (done or cancelled) once. Nothing is ever deleted. Which rows an agent
 * may see is decided by the model's scope, not here.
 */
interface CrmActivityRepository
{
    /** A lead's log, newest first, with their authors. */
    public function forLead(CrmLead $lead, int $limit = 100): Collection;

    /** Activities linked to an account, contact or deal ($column = crm_account_id...), newest first. */
    public function forRecord(string $column, int $id, int $limit = 50): Collection;

    /** Previous and next planned items of the same kind, ordered by due date. @return array{0: ?CrmActivity, 1: ?CrmActivity} */
    public function adjacentPlanned(CrmActivity $activity): array;

    /**
     * Logs an activity on the lead; the author always comes from the caller (the signed-in user).
     *
     * @param  array{kind: string, body: string, occurred_at?: mixed}  $data
     */
    public function log(CrmLead $lead, User $author, array $data): CrmActivity;

    /**
     * Planned work of one kind for the Tasks / Meetings / Calls pages. $filters: q (title), status ("open" default /
     * "done" / "cancelled" / "all"), due ("overdue" / "today" / "week", in $zone), owner_id.
     *
     * @param  array<string, mixed>  $filters
     */
    public function planned(string $kind, array $filters, string $zone, int $perPage): LengthAwarePaginator;

    /**
     * Planned work of one kind the caller can see, per status card: all, open, overdue (open and past due), done, cancelled.
     *
     * @return array{all: int, open: int, overdue: int, done: int, cancelled: int}
     */
    public function plannedCounts(string $kind): array;

    /** Planned work for one person due between two UTC moments, for the CRM calendar. */
    public function plannedBetween(int $userId, string $fromUtc, string $toUtc): Collection;

    /** @param  array<string, mixed>  $data */
    public function createPlanned(array $data): CrmActivity;

    /** Changes open planned work (moving it re-arms its reminder). @param  array<string, mixed>  $data */
    public function updatePlanned(CrmActivity $activity, array $data): CrmActivity;

    /**
     * Marks open planned work done or cancelled, once. A done call or meeting with a contact updates the contact's
     * "last contacted".
     */
    public function finish(CrmActivity $activity, string $status, ?string $outcome = null, ?string $notes = null): CrmActivity;
}
