<?php

namespace App\Repositories\Contracts;

use App\Models\Ticket;
use App\Models\TicketAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Tickets. Every normal method queries through the Ticket model, so its agent_visibility global scope decides
 * what an agent sees (their own tickets only; admins see all). Methods that are meant for admin pages only
 * (the workload, the unassigned queue) say so; they would simply return nothing useful for an agent.
 * The one method that skips the scope, lockedForAssignment(), is named for what it does.
 */
interface TicketRepository extends Repository
{
    /**
     * The ticket list, priority first, then oldest. $filters keys, all optional: q (search text), status ("open"
     * = every open one, or one of Ticket::STATUSES), priority, company_id (int), overdue (bool),
     * assigned ("unassigned" or an agent id; the CALLER decides who may use it, as it is an admin tool).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listing(array $filters, int $perPage): LengthAwarePaginator;

    /** The list page (1-based) of the default list (open tickets) where this ticket sits. */
    public function pageOf(Ticket $ticket, int $perPage): int;

    /** @return array{previous: ?int, next: ?int} Visible neighbours in ticket list order. */
    public function adjacentIds(Ticket $ticket): array;

    /** Creates the ticket with its TKT-#### number, which comes from the new id. */
    public function createWithNumber(array $data): Ticket;

    /** Writes one row of the assignment history. */
    public function recordAssignment(Ticket $ticket, ?int $from, ?int $to, int $assignedBy, ?string $reason): TicketAssignment;

    /** Locks the ticket row for an assignment so two admins cannot interleave. Skips the visibility scope: admin code only. */
    public function lockedForAssignment(int $ticketId): Ticket;

    /** The assignment history, oldest first. */
    public function history(Ticket $ticket): Collection;

    /** Open tickets of a company (ticket_id, ticket_no, title, status), oldest first, for the "About ticket" picker. */
    public function openForCompany(int $companyId): Collection;

    /**
     * Every ticket of a company with contact and assignee (the company page): unresolved first, then by priority,
     * then newest. The Ticket scope applies, so an agent gets only their own.
     */
    public function allForCompany(int $companyId): Collection;

    /** Every ticket assigned to one agent (agent profile page), with company and contact: unresolved first, then by priority, newest first. */
    public function forAgent(int $userId): Collection;

    /** One ticket of a company, or null: how a conversation is linked to a ticket the user may see. */
    public function findForCompany(int $companyId, int|string $ticketId): ?Ticket;

    public function openCount(): int;

    public function overdueCount(): int;

    public function criticalOpenCount(): int;

    public function unassignedOpenCount(): int;

    /** The unassigned queue: open tickets nobody holds, priority first, then oldest. */
    public function unassignedQueue(int $limit): Collection;

    /** Open tickets counted per priority: priority => total. */
    public function openByPriority(): Collection;

    /** Open tickets counted per status: status => total. */
    public function openByStatus(): Collection;

    /** Tickets per status (every status, resolved too), for the status cards on the ticket list. */
    public function countByStatus(): Collection;

    public function statusCardMetrics(string $timezone): Collection;

    /** The most urgent open tickets (priority first, then oldest) with company and contact. */
    public function topOpen(int $limit): Collection;

    /**
     * One row per agent (admin dashboard): open tickets in total and per priority, plus how many are overdue.
     * Agents with no open tickets are included, and so is a deactivated agent who still holds open tickets.
     */
    public function workloadPerAgent(): Collection;

    /** Open tickets whose due date is between two moments ("Y-m-d H:i:s", inclusive), earliest first, with company. */
    public function openDueBetween(string $from, string $to): Collection;

    /** The most overdue open tickets, with company. */
    public function overdue(int $limit): Collection;

    /** Open tickets due later today (after now) on this date (Y-m-d). */
    public function dueLaterTodayCount(string $date): int;
}
