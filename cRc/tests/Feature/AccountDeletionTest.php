<?php

namespace Tests\Feature\AccountDeletionTest;

use App\Models\CalendarEvent;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Ada Admin']);
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent', 'email' => 'alice@example.com']);
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

/** Gives Alice some history and some open work. */
function giveAliceWork(): array
{
    $open = Ticket::factory()->assignedTo(test()->alice)->create();
    $resolved = Ticket::factory()->assignedTo(test()->alice)->resolved()->create();
    $interaction = Interaction::factory()->create(['user_id' => test()->alice->user_id]);
    $plan = CalendarEvent::create([
        'user_id' => test()->alice->user_id, 'title' => 'Private plan', 'start_at' => now()->utc()->addDay(),
        'all_day' => false, 'remind_minutes' => null, 'status' => 'planned',
    ]);
    test()->alice->notify(new TicketAssigned($open, test()->admin, null));

    return compact('open', 'resolved', 'interaction', 'plan');
}

test('admin deletes an agent and history survives', function () {
    $w = giveAliceWork();

    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status');

    // Soft-deleted: hidden from normal queries, but the row keeps its details.
    expect(User::find($this->alice->user_id))->toBeNull();
    $alice = User::withTrashed()->find($this->alice->user_id);
    expect($alice->trashed())->toBeTrue();
    expect($alice->isRemoved())->toBeTrue();
    expect($alice->full_name)->toBe('Alice Agent');
    expect($alice->email)->toBe('alice@example.com');
    expect($alice->password_hash)->not->toBeNull();
    expect((bool) $alice->is_active)->toBeFalse();

    expect(Ticket::withoutGlobalScopes()->find($w['open']->ticket_id)->assigned_to)->toBeNull();
    expect(Ticket::withoutGlobalScopes()->find($w['resolved']->ticket_id)->assigned_to)->toBe($this->alice->user_id);
    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $w['open']->ticket_id, 'from_user' => $alice->user_id, 'to_user' => null,
        'assigned_by' => $this->admin->user_id, 'reason' => 'Agent account deleted',
    ]);
    $this->assertDatabaseHas('interactions', ['interaction_id' => $w['interaction']->interaction_id, 'user_id' => $alice->user_id]);

    // Private plans and notifications are kept (only she could see them), so a restore brings them back.
    $this->assertDatabaseHas('calendar_events', ['event_id' => $w['plan']->event_id]);
    $this->assertDatabaseCount('notifications', 1);
});

test('history still shows a deleted agent by name', function () {
    $w = giveAliceWork();
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    // Her resolved ticket keeps her as its agent, and the contact's log keeps her as the author.
    signInAs($this->admin)->get(route('tickets.show', $w['resolved']))->assertOk()->assertSee('Alice Agent');
    signInAs($this->admin)->get(route('contacts.show', $w['interaction']->contact_id))->assertOk()->assertSee('Alice Agent');
});

test('a deleted agent cannot be given a ticket', function () {
    $ticket = Ticket::factory()->create(['assigned_to' => null]);
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->post(route('tickets.assign', $ticket), ['assigned_to' => $this->alice->user_id])
        ->assertSessionHasErrors('assigned_to');
    expect(Ticket::withoutGlobalScopes()->find($ticket->ticket_id)->assigned_to)->toBeNull();
});

test('the users page lists deleted agents with a restore button', function () {
    signInAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSee('No deleted agents.');

    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->get(route('admin.users.index'))->assertOk()
        ->assertSee('id="deleted-user-'.$this->alice->user_id.'"', false)
        ->assertSee(route('admin.users.restore', $this->alice->user_id), false)
        ->assertDontSee('No deleted agents.');
});

test('admin restores a deleted agent who can sign in again', function () {
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->patch(route('admin.users.restore', $this->alice->user_id))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('highlight', $this->alice->user_id);

    $alice = User::find($this->alice->user_id);
    // found again without withTrashed()
    expect($alice)->not->toBeNull();
    expect($alice->deleted_at)->toBeNull();
    expect((bool) $alice->is_active)->toBeTrue();
    signInAs($this->admin)->get(route('admin.users.index'))->assertSee('id="user-'.$alice->user_id.'"', false)
        ->assertSee('No deleted agents.');

    $this->app['auth']->forgetGuards();
    $this->post(route('login'), ['email' => 'alice@example.com', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($alice);
});

test('only admins restore and only deleted agents', function () {
    $bob = User::factory()->agent()->create();
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    // An agent cannot restore anyone (role:admin), and Alice stays deleted.
    signInAs($bob)->patch(route('admin.users.restore', $this->alice->user_id))->assertForbidden();
    expect(User::withTrashed()->find($this->alice->user_id)->trashed())->toBeTrue();

    // Restoring an agent who is not deleted, or an admin, is a 404.
    signInAs($this->admin)->patch(route('admin.users.restore', $bob))->assertNotFound();
    signInAs($this->admin)->patch(route('admin.users.restore', $this->admin))->assertNotFound();
    signInAs($this->admin)->patch(route('admin.users.restore', 999999))->assertNotFound();
});

test('a deleted agents email cannot be reused and the message says why', function () {
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->post(route('admin.users.store'), [
        'full_name' => 'New Alice', 'email' => 'alice@example.com', 'phone' => null,
        'password' => 'password123', 'password_confirmation' => 'password123', 'all_companies' => 1,
    ])->assertSessionHasErrors(['email' => 'This email is already used, possibly by a deleted agent (deleted accounts keep their address).']);

    expect(User::withTrashed()->where('email', 'alice@example.com')->count())->toBe(1);
});

test('a deleted agent disappears from the users list and cannot log in', function () {
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    // She leaves the main list (her row id) and shows up only under "Deleted agents".
    signInAs($this->admin)->get(route('admin.users.index'))->assertOk()
        ->assertDontSee('id="user-'.$this->alice->user_id.'"', false)
        ->assertSee('id="deleted-user-'.$this->alice->user_id.'"', false);
    $this->app['auth']->forgetGuards();
    $this->post(route('login'), ['email' => 'alice@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('the users list offers delete for agents only', function () {
    signInAs($this->admin)->get(route('admin.users.index'))
        ->assertSee(route('admin.users.destroy', $this->alice), false)
        ->assertDontSee(route('admin.users.destroy', $this->admin), false);
});

test('an admin cannot be deleted and agents cannot delete others', function () {
    $other = User::factory()->admin()->create();
    $bob = User::factory()->agent()->create();

    signInAs($this->admin)->delete(route('admin.users.destroy', $other))->assertNotFound();
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertNotFound();
    signInAs($this->alice)->delete(route('admin.users.destroy', $bob))->assertForbidden();

    expect($other->fresh()->isRemoved())->toBeFalse();
    expect($bob->fresh()->isRemoved())->toBeFalse();
});

test('deleting an already deleted agent is a 404', function () {
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice))->assertNotFound();
});

test('an agent deletes their own account with their password', function () {
    $w = giveAliceWork();

    signInAs($this->alice)->get(route('account.show'))->assertOk()->assertSee('Delete my account');
    signInAs($this->alice)->delete(route('account.destroy'), ['password' => 'password'])
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($this->alice->fresh()->isRemoved())->toBeTrue();
    expect(Ticket::withoutGlobalScopes()->find($w['open']->ticket_id)->assigned_to)->toBeNull();
    $this->assertDatabaseHas('ticket_assignments', ['ticket_id' => $w['open']->ticket_id, 'assigned_by' => $this->alice->user_id, 'reason' => 'Agent account deleted']);
    $this->assertDatabaseHas('interactions', ['interaction_id' => $w['interaction']->interaction_id]);
});

test('a wrong or missing password deletes nothing', function () {
    signInAs($this->alice)->delete(route('account.destroy'), ['password' => 'nope'])->assertSessionHasErrors('password');
    signInAs($this->alice)->delete(route('account.destroy'))->assertSessionHasErrors('password');

    expect($this->alice->fresh()->isRemoved())->toBeFalse();
    expect((bool) $this->alice->fresh()->is_active)->toBeTrue();
});

test('admins have no self delete', function () {
    signInAs($this->admin)->get(route('account.show'))->assertOk()->assertDontSee('Delete my account');
    signInAs($this->admin)->delete(route('account.destroy'), ['password' => 'password'])->assertForbidden();

    expect($this->admin->fresh()->isRemoved())->toBeFalse();
});

test('the deleted agents unassigned ticket can be assigned to someone else', function () {
    $open = Ticket::factory()->assignedTo($this->alice)->create();
    $bob = User::factory()->agent()->create();
    signInAs($this->admin)->delete(route('admin.users.destroy', $this->alice));

    signInAs($this->admin)->post(route('tickets.assign', $open), ['assigned_to' => $bob->user_id])->assertRedirect();

    expect(Ticket::withoutGlobalScopes()->find($open->ticket_id)->assigned_to)->toBe($bob->user_id);
});
