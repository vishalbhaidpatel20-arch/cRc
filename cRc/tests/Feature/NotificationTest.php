<?php

namespace Tests\Feature\NotificationTest;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCompleted;
use App\Support\NotificationPresenter;
use Tests\VueRenderer;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Ada Admin']);
    $this->otherAdmin = User::factory()->admin()->create(['full_name' => 'Olga Other']);
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

function save(User $who, Ticket $ticket, array $over = [])
{
    return signInAs($who)->put(route('tickets.update', $ticket), array_merge([
        'topic' => $ticket->topic, 'priority' => $ticket->priority, 'status' => $ticket->status,
        'title' => $ticket->title, 'description' => 'Details', 'due_at' => null,
    ], $over));
}

function assign(User $admin, Ticket $ticket, User $agent)
{
    return signInAs($admin)->post(route('tickets.assign', $ticket), ['assigned_to' => $agent->user_id, 'reason' => 'Please take it']);
}

test('assigning a ticket notifies the agent and shows in their feed', function () {
    $ticket = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0042', 'title' => 'Fix the printer']);

    assign($this->admin, $ticket, $this->alice);

    $n = $this->alice->notifications()->first();
    expect($n->type)->toBe(TicketAssigned::class);
    expect(NotificationPresenter::present($n)['text'])->toBe('Ada Admin assigned you TKT-0042: Fix the printer');
    expect($this->bob->notifications)->toHaveCount(0, 'the other agent hears nothing');
    expect($this->admin->notifications)->toHaveCount(0, 'the admin is not told about their own action');

    signInAs($this->alice)->getJson(route('notifications.feed'))->assertOk()
        ->assertJsonPath('unread', 1)
        ->assertJsonPath('newest_unread_text', 'Ada Admin assigned you TKT-0042: Fix the printer')
        ->assertJsonPath('newest_unread_id', $n->id)
        ->assertSee('Fix the printer');
});

test('an agent completing a ticket notifies the admin who assigned it', function () {
    $ticket = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0007', 'title' => 'Report is slow']);
    assign($this->admin, $ticket, $this->alice);

    save($this->alice, $ticket->fresh(), ['status' => 'resolved'])->assertRedirect(route('tickets.show', $ticket));

    $n = $this->admin->notifications()->where('type', TicketCompleted::class)->first();
    expect($n)->not->toBeNull('the assigning admin is notified');
    expect($n->data['completed_by'])->toBe('Alice Agent');
    expect($n->data['ticket_id'])->toBe($ticket->ticket_id);
    expect(NotificationPresenter::present($n)['text'])->toBe('Alice Agent completed TKT-0007: Report is slow');

    expect($this->otherAdmin->notifications)->toHaveCount(0, 'only the admin who assigned it is told');
    expect($this->alice->notifications()->where('type', TicketCompleted::class)->get())->toHaveCount(0);
});

test('the latest assigner is the one told after a reassignment', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    assign($this->admin, $ticket, $this->bob);
    assign($this->otherAdmin, $ticket, $this->alice);

    save($this->alice, $ticket->fresh(), ['status' => 'resolved']);

    expect($this->otherAdmin->notifications()->where('type', TicketCompleted::class)->get())->toHaveCount(1);
    expect($this->admin->notifications()->where('type', TicketCompleted::class)->get())->toHaveCount(0);
});

test('without an assignment record every active admin is told', function () {
    $inactive = User::factory()->admin()->create(['is_active' => 0]);
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    // no ticket_assignments row
    save($this->alice, $ticket, ['status' => 'resolved']);

    expect($this->admin->notifications)->toHaveCount(1);
    expect($this->otherAdmin->notifications)->toHaveCount(1);
    expect($inactive->notifications)->toHaveCount(0, 'deactivated admins are skipped');
});

test('only the move to resolved by the holder counts', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    assign($this->admin, $ticket, $this->alice);
    $this->admin->notifications()->delete();

    // Other status changes and edits: no completion alert.
    save($this->alice, $ticket->fresh(), ['status' => 'in_progress', 'title' => 'New title']);
    expect($this->admin->fresh()->notifications)->toHaveCount(0);

    // Resolving: one alert. Saving it again (still resolved): no second alert.
    save($this->alice, $ticket->fresh(), ['status' => 'resolved']);
    save($this->alice, $ticket->fresh(), ['status' => 'resolved', 'title' => 'Edited again']);
    expect($this->admin->fresh()->notifications)->toHaveCount(1);

    // An admin resolving a ticket is not an agent completing a task: nobody is told.
    $other = Ticket::factory()->assignedTo($this->bob)->create();
    save($this->admin, $other, ['status' => 'resolved']);
    expect($this->admin->fresh()->notifications)->toHaveCount(1);
    expect($this->otherAdmin->fresh()->notifications)->toHaveCount(0);
});

test('each user only sees their own notifications', function () {
    $a = Ticket::factory()->unassigned()->create(['title' => 'Alices secret ticket']);
    $b = Ticket::factory()->unassigned()->create(['title' => 'Bobs secret ticket']);
    assign($this->admin, $a, $this->alice);
    assign($this->admin, $b, $this->bob);

    $feed = signInAs($this->alice)->getJson(route('notifications.feed'))->assertOk()->assertJsonPath('unread', 1);
    $this->assertStringContainsString('Alices secret ticket', VueRenderer::partial('NotificationItems', $feed->json('items')));
    $this->assertStringNotContainsString('Bobs secret ticket', VueRenderer::partial('NotificationItems', $feed->json('items')));

    signInAs($this->alice)->get(route('notifications.index'))->assertOk()
        ->assertSee('Alices secret ticket')->assertDontSee('Bobs secret ticket');
});

test('opening a notification marks it read and goes to its ticket', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    assign($this->admin, $ticket, $this->alice);
    $n = $this->alice->notifications()->first();

    signInAs($this->alice)->get(route('notifications.open', $n->id))->assertRedirect(route('tickets.show', $ticket));

    expect($n->fresh()->read_at)->not->toBeNull();
    expect($this->alice->unreadNotifications()->count())->toBe(0);
});

test('nobody can open someone elses notification', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    assign($this->admin, $ticket, $this->alice);
    $n = $this->alice->notifications()->first();

    signInAs($this->bob)->get(route('notifications.open', $n->id))->assertNotFound();
    expect($n->fresh()->read_at)->toBeNull('and it stays unread');
    signInAs($this->bob)->get(route('notifications.open', 'not-a-real-id'))->assertNotFound();
});

test('mark all read works for ajax and plain posts and only for the caller', function () {
    assign($this->admin, Ticket::factory()->unassigned()->create(), $this->alice);
    assign($this->admin, Ticket::factory()->unassigned()->create(), $this->bob);

    signInAs($this->alice)->postJson(route('notifications.read'))->assertOk()->assertJson(['unread' => 0]);
    expect($this->alice->unreadNotifications()->count())->toBe(0);
    expect($this->bob->unreadNotifications()->count())->toBe(1);

    signInAs($this->bob)->post(route('notifications.read'))->assertRedirect();
    expect($this->bob->unreadNotifications()->count())->toBe(0);
});

test('the bell is in the header with the unread count and a noscript friendly link', function () {
    assign($this->admin, Ticket::factory()->unassigned()->create(), $this->alice);
    assign($this->admin, Ticket::factory()->unassigned()->create(), $this->alice);

    $html = signInAs($this->alice)->get(route('agent.dashboard'))->assertOk()->getContent();
    $this->assertStringContainsString('data-bell', $html);
    expect($html)->toMatch('/<span class="bell-count" data-bell-count>2<\/span>/');
    $this->assertStringContainsString('href="'.route('notifications.index').'"', $html);
    $this->assertStringContainsString('data-feed-url="'.route('notifications.feed').'"', $html);
    $this->assertStringContainsString('name="csrf-token"', $html);

    // Nothing unread: the badge is hidden.
    $bob = signInAs($this->bob)->get(route('agent.dashboard'))->getContent();
    expect($bob)->toMatch('/data-bell-count\s+hidden/');
});

test('an agent who lost the ticket no longer sees its title or link', function () {
    $ticket = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0555', 'title' => 'Confidential merger report']);
    assign($this->admin, $ticket, $this->alice);
    $n = $this->alice->notifications()->first();

    // While it is hers: title shown, link goes to the ticket.
    signInAs($this->alice)->getJson(route('notifications.feed'))->assertSee('Confidential merger report');

    // Reassigned to Bob: Alice keeps the notification but loses the title, and opening it does not 404.
    assign($this->admin, $ticket->fresh(), $this->bob);

    $feed = signInAs($this->alice)->getJson(route('notifications.feed'))->assertOk();
    $this->assertStringNotContainsString('Confidential merger report', VueRenderer::partial('NotificationItems', $feed->json('items')));
    $this->assertStringContainsString('TKT-0555 (no longer yours)', VueRenderer::partial('NotificationItems', $feed->json('items')));
    expect($feed->json('newest_unread_text'))->toBe('Ada Admin assigned you TKT-0555 (no longer yours)');

    signInAs($this->alice)->get(route('notifications.index'))->assertOk()
        ->assertDontSee('Confidential merger report')->assertSee('TKT-0555 (no longer yours)');

    signInAs($this->alice)->get(route('notifications.open', $n->id))
        ->assertRedirect(route('tickets.index'))->assertSessionHas('status');
    expect($n->fresh()->read_at)->not->toBeNull();

    // Bob, who has it now, sees the title.
    signInAs($this->bob)->getJson(route('notifications.feed'))->assertSee('Confidential merger report');
});

test('the full list shows both kinds and an empty state', function () {
    signInAs($this->admin)->get(route('notifications.index'))->assertOk()->assertSee('No notifications yet.');

    $ticket = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0100', 'title' => 'Both kinds']);
    assign($this->admin, $ticket, $this->alice);
    save($this->alice, $ticket->fresh(), ['status' => 'resolved']);

    // Look at the table row itself: the same text also appears in the bell dropdown of every page.
    $admin = signInAs($this->admin)->get(route('notifications.index'))->assertOk()->assertSee('Completed')->assertSee('New')->getContent();
    expect($admin)->toMatch('/<tr id="notification-[^"]+">.*?Alice Agent completed TKT-0100: Both kinds.*?<\/tr>/s');
    $this->assertStringNotContainsString('(no longer yours)', $admin, 'an admin can see every ticket');

    $alice = signInAs($this->alice)->get(route('notifications.index'))->assertOk()->assertSee('Assigned')->getContent();
    expect($alice)->toMatch('/<tr id="notification-[^"]+">.*?Ada Admin assigned you TKT-0100: Both kinds.*?<\/tr>/s');
});

test('the presenter handles old and unknown notifications', function () {
    $ticket = Ticket::factory()->unassigned()->create();
    assign($this->admin, $ticket, $this->alice);
    $n = $this->alice->notifications()->first();

    $n->data = ['ticket_id' => 1, 'ticket_no' => 'TKT-1', 'title' => 'Old', 'assigned_by' => 'Ada', 'reason' => 'Urgent'];
    $p = NotificationPresenter::present($n);
    expect($p['text'])->toBe('Ada assigned you TKT-1: Old');
    expect($p['detail'])->toBe('Reason: Urgent');

    $n->type = 'App\\Notifications\\SomethingElse';
    expect(NotificationPresenter::present($n)['text'])->toBe('You have a new notification');
});
