<?php

namespace Tests\Feature\Crm\PlanModuleTest;

use App\Jobs\SendEventReminderNotification;
use App\Models\CalendarEvent;
use App\Models\CrmActivity;
use App\Models\User;
use App\Notifications\Crm\CrmPlanReminder;
use App\Notifications\EventReminder;
use App\Support\CrmNotifications;
use Illuminate\Support\Facades\Notification;
use Tests\VueRenderer;

function plannedFor(User $user, string $module, string $title): CalendarEvent
{
    return CalendarEvent::create(['user_id' => $user->user_id, 'module' => $module, 'title' => $title, 'start_at' => now()->utc()->addMinutes(10),
        'all_day' => false, 'remind_minutes' => 15, 'status' => 'planned']);
}

test('a plan is saved for the support desk by default and for the CRM when chosen', function () {
    $agent = User::factory()->agent()->create();
    $this->actingAs($agent);
    $base = ['date' => now()->addDay()->format('Y-m-d'), 'time' => '10:00', 'tz' => 'UTC'];

    $this->post(route('calendar.events.store'), $base + ['title' => 'Support plan'])->assertRedirect();
    $this->post(route('calendar.events.store'), $base + ['title' => 'CRM plan', 'module' => 'crm'])->assertRedirect();
    $this->post(route('calendar.events.store'), $base + ['title' => 'Bad', 'module' => 'sales'])->assertSessionHasErrors('module');

    expect(CalendarEvent::where('title', 'Support plan')->value('module'))->toBe('support')
        ->and(CalendarEvent::where('title', 'CRM plan')->value('module'))->toBe('crm');
});

test('the support calendar shows support plans blue and CRM plans pink with the For choice', function () {
    $agent = User::factory()->agent()->create();
    plannedFor($agent, 'support', 'Blue thing');
    plannedFor($agent, 'crm', 'Pink thing');

    $this->actingAs($agent)->get(route('calendar.index', ['day' => now()->format('Y-m-d')]))->assertOk()
        ->assertSee('cal-chip plan mod-support', false)->assertSee('cal-chip plan mod-crm', false)
        ->assertSee('<select name="module">', false)->assertSee('CRM plan');
});

test('the CRM calendar shows only my own CRM-tagged plans', function () {
    $agent = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    plannedFor($agent, 'crm', 'My CRM plan');
    plannedFor($agent, 'support', 'My support plan');
    plannedFor($other, 'crm', 'Someone elses CRM plan');

    $this->actingAs($agent)->get(route('crm.calendar.index', ['day' => now()->format('Y-m-d')]))->assertOk()
        ->assertSee('My CRM plan')->assertDontSee('My support plan')->assertDontSee('Someone elses CRM plan')
        ->assertSee('cal-chip plan mod-crm', false);
});

test('a reminder for a CRM plan goes to the CRM bell and a support plan to the support bell', function () {
    Notification::fake();
    $agent = User::factory()->agent()->create();
    $support = plannedFor($agent, 'support', 'Support one');
    $crm = plannedFor($agent, 'crm', 'CRM one');

    (new SendEventReminderNotification($support->event_id))->handle();
    (new SendEventReminderNotification($crm->event_id))->handle();

    Notification::assertSentTo($agent, EventReminder::class, 1);
    Notification::assertSentTo($agent, CrmPlanReminder::class, 1);
    expect(CrmNotifications::TYPES)->toContain(CrmPlanReminder::class);
});

test('bells and lists are coloured by module: blue for support, pink for CRM', function () {
    $agent = User::factory()->agent()->create();
    $agent->notify(new EventReminder(plannedFor($agent, 'support', 'Support one')));
    $agent->notify(new CrmPlanReminder(plannedFor($agent, 'crm', 'CRM one')));
    CalendarEvent::query()->update(['reminded_at' => now()]);   // the feeds must not send these reminders again
    $this->actingAs($agent);

    $this->get(route('notifications.index'))->assertOk()->assertSee('bell-tag mod-support', false)->assertSee('bell-item mod-crm unread', false);   // the bell shows both desks
    $this->get(route('crm.notifications.index'))->assertOk()->assertSee('bell-tag mod-crm', false)->assertSee('CRM one');
    $items = $this->getJson(route('crm.notifications.feed'))->assertOk()->assertJsonPath('unread', 2)->json('items');
    expect(VueRenderer::partial('NotificationItems', $items))->toContain('bell-item mod-crm unread', 'bell-item mod-support unread');

    $url = CrmNotifications::url($agent->crmNotifications()->first());
    expect($url)->toContain('/crm/calendar');
});

test('a new CRM notification pops up pink on a support page and a support one blue on a CRM page', function () {
    $agent = User::factory()->agent()->create();
    $agent->notify(new EventReminder(plannedFor($agent, 'support', 'Support one')));
    $this->travel(5)->seconds();   // "newest" needs a later second
    $agent->notify(new CrmPlanReminder(plannedFor($agent, 'crm', 'CRM one')));
    CalendarEvent::query()->update(['reminded_at' => now()]);
    $this->actingAs($agent);

    // The newest unread one decides the pop-up and its colour, on whichever desk's page is open.
    foreach (['notifications.feed', 'crm.notifications.feed'] as $feed) {
        $this->getJson(route($feed))->assertOk()->assertJsonPath('unread', 2)
            ->assertJsonPath('newest_unread_module', 'crm')->assertJsonPath('newest_unread_text', 'Reminder: plan "CRM one"');
    }

    $this->travel(5)->seconds();
    $agent->notify(new EventReminder(plannedFor($agent, 'support', 'Newest support')));
    $this->getJson(route('crm.notifications.feed'))->assertJsonPath('newest_unread_module', 'support');

    // Each bell says which desk the page is (NotificationBell.vue falls back to it).
    $this->get(route('calendar.index'))->assertOk()->assertSee('data-module="support" data-feed-url', false);
    $this->get(route('crm.calendar.index'))->assertOk()->assertSee('data-module="crm" data-feed-url', false);
});

test('an agent adding a lead, converting one or completing work tells the admins in pink', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $this->actingAs($agent);

    $this->post(route('crm.leads.store'), ['name' => 'Fresh Lead', 'status' => 'new', 'score' => 10])->assertRedirect();
    $task = CrmActivity::factory()->planned('task')->create(['user_id' => $agent->user_id, 'title' => 'Send the quote']);
    $this->post(route('crm.activities.finish', $task), ['status' => 'done'])->assertRedirect();

    $texts = $admin->crmNotifications()->get()->map(fn ($n) => CrmNotifications::present($n)['text'])->all();
    expect($texts)->toContain($agent->full_name.' added the lead "Fresh Lead"')
        ->toContain($agent->full_name.' completed the task "Send the quote"');
    expect($agent->crmNotifications()->count())->toBe(0);   // never about your own action
});
