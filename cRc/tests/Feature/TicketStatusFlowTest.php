<?php

namespace Tests\Feature\TicketStatusFlowTest;

use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->alice = User::factory()->agent()->create();
});

function ticket(string $status): Ticket
{
    return Ticket::factory()->assignedTo(test()->alice)->create(['status' => $status]);
}

function values(string $html, string $selectName): array
{
    $select = Str::of($html)->match('/<select[^>]*name="'.$selectName.'"[^>]*>(.*?)<\/select>/s')->toString();
    preg_match_all('/<option value="([a-z_]+)"/', $select, $m);

    return $m[1];
}

function save(Ticket $ticket, string $status)
{
    return test()->actingAs(test()->alice)->put(route('tickets.update', $ticket), [
        'topic' => 'bug', 'priority' => 'low', 'status' => $status, 'title' => 'Same title',
    ]);
}

test('the next statuses are only the later ones', function () {
    $next = fn (string $s) => (new Ticket(['status' => $s]))->nextStatuses();

    expect($next('open'))->toBe(['in_progress', 'waiting', 'resolved']);
    expect($next('in_progress'))->toBe(['waiting', 'resolved']);
    expect($next('waiting'))->toBe(['resolved']);
    expect($next('resolved'))->toBe([]);
});

test('the dropdowns offer no step backwards', function () {
    $waiting = ticket('waiting');

    $page = $this->actingAs($this->alice)->get(route('tickets.show', $waiting))->assertOk()->getContent();
    expect(values($page, 'ticket_status'))->toBe(['resolved']);
    // "Log a conversation"
    expect(values($page, 'status'))->toBe(['waiting', 'resolved']);

    // Edit pop-up: current and later
    $page = $this->get(route('tickets.show', ticket('in_progress')))->getContent();
    expect(values($page, 'ticket_status'))->toBe(['waiting', 'resolved']);
});

test('the contact page tells each tickets next statuses and never offers open', function () {
    $ticket = ticket('waiting');

    $page = $this->actingAs($this->alice)->get(route('contacts.show', $ticket->contact_id))->assertOk()->getContent();

    $this->assertStringContainsString('data-status="Waiting" data-next="resolved"', $page);
    expect(values($page, 'ticket_status'))->not->toContain('open');
});

test('the edit form refuses to go back but accepts forward or unchanged', function () {
    $ticket = ticket('waiting');

    foreach (['open', 'in_progress'] as $back) {
        save($ticket, $back)->assertSessionHasErrors(['status' => 'The status can only move forward from Waiting.']);
    }
    expect($ticket->fresh()->status)->toBe('waiting');

    save($ticket, 'waiting')->assertSessionHasNoErrors();
    save($ticket, 'resolved')->assertSessionHasNoErrors();
    expect($ticket->fresh()->status)->toBe('resolved');
    save($ticket->fresh(), 'open')->assertSessionHasErrors('status');
    // no reopening
});

test('the log form refuses to go back and logs nothing', function () {
    $ticket = ticket('waiting');
    $log = ['channel' => 'call', 'direction' => 'inbound', 'topic' => 'bug', 'summary' => 'Chat', 'contact_id' => $ticket->contact_id, 'ticket_status' => 'open'];

    $this->actingAs($this->alice)->post(route('tickets.interactions.store', $ticket), $log)->assertSessionHasErrors('ticket_status');
    $this->post(route('contacts.interactions.store', Contact::find($ticket->contact_id)), $log + ['ticket_id' => $ticket->ticket_id])
        ->assertSessionHasErrors('ticket_status');

    expect($ticket->fresh()->status)->toBe('waiting');
    $this->assertDatabaseCount('interactions', 0);
});
