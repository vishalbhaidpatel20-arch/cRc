<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\FollowUpRepository;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\View\View;

/**
 * Admin-only (the route is behind role:admin). Shows the unassigned queue and each agent's
 * workload so the admin can balance the team. Admins are not filtered by the Ticket scope.
 */
class DashboardController extends Controller
{
    private const QUEUE_LIMIT = 10;

    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly InteractionRepository $interactions,
        private readonly FollowUpRepository $followUps,
    ) {}

    public function __invoke(): View
    {
        // Per agent: open tickets in total and per priority, overdue ones too (see TicketRepository::workloadPerAgent).
        $workload = $this->tickets->workloadPerAgent();

        return view('admin.dashboard', [
            'cards' => [
                'open' => $this->tickets->openCount(),
                'unassigned' => $this->tickets->unassignedOpenCount(),
                'critical' => $this->tickets->criticalOpenCount(),
                'overdue' => $this->tickets->overdueCount(),
                'conversations_today' => $this->interactions->countSince(today()),
                'followups_overdue' => $this->followUps->overdueCount(),
            ],
            'queue' => $this->tickets->unassignedQueue(self::QUEUE_LIMIT),
            'queueTotal' => $this->tickets->unassignedOpenCount(),
            // Open tickets split by priority and by status (the two breakdown panels), and the latest conversations.
            'byPriority' => $this->tickets->openByPriority(),
            'byStatus' => $this->tickets->openByStatus(),
            'recent' => $this->interactions->latest(5),
            'workload' => $workload,            'maxOpen' => max(1, (int) $workload->max('open_total')),
            'assignable' => $workload->where('is_active', 1)->values(),
        ]);
    }
}
