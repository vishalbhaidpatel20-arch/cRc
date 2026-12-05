<?php

namespace Tests\Unit\Notifications\TicketAssignedTest;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;

function ticket(User $agent): Ticket
{
    return Ticket::factory()->assignedTo($agent)->priority('high')->create([
        'ticket_no' => 'TKT-N0001',
        'title' => 'Printer on fire',
    ]);
}

test('via is database only', function () {
    $agent = User::factory()->agent()->create();
    $n = new TicketAssigned(ticket($agent), User::factory()->admin()->create());

    expect($n->via($agent))->toBe(['database']);
});

test('to array has expected shape and values without reason', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create(['full_name' => 'Ada Admin']);
    $ticket = ticket($agent);

    $data = (new TicketAssigned($ticket, $admin))->toArray($agent);

    expect(array_keys($data))->toBe(['ticket_id', 'ticket_no', 'title', 'priority', 'assigned_by', 'reason']);
    expect($data['ticket_id'])->toBe($ticket->ticket_id);
    expect($data['ticket_no'])->toBe('TKT-N0001');
    expect($data['title'])->toBe('Printer on fire');
    expect($data['priority'])->toBe('high');
    expect($data['assigned_by'])->toBe('Ada Admin');
    expect($data['reason'])->toBeNull();
});

test('to array includes reason when given', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();

    $data = (new TicketAssigned(ticket($agent), $admin, 'Covering for Bob'))->toArray($agent);

    expect($data['reason'])->toBe('Covering for Bob');
});

test('sending stores one unread database notification', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create(['full_name' => 'Ada Admin']);
    $ticket = ticket($agent);

    $agent->notify(new TicketAssigned($ticket, $admin, 'Urgent'));

    $this->assertDatabaseCount('notifications', 1);
    $row = $agent->notifications()->first();
    expect($row->type)->toBe(TicketAssigned::class);
    expect($row->read_at)->toBeNull();
    expect($row->notifiable_type)->toBe(User::class);
    expect((int) $row->notifiable_id)->toBe($agent->user_id);
    expect($row->data)->toBe([
        'ticket_id' => $ticket->ticket_id,
        'ticket_no' => 'TKT-N0001',
        'title' => 'Printer on fire',
        'priority' => 'high',
        'assigned_by' => 'Ada Admin',
        'reason' => 'Urgent',
    ]);
});

test('notification is only visible to the recipient', function () {
    $agent = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();

    $agent->notify(new TicketAssigned(ticket($agent), User::factory()->admin()->create()));

    expect($agent->unreadNotifications)->toHaveCount(1);
    expect($other->notifications)->toHaveCount(0);
});
