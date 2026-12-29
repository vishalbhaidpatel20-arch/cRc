<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\TicketRepository;
use App\Support\DeskPage;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly TicketRepository $tickets) {}

    public function __invoke(Request $request): Response
    {
        // The Ticket global scope already limits these queries to this agent's tickets.
        return DeskPage::render('agent.dashboard', [
            'openCount' => $this->tickets->openCount(),
            'overdueCount' => $this->tickets->overdueCount(),
            'byPriority' => $this->tickets->openByPriority(),
            'topTickets' => $this->tickets->topOpen(5),
            'notifications' => $request->user()->deskNotifications()->whereNull('read_at')->latest()->limit(10)->get(),
        ]);
    }
}
