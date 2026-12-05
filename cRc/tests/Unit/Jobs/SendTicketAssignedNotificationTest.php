<?php

use App\Jobs\SendTicketAssignedNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use Illuminate\Support\Facades\Notification;

test('it notifies the agent who holds the ticket', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($alice)->create();

    (new SendTicketAssignedNotification($ticket->ticket_id, $alice->user_id, $admin->user_id, 'Please take it'))->handle();

    Notification::assertSentTo($alice, TicketAssigned::class, fn ($n) => $n->ticket->ticket_id === $ticket->ticket_id
        && $n->assignedBy->user_id === $admin->user_id && $n->reason === 'Please take it');
    Notification::assertCount(1);
});

test('it skips when the ticket was reassigned meanwhile', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();
    $bob = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($bob)->create();

    (new SendTicketAssignedNotification($ticket->ticket_id, $alice->user_id, $admin->user_id, null))->handle();

    Notification::assertNothingSent();
});

test('it skips an inactive agent', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $alice = User::factory()->agent()->inactive()->create();
    $ticket = Ticket::factory()->assignedTo($alice)->create();

    (new SendTicketAssignedNotification($ticket->ticket_id, $alice->user_id, $admin->user_id, null))->handle();

    Notification::assertNothingSent();
});

test('it skips missing records and works without a signed in user', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $alice = User::factory()->agent()->create();

    (new SendTicketAssignedNotification(999999, $alice->user_id, $admin->user_id, null))->handle();
    Notification::assertNothingSent();

    // A worker has no signed-in user: the Ticket scope must not hide the ticket from the job.
    $this->assertGuest();
    $ticket = Ticket::factory()->assignedTo($alice)->create();
    (new SendTicketAssignedNotification($ticket->ticket_id, $alice->user_id, $admin->user_id, null))->handle();
    Notification::assertSentTo($alice, TicketAssigned::class);
});

test('queue settings', function () {
    $job = new SendTicketAssignedNotification(5, 6, 7, null);

    expect($job->queue)->toBe('notifications');
    expect($job->tries)->toBe(3);
    expect($job->backoff())->toBe([10, 60, 300]);
    expect($job->uniqueId())->toBe('assigned:5:6');
});
