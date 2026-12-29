<?php

namespace Tests\Feature\AdminDashboardTest;

use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Boss Admin']);
    $this->anna = User::factory()->agent()->create(['full_name' => 'Anna Agent']);
    $this->ben = User::factory()->agent()->create(['full_name' => 'Ben Agent']);
});

function dash(): TestResponse
{
    return test()->actingAs(test()->admin)->get(route('admin.dashboard'));
}

function row(Collection $workload, User $u): ?object
{
    return $workload->firstWhere('user_id', $u->user_id);
}

test('only admins can open the dashboard', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $this->actingAs($this->anna)->get(route('admin.dashboard'))->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Admin dashboard');
});

test('agents never see team data on their own dashboard', function () {
    Ticket::factory()->unassigned()->create(['title' => 'Queue secret title']);
    Ticket::factory()->assignedTo($this->ben)->create(['title' => 'Bens private ticket']);

    $this->actingAs($this->anna)->get(route('agent.dashboard'))
        ->assertOk()->assertDontSee('Queue secret title')->assertDontSee('Bens private ticket')
        ->assertDontSee('Workload per agent')->assertDontSee('Unassigned queue');
});

test('summary cards count the right tickets', function () {
    Ticket::factory()->unassigned()->priority('critical')->create();
    // open, unassigned, critical
    Ticket::factory()->assignedTo($this->anna)->priority('critical')->create(['due_at' => now()->subDay()]);
    // open, critical, overdue
    Ticket::factory()->assignedTo($this->anna)->create(['status' => 'in_progress']);
    // open
    Ticket::factory()->assignedTo($this->ben)->create(['status' => 'waiting']);
    // open
    Ticket::factory()->assignedTo($this->ben)->resolved()->priority('critical')->create(['due_at' => now()->subDay()]);
    // resolved: counts nowhere
    Ticket::factory()->unassigned()->resolved()->create();

    // resolved: not queue
    $cards = dash()->viewData('context')['cards'];

    expect($cards['open'])->toBe(4);
    expect($cards['unassigned'])->toBe(1);
    expect($cards['critical'])->toBe(2);
    expect($cards['overdue'])->toBe(1);
});

test('conversations today', function () {
    $contact = Contact::factory()->create();
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'interaction_at' => now()->subMinutes(5)]);
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'interaction_at' => now()->subDays(3)]);

    $cards = dash()->viewData('context')['cards'];

    expect($cards['conversations_today'])->toBe(1);
});

test('empty system renders zeroes', function () {
    dash()->assertOk()->assertSee('The queue is empty')->assertSee('No open tickets');
    expect(dash()->viewData('context')['cards']['open'])->toBe(0);
});

test('queue lists only open unassigned tickets priority first then oldest', function () {
    $low = Ticket::factory()->unassigned()->priority('low')->create(['title' => 'Q-low', 'created_at' => now()->subDays(9)]);
    $newCrit = Ticket::factory()->unassigned()->priority('critical')->create(['title' => 'Q-crit-new', 'created_at' => now()->subDay()]);
    $oldCrit = Ticket::factory()->unassigned()->priority('critical')->create(['title' => 'Q-crit-old', 'created_at' => now()->subDays(5)]);
    $high = Ticket::factory()->unassigned()->priority('high')->create(['title' => 'Q-high', 'created_at' => now()->subDays(2)]);
    Ticket::factory()->unassigned()->resolved()->create(['title' => 'Q-resolved']);
    Ticket::factory()->assignedTo($this->anna)->create(['title' => 'Q-owned']);

    $r = dash();

    expect($r->viewData('context')['queue']->pluck('ticket_id')->all())->toBe([$oldCrit->ticket_id, $newCrit->ticket_id, $high->ticket_id, $low->ticket_id]);
    $r->assertDontSee('Q-resolved')->assertDontSee('Q-owned')->assertSee('4 tickets waiting');
});

test('queue is capped and links to the full list', function () {
    Ticket::factory()->unassigned()->count(13)->create();

    $r = dash();

    expect($r->viewData('context')['queue'])->toHaveCount(10);
    expect($r->viewData('context')['queueTotal'])->toBe(13);
    $r->assertSee('See all 13 unassigned tickets');
});

test('queue assign dropdown shows each agents current load and skips inactive agents', function () {
    $gone = User::factory()->agent()->inactive()->create(['full_name' => 'Gone Agent']);
    Ticket::factory()->unassigned()->create();
    Ticket::factory()->assignedTo($this->anna)->count(2)->create();

    dash()
        ->assertSee('Anna Agent (2 open)', false)
        ->assertSee('Ben Agent (0 open)', false)
        ->assertDontSee('Gone Agent (')
        ->assertDontSee($this->admin->full_name.' (');
    expect(collect(dash()->viewData('context')['assignable'])->contains('user_id', $gone->user_id))->toBeFalse();
});

test('assigning from the queue returns to the dashboard and updates everything', function () {
    $ticket = Ticket::factory()->unassigned()->create(['title' => 'Needs an owner']);

    $this->actingAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->ben->user_id, 'from' => 'dashboard'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHas('status');

    expect($ticket->fresh()->assigned_to)->toBe($this->ben->user_id);
    $this->assertDatabaseHas('ticket_assignments', ['ticket_id' => $ticket->ticket_id, 'to_user' => $this->ben->user_id, 'assigned_by' => $this->admin->user_id]);
    expect($this->ben->notifications)->toHaveCount(1);

    $r = $this->get(route('admin.dashboard'));
    expect($r->viewData('context')['cards']['unassigned'])->toBe(0);
    expect((int) row($r->viewData('context')['workload'], $this->ben)->open_total)->toBe(1);
});

test('the return target cannot be hijacked', function () {
    $ticket = Ticket::factory()->unassigned()->create();

    $this->actingAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->ben->user_id, 'from' => 'https://evil.example/'])
        ->assertRedirect(route('tickets.show', $ticket));
});

test('assign without an agent from the dashboard is rejected', function () {
    $ticket = Ticket::factory()->unassigned()->create();

    $this->actingAs($this->admin)->from(route('admin.dashboard'))
        ->post(route('tickets.assign', $ticket), ['assigned_to' => '', 'from' => 'dashboard'])
        ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors('assigned_to');
    expect($ticket->fresh()->assigned_to)->toBeNull();
});

test('workload counts open tickets by priority per agent', function () {
    Ticket::factory()->assignedTo($this->anna)->priority('critical')->count(1)->create();
    Ticket::factory()->assignedTo($this->anna)->priority('high')->count(2)->create();
    Ticket::factory()->assignedTo($this->anna)->priority('medium')->count(3)->create();
    Ticket::factory()->assignedTo($this->anna)->priority('low')->count(4)->create();
    Ticket::factory()->assignedTo($this->anna)->resolved()->priority('critical')->count(5)->create();
    // ignored: resolved
    Ticket::factory()->assignedTo($this->ben)->priority('high')->create();
    Ticket::factory()->unassigned()->priority('critical')->count(7)->create();

    // nobody's workload
    $w = dash()->viewData('context')['workload'];
    $anna = row($w, $this->anna);
    $ben = row($w, $this->ben);

    expect([(int) $anna->critical, (int) $anna->high, (int) $anna->medium, (int) $anna->low, (int) $anna->open_total])->toBe([1, 2, 3, 4, 10]);
    expect([(int) $ben->critical, (int) $ben->high, (int) $ben->medium, (int) $ben->low, (int) $ben->open_total])->toBe([0, 1, 0, 0, 1]);
});

test('agents with zero open tickets are still listed', function () {
    Ticket::factory()->assignedTo($this->anna)->count(2)->create();
    Ticket::factory()->assignedTo($this->ben)->resolved()->create();

    // only resolved work
    $w = dash()->viewData('context')['workload'];

    expect((int) row($w, $this->ben)->open_total)->toBe(0);
    dash()->assertSee('Ben Agent')->assertSee('No open tickets');
});

test('workload is ordered busiest first then by name', function () {
    $zed = User::factory()->agent()->create(['full_name' => 'Zed Agent']);
    $amy = User::factory()->agent()->create(['full_name' => 'Amy Agent']);
    Ticket::factory()->assignedTo($zed)->count(3)->create();
    Ticket::factory()->assignedTo($this->ben)->count(1)->create();

    $names = dash()->viewData('context')['workload']->pluck('full_name')->all();

    expect($names)->toBe(['Zed Agent', 'Ben Agent', 'Amy Agent', 'Anna Agent']);
});

test('workload counts overdue per agent', function () {
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->subHours(2)]);
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->addDay()]);
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => null]);
    Ticket::factory()->assignedTo($this->anna)->resolved()->create(['due_at' => now()->subDay()]);

    $w = dash()->viewData('context')['workload'];

    expect((int) row($w, $this->anna)->overdue)->toBe(1);
    expect((int) row($w, $this->ben)->overdue)->toBe(0);
});

test('a deactivated agent with open tickets stays visible and flagged', function () {
    $gone = User::factory()->agent()->inactive()->create(['full_name' => 'Gone Agent']);
    $emptyGone = User::factory()->agent()->inactive()->create(['full_name' => 'Empty Gone']);
    Ticket::factory()->assignedTo($gone)->count(2)->create();

    $r = dash();

    expect(row($r->viewData('context')['workload'], $gone))->not->toBeNull();
    expect(row($r->viewData('context')['workload'], $emptyGone))->toBeNull('inactive agents with nothing open are hidden');
    $r->assertSee('Gone Agent')->assertSee('Deactivated')->assertDontSee('Empty Gone');
});

test('admins are not listed as agents', function () {
    $w = dash()->viewData('context')['workload'];

    expect(row($w, $this->admin))->toBeNull();
    expect($w)->toHaveCount(2);
});

test('the bar is scaled to the busiest agent', function () {
    Ticket::factory()->assignedTo($this->anna)->count(4)->create();
    Ticket::factory()->assignedTo($this->ben)->count(2)->create();

    $r = dash();

    expect($r->viewData('context')['maxOpen'])->toBe(4);
    $r->assertSee('width:100%', false)->assertSee('width:50%', false);
});

test('each agent row links to their filtered ticket list', function () {
    dash()->assertSee(route('tickets.index', ['assigned' => $this->anna->user_id]), false);
});

test('cards link to filtered ticket lists that work', function () {
    Ticket::factory()->unassigned()->create(['title' => 'Overdue queue one', 'due_at' => now()->subDay()]);
    Ticket::factory()->assignedTo($this->anna)->create(['title' => 'Future work', 'due_at' => now()->addDay()]);
    Ticket::factory()->assignedTo($this->anna)->resolved()->create(['title' => 'Old resolved', 'due_at' => now()->subDays(5)]);
    $this->actingAs($this->admin);

    $this->get(route('tickets.index', ['overdue' => 1]))
        ->assertSee('Overdue queue one')->assertDontSee('Future work')->assertDontSee('Old resolved');
    $this->get(route('tickets.index', ['assigned' => 'unassigned']))->assertSee('Overdue queue one')->assertDontSee('Future work');
    $this->get(route('admin.dashboard'))
        ->assertSee(route('tickets.index', ['overdue' => 1]), false)
        ->assertSee(route('tickets.index', ['priority' => 'critical']), false);
});

test('overdue filter for an agent stays inside their own tickets', function () {
    Ticket::factory()->assignedTo($this->anna)->create(['title' => 'Annas late one', 'due_at' => now()->subDay()]);
    Ticket::factory()->assignedTo($this->ben)->create(['title' => 'Bens late one', 'due_at' => now()->subDay()]);

    $this->actingAs($this->anna)->get(route('tickets.index', ['overdue' => 1]))
        ->assertSee('Annas late one')->assertDontSee('Bens late one');
});

test('quick links restore access to templates and modules', function () {
    dash()
        ->assertSee(route('templates.index'), false)
        ->assertSee(route('admin.modules.index'), false)
        ->assertSee(route('admin.users.index'), false);
});
