<?php

namespace Tests\Feature\NotificationQueueTest;

use App\Jobs\SendEventReminderNotification;
use App\Jobs\SendTicketAssignedNotification;
use App\Jobs\SendTicketCompletedNotification;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use App\Services\EventReminders;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->admin = User::factory()->admin()->create();
    $this->alice = User::factory()->agent()->create();
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

function payload(Contact $contact, array $over = []): array
{
    return array_merge([
        'contact_id' => $contact->contact_id, 'topic' => 'query', 'priority' => 'medium',
        'title' => 'Printer is down', 'description' => 'Details', 'due_at' => null,
    ], $over);
}

function save(User $who, Ticket $ticket, string $status)
{
    return signInAs($who)->put(route('tickets.update', $ticket), [
        'topic' => $ticket->topic, 'priority' => $ticket->priority, 'status' => $status,
        'title' => $ticket->title, 'description' => 'Details', 'due_at' => null,
    ]);
}

test('admin assigning dispatches the assigned job with ids only', function () {
    $ticket = Ticket::factory()->unassigned()->create();

    signInAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id, 'reason' => 'Knows this client'])
        ->assertRedirect();

    Queue::assertPushedOn('notifications', SendTicketAssignedNotification::class, fn ($job) => $job->ticketId === $ticket->ticket_id
        && $job->agentId === $this->alice->user_id
        && $job->assignedById === $this->admin->user_id
        && $job->reason === 'Knows this client');
    Queue::assertPushed(SendTicketAssignedNotification::class, 1);
    $this->assertDatabaseCount('notifications', 0);
    // nothing is sent until a worker runs the job
});

test('assigning to the agent who already has it dispatches nothing', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    signInAs($this->admin)
        ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id])
        ->assertSessionHasErrors('assigned_to');

    Queue::assertNothingPushed();
});

test('admin creating a ticket for an agent dispatches the assigned job', function () {
    signInAs($this->admin)
        ->post(route('tickets.store'), payload(Contact::factory()->create(), ['assigned_to' => $this->alice->user_id]))
        ->assertRedirect();

    $ticket = Ticket::withoutGlobalScopes()->firstOrFail();
    Queue::assertPushedOn('notifications', SendTicketAssignedNotification::class, fn ($job) => $job->ticketId === $ticket->ticket_id
        && $job->agentId === $this->alice->user_id
        && $job->assignedById === $this->admin->user_id
        && $job->reason === 'Assigned at creation');
});

test('an agent creating their own ticket dispatches nothing', function () {
    $contact = Contact::factory()->create();
    $this->workAt($this->alice, $contact);
    // she may only open tickets where she already works (adds 1 resolved ticket)
    signInAs($this->alice)->post(route('tickets.store'), payload($contact))->assertRedirect();

    $this->assertDatabaseCount('tickets', 2);
    Queue::assertNothingPushed();
});

test('an agent resolving their ticket dispatches the completed job', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    save($this->alice, $ticket, 'resolved')->assertRedirect();

    Queue::assertPushedOn('notifications', SendTicketCompletedNotification::class, fn ($job) => $job->ticketId === $ticket->ticket_id
        && $job->agentId === $this->alice->user_id);
    Queue::assertPushed(SendTicketCompletedNotification::class, 1);
});

test('an admin resolving a ticket dispatches nothing', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    save($this->admin, $ticket, 'resolved')->assertRedirect();

    Queue::assertNothingPushed();
});

test('send due dispatches one reminder job per due event and nothing the second time', function () {
    $due = [];
    foreach ([30, 20] as $minutesAgo) {
        $due[] = CalendarEvent::create([
            'user_id' => $this->alice->user_id, 'title' => "Plan {$minutesAgo}", 'start_at' => now()->utc()->addMinutes(5),
            'all_day' => false, 'remind_minutes' => $minutesAgo, 'status' => 'planned',
        ]);
    }
    CalendarEvent::create([   // reminder time is still in the future
        'user_id' => $this->alice->user_id, 'title' => 'Later', 'start_at' => now()->utc()->addHours(3),
        'all_day' => false, 'remind_minutes' => 10, 'status' => 'planned',
    ]);

    expect(app(EventReminders::class)->sendDue())->toBe(2);
    Queue::assertPushed(SendEventReminderNotification::class, 2);
    foreach ($due as $event) {
        Queue::assertPushedOn('notifications', SendEventReminderNotification::class, fn ($job) => $job->eventId === $event->event_id);
    }

    expect(app(EventReminders::class)->sendDue())->toBe(0);
    Queue::assertPushed(SendEventReminderNotification::class, 2);
});
