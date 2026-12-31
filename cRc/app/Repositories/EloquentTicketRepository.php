<?php

namespace App\Repositories;

use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class EloquentTicketRepository extends EloquentRepository implements TicketRepository
{
    protected function model(): string
    {
        return Ticket::class;
    }

    public function listing(array $filters, int $perPage): LengthAwarePaginator
    {
        $f = $filters + ['q' => null, 'status' => null, 'priority' => null, 'company_id' => null, 'overdue' => false, 'assigned' => null];

        return $this->query()
            ->with(['company', 'contact', 'assignee'])
            ->search($f['q'])
            ->when($f['status'] === 'open', fn ($q) => $q->open())
            ->when(in_array($f['status'], Ticket::STATUSES, true), fn ($q) => $q->where('tickets.status', $f['status']))
            ->when(in_array($f['priority'], Ticket::PRIORITIES, true), fn ($q) => $q->where('tickets.priority', $f['priority']))
            ->when($f['company_id'] !== null, fn ($q) => $q->where('tickets.company_id', $f['company_id']))
            ->when($f['overdue'], fn ($q) => $q->open()->where('tickets.due_at', '<', now()))
            ->when($f['assigned'] === 'unassigned', fn ($q) => $q->whereNull('tickets.assigned_to'))
            ->when(is_int($f['assigned']), fn ($q) => $q->where('tickets.assigned_to', $f['assigned']))
            ->byPriority()
            ->orderBy('tickets.created_at')
            ->orderBy('tickets.ticket_id')
            ->paginate($perPage);
    }

    public function pageOf(Ticket $ticket, int $perPage): int
    {
        $rank = ['critical' => 1, 'high' => 2, 'medium' => 3, 'low' => 4][$ticket->priority];
        $field = "FIELD(tickets.priority, 'critical', 'high', 'medium', 'low')";

        $before = $this->query()->open()->where(function ($q) use ($field, $rank, $ticket) {
            $q->whereRaw("$field < ?", [$rank])
                ->orWhere(function ($q) use ($field, $rank, $ticket) {
                    $q->whereRaw("$field = ?", [$rank])->where(function ($q) use ($ticket) {
                        $q->where('tickets.created_at', '<', $ticket->created_at)
                            ->orWhere(fn ($q) => $q->where('tickets.created_at', $ticket->created_at)->where('tickets.ticket_id', '<', $ticket->ticket_id));
                    });
                });
        })->count();

        return intdiv($before, $perPage) + 1;
    }

    public function adjacentIds(Ticket $ticket): array
    {
        $priority = "FIELD(tickets.priority, 'critical', 'high', 'medium', 'low')";
        $position = "($priority, tickets.created_at, tickets.ticket_id)";
        $current = "(FIELD(?, 'critical', 'high', 'medium', 'low'), ?, ?)";
        $bindings = [$ticket->priority, $ticket->created_at, $ticket->ticket_id];

        return [
            'previous' => $this->query()->whereRaw("$position < $current", $bindings)
                ->orderByRaw("$priority DESC")->orderByDesc('tickets.created_at')->orderByDesc('tickets.ticket_id')->value('tickets.ticket_id'),
            'next' => $this->query()->whereRaw("$position > $current", $bindings)
                ->byPriority()->orderBy('tickets.created_at')->orderBy('tickets.ticket_id')->value('tickets.ticket_id'),
        ];
    }

    public function createWithNumber(array $data): Ticket
    {
        $ticket = $this->query()->create(['ticket_no' => 'TMP'.Str::random(12)] + $data);
        $ticket->update(['ticket_no' => sprintf('TKT-%04d', $ticket->ticket_id)]);

        return $ticket;
    }

    public function recordAssignment(Ticket $ticket, ?int $from, ?int $to, int $assignedBy, ?string $reason): TicketAssignment
    {
        return TicketAssignment::create([
            'ticket_id' => $ticket->ticket_id,
            'from_user' => $from,
            'to_user' => $to,
            'assigned_by' => $assignedBy,
            'reason' => $reason,
            'assigned_at' => now(),
        ]);
    }

    public function lockedForAssignment(int $ticketId): Ticket
    {
        return Ticket::withoutGlobalScopes()->lockForUpdate()->findOrFail($ticketId);
    }

    public function history(Ticket $ticket): Collection
    {
        return $ticket->assignments()->with(['fromUser', 'toUser', 'assignedBy'])
            ->orderBy('assigned_at')->orderBy('assignment_id')->get();
    }

    public function allForCompany(int $companyId): Collection
    {
        return $this->query()->where('tickets.company_id', $companyId)
            ->with(['contact', 'assignee'])
            ->orderByRaw("tickets.status = 'resolved'")
            ->byPriority()->orderByDesc('tickets.created_at')
            ->get();
    }

    public function forAgent(int $userId): Collection
    {
        return $this->query()->where('tickets.assigned_to', $userId)
            ->with(['company', 'contact'])
            ->orderByRaw("tickets.status = 'resolved'")
            ->byPriority()->orderByDesc('tickets.created_at')
            ->get();
    }

    public function openForCompany(int $companyId): Collection
    {
        return $this->query()->open()->where('company_id', $companyId)
            ->orderBy('tickets.created_at')->get(['ticket_id', 'ticket_no', 'title', 'status']);
    }

    public function findForCompany(int $companyId, int|string $ticketId): ?Ticket
    {
        return $this->query()->where('company_id', $companyId)->find($ticketId);
    }

    public function openCount(): int
    {
        return $this->query()->open()->count();
    }

    public function overdueCount(): int
    {
        return $this->query()->open()->where('tickets.due_at', '<', now())->count();
    }

    public function criticalOpenCount(): int
    {
        return $this->query()->open()->where('tickets.priority', 'critical')->count();
    }

    public function unassignedOpenCount(): int
    {
        return $this->query()->open()->whereNull('tickets.assigned_to')->count();
    }

    public function unassignedQueue(int $limit): Collection
    {
        return $this->query()->open()->whereNull('tickets.assigned_to')
            ->with(['company', 'contact'])
            ->byPriority()->orderBy('tickets.created_at')
            ->limit($limit)->get();
    }

    public function openByPriority(): Collection
    {
        return $this->query()->open()->selectRaw('tickets.priority, count(*) as total')->groupBy('tickets.priority')->pluck('total', 'priority');
    }

    public function openByStatus(): Collection
    {
        return $this->query()->open()->selectRaw('tickets.status, count(*) as total')->groupBy('tickets.status')->pluck('total', 'status');
    }

    public function countByStatus(): Collection
    {
        return $this->query()->selectRaw('tickets.status, count(*) as total')->groupBy('tickets.status')->pluck('total', 'status');
    }

    public function statusCardMetrics(string $timezone): Collection
    {
        $now = now()->toImmutable();
        $today = $now->setTimezone($timezone)->startOfDay();

        return $this->query()->select('tickets.status')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN priority = ? THEN 1 END) AS critical', ['critical'])
            ->selectRaw('COUNT(CASE WHEN status <> ? AND due_at >= ? AND due_at < ? THEN 1 END) AS due_today',
                ['resolved', $today->utc(), $today->addDay()->utc()])
            ->selectRaw('COUNT(CASE WHEN status <> ? AND due_at < ? THEN 1 END) AS overdue', ['resolved', $now])
            ->groupBy('tickets.status')->toBase()->get()->keyBy('status');
    }

    public function topOpen(int $limit): Collection
    {
        return $this->query()->open()->with(['company', 'contact'])->byPriority()->orderBy('tickets.created_at')->limit($limit)->get();
    }

    public function workloadPerAgent(): Collection
    {
        // LEFT JOIN with the status condition in ON, so agents with no open ticket still appear.
        return User::query()
            ->where('users.role', User::ROLE_AGENT)
            ->leftJoin('tickets', function ($join) {
                $join->on('tickets.assigned_to', '=', 'users.user_id')
                    ->whereNotIn('tickets.status', Ticket::CLOSED_STATUSES);
            })
            ->groupBy('users.user_id', 'users.full_name', 'users.is_active')
            ->havingRaw('users.is_active = 1 OR COUNT(tickets.ticket_id) > 0')
            ->selectRaw(
                'users.user_id, users.full_name, users.is_active,
                 COUNT(tickets.ticket_id) AS open_total,
                 COALESCE(SUM(tickets.priority = ?), 0) AS critical,
                 COALESCE(SUM(tickets.priority = ?), 0) AS high,
                 COALESCE(SUM(tickets.priority = ?), 0) AS medium,
                 COALESCE(SUM(tickets.priority = ?), 0) AS low,
                 COALESCE(SUM(tickets.due_at < ?), 0) AS overdue',
                ['critical', 'high', 'medium', 'low', now()]
            )
            ->orderByDesc('open_total')->orderBy('users.full_name')
            ->get();
    }

    public function openDueBetween(string $from, string $to): Collection
    {
        return $this->query()->open()->whereNotNull('tickets.due_at')->whereBetween('tickets.due_at', [$from, $to])
            ->with('company')->orderBy('tickets.due_at')->get();
    }

    public function overdue(int $limit): Collection
    {
        return $this->query()->open()->where('tickets.due_at', '<', now())
            ->with('company')->orderBy('tickets.due_at')->limit($limit)->get();
    }

    public function dueLaterTodayCount(string $date): int
    {
        return $this->query()->open()->whereDate('tickets.due_at', $date)->where('tickets.due_at', '>=', now())->count();
    }
}
