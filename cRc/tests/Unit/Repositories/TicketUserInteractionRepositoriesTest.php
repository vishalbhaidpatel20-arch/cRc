<?php

namespace Tests\Unit\Repositories\TicketUserInteractionRepositoriesTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Repositories\EloquentInteractionRepository;
use App\Repositories\EloquentTicketRepository;
use App\Repositories\EloquentUserRepository;
use Carbon\Carbon;

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

test('the three interfaces are bound to their eloquent classes', function () {
    expect(app(UserRepository::class))->toBeInstanceOf(EloquentUserRepository::class);
    expect(app(InteractionRepository::class))->toBeInstanceOf(EloquentInteractionRepository::class);
    expect(app(TicketRepository::class))->toBeInstanceOf(EloquentTicketRepository::class);
});

test('user lists leave deleted agents out and deleted agents lists only them', function () {
    $admin = User::factory()->admin()->create(['full_name' => 'Ada']);
    $on = User::factory()->agent()->create(['full_name' => 'Bea', 'is_active' => true]);
    $off = User::factory()->agent()->create(['full_name' => 'Cal', 'is_active' => false]);
    $gone = User::factory()->agent()->create(['full_name' => 'Dee']);
    $gone->delete();
    $repo = app(UserRepository::class);

    expect($repo->agents()->pluck('full_name')->all())->toBe(['Bea', 'Cal']);
    expect($repo->activeAgents()->pluck('full_name')->all())->toBe(['Bea']);
    expect($repo->activeUsers()->pluck('full_name')->all())->toBe(['Ada', 'Bea']);
    expect($repo->deletedAgents()->pluck('full_name')->all())->toBe(['Dee']);
    expect($repo->listing('', 20)->pluck('user_id')->all())->toBe([$admin->user_id, $on->user_id, $off->user_id]);
    expect($repo->listing('Bea', 20)->pluck('full_name')->all())->toBe(['Bea']);
    expect($repo->pageOf($on->user_id, 2))->toBe(1);
    expect($repo->pageOf($off->user_id, 2))->toBe(2);
});

test('create agent forces the role and saves companies unless all', function () {
    $a = Company::factory()->create();
    $repo = app(UserRepository::class);

    $some = $repo->createAgent(['full_name' => 'Some', 'email' => 'some@example.test', 'password_hash' => 'secret-pass-1',
        'all_companies' => false, 'role' => User::ROLE_ADMIN], [$a->company_id]);
    $all = $repo->createAgent(['full_name' => 'All', 'email' => 'all@example.test', 'password_hash' => 'secret-pass-1',
        'all_companies' => true], [$a->company_id]);

    expect($some->fresh()->role)->toBe(User::ROLE_AGENT);
    // a role passed in is ignored
    expect($some->isActive())->toBeTrue();
    expect($some->companies()->pluck('companies.company_id')->all())->toBe([$a->company_id]);
    expect($all->companies()->pluck('companies.company_id')->all())->toBe([]);
});

test('restore brings a deleted agent back active', function () {
    $agent = User::factory()->agent()->create(['is_active' => false]);
    $agent->delete();

    app(UserRepository::class)->restore($agent);

    $fresh = User::find($agent->user_id);
    expect($fresh)->not->toBeNull();
    expect($fresh->isActive())->toBeTrue();
});

test('ticket creation numbers and assignment history', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $contact = Contact::factory()->create();
    $repo = app(TicketRepository::class);

    $ticket = $repo->createWithNumber(['company_id' => $contact->company_id, 'contact_id' => $contact->contact_id,
        'topic' => 'query', 'priority' => 'medium', 'status' => 'open', 'title' => 'Printer', 'assigned_to' => null]);
    expect($ticket->fresh()->ticket_no)->toBe(sprintf('TKT-%04d', $ticket->ticket_id));

    $repo->recordAssignment($ticket, null, $agent->user_id, $admin->user_id, 'first');
    $repo->recordAssignment($ticket, $agent->user_id, null, $admin->user_id, 'back');

    signInAs($admin);
    $history = $repo->history($ticket);
    expect($history->pluck('reason')->all())->toBe(['first', 'back']);
    expect($repo->lockedForAssignment($ticket->ticket_id)->ticket_id)->toBe($ticket->ticket_id);
});

test('ticket listing filters and orders by priority', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $low = Ticket::factory()->priority('low')->create(['title' => 'Low one']);
    $crit = Ticket::factory()->priority('critical')->assignedTo($agent)->create(['title' => 'Crit one']);
    Ticket::factory()->resolved()->create(['title' => 'Done one']);
    signInAs($admin);
    $repo = app(TicketRepository::class);
    $titles = fn ($p) => $p->pluck('title')->all();

    expect($titles($repo->listing(['status' => 'open'], 20)))->toBe(['Crit one', 'Low one']);
    expect($titles($repo->listing(['status' => 'resolved'], 20)))->toBe(['Done one']);
    expect($titles($repo->listing(['status' => 'open', 'priority' => 'critical'], 20)))->toBe(['Crit one']);
    expect($titles($repo->listing(['status' => 'open', 'assigned' => 'unassigned'], 20)))->toBe(['Low one']);
    expect($titles($repo->listing(['status' => 'open', 'assigned' => $agent->user_id], 20)))->toBe(['Crit one']);
    expect($titles($repo->listing(['status' => 'open', 'company_id' => $low->company_id], 20)))->toBe(['Low one']);
    expect($titles($repo->listing(['status' => 'open', 'overdue' => true], 20)))->toBe([]);
    expect($repo->pageOf($crit, 1))->toBe(1);
    expect($repo->pageOf($low, 1))->toBe(2);
});

test('an agent only sees their own tickets through the repository', function () {
    $alice = User::factory()->agent()->create();
    $bob = User::factory()->agent()->create();
    $mine = Ticket::factory()->assignedTo($alice)->create(['title' => 'Alice ticket']);
    Ticket::factory()->assignedTo($bob)->create(['title' => 'Bob ticket']);
    Ticket::factory()->unassigned()->create(['title' => 'Nobody ticket']);
    $repo = app(TicketRepository::class);

    signInAs($alice);

    expect($repo->listing(['status' => 'open'], 20)->pluck('title')->all())->toBe(['Alice ticket']);
    expect($repo->openCount())->toBe(1);
    expect($repo->unassignedOpenCount())->toBe(0);
    // the unassigned one is not hers
    expect($repo->unassignedQueue(10)->all())->toBe([]);
    expect($repo->find(Ticket::where('title', 'Nobody ticket')->withoutGlobalScopes()->first()->ticket_id))->toBeNull();
    expect($repo->findForCompany($mine->company_id + 999, $mine->ticket_id))->toBeNull();
    expect($repo->findForCompany($mine->company_id, $mine->ticket_id))->not->toBeNull();
});

test('ticket card metrics respect ownership, local due dates and resolution', function () {
    $this->travelTo(Carbon::parse('2026-12-30 20:00:00', 'UTC'));
    $agent = User::factory()->agent()->create();
    Ticket::factory()->assignedTo($agent)->priority('critical')->create(['due_at' => '2026-12-30 19:00:00']);
    Ticket::factory()->assignedTo($agent)->create(['due_at' => '2026-12-31 18:30:00']);
    Ticket::factory()->assignedTo($agent)->resolved()->priority('critical')->create(['due_at' => '2026-12-30 19:00:00']);
    Ticket::factory()->priority('critical')->create(['due_at' => '2026-12-30 19:00:00']);
    signInAs($agent);

    $rows = app(TicketRepository::class)->statusCardMetrics('Asia/Kolkata');
    expect((int) $rows['open']->total)->toBe(2)
        ->and((int) $rows['open']->critical)->toBe(1)
        ->and((int) $rows['open']->due_today)->toBe(1)
        ->and((int) $rows['open']->overdue)->toBe(1)
        ->and((int) $rows['resolved']->critical)->toBe(1)
        ->and((int) $rows['resolved']->due_today)->toBe(0)
        ->and((int) $rows['resolved']->overdue)->toBe(0);
});

test('dashboard counts queue and workload', function () {
    $admin = User::factory()->admin()->create();
    $busy = User::factory()->agent()->create(['full_name' => 'Busy']);
    User::factory()->agent()->create(['full_name' => 'Idle']);
    User::factory()->agent()->inactive()->create(['full_name' => 'Off Empty']);
    $off = User::factory()->agent()->inactive()->create(['full_name' => 'Off Busy']);
    Ticket::factory()->priority('critical')->assignedTo($busy)->create(['due_at' => now()->subDay()]);
    Ticket::factory()->priority('low')->assignedTo($busy)->create();
    Ticket::factory()->priority('high')->unassigned()->create();
    Ticket::factory()->priority('critical')->unassigned()->create();
    Ticket::factory()->priority('low')->assignedTo($off)->create();
    Ticket::factory()->resolved()->assignedTo($busy)->create();
    signInAs($admin);
    $repo = app(TicketRepository::class);

    expect($repo->openCount())->toBe(5);
    expect($repo->unassignedOpenCount())->toBe(2);
    expect($repo->criticalOpenCount())->toBe(2);
    expect($repo->overdueCount())->toBe(1);
    expect($repo->unassignedQueue(10)->pluck('priority')->all())->toBe(['critical', 'high']);
    // priority first
    expect($repo->openByPriority()['critical'])->toBe(2);
    expect($repo->openByStatus()['open'])->toBe(5);
    expect((int) $repo->countByStatus()['resolved'])->toBe(1);
    // the status cards count resolved ones too
    expect($repo->topOpen(2))->toHaveCount(2);

    $workload = $repo->workloadPerAgent();
    expect($workload->pluck('full_name')->all())->toBe(['Busy', 'Off Busy', 'Idle']);
    // inactive-and-empty is left out
    expect((int) $workload->first()->open_total)->toBe(2);
    expect((int) $workload->first()->overdue)->toBe(1);
});

test('calendar ticket helpers', function () {
    $admin = User::factory()->admin()->create();
    $due = Ticket::factory()->create(['title' => 'Due soon', 'due_at' => now()->addHours(2)]);
    Ticket::factory()->create(['title' => 'Late', 'due_at' => now()->subDays(3)]);
    Ticket::factory()->resolved()->create(['title' => 'Closed late', 'due_at' => now()->subDays(3)]);
    signInAs($admin);
    $repo = app(TicketRepository::class);

    expect($repo->openDueBetween(now()->subDays(10)->format('Y-m-d H:i:s'), now()->addDays(10)->format('Y-m-d H:i:s'))->pluck('title')->all())->toBe(['Late', 'Due soon']);
    expect($repo->overdue(8)->pluck('title')->all())->toBe(['Late']);
    expect($repo->overdueCount())->toBe(1);
    expect($repo->dueLaterTodayCount(now()->format('Y-m-d')))->toBe((int) $due->due_at->isSameDay(now()));
    expect($repo->openForCompany($due->company_id)->pluck('ticket_id')->all())->toBe([$due->ticket_id]);
});

test('interaction listing filters and helpers', function () {
    $admin = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $contact = Contact::factory()->create();
    $ticket = Ticket::factory()->create(['contact_id' => $contact->contact_id]);
    $make = fn (User $u, string $summary, string $channel, ?Ticket $t = null, string $at = 'now') => Interaction::factory()->create([
        'contact_id' => $contact->contact_id, 'user_id' => $u->user_id, 'ticket_id' => $t?->ticket_id,
        'channel' => $channel, 'summary' => $summary, 'interaction_at' => $at === 'now' ? now()->subMinute() : $at,
    ]);
    $make($admin, 'first call', 'call', $ticket, now()->subDays(2)->toDateTimeString());
    $make($alice, 'second mail', 'email');
    signInAs($admin);
    $repo = app(InteractionRepository::class);
    $summaries = fn ($p) => $p->pluck('summary')->all();

    expect($summaries($repo->listing([], 20)))->toBe(['second mail', 'first call']);
    // newest first
    expect($summaries($repo->listing(['channel' => 'call'], 20)))->toBe(['first call']);
    expect($summaries($repo->listing(['user_id' => $alice->user_id], 20)))->toBe(['second mail']);
    expect($summaries($repo->listing(['mine_user_id' => $alice->user_id], 20)))->toBe(['second mail']);
    expect($summaries($repo->listing(['mine_user_id' => $alice->user_id, 'user_id' => $admin->user_id], 20)))->toBe([]);
    // both apply
    expect($summaries($repo->listing(['from' => now()->subDay()], 20)))->toBe(['second mail']);
    expect($summaries($repo->listing(['to' => now()->subDay()], 20)))->toBe(['first call']);
    expect($repo->countForContact($contact->contact_id))->toBe(2);
    expect($repo->latestForContact($contact->contact_id, 1)->pluck('summary')->all())->toBe(['second mail']);
    expect($repo->forTicket($ticket->ticket_id)->pluck('summary')->all())->toBe(['first call']);
    expect($repo->latest(5))->toHaveCount(2);
    expect($repo->countSince(now()->subDay()))->toBe(1);
});

test('an agent only reads conversations the scope allows', function () {
    $alice = User::factory()->agent()->create();
    $seen = Contact::factory()->create();
    $hidden = Contact::factory()->create();
    $this->workAt($alice, $seen);
    Interaction::factory()->create(['contact_id' => $seen->contact_id, 'user_id' => $alice->user_id, 'summary' => 'visible']);
    Interaction::factory()->create(['contact_id' => $hidden->contact_id, 'user_id' => User::factory()->admin()->create()->user_id, 'summary' => 'hidden']);
    $repo = app(InteractionRepository::class);

    signInAs($alice);

    expect($repo->listing([], 20)->pluck('summary')->all())->toBe(['visible']);
    expect($repo->countForContact($hidden->contact_id))->toBe(0);
});

test('creating a conversation appends a row', function () {
    $user = User::factory()->admin()->create();
    $contact = Contact::factory()->create();

    $row = app(InteractionRepository::class)->create([
        'contact_id' => $contact->contact_id, 'user_id' => $user->user_id, 'topic' => 'query', 'channel' => 'email',
        'direction' => 'outbound', 'summary' => 'Hello', 'interaction_at' => now(),
    ]);

    $this->assertDatabaseHas('interactions', ['interaction_id' => $row->interaction_id, 'summary' => 'Hello']);
});

test('ticket neighbours follow priority then creation time and id within the visible tickets', function () {
    $agent = User::factory()->agent()->create();
    $time = now()->subDay();
    $create = fn (string $priority, $created) => Ticket::factory()->assignedTo($agent)->create(['priority' => $priority, 'created_at' => $created]);
    $current = $create('high', $time);
    $critical = $create('critical', now());
    $older = $create('high', $time->copy()->subDay());
    Ticket::factory()->create(['priority' => 'high', 'created_at' => $time, 'assigned_to' => null]);
    $tied = $create('high', $time);
    $low = $create('low', $time);

    signInAs($agent);
    $repo = app(TicketRepository::class);
    expect($repo->adjacentIds($critical))->toBe(['previous' => null, 'next' => $older->ticket_id])
        ->and($repo->adjacentIds($current))->toBe(['previous' => $older->ticket_id, 'next' => $tied->ticket_id])
        ->and($repo->adjacentIds($low))->toBe(['previous' => $tied->ticket_id, 'next' => null]);
});
