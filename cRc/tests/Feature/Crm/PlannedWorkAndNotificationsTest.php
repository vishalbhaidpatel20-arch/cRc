<?php

namespace Tests\Feature\Crm\PlannedWorkAndNotificationsTest;

use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\User;
use App\Notifications\Crm\CrmActivityReminder;
use App\Notifications\TicketAssigned;
use App\Services\CrmReminders;
use Illuminate\Support\Str;
use Tests\VueRenderer;

dataset('pages', ['tasks' => ['tasks', 'task'], 'meetings' => ['meetings', 'meeting'], 'calls' => ['calls', 'call']]);

test('guests are sent to login from the planned work pages, the calendar and the crm notifications', function () {
    foreach ([route('crm.tasks.index'), route('crm.meetings.index'), route('crm.calls.index'), route('crm.calendar.index'), route('crm.notifications.index'), route('crm.notifications.feed')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    $this->post(route('crm.tasks.store'), [])->assertRedirect(route('login'));
});

test('each page plans its own kind, stored in UTC, and lists only the agents own work', function (string $slug, string $kind) {
    $agent = User::factory()->agent()->create();
    CrmActivity::factory()->planned($kind)->create(['title' => 'Someone else work']);

    $this->actingAs($agent)->post(route("crm.{$slug}.store"), [
        'kind' => 'note', 'title' => 'Plan the demo', 'due_at' => '2027-01-05 10:30', 'tz' => 'Asia/Kolkata', 'duration_minutes' => 30,
    ])->assertRedirect(route("crm.{$slug}.index"))->assertSessionHasNoErrors();

    $item = CrmActivity::where('title', 'Plan the demo')->sole();
    expect($item->kind)->toBe($kind)->and($item->status)->toBe('open')->and($item->user_id)->toBe($agent->user_id)
        ->and($item->due_at->utc()->format('Y-m-d H:i'))->toBe('2027-01-05 05:00');

    $this->get(route("crm.{$slug}.index"))->assertOk()->assertSee('Plan the demo')->assertDontSee('Someone else work');
})->with('pages');

test('an agent cannot link planned work to records they cannot see, nor reach someone elses work', function () {
    $agent = User::factory()->agent()->create();
    $foreignContact = CrmContact::factory()->create();
    $foreignTask = CrmActivity::factory()->planned()->create();

    $this->actingAs($agent);
    $this->post(route('crm.tasks.store'), ['title' => 'X', 'due_at' => '2027-01-05 10:00', 'crm_contact_id' => $foreignContact->crm_contact_id])
        ->assertSessionHasErrors('crm_contact_id');
    $this->put(route('crm.activities.update', $foreignTask), ['title' => 'Mine now', 'due_at' => '2027-01-05 10:00'])->assertNotFound();
    $this->post(route('crm.activities.finish', $foreignTask), ['status' => 'done'])->assertNotFound();
});

test('finishing a call with a contact records the outcome, updates last contacted and is final', function () {
    $agent = User::factory()->agent()->create();
    $contact = CrmContact::factory()->ownedBy($agent)->create(['last_contacted_at' => null]);
    $call = CrmActivity::factory()->planned('call')->create(['user_id' => $agent->user_id, 'crm_contact_id' => $contact->crm_contact_id]);
    $this->actingAs($agent);

    $this->post(route('crm.activities.finish', $call), ['status' => 'done', 'outcome' => 'connected', 'notes' => 'Wants a quote'])->assertRedirect();

    $call->refresh();
    expect($call->status)->toBe('done')->and($call->outcome)->toBe('connected')->and($call->occurred_at)->not->toBeNull()
        ->and($call->body)->toContain('Wants a quote')->and($contact->fresh()->last_contacted_at)->not->toBeNull();

    $this->post(route('crm.activities.finish', $call), ['status' => 'cancelled'])->assertForbidden();
    $this->put(route('crm.activities.update', $call), ['title' => 'Again', 'due_at' => '2027-01-05 10:00'])->assertForbidden();
});

test('an admin plans work for an agent, who is told in the crm bell', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();

    $this->actingAs($admin)->post(route('crm.meetings.store'), ['title' => 'Client visit', 'due_at' => '2027-01-05 10:00', 'user_id' => $agent->user_id])
        ->assertSessionHasNoErrors();

    expect(CrmActivity::where('title', 'Client visit')->value('user_id'))->toBe($agent->user_id)
        ->and($agent->crmNotifications()->count())->toBe(1);
});

test('the crm calendar shows the users planned work by due day and plans any kind', function () {
    $agent = User::factory()->agent()->create();
    CrmActivity::factory()->planned('meeting')->create(['user_id' => $agent->user_id, 'title' => 'Calendar meeting', 'due_at' => now()->utc()->setTime(9, 0)]);
    CrmActivity::factory()->planned('call')->create(['title' => 'Not my calendar', 'due_at' => now()->utc()->setTime(9, 0)]);

    $this->actingAs($agent)->get(route('crm.calendar.index', ['tz' => 'UTC']))->assertOk()
        ->assertSee('CRM calendar')->assertSee('Calendar meeting')->assertDontSee('Not my calendar');

    $this->post(route('crm.calendar.store'), ['kind' => 'call', 'title' => 'From calendar', 'due_at' => '2027-02-01 11:00'])->assertSessionHasNoErrors();
    expect(CrmActivity::where('title', 'From calendar')->value('kind'))->toBe('call');
    $this->post(route('crm.calendar.store'), ['kind' => 'note', 'title' => 'Bad kind', 'due_at' => '2027-02-01 11:00'])->assertSessionHasErrors('kind');
});

test('a reminder is sent once when it comes due, and moving the item re-arms it', function () {
    $agent = User::factory()->agent()->create();
    $task = CrmActivity::factory()->planned()->create(['user_id' => $agent->user_id, 'due_at' => now()->utc()->addMinutes(5), 'remind_minutes' => 10]);
    CrmActivity::factory()->planned()->create(['user_id' => $agent->user_id, 'due_at' => now()->utc()->addDay(), 'remind_minutes' => 10]);

    expect(app(CrmReminders::class)->sendDue())->toBe(1)->and(app(CrmReminders::class)->sendDue())->toBe(0);
    expect($agent->crmNotifications()->sole()->type)->toBe(CrmActivityReminder::class);

    $this->actingAs($agent)->put(route('crm.activities.update', $task), ['title' => $task->title, 'due_at' => now()->addMinutes(3)->format('Y-m-d H:i'), 'tz' => 'UTC', 'remind_minutes' => 10]);
    expect($task->fresh()->reminded_at)->toBeNull();
});

test('one bell shows both desks, while the full lists stay per desk', function () {
    $agent = User::factory()->agent()->create();
    $agent->notifications()->create(['id' => Str::uuid(), 'type' => TicketAssigned::class, 'data' => ['ticket_no' => 'TKT-9', 'title' => 'Desk only']]);
    $agent->notifications()->create(['id' => $crmId = (string) Str::uuid(), 'type' => CrmActivityReminder::class, 'created_at' => now()->addMinute(),
        'data' => ['activity_id' => 1, 'kind' => 'task', 'title' => 'Crm only', 'due_at' => now()->toIso8601String()]]);
    $this->actingAs($agent);

    // Both feeds (support pages and CRM pages) carry both desks: count, list, and which colour each row is.
    foreach (['notifications.feed', 'crm.notifications.feed'] as $feed) {
        $bell = $this->getJson(route($feed))->assertOk()->json();
        expect($bell['unread'])->toBe(2)->and(VueRenderer::partial('NotificationItems', $bell['items']))->toContain('TKT-9')->toContain('Crm only')
            ->toContain('bell-item mod-support unread')->toContain('bell-item mod-crm unread')->and($bell['newest_unread_module'])->toBe('crm');
    }

    // CRM pages carry the CRM bell and calendar; the desk's own pages keep theirs.
    $this->get(route('crm.leads.index'))->assertSee(route('crm.notifications.feed'), false)->assertSee(route('crm.calendar.index'), false);
    $this->get(route('crm.notifications.index'))->assertOk()->assertSee('Crm only');   // the list is the CRM's; the bell above it shows both

    $this->get(route('crm.notifications.open', $crmId))->assertRedirect();
    $this->post(route('crm.notifications.read'))->assertRedirect();
    expect($agent->crmNotifications()->whereNull('read_at')->count())->toBe(0)
        ->and($agent->deskNotifications()->whereNull('read_at')->count())->toBe(1);

    // The bell's "Mark all as read" (?all=1) reads both desks.
    $this->post(route('notifications.read', ['all' => 1]))->assertRedirect();
    expect($agent->unreadNotifications()->count())->toBe(0);

    // Someone else's notification id is a 404.
    $other = User::factory()->agent()->create();
    $this->actingAs($other)->get(route('crm.notifications.open', $crmId))->assertNotFound();
});
