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

