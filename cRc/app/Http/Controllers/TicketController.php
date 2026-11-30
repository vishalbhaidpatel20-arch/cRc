<?php

namespace App\Http\Controllers;

use App\Jobs\SendTicketAssignedNotification;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\TemplateRenderer;
use App\Services\TicketCompletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Visibility is enforced twice: the Ticket global scope (agents only ever load their own
 * tickets, so another agent's URL is a 404) and TicketPolicy (explicit checks below).
 * Only admins may assign/reassign. Tickets are never deleted.
 */
class TicketController extends Controller
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly InteractionRepository $interactions,
        private readonly UserRepository $users,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status', 'open');
        $priority = $request->query('priority');
        $assigned = $request->query('assigned');

        // Assignee filter is an admin tool, so the controller only passes it on for admins (for agents the global scope pins it to themselves).
        $assignedFilter = ! $user->isAdmin() ? null : ($assigned === 'unassigned' ? 'unassigned' : (ctype_digit((string) $assigned) ? (int) $assigned : null));

        $tickets = $this->tickets->listing([
            'q' => $request->query('q'),
            'status' => $status,
            'priority' => $priority,
            'company_id' => $request->filled('company_id') ? (int) $request->query('company_id') : null,
            'overdue' => $request->boolean('overdue'),
            'assigned' => $assignedFilter,
        ], config('crc.per_page'))->withQueryString();

        return view('tickets.index', [
            // Blank ticket for the "New ticket" pop-up; ?new=1&contact_id=5 pre-selects the contact.
            'newTicket' => new Ticket(['topic' => 'query', 'priority' => 'medium', 'contact_id' => $request->boolean('new') ? $request->query('contact_id') : null]),
            'contactsByCompany' => $this->contactsByCompany(),
            'tickets' => $tickets,
            'status' => $status,
            'companies' => Company::orderBy('name')->get(['company_id', 'name']),
            'agents' => $user->isAdmin() ? $this->assignableAgents() : collect(),
        ]);
    }

    public function show(Request $request, Ticket $ticket, TemplateRenderer $renderer): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['company', 'contact.company', 'assignee']);

        return view('tickets.show', $renderer->panelData($request, $ticket->contact, $ticket) + [
            'interactions' => $this->interactions->forTicket($ticket->ticket_id),
            'panelContacts' => Contact::where('company_id', $ticket->company_id)->active()
                ->orderBy('full_name')->get(['contact_id', 'full_name']),
            'ticket' => $ticket,
            'history' => $this->tickets->history($ticket),
            'agents' => auth()->user()->isAdmin() ? $this->assignableAgents() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.form', [
            'ticket' => new Ticket(['topic' => 'query', 'priority' => 'medium', 'contact_id' => $request->query('contact_id')]),
            'contactsByCompany' => $this->contactsByCompany(),
            'agents' => $request->user()->isAdmin() ? $this->assignableAgents() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);

        $user = $request->user();

        $data = $request->validate([
            'contact_id' => ['required', 'integer', Rule::exists('contacts', 'contact_id')->where('is_active', 1)],
            'topic' => ['required', Rule::in(Ticket::TOPICS)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer', $this->assignableAgentRule()],
        ]);

        // Rule::exists ignores the Contact scope: an agent may only open a ticket for a contact they can see
        // (a company of one of their tickets). Checked through the model so the scope applies.
        if ($user->isAgent() && ! Contact::whereKey($data['contact_id'])->exists()) {
            throw ValidationException::withMessages(['contact_id' => 'Choose a contact from a company you work with.']);
        }

        // An agent can never pick the assignee: their own ticket is assigned to themselves,
        // otherwise they would lose sight of what they just logged.
        $assigneeId = $user->isAdmin() ? ($data['assigned_to'] ?? null) : $user->user_id;

        $ticket = DB::transaction(function () use ($data, $user, $assigneeId) {
            $contact = Contact::findOrFail($data['contact_id']);

            // The company always comes from the contact, so the two can never disagree.
            $ticket = $this->tickets->createWithNumber([
                'company_id' => $contact->company_id,
                'contact_id' => $contact->contact_id,
                'assigned_to' => $assigneeId,
                'topic' => $data['topic'],
                'priority' => $data['priority'],
                'status' => 'open',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_at' => $data['due_at'] ?? null,
            ]);

            if ($assigneeId !== null) {
                $reason = $user->isAdmin() ? 'Assigned at creation' : 'Created by the agent';
                $this->tickets->recordAssignment($ticket, null, $assigneeId, $user->user_id, $reason);

                if ($assigneeId !== $user->user_id) {
                    SendTicketAssignedNotification::dispatch($ticket->ticket_id, $assigneeId, $user->user_id, $reason)->afterCommit();
                }
            }

            return $ticket;
        });

        // Back to the ticket list, on the page where the new ticket sits, highlighted.
        $page = $this->tickets->pageOf($ticket, config('crc.per_page'));

        return redirect()->route('tickets.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Ticket {$ticket->ticket_no} created.")
            ->with('highlight', $ticket->ticket_id);
    }

    public function edit(Ticket $ticket): View
    {
        Gate::authorize('update', $ticket);

        return view('tickets.form', [
            'ticket' => $ticket->load('contact.company'),
            'contactsByCompany' => collect(),
            'agents' => collect(),
        ]);
    }

    public function update(Request $request, Ticket $ticket, TicketCompletion $completion): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        // Company, contact and assignee are deliberately not editable here.
        $data = $request->validate([
            'topic' => ['required', Rule::in(Ticket::TOPICS)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'status' => ['required', Rule::in([$ticket->status, ...$ticket->nextStatuses()])],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
        ], ['status.in' => 'The status can only move forward from '.Ticket::statusLabel($ticket->status).'.']);

        $oldStatus = $ticket->status;
        $this->tickets->update($ticket, $data);

        // An agent just finished their ticket: tell the admin who gave it to them.
        $completion->afterStatusChange($ticket, $oldStatus, $request->user());

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket updated.');
    }

    /** Admin only: assign an unassigned ticket or move it to another agent. */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $data = $request->validate([
            'assigned_to' => ['required', 'integer', $this->assignableAgentRule()],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $admin = $request->user();
        $newAssignee = User::findOrFail($data['assigned_to']);

        $changed = DB::transaction(function () use ($ticket, $newAssignee, $admin, $data) {
            // Lock the row so two admins reassigning at once cannot interleave.
            $locked = $this->tickets->lockedForAssignment($ticket->ticket_id);

            if ($locked->assigned_to === $newAssignee->user_id) {
                return false;
            }

            $this->tickets->recordAssignment($locked, $locked->assigned_to, $newAssignee->user_id, $admin->user_id, $data['reason'] ?? null);
            $this->tickets->update($locked, ['assigned_to' => $newAssignee->user_id]);
            SendTicketAssignedNotification::dispatch($locked->ticket_id, $newAssignee->user_id, $admin->user_id, $data['reason'] ?? null)->afterCommit();

            return true;
        });

        if (! $changed) {
            return back()->withErrors(['assigned_to' => "{$newAssignee->full_name} already has this ticket."]);
        }

        // Assigning from the dashboard queue returns to the dashboard (only this one value is honoured).
        $target = $request->input('from') === 'dashboard' ? route('admin.dashboard') : route('tickets.show', $ticket);

        return redirect($target)->with('status', "{$ticket->ticket_no} assigned to {$newAssignee->full_name}.");
    }

    /** Only active, not deleted agents can receive tickets (Rule::exists ignores SoftDeletes, so deleted_at is checked here). */
    private function assignableAgentRule()
    {
        return Rule::exists('users', 'user_id')->where('role', User::ROLE_AGENT)->where('is_active', 1)->whereNull('deleted_at');
    }

    private function assignableAgents()
    {
        return $this->users->activeAgents();
    }

    /** Active contacts of active companies, grouped by company name for the dropdown. */
    private function contactsByCompany()
    {
        return Contact::with('company')
            ->active()                                         // HasActiveFlag scope on Contact...
            ->whereHas('company', fn ($q) => $q->active())   // ...and on Company, inside a relation query
            ->orderBy('full_name')
            ->get()
            ->groupBy(fn ($c) => $c->company->name)
            ->sortKeys();
    }
}
