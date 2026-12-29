<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Services\AgentProgress;
use App\Support\DeskPage;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;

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
    ) {}

    public function __invoke(Request $request, AgentProgress $progress): Response
    {
        // "Team today": the same verdicts as the Team progress page, for today in the admin's own clock.
        $zone = UserTime::zone($request);
        $team = $progress->forDay(CarbonImmutable::now($zone)->startOfDay(), $zone);

        // Per agent: open tickets in total and per priority, overdue ones too (see TicketRepository::workloadPerAgent).
        $workload = $this->tickets->workloadPerAgent();

        return DeskPage::render('admin.dashboard', [
            'cards' => [
                'open' => $this->tickets->openCount(),
                'unassigned' => $this->tickets->unassignedOpenCount(),
                'critical' => $this->tickets->criticalOpenCount(),
                'overdue' => $this->tickets->overdueCount(),
                'conversations_today' => $this->interactions->countSince(today()),
            ],
            'queue' => $this->tickets->unassignedQueue(self::QUEUE_LIMIT),
            'queueTotal' => $this->tickets->unassignedOpenCount(),
            // Open tickets split by priority and by status (the two breakdown panels), and the latest conversations.
            'byPriority' => $this->tickets->openByPriority(),
            'byStatus' => $this->tickets->openByStatus(),
            // Every status, resolved included (the status tiles at the top of the Support dashboard).
            'statusCounts' => $this->tickets->countByStatus(),
            'team' => $team->groupBy('verdict')->map->count(),
            'teamAttention' => $team->where('verdict', AgentProgress::ATTENTION)->take(4)->values(),
            'recent' => $this->interactions->latest(5),
            'workload' => $workload,
            'maxOpen' => max(1, (int) $workload->max('open_total')),
            'assignable' => $workload->where('is_active', 1)->values(),
        ]);
    }
}
