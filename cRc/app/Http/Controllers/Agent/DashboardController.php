<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\FollowUpRepository;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly TicketRepository $tickets, private readonly FollowUpRepository $followUps) {}

    public function __invoke(Request $request): View
    {
        // The Ticket global scope already limits these queries to this agent's tickets.
        return view('agent.dashboard', [
            'openCount' => $this->tickets->openCount(),
            'overdueCount' => $this->tickets->overdueCount(),
            'byPriority' => $this->tickets->openByPriority(),
            'topTickets' => $this->tickets->topOpen(5),
            'notifications' => $request->user()->unreadNotifications()->latest()->limit(10)->get(),
            // Pending follow-ups that are due today or overdue, for this agent only.
            'followUps' => $this->followUps->dueForAgent($request->user()->user_id),
        ]);
    }
}
