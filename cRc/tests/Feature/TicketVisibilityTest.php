<?php

namespace Tests\Feature\TicketVisibilityTest;

use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);

    $this->aliceTicket = Ticket::factory()->assignedTo($this->alice)->create(['title' => 'Alice invoice problem']);
    $this->bobTicket = Ticket::factory()->assignedTo($this->bob)->create(['title' => 'Bob printer problem']);
    $this->queueTicket = Ticket::factory()->unassigned()->create(['title' => 'Nobody owns this problem']);
});

test('agent list contains only their own tickets', function () {
    $this->actingAs($this->alice)->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('Alice invoice problem')
        ->assertDontSee('Bob printer problem')
        ->assertDontSee('Nobody owns this problem');
});

test('admin sees every ticket', function () {
    $this->actingAs($this->admin)->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('Alice invoice problem')
        ->assertSee('Bob printer problem')
        ->assertSee('Nobody owns this problem');
});

test('agent cannot open another agents ticket by url', function () {
    $this->actingAs($this->alice);

    $this->get(route('tickets.show', $this->bobTicket))->assertNotFound();
    $this->get(route('tickets.edit', $this->bobTicket))->assertNotFound();
    $this->put(route('tickets.update', $this->bobTicket), updatePayload(['title' => 'Hacked']))->assertNotFound();
    expect($this->bobTicket->fresh()->title)->toBe('Bob printer problem');
});

test('agent cannot open an unassigned ticket by url', function () {
    $this->actingAs($this->alice)->get(route('tickets.show', $this->queueTicket))->assertNotFound();
});

test('agent can open and update their own ticket', function () {
    $this->actingAs($this->alice)->get(route('tickets.show', $this->aliceTicket))
        ->assertOk()->assertSee('Alice invoice problem');

    $this->put(route('tickets.update', $this->aliceTicket), updatePayload([
        'title' => 'Alice retitled', 'status' => 'in_progress', 'priority' => 'critical',
    ]))->assertRedirect(route('tickets.show', $this->aliceTicket));

    $fresh = $this->aliceTicket->fresh();
    expect($fresh->title)->toBe('Alice retitled');
    expect($fresh->status)->toBe('in_progress');
    expect($fresh->priority)->toBe('critical');
});

test('update cannot change company contact or assignee', function () {
    $otherContact = Contact::factory()->create();
    $originalContact = $this->aliceTicket->contact_id;
    $originalCompany = $this->aliceTicket->company_id;

    $this->actingAs($this->alice)->put(route('tickets.update', $this->aliceTicket), updatePayload([
        'assigned_to' => $this->bob->user_id,
        'contact_id' => $otherContact->contact_id,
        'company_id' => $otherContact->company_id,
    ]));

    $fresh = $this->aliceTicket->fresh();
    expect($fresh->assigned_to)->toBe($this->alice->user_id);
    expect($fresh->contact_id)->toBe($originalContact);
    expect($fresh->company_id)->toBe($originalCompany);
});

test('search and filters never leak other agents tickets', function () {
    $this->actingAs($this->alice);

    $this->get(route('tickets.index', ['q' => 'printer']))->assertDontSee('Bob printer problem');
    $this->get(route('tickets.index', ['company_id' => $this->bobTicket->company_id]))->assertDontSee('Bob printer problem');
    $this->get(route('tickets.index', ['status' => 'all', 'priority' => 'medium']))->assertDontSee('Bob printer problem');

    // The assignee filter is admin only: for an agent it is ignored, not honoured.
    $this->get(route('tickets.index', ['assigned' => $this->bob->user_id]))->assertDontSee('Bob printer problem');
    $this->get(route('tickets.index', ['assigned' => 'unassigned']))->assertDontSee('Nobody owns this problem');
});

test('global scope filters queries for agents but not for admins or guests', function () {
    expect(Ticket::count())->toBe(3, 'no one logged in (console/seeders) is not filtered');

    $this->actingAs($this->alice);
    expect(Ticket::count())->toBe(1);
    expect(Ticket::pluck('ticket_id')->all())->toBe([$this->aliceTicket->ticket_id]);
    expect(Ticket::find($this->bobTicket->ticket_id))->toBeNull();
    expect(Ticket::withoutGlobalScopes()->count())->toBe(3);

    $this->actingAs($this->admin);
    expect(Ticket::count())->toBe(3);
});

test('policy decisions', function () {
    expect(Gate::forUser($this->admin)->allows('view', $this->bobTicket))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('update', $this->bobTicket))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('assign', $this->bobTicket))->toBeTrue();

    expect(Gate::forUser($this->bob)->allows('view', $this->bobTicket))->toBeTrue();
    expect(Gate::forUser($this->bob)->allows('update', $this->bobTicket))->toBeTrue();
    expect(Gate::forUser($this->bob)->allows('assign', $this->bobTicket))->toBeFalse('agents never assign');

    expect(Gate::forUser($this->alice)->allows('view', $this->bobTicket))->toBeFalse();
    expect(Gate::forUser($this->alice)->allows('update', $this->bobTicket))->toBeFalse();
    expect(Gate::forUser($this->alice)->allows('view', $this->queueTicket))->toBeFalse();
});

test('agent dashboard counts only their tickets', function () {
    Ticket::factory()->assignedTo($this->alice)->priority('critical')->create();
    Ticket::factory()->assignedTo($this->alice)->resolved()->create();
    Ticket::factory()->assignedTo($this->bob)->priority('critical')->count(4)->create();

    $response = $this->actingAs($this->alice)->get(route('agent.dashboard'))->assertOk();

    expect($response->viewData('context')['openCount'])->toBe(2);
    expect((int) $response->viewData('context')['byPriority']['critical'])->toBe(1);
});

test('queue order is priority then oldest first', function () {
    Ticket::query()->delete();
    $low = Ticket::factory()->assignedTo($this->alice)->priority('low')->create(['title' => 'T-low', 'created_at' => now()->subDays(9)]);
    $critNew = Ticket::factory()->assignedTo($this->alice)->priority('critical')->create(['title' => 'T-crit-new', 'created_at' => now()->subDay()]);
    $critOld = Ticket::factory()->assignedTo($this->alice)->priority('critical')->create(['title' => 'T-crit-old', 'created_at' => now()->subDays(5)]);
    $high = Ticket::factory()->assignedTo($this->alice)->priority('high')->create(['title' => 'T-high', 'created_at' => now()->subDays(2)]);

    $ids = $this->actingAs($this->alice)->get(route('tickets.index'))->viewData('context')['tickets']->pluck('ticket_id')->all();

    expect($ids)->toBe([$critOld->ticket_id, $critNew->ticket_id, $high->ticket_id, $low->ticket_id]);
});

test('resolved tickets are hidden by default but reachable by filter', function () {
    Ticket::factory()->assignedTo($this->alice)->resolved()->create(['title' => 'Already fixed one']);
    $this->actingAs($this->alice);

    $this->get(route('tickets.index'))->assertDontSee('Already fixed one');
    $this->get(route('tickets.index', ['status' => 'resolved']))->assertSee('Already fixed one');
    $this->get(route('tickets.index', ['status' => 'all']))->assertSee('Already fixed one');
});

test('guests cannot reach tickets', function () {
    $this->get(route('tickets.index'))->assertRedirect(route('login'));
    $this->get(route('tickets.show', $this->aliceTicket))->assertRedirect(route('login'));
});

function updatePayload(array $over = []): array
{
    return array_merge([
        'topic' => 'query', 'priority' => 'medium', 'status' => 'open',
        'title' => 'Some title', 'description' => 'Some description',
    ], $over);
}
