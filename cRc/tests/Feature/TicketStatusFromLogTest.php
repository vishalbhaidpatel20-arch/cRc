<?php

namespace Tests\Feature\TicketStatusFromLogTest;

use App\Jobs\SendTicketCompletedNotification;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->ticket = Ticket::factory()->assignedTo($this->alice)->create();
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

function log(array $extra = []): array
{
    return $extra + [
        'contact_id' => test()->ticket->contact_id, 'channel' => 'call', 'direction' => 'inbound',
        'topic' => 'query', 'summary' => 'Talked it through.',
    ];
}

function ticketStatus(): string
{
    return Ticket::withoutGlobalScopes()->find(test()->ticket->ticket_id)->status;
}

test('the ticket page log form offers every status', function () {
    $page = signInAs($this->alice)->get(route('tickets.show', $this->ticket))->assertOk()
        ->assertSee('name="ticket_status"', false)
        ->assertSee('Keep as Open');

    foreach (['In progress', 'Waiting', 'Resolved'] as $label) {
        $page->assertSee('>'.$label.'</option>', false);
    }
    $page->assertDontSee('Not resolved');
});

test('logging from the ticket page changes the status', function () {
    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'in_progress']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', "Conversation logged. {$this->ticket->ticket_no} is now In progress.");

    expect(ticketStatus())->toBe('in_progress');
    $this->assertDatabaseHas('interactions', ['ticket_id' => $this->ticket->ticket_id, 'summary' => 'Talked it through.']);
});

test('an empty status keeps the ticket as it is', function () {
    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => '']))
        ->assertSessionHasNoErrors()->assertSessionHas('status', 'Conversation logged.');

    expect(ticketStatus())->toBe('open');
});

test('resolved closes the ticket', function () {
    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'resolved']))
        ->assertSessionHasNoErrors();

    $ticket = Ticket::withoutGlobalScopes()->find($this->ticket->ticket_id);
    expect($ticket->status)->toBe('resolved');
    expect($ticket->isClosed())->toBeTrue();
    expect(Ticket::withoutGlobalScopes()->open()->count())->toBe(0);
    // gone from open lists and counts
    signInAs($this->alice)->get(route('tickets.index'))->assertDontSee($ticket->title);
    signInAs($this->alice)->get(route('tickets.index', ['status' => 'resolved']))->assertSee($ticket->title);
});

test('an unknown status is rejected and nothing is saved', function () {
    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'not_resolved']))
        ->assertSessionHasErrors('ticket_status');

    expect(ticketStatus())->toBe('open');
    expect(Interaction::count())->toBe(0);
});

test('the contact page changes the status of the picked ticket', function () {
    signInAs($this->alice)->post(route('contacts.interactions.store', $this->ticket->contact_id), log([
        'ticket_id' => $this->ticket->ticket_id, 'ticket_status' => 'waiting',
    ]))->assertSessionHasNoErrors();

    expect(ticketStatus())->toBe('waiting');
});

test('the contact page needs a ticket to change a status', function () {
    signInAs($this->alice)->post(route('contacts.interactions.store', $this->ticket->contact_id), log(['ticket_status' => 'resolved']))
        ->assertSessionHasErrors('ticket_status');

    expect(ticketStatus())->toBe('open');
    expect(Interaction::count())->toBe(0);
});

test('an agent cannot change another agents ticket', function () {
    $bob = User::factory()->agent()->create();

    // The ticket page is a 404 for Bob, and so is the contact page (he has no ticket at that company).
    signInAs($bob)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'resolved']))->assertNotFound();
    signInAs($bob)->post(route('contacts.interactions.store', $this->ticket->contact_id), log([
        'ticket_id' => $this->ticket->ticket_id, 'ticket_status' => 'resolved',
    ]))->assertNotFound();

    expect(ticketStatus())->toBe('open');
});

test('an admin can change any ticket from the log', function () {
    signInAs($this->admin)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'waiting']))
        ->assertSessionHasNoErrors();

    expect(ticketStatus())->toBe('waiting');
});

test('the conversations page shows the ticket status only to who can see the ticket', function () {
    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'waiting']));
    $bob = User::factory()->agent()->create();

    signInAs($this->alice)->get(route('interactions.index'))->assertOk()
        ->assertSee('>Ticket status</th>', false)
        ->assertSee('<span class="pill st-waiting">Waiting</span>', false);
    signInAs($this->admin)->get(route('interactions.index'))
        ->assertSee('<span class="pill st-waiting">Waiting</span>', false);

    // Bob does not even see the conversation: it is on Alice's ticket.
    signInAs($bob)->get(route('interactions.index'))->assertOk()
        ->assertDontSee('Talked it through.')
        ->assertDontSee('pill st-waiting', false);
});

test('the agent resolving from the log tells the admin but other statuses do not', function () {
    Queue::fake();

    signInAs($this->alice)->post(route('tickets.interactions.store', $this->ticket), log(['ticket_status' => 'resolved']));
    Queue::assertPushed(SendTicketCompletedNotification::class, fn ($job) => $job->ticketId === $this->ticket->ticket_id);

    $other = Ticket::factory()->assignedTo($this->alice)->create();
    signInAs($this->alice)->post(route('tickets.interactions.store', $other), log([
        'contact_id' => $other->contact_id, 'ticket_status' => 'waiting',
    ]));
    Queue::assertPushed(SendTicketCompletedNotification::class, 1);
});
