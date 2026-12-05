<?php

namespace Tests\Unit\Jobs\SendEventReminderNotificationTest;

use App\Jobs\SendEventReminderNotification;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Notifications\EventReminder;
use Illuminate\Support\Facades\Notification;

function plan(User $owner): CalendarEvent
{
    return CalendarEvent::create([
        'user_id' => $owner->user_id, 'title' => 'Call Bluewave', 'start_at' => now()->utc()->addMinutes(10),
        'all_day' => false, 'remind_minutes' => 15, 'status' => 'planned',
    ]);
}

test('it notifies the owner', function () {
    Notification::fake();
    $alice = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $event = plan($alice);

    (new SendEventReminderNotification($event->event_id))->handle();

    Notification::assertSentTo($alice, EventReminder::class);
    Notification::assertNotSentTo($other, EventReminder::class);
    Notification::assertCount(1);
});

test('it skips an inactive owner and a missing event', function () {
    Notification::fake();
    $event = plan(User::factory()->agent()->inactive()->create());

    (new SendEventReminderNotification($event->event_id))->handle();
    (new SendEventReminderNotification(999999))->handle();

    Notification::assertNothingSent();
});

test('queue settings', function () {
    $job = new SendEventReminderNotification(5);

    expect($job->queue)->toBe('notifications');
    expect($job->tries)->toBe(3);
    expect($job->backoff())->toBe([10, 60, 300]);
    expect($job->uniqueId())->toBe('reminder:5');
});
