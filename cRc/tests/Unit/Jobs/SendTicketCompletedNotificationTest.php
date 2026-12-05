<?php

namespace Tests\Unit\Jobs\SendTicketCompletedNotificationTest;

use App\Jobs\SendTicketCompletedNotification;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Notifications\TicketCompleted;
use Illuminate\Support\Facades\Notification;

function assignedBy(User $admin, User $agent): Ticket
{
    $ticket = Ticket::factory()->assignedTo($agent)->resolved()->create();
    TicketAssignment::create([
        'ticket_id' => $ticket->ticket_id, 'from_user' => null, 'to_user' => $agent->user_id,
        'assigned_by' => $admin->user_id, 'reason' => null, 'assigned_at' => now(),
    ]);

    return $ticket;
}

test('it notifies only the admin who assigned the ticket', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $ticket = assignedBy($admin, $alice);

    (new SendTicketCompletedNotification($ticket->ticket_id, $alice->user_id))->handle();

    Notification::assertSentTo($admin, TicketCompleted::class, fn ($n) => $n->ticket->ticket_id === $ticket->ticket_id
        && $n->completedBy->user_id === $alice->user_id);
    Notification::assertNotSentTo($other, TicketCompleted::class);
});

test('it falls back to all active admins when the assigner is inactive', function () {
    Notification::fake();
    $gone = User::factory()->admin()->inactive()->create();
    $a1 = User::factory()->admin()->create();
    $a2 = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $ticket = assignedBy($gone, $alice);

    (new SendTicketCompletedNotification($ticket->ticket_id, $alice->user_id))->handle();

    Notification::assertSentTo([$a1, $a2], TicketCompleted::class);
    Notification::assertNotSentTo($gone, TicketCompleted::class);
});

test('it falls back to all active admins when the agent made the ticket themselves', function () {
    Notification::fake();
    $a1 = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($alice)->resolved()->create();

    // no assignment row
    (new SendTicketCompletedNotification($ticket->ticket_id, $alice->user_id))->handle();

    Notification::assertSentTo($a1, TicketCompleted::class);
});

test('it skips missing records', function () {
    Notification::fake();
    User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();

    (new SendTicketCompletedNotification(999999, $alice->user_id))->handle();

    Notification::assertNothingSent();
});

test('queue settings', function () {
    $job = new SendTicketCompletedNotification(5, 6);

    expect($job->queue)->toBe('notifications');
    expect($job->tries)->toBe(3);
    expect($job->backoff())->toBe([10, 60, 300]);
    expect($job->uniqueId())->toBe('completed:5');
});
