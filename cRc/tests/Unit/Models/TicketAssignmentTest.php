<?php

namespace Tests\Unit\Models\TicketAssignmentTest;

use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;

function assignment(array $attrs = []): TicketAssignment
{
    return TicketAssignment::create(array_merge([
        'ticket_id' => Ticket::factory()->create()->ticket_id,
        'from_user' => null,
        'to_user' => User::factory()->agent()->create()->user_id,
        'assigned_by' => User::factory()->admin()->create()->user_id,
        'reason' => 'Initial',
        'assigned_at' => '2026-06-15 10:00:00',
    ], $attrs));
}

test('table key and timestamps configuration', function () {
    $model = new TicketAssignment;

    expect($model->getTable())->toBe('ticket_assignments');
    expect($model->getKeyName())->toBe('assignment_id');
    expect($model->usesTimestamps())->toBeFalse();
});

test('fillable attributes', function () {
    expect((new TicketAssignment)->getFillable())->toBe(['ticket_id', 'from_user', 'to_user', 'assigned_by', 'reason', 'assigned_at']);
});

test('assigned at is cast to carbon', function () {
    $row = assignment()->fresh();

    expect($row->assigned_at)->toBeInstanceOf(Carbon::class);
    expect($row->assigned_at->format('Y-m-d H:i:s'))->toBe('2026-06-15 10:00:00');
});

test('first assignment has null from user', function () {
    $row = assignment()->fresh();

    expect($row->from_user)->toBeNull();
    expect($row->fromUser)->toBeNull();
});

test('from to and assigned by relations', function () {
    $from = User::factory()->agent()->create();
    $to = User::factory()->agent()->create();
    $by = User::factory()->admin()->create();
    $row = assignment([
        'from_user' => $from->user_id, 'to_user' => $to->user_id, 'assigned_by' => $by->user_id,
    ]);

    expect($row->fromUser->is($from))->toBeTrue();
    expect($row->toUser->is($to))->toBeTrue();
    expect($row->assignedBy->is($by))->toBeTrue();
});

test('ticket relation returns ticket', function () {
    $ticket = Ticket::factory()->create();
    $row = assignment(['ticket_id' => $ticket->ticket_id]);

    expect($row->ticket->is($ticket))->toBeTrue();
});

test('ticket relation ignores agent visibility scope', function () {
    $owner = User::factory()->agent()->create();
    $viewer = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($owner)->create();
    $row = assignment(['ticket_id' => $ticket->ticket_id]);

    $this->app['auth']->forgetGuards();
    $this->actingAs($viewer);

    expect(Ticket::find($ticket->ticket_id))->toBeNull('sanity: the scope hides it');
    expect($row->fresh()->ticket->is($ticket))->toBeTrue();
});
