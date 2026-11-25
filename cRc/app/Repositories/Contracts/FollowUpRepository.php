<?php

namespace App\Repositories\Contracts;

use App\Models\FollowUp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FollowUpRepository extends Repository
{
    /**
     * Follow-ups for the list page. $filter is one of pending, overdue, due, today, upcoming, done, all;
     * $assignedTo narrows to one agent (null = everyone's); $term searches description, contact and company.
     * The caller decides who may see whose follow-ups; the repository only filters.
     */
    public function listing(string $filter, string $term, ?int $assignedTo, int $perPage): LengthAwarePaginator;

    /** An agent's pending follow-ups due between two dates (Y-m-d, inclusive), with contact and company, by date. */
    public function pendingBetween(int $userId, string $from, string $to): Collection;

    /** How many pending follow-ups of this agent are due on or before the date (Y-m-d). */
    public function dueCount(int $userId, string $date): int;

    /** How many pending follow-ups of everyone are overdue (due before today). Admin dashboard card. */
    public function overdueCount(): int;

    /** An agent's pending follow-ups due today or earlier, with contact and company, oldest due date first. */
    public function dueForAgent(int $userId): Collection;

    /** Marks a pending follow-up done now. A follow-up that is not pending is left alone. */
    public function markDone(FollowUp $followUp): FollowUp;
}
