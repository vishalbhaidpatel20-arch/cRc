<?php

namespace Tests\Unit\Models\TicketTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

afterEach(function () {
    Carbon::setTestNow();
});

/** @return list<string> */
function enumValues(string $column): array
{
    $type = DB::selectOne(
        'SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [DB::getDatabaseName(), 'tickets', $column]
    )->t;
    preg_match_all("/'([^']*)'/", $type, $m);

    return $m[1];
}

function loginAs(User $user): void
{
    app()['auth']->forgetGuards();
    test()->actingAs($user);
}

function ids(?string $term): array
{
    return Ticket::search($term)->pluck('ticket_id')->all();
}

test('topics match database enum', function () {
    expect(Ticket::TOPICS)->toBe(enumValues('topic'));
});

test('priorities match database enum', function () {
    expect(Ticket::PRIORITIES)->toBe(enumValues('priority'));
});

test('statuses match database enum', function () {
    expect(Ticket::STATUSES)->toBe(enumValues('status'));
});

test('primary key is ticket id', function () {
    expect((new Ticket)->getKeyName())->toBe('ticket_id');
});

test('due at and timestamps are cast to datetime', function () {
    $ticket = Ticket::factory()->create(['due_at' => '2026-06-20 09:30:00'])->fresh();

    expect($ticket->due_at)->toBeInstanceOf(Carbon::class);
    expect($ticket->due_at->format('Y-m-d H:i:s'))->toBe('2026-06-20 09:30:00');
    expect($ticket->created_at)->toBeInstanceOf(Carbon::class);
    expect($ticket->updated_at)->toBeInstanceOf(Carbon::class);
});

test('null due at stays null', function () {
    expect(Ticket::factory()->create()->fresh()->due_at)->toBeNull();
});

test('company and contact relations', function () {
    $ticket = Ticket::factory()->create();

    expect($ticket->company)->toBeInstanceOf(Company::class);
    expect($ticket->contact)->toBeInstanceOf(Contact::class);
    expect($ticket->company->company_id)->toBe($ticket->contact->company_id);
});

test('assignee relation returns the assigned user', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($agent)->create();

    expect($ticket->assignee->is($agent))->toBeTrue();
});

test('assignee is null when unassigned', function () {
    expect(Ticket::factory()->unassigned()->create()->assignee)->toBeNull();
});

test('assignments relation returns history rows', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();
    TicketAssignment::create([
        'ticket_id' => $ticket->ticket_id, 'to_user' => $agent->user_id,
        'assigned_by' => $admin->user_id, 'assigned_at' => '2026-06-15 10:00:00',
    ]);

    expect($ticket->assignments)->toHaveCount(1);
    expect($ticket->assignments->first()->to_user)->toBe($agent->user_id);
});

test('is overdue false without due date', function () {
    expect(Ticket::factory()->make(['due_at' => null])->isOverdue())->toBeFalse();
});

test('is overdue false for future due date', function () {
    Carbon::setTestNow('2026-06-15 12:00:00');

    expect(Ticket::factory()->make(['due_at' => '2026-06-15 12:00:01'])->isOverdue())->toBeFalse();
});

test('is overdue true for past due date', function () {
    Carbon::setTestNow('2026-06-15 12:00:00');

    expect(Ticket::factory()->make(['due_at' => '2026-06-15 11:59:59'])->isOverdue())->toBeTrue();
});

test('is overdue false for resolved ticket with past due date', function () {
    Carbon::setTestNow('2026-06-15 12:00:00');

    expect(Ticket::factory()->resolved()->make(['due_at' => '2026-06-01 12:00:00'])->isOverdue())->toBeFalse();
});

test('scope open excludes only resolved', function () {
    $statuses = [];
    foreach (Ticket::STATUSES as $status) {
        $statuses[$status] = Ticket::factory()->create(['status' => $status])->ticket_id;
    }

    $open = Ticket::open()->pluck('ticket_id')->all();

    expect($open)->toEqualCanonicalizing([$statuses['open'], $statuses['in_progress'], $statuses['waiting']]);
});

test('scope by priority orders critical high medium low', function () {
    $low = Ticket::factory()->priority('low')->create();
    $critical = Ticket::factory()->priority('critical')->create();
    $medium = Ticket::factory()->priority('medium')->create();
    $high = Ticket::factory()->priority('high')->create();

    expect(Ticket::byPriority()->pluck('ticket_id')->all())->toBe([$critical->ticket_id, $high->ticket_id, $medium->ticket_id, $low->ticket_id]);
});

test('search matches ticket no', function () {
    $hit = Ticket::factory()->create(['ticket_no' => 'TKT-ZZ9001']);
    Ticket::factory()->create(['ticket_no' => 'TKT-AA0001']);

    expect(ids('ZZ9001'))->toBe([$hit->ticket_id]);
});

test('search matches title', function () {
    $hit = Ticket::factory()->create(['title' => 'Printer on fire']);
    Ticket::factory()->create(['title' => 'Something else']);

    expect(ids('Printer'))->toBe([$hit->ticket_id]);
});

test('search matches description', function () {
    $hit = Ticket::factory()->create(['description' => 'Customer reports a quokka in the server room']);
    Ticket::factory()->create(['description' => 'Nothing to see']);

    expect(ids('quokka'))->toBe([$hit->ticket_id]);
});

test('search is case insensitive', function () {
    $hit = Ticket::factory()->create(['title' => 'Printer on fire']);

    expect(ids('pRINTER'))->toBe([$hit->ticket_id]);
});

test('search trims the term', function () {
    $hit = Ticket::factory()->create(['title' => 'Printer on fire']);
    Ticket::factory()->create(['title' => 'Other']);

    expect(ids('   Printer   '))->toBe([$hit->ticket_id]);
});

test('search blank or null returns all', function () {
    Ticket::factory()->count(2)->create();

    expect(ids(''))->toHaveCount(2);
    expect(ids('   '))->toHaveCount(2);
    expect(ids(null))->toHaveCount(2);
});

test('search percent is literal', function () {
    $hit = Ticket::factory()->create(['title' => '100% broken']);
    Ticket::factory()->create(['title' => '100 broken']);

    expect(ids('100%'))->toBe([$hit->ticket_id]);
    expect(ids('%'))->toBe([$hit->ticket_id]);
});

test('search underscore is literal', function () {
    $hit = Ticket::factory()->create(['title' => 'A_c failure']);
    Ticket::factory()->create(['title' => 'Abc failure']);

    expect(ids('A_c'))->toBe([$hit->ticket_id]);
});

test('nobody logged in sees all tickets', function () {
    $agent = User::factory()->agent()->create();
    Ticket::factory()->assignedTo($agent)->create();
    Ticket::factory()->unassigned()->create();

    expect(Ticket::count())->toBe(2);
});

test('admin sees all tickets', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    Ticket::factory()->assignedTo($agent)->create();
    Ticket::factory()->unassigned()->create();

    loginAs($admin);

    expect(Ticket::count())->toBe(2);
});

test('agent sees only tickets assigned to them', function () {
    $me = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $mine = Ticket::factory()->assignedTo($me)->create();
    Ticket::factory()->assignedTo($other)->create();
    Ticket::factory()->unassigned()->create();

    loginAs($me);

    expect(Ticket::pluck('ticket_id')->all())->toBe([$mine->ticket_id]);
});

test('agent scope applies to find count pluck and exists', function () {
    $me = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $mine = Ticket::factory()->assignedTo($me)->create();
    $notMine = Ticket::factory()->assignedTo($other)->create();

    loginAs($me);

    expect(Ticket::find($mine->ticket_id))->not->toBeNull();
    expect(Ticket::find($notMine->ticket_id))->toBeNull();
    expect(Ticket::count())->toBe(1);
    expect(Ticket::pluck('ticket_id')->all())->toBe([$mine->ticket_id]);
    expect(Ticket::whereKey($mine->ticket_id)->exists())->toBeTrue();
    expect(Ticket::whereKey($notMine->ticket_id)->exists())->toBeFalse();
});

test('without global scopes bypasses agent visibility', function () {
    $me = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    Ticket::factory()->assignedTo($me)->create();
    Ticket::factory()->assignedTo($other)->create();

    loginAs($me);

    expect(Ticket::withoutGlobalScopes()->count())->toBe(2);
    expect(Ticket::withoutGlobalScope('agent_visibility')->count())->toBe(2);
});

test('two agents get different results', function () {
    $a = User::factory()->agent()->create();
    $b = User::factory()->agent()->create();
    $ta = Ticket::factory()->assignedTo($a)->create();
    $tb = Ticket::factory()->assignedTo($b)->create();

    loginAs($a);
    expect(Ticket::pluck('ticket_id')->all())->toBe([$ta->ticket_id]);

    loginAs($b);
    expect(Ticket::pluck('ticket_id')->all())->toBe([$tb->ticket_id]);
});

test('agent with no tickets sees none', function () {
    $agent = User::factory()->agent()->create();
    Ticket::factory()->unassigned()->create();

    loginAs($agent);

    expect(Ticket::count())->toBe(0);
});

test('scope combines with search and open', function () {
    $me = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $hit = Ticket::factory()->assignedTo($me)->create(['title' => 'Needle one']);
    Ticket::factory()->assignedTo($me)->resolved()->create(['title' => 'Needle two']);
    Ticket::factory()->assignedTo($other)->create(['title' => 'Needle three']);

    loginAs($me);

    expect(Ticket::open()->search('Needle')->pluck('ticket_id')->all())->toBe([$hit->ticket_id]);
});
