<?php

namespace App\Http\Controllers;

use App\Http\Requests\Interaction\ContactEmailRequest;
use App\Http\Requests\Interaction\ContactInteractionRequest;
use App\Http\Requests\Interaction\TicketInteractionRequest;
use App\Mail\ContactMessage;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\TicketCompletion;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Inertia\Response;

/**
 * The daily conversation log. Every agent can log a conversation with any contact and read
 * the log (project scope); what an agent can LINK a conversation to is limited to tickets
 * they can see (the Ticket global scope), so nobody can attach notes to another agent's ticket.
 * Entries are append-only: no edit, no delete.
 */
class InteractionController extends Controller
{
    public function __construct(
        private readonly InteractionRepository $interactions,
        private readonly TicketRepository $tickets,
        private readonly UserRepository $users,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $from = $this->dateOrNull($request->query('from'));
        $to = $this->dateOrNull($request->query('to'));

        // The controller validates the values and decides who may filter by author; the repository only filters.
        $interactions = $this->interactions->listing([
            'q' => $request->query('q'),
            'channel' => in_array($request->query('channel'), Interaction::CHANNELS, true) ? $request->query('channel') : null,
            'topic' => in_array($request->query('topic'), Interaction::TOPICS, true) ? $request->query('topic') : null,
            'contact_id' => $request->filled('contact_id') ? (int) $request->query('contact_id') : null,
            'mine_user_id' => $request->boolean('mine') ? $user->user_id : null,
            'user_id' => $user->isAdmin() && ctype_digit((string) $request->query('user_id')) ? (int) $request->query('user_id') : null,
            'from' => $from,
            'to' => $to,
        ], config('crc.per_page'))->withQueryString();

        return DeskPage::render('interactions.index', [
            'interactions' => $interactions,
            'users' => $user->isAdmin() ? $this->users->activeUsers() : collect(),
        ]);
    }

    /** Log a conversation from a ticket screen. The ticket is fixed; TicketInteractionRequest checks the rest. */
    public function storeForTicket(TicketInteractionRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $this->record($request->user(), $request->contact(), $ticket, $data);

        return redirect()->route('tickets.show', $ticket)->withFragment('conversations')
            ->with('status', $this->loggedMessage($ticket, $data));
    }

    /** Log a conversation from a contact screen. The ticket link is optional; ContactInteractionRequest checks it. */
    public function storeForContact(ContactInteractionRequest $request, Contact $contact): RedirectResponse
    {
        $data = $request->validated();
        $ticket = $request->ticket();

        $this->record($request->user(), $contact, $ticket, $data);

        return redirect()->route('contacts.show', $contact)->withFragment('conversations')
            ->with('status', $this->loggedMessage($ticket, $data));
    }

    /**
     * Send an email from the contact page and log it. Sent right away (not queued) so that only an email that really
     * left is logged. With the "log" mailer nothing is delivered, and both the message and the log entry say so.
     */
    public function sendEmail(ContactEmailRequest $request, Contact $contact): RedirectResponse
    {
        $data = $request->validated();

        try {
            Mail::to($contact->email, $contact->full_name)
                ->send(new ContactMessage($data['subject'], $data['message'], $request->user()));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('contacts.show', $contact)->withInput()
                ->withErrors(['message' => 'The email could not be sent, so nothing was logged. Check the mail settings and try again.']);
        }

        $testMode = config('mail.default') === 'log';

        $this->record($request->user(), $contact, $request->ticket(), [
            'topic' => $data['topic'],
            'channel' => 'email',
            'direction' => 'outbound',
            'summary' => ($testMode ? "[Test mode, not delivered]\n" : '')."Subject: {$data['subject']}\n\n{$data['message']}",
        ]);

        return redirect()->route('contacts.show', $contact)->withFragment('conversations')->with('status', $testMode
            ? 'Test mode: the email was NOT delivered (mail is not set up). It was saved in the conversation log.'
            : "Email sent to {$contact->email} and saved in the conversation log.");
    }

    /** "Conversation logged." plus, when the status was changed with it, "TKT-0007 is now Resolved." */
    private function loggedMessage(?Ticket $ticket, array $data): string
    {
        if (! $ticket || empty($data['ticket_status'])) {
            return 'Conversation logged.';
        }

        return "Conversation logged. {$ticket->ticket_no} is now ".Ticket::statusLabel($data['ticket_status']).'.';
    }

    private function record(User $user, Contact $contact, ?Ticket $ticket, array $data): Interaction
    {
        // Changing the status with the log follows the same rule as the ticket Edit form (admin, or the agent holding it).
        if ($ticket && ! empty($data['ticket_status'])) {
            Gate::authorize('update', $ticket);
        }

        return DB::transaction(function () use ($user, $contact, $ticket, $data) {
            // user_id always comes from the session, never from the request.
            $interaction = $this->interactions->create([
                'contact_id' => $contact->contact_id,
                'user_id' => $user->user_id,
                'ticket_id' => $ticket?->ticket_id,
                'topic' => $data['topic'],
                'channel' => $data['channel'],
                'direction' => $data['direction'],
                'summary' => $data['summary'],
                'interaction_at' => $data['interaction_at'] ?? now(),
            ]);

            // Optional "Ticket status" from the log form. Saved in the same transaction, so a failed log changes nothing.
            if ($ticket && ! empty($data['ticket_status']) && $data['ticket_status'] !== $ticket->status) {
                $oldStatus = $ticket->status;
                $ticket->update(['status' => $data['ticket_status']]);
                app(TicketCompletion::class)->afterStatusChange($ticket, $oldStatus, $user);
            }

            return $interaction;
        });
    }

    private function dateOrNull(?string $value): ?Carbon
    {
        try {
            return $value ? Carbon::parse($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
