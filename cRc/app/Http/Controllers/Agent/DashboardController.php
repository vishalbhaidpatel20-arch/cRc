<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly TicketRepository $tickets) {}

    public function __invoke(Request $request): View
    {
        // The Ticket global scope already limits these queries to this agent's tickets.
        return view('agent.dashboard', [
            'openCount' => $this->tickets->openCount(),
            'overdueCount' => $this->tickets->overdueCount(),
            'byPriority' => $this->tickets->openByPriority(),
            'topTickets' => $this->tickets->topOpen(5),
            'notifications' => $request->user()->deskNotifications()->whereNull('read_at')->latest()->limit(10)->get(),
        ]);
    }
}
