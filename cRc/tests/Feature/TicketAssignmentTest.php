<?php

namespace Tests\Feature\TicketAssignmentTest;

use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);
});

function payload(Contact $contact, array $over = []): array
{
    return array_merge([
        'contact_id' => $contact->contact_id,
        'topic' => 'bug',
        'priority' => 'high',
        'title' => 'Invoice total is wrong',
        'description' => 'Tax missing',
    ], $over);
}

test('admin creates a ticket assigned to an agent', function () {
    $contact = Contact::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('tickets.store'), payload($contact, ['assigned_to' => $this->alice->user_id]))
        ->assertRedirect();

    $ticket = Ticket::firstOrFail();
    expect($ticket->ticket_no)->toBe(sprintf('TKT-%04d', $ticket->ticket_id));
    expect($ticket->company_id)->toBe($contact->company_id, 'company is taken from the contact');
    expect($ticket->assigned_to)->toBe($this->alice->user_id);
    expect($ticket->status)->toBe('open');

    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $ticket->ticket_id, 'from_user' => null,
        'to_user' => $this->alice->user_id, 'assigned_by' => $this->admin->user_id,
    ]);
    expect($this->alice->notifications)->toHaveCount(1);
    expect($this->alice->notifications->first()->data['ticket_no'])->toBe($ticket->ticket_no);
});

test('admin can create an unassigned ticket', function () {
    $this->actingAs($this->admin)->post(route('tickets.store'), payload(Contact::factory()->create()))
        ->assertRedirect();

    $ticket = Ticket::firstOrFail();
    expect($ticket->assigned_to)->toBeNull();
    $this->assertDatabaseCount('ticket_assignments', 0);
    $this->assertDatabaseCount('notifications', 0);
});

test('an agent cannot open a ticket for a company they do not work with', function () {
    $this->actingAs($this->alice)
        ->post(route('tickets.store'), payload(Contact::factory()->create()))
        ->assertSessionHasErrors(['contact_id' => 'Choose a contact from a company you work with.']);

    $this->assertDatabaseCount('tickets', 0);
});

test('agent created ticket is assigned to themselves whatever they post', function () {
    $contact = Contact::factory()->create();
    $this->workAt($this->alice, $contact);
    $this->actingAs($this->alice)
        ->post(route('tickets.store'), payload($contact, ['assigned_to' => $this->bob->user_id]))
        ->assertRedirect();

    $ticket = Ticket::withoutGlobalScopes()->where('title', '!=', '')->latest('ticket_id')->firstOrFail();
    expect($ticket->assigned_to)->toBe($this->alice->user_id);
    $this->assertDatabaseCount('notifications', 0);
    // no alert for assigning yourself
    $this->assertDatabaseHas('ticket_assignments', ['ticket_id' => $ticket->ticket_id, 'to_user' => $this->alice->user_id]);
});

test('ticket creation is validated', function () {
    $contact = Contact::factory()->create();
    $inactiveContact = Contact::factory()->inactive()->create();
    $inactiveAgent = User::factory()->agent()->inactive()->create();
    $this->actingAs($this->admin);

    $this->post(route('tickets.store'), payload($contact, ['contact_id' => 99999]))->assertSessionHasErrors('contact_id');
    $this->post(route('tickets.store'), payload($inactiveContact))->assertSessionHasErrors('contact_id');
    $this->post(route('tickets.store'), payload($contact, ['topic' => 'rant']))->assertSessionHasErrors('topic');
    $this->post(route('tickets.store'), payload($contact, ['priority' => 'urgent']))->assertSessionHasErrors('priority');
    $this->post(route('tickets.store'), payload($contact, ['title' => '']))->assertSessionHasErrors('title');
    $this->post(route('tickets.store'), payload($contact, ['assigned_to' => $inactiveAgent->user_id]))->assertSessionHasErrors('assigned_to');
    $this->post(route('tickets.store'), payload($contact, ['assigned_to' => $this->admin->user_id]))->assertSessionHasErrors('assigned_to');

    $this->assertDatabaseCount('tickets', 0);
});

test('admin assigns a queue ticket and the agent is alerted', function () {
    $ticket = Ticket::factory()->unassigned()->create();

    $this->actingAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id, 'reason' => 'Knows this client'])
        ->assertRedirect(route('tickets.show', $ticket))
        ->assertSessionHas('status');

    expect($ticket->fresh()->assigned_to)->toBe($this->alice->user_id);
    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $ticket->ticket_id, 'from_user' => null, 'to_user' => $this->alice->user_id,
        'assigned_by' => $this->admin->user_id, 'reason' => 'Knows this client',
    ]);
    expect($this->alice->notifications()->first()->data['reason'])->toBe('Knows this client');
    expect($this->alice->notifications()->first()->type)->toBe(TicketAssigned::class);
});

test('reassignment moves access and keeps the history', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create(['title' => 'Moving ticket']);

    $this->actingAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->bob->user_id, 'reason' => 'Alice on leave']);

    $ticket->refresh();
    expect($ticket->assigned_to)->toBe($this->bob->user_id);
    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $ticket->ticket_id, 'from_user' => $this->alice->user_id, 'to_user' => $this->bob->user_id,
    ]);
    expect($this->bob->notifications)->toHaveCount(1);
    expect($this->alice->notifications)->toHaveCount(0, 'the old agent is not alerted');

    // Old agent loses access (list and URL); new agent gains it.
    $this->app['auth']->forgetGuards();
    $this->actingAs($this->alice);
    $this->get(route('tickets.show', $ticket))->assertNotFound();
    $this->get(route('tickets.index'))->assertDontSee('Moving ticket');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->bob);
    $this->get(route('tickets.show', $ticket))->assertOk()->assertSee('Alice on leave');
    $this->get(route('tickets.index'))->assertSee('Moving ticket');

    // The record of who handled it is permanent (admin view).
    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin);
    $this->get(route('tickets.show', $ticket))->assertSee('Alice Agent')->assertSee('Bob Agent');
    expect($ticket->assignments()->count())->toBe(1);
});

test('every reassignment adds a history row', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    $this->actingAs($this->admin);

    foreach ([$this->alice, $this->bob, $this->alice] as $agent) {
        $this->post(route('tickets.assign', $ticket), ['assigned_to' => $agent->user_id]);
    }

    $rows = $ticket->assignments()->orderBy('assignment_id')->get();
    expect($rows)->toHaveCount(3);
    expect($rows->pluck('from_user')->all())->toBe([null, $this->alice->user_id, $this->bob->user_id]);
    expect($rows->pluck('to_user')->all())->toBe([$this->alice->user_id, $this->bob->user_id, $this->alice->user_id]);
});

test('assigning to the current agent is rejected without noise', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    $this->actingAs($this->admin)->from(route('tickets.show', $ticket))
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id])
        ->assertSessionHasErrors('assigned_to');

    $this->assertDatabaseCount('ticket_assignments', 0);
    $this->assertDatabaseCount('notifications', 0);
});

test('only active agents can receive a ticket', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    $inactive = User::factory()->agent()->inactive()->create();
    $this->actingAs($this->admin);

    $this->post(route('tickets.assign', $ticket), ['assigned_to' => $inactive->user_id])->assertSessionHasErrors('assigned_to');
    $this->post(route('tickets.assign', $ticket), ['assigned_to' => $this->admin->user_id])->assertSessionHasErrors('assigned_to');
    $this->post(route('tickets.assign', $ticket), ['assigned_to' => 99999])->assertSessionHasErrors('assigned_to');
    $this->post(route('tickets.assign', $ticket), [])->assertSessionHasErrors('assigned_to');

    expect($ticket->fresh()->assigned_to)->toBeNull();
});

test('agents cannot assign or reassign even their own tickets', function () {
    $mine = Ticket::factory()->assignedTo($this->alice)->create();
    $queue = Ticket::factory()->unassigned()->create();
    $this->actingAs($this->alice);

    $this->post(route('tickets.assign', $mine), ['assigned_to' => $this->bob->user_id])->assertForbidden();

    // A queue ticket is invisible to agents, so they cannot even reach the assign route (404).
    $this->post(route('tickets.assign', $queue), ['assigned_to' => $this->alice->user_id])->assertNotFound();

    expect($mine->fresh()->assigned_to)->toBe($this->alice->user_id);
    expect($queue->fresh()->assigned_to)->toBeNull();
    $this->assertDatabaseCount('ticket_assignments', 0);
});

test('agents do not see the assign form but admins do', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    $this->actingAs($this->alice)->get(route('tickets.show', $ticket))
        ->assertOk()->assertDontSee('Reassign')->assertDontSee('Select an agent');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin)->get(route('tickets.show', $ticket))
        ->assertOk()->assertSee('Reassign')->assertSee('Select an agent');
});

test('unassigned queue filter is for admins', function () {
    Ticket::factory()->unassigned()->create(['title' => 'Waiting in queue']);
    Ticket::factory()->assignedTo($this->alice)->create(['title' => 'Already owned']);

    $this->actingAs($this->admin)->get(route('tickets.index', ['assigned' => 'unassigned']))
        ->assertSee('Waiting in queue')->assertDontSee('Already owned');
    $this->get(route('tickets.index', ['assigned' => $this->alice->user_id]))
        ->assertSee('Already owned')->assertDontSee('Waiting in queue');
});

test('agent sees new assignments and can mark them read', function () {
    $ticket = Ticket::factory()->unassigned()->create(['title' => 'Alert me please']);
    $this->actingAs($this->admin)->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id]);
    $this->actingAs($this->admin)->post(route('tickets.assign', Ticket::factory()->unassigned()->create()), ['assigned_to' => $this->bob->user_id]);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->alice)->get(route('agent.dashboard'))
        ->assertOk()->assertSee('Alert me please')->assertSee('Mark all as read');

    $this->post(route('notifications.read'))->assertRedirect();
    expect($this->alice->fresh()->unreadNotifications)->toHaveCount(0);
    expect($this->bob->fresh()->unreadNotifications)->toHaveCount(1, 'other users are untouched');
});
