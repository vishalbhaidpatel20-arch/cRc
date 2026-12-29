<?php

namespace Tests\Feature\CalendarTest;

use App\Models\CalendarEvent;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\EventReminder;
use App\Services\EventReminders;
use App\Support\NotificationPresenter;
use App\Support\UserTime;
use Illuminate\Http\Request;
use Tests\VueRenderer;

beforeEach(function () {
    $this->travelTo('2026-11-04 10:00:00');

    // a Wednesday; the grid for November 2026 runs Mon 26 Oct to Sun 6 Dec
    $this->admin = User::factory()->admin()->create(['full_name' => 'Ada Admin']);
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

function plan(User $owner, string $title, string $startUtc, array $over = []): CalendarEvent
{
    return CalendarEvent::create($over + [
        'user_id' => $owner->user_id, 'title' => $title, 'start_at' => $startUtc,
        'all_day' => false, 'remind_minutes' => null, 'status' => 'planned',
    ]);
}

function payload(array $over = []): array
{
    return $over + ['title' => 'Call the Bluewave team', 'date' => '2026-11-10', 'time' => '14:30', 'remind_minutes' => 15, 'tz' => 'Asia/Kolkata', '_modal' => 'event-new'];
}

test('the month grid shows overdue and due tickets in the right colours and days', function () {
    $overdue = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0101', 'title' => 'Late one', 'due_at' => '2026-11-02 12:00:00']);
    $later = Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0102', 'title' => 'Due soon', 'due_at' => '2026-11-20 09:00:00']);
    Ticket::factory()->unassigned()->resolved()->create(['ticket_no' => 'TKT-0103', 'title' => 'Finished', 'due_at' => '2026-11-03 09:00:00']);
    Ticket::factory()->unassigned()->create(['ticket_no' => 'TKT-0104', 'title' => 'No due date', 'due_at' => null]);

    $r = signInAs($this->admin)->get(route('calendar.index'))->assertOk();
    $html = $r->getContent();

    $r->assertSee('November 2026')->assertSee('Calendar');
    expect($html)->toMatch('/<span class="cal-chip overdue">TKT-0101 Late one<\/span>/');
    expect($html)->toMatch('/<span class="cal-chip due">TKT-0102 Due soon<\/span>/');
    $this->assertStringNotContainsString('TKT-0103', $html, 'resolved tickets are not on the calendar');
    $this->assertStringNotContainsString('TKT-0104 No due date', $html);

    expect($r->viewData('context')['overdueTotal'])->toBe(1);
    expect($r->viewData('context')['overdue']->first()->ticket_no)->toBe('TKT-0101');
    $r->assertSee('Overdue now')->assertDontSee('See all 1 overdue');
    // that link only appears when more than 8 are overdue
});

test('an agent only sees their own tickets on the calendar', function () {
    Ticket::factory()->assignedTo($this->alice)->create(['ticket_no' => 'TKT-0201', 'title' => 'Alice work', 'due_at' => '2026-11-05 09:00:00']);
    Ticket::factory()->assignedTo($this->bob)->create(['ticket_no' => 'TKT-0202', 'title' => 'Bob secret', 'due_at' => '2026-11-06 09:00:00']);

    signInAs($this->alice)->get(route('calendar.index'))->assertOk()
        ->assertSee('TKT-0201')->assertDontSee('Bob secret')->assertDontSee('TKT-0202');
    signInAs($this->admin)->get(route('calendar.index'))->assertSee('TKT-0201')->assertSee('TKT-0202');
});

test('the selected day agenda lists plans and tickets', function () {
    plan($this->alice, 'Prepare the demo', '2026-11-12 04:30:00', ['remind_minutes' => 30]);
    // 10:00 in Kolkata
    plan($this->alice, 'Whole day workshop', '2026-11-12 03:30:00', ['all_day' => true]);
    Ticket::factory()->assignedTo($this->alice)->create(['ticket_no' => 'TKT-0301', 'title' => 'Due on the 12th', 'due_at' => '2026-11-12 16:00:00']);
    $r = signInAs($this->alice)->withUnencryptedCookie('crc_tz', 'Asia/Kolkata')
        ->get(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-12']))->assertOk();

    $r->assertSee('Thursday, 12 November')->assertSee('Prepare the demo')->assertSee('10:00')->assertSee('All day')
        ->assertSee('Whole day workshop')->assertSee('TKT-0301')
        ->assertSee('30 minutes before');
    $this->assertStringContainsString('data-region="cal-agenda"', $r->getContent());
});

test('bad month and day parameters fall back safely', function () {
    signInAs($this->alice)->get(route('calendar.index', ['month' => 'nonsense', 'day' => '2026-02-31']))->assertOk()->assertSee('November 2026');
    $this->get(route('calendar.index', ['month' => '2026-13']))->assertOk()->assertSee('November 2026');
    $this->get(route('calendar.index', ['month' => '2027-02', 'day' => '2026-01-01']))->assertOk()->assertSee('February 2027');
    // day outside the grid
    $this->get(route('calendar.index', ['month' => '2026-12']))->assertOk()->assertSee('December 2026')->assertSee('1 December');
});

test('the calendar is an icon beside the bell not a text link in the menu', function () {
    foreach ([$this->admin, $this->alice] as $user) {
        $html = signInAs($user)->get(route($user->homeRoute()))->assertOk()->getContent();

        // An icon link with a label and tooltip, placed in the right-hand group before the bell.
        expect($html)->toMatch('/<a class="bell-btn cal-btn\s*" href="'.preg_quote(route('calendar.index'), '/').'" title="Calendar" aria-label="Calendar">/');
        expect(strpos($html, 'cal-btn'))->toBeLessThan(strpos($html, 'data-bell-toggle'), 'the calendar icon comes before the bell');

        // The text menu no longer has it.
        $nav = substr($html, strpos($html, '<nav>'), strpos($html, '</nav>') - strpos($html, '<nav>'));
        $this->assertStringNotContainsString('calendar', strtolower($nav));
    }

    // On the calendar page the icon is marked active.
    signInAs($this->alice)->get(route('calendar.index'))->assertSee('cal-btn active', false);
});

test('a plan is stored in utc from the users own clock', function () {
    signInAs($this->alice)->post(route('calendar.events.store'), payload())
        ->assertRedirect(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-10']));

    $e = CalendarEvent::firstOrFail();
    expect($e->user_id)->toBe($this->alice->user_id);
    expect($e->start_at->format('Y-m-d H:i:s'))->toBe('2026-11-10 09:00:00', '14:30 in Kolkata is 09:00 UTC');
    expect($e->remind_minutes)->toBe(15);
    expect($e->status)->toBe('planned');
    expect($e->reminded_at)->toBeNull('a reminder for the future is still to come');

    // Shown back in the same clock.
    $this->withUnencryptedCookie('crc_tz', 'Asia/Kolkata')->get(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-10']))
        ->assertSee('Call the Bluewave team')->assertSee('14:30');
});

test('a plan saves with the alias zone chrome reports and even with a bad zone', function () {
    signInAs($this->alice)->post(route('calendar.events.store'), payload(['tz' => 'Asia/Calcutta']))->assertSessionHasNoErrors();
    expect(CalendarEvent::firstOrFail()->start_at->format('Y-m-d H:i:s'))->toBe('2026-11-10 09:00:00', 'the alias is the same clock as Kolkata');

    // A zone the server does not know never blocks saving: it falls back to the app's (UTC).
    $this->post(route('calendar.events.store'), payload(['title' => 'Bad zone', 'tz' => 'Mars/Olympus']))->assertSessionHasNoErrors();
    expect(CalendarEvent::where('title', 'Bad zone')->firstOrFail()->start_at->format('Y-m-d H:i:s'))->toBe('2026-11-10 14:30:00');
});

test('the all day option ignores the time and uses nine in the morning', function () {
    signInAs($this->admin)->post(route('calendar.events.store'), payload(['all_day' => '1', 'time' => '23:59', 'remind_minutes' => 0]));

    $e = CalendarEvent::firstOrFail();
    expect($e->all_day)->toBeTrue();
    expect($e->start_at->format('Y-m-d H:i:s'))->toBe('2026-11-10 03:30:00', '09:00 in Kolkata');
});

test('the browsers zone can come from the cookie and a bad zone falls back to utc', function () {
    $request = fn (array $input = [], array $cookies = []) => Request::create('/', 'GET', $input, $cookies);

    expect(UserTime::zone($request([], ['crc_tz' => 'Asia/Kolkata'])))->toBe('Asia/Kolkata');
    expect(UserTime::zone($request(['tz' => 'America/New_York'], ['crc_tz' => 'Asia/Kolkata'])))->toBe('America/New_York', 'the form field wins');
    expect(UserTime::zone($request([], ['crc_tz' => 'Asia/Calcutta'])))->toBe('Asia/Calcutta', 'Chrome reports the old alias for Kolkata');
    expect(UserTime::zone($request(['tz' => 'Mars/Olympus'], ['crc_tz' => 'also-bad'])))->toBe('UTC');
    expect(UserTime::zone($request()))->toBe('UTC');
});

test('the plan form is validated and a failed submit reopens the popup with the errors', function () {
    signInAs($this->alice)->from(route('calendar.index'))->post(route('calendar.events.store'), payload(['title' => '']))->assertSessionHasErrors('title');
    $this->post(route('calendar.events.store'), payload(['date' => 'tomorrow']))->assertSessionHasErrors('date');
    $this->post(route('calendar.events.store'), payload(['time' => '25:99']))->assertSessionHasErrors('time');
    $this->post(route('calendar.events.store'), payload(['remind_minutes' => 7]))->assertSessionHasErrors('remind_minutes');
    $this->post(route('calendar.events.store'), payload(['title' => str_repeat('x', 151)]))->assertSessionHasErrors('title');
    expect(CalendarEvent::count())->toBe(0);

    $html = $this->from(route('calendar.index'))->followingRedirects()->post(route('calendar.events.store'), payload(['title' => '', 'notes' => 'Keep this text']))->getContent();
    $this->assertStringContainsString('The title field is required.', $html);
    expect($html)->toMatch('/<dialog id="event-modal"[^>]*data-open/');
    $this->assertStringContainsString('Keep this text', $html, 'what was typed is kept');
});

test('a plan can be edited ticked off reopened and deleted', function () {
    $e = plan($this->alice, 'Old title', '2026-11-10 09:00:00', ['remind_minutes' => 15]);

    signInAs($this->alice)->put(route('calendar.events.update', $e), payload(['title' => 'New title', 'date' => '2026-11-11', 'time' => '10:00', 'remind_minutes' => '', '_modal' => 'event-edit-'.$e->event_id]))
        ->assertRedirect(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-11']));
    $e->refresh();
    expect($e->title)->toBe('New title');
    expect($e->start_at->format('Y-m-d H:i:s'))->toBe('2026-11-11 04:30:00');
    expect($e->remind_minutes)->toBeNull('an empty reminder means none');

    $this->patch(route('calendar.events.done', $e))->assertRedirect();
    expect($e->fresh()->status)->toBe('done');
    $this->patch(route('calendar.events.done', $e))->assertRedirect();
    expect($e->fresh()->status)->toBe('planned');

    $this->withUnencryptedCookie('crc_tz', 'Asia/Kolkata')->delete(route('calendar.events.destroy', $e))
        ->assertRedirect(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-11']));
    expect(CalendarEvent::count())->toBe(0);
});

test('editing the title does not re send a reminder but moving the plan does', function () {
    $e = plan($this->alice, 'Standup', now()->addMinutes(10)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    expect(app(EventReminders::class)->sendDue($this->alice))->toBe(1);
    $local = UserTime::local($e->fresh()->start_at, 'UTC');

    // Same time, same reminder, new title: still marked as sent.
    signInAs($this->alice)->put(route('calendar.events.update', $e), payload([
        'title' => 'Standup (renamed)', 'date' => $local->format('Y-m-d'), 'time' => $local->format('H:i'), 'remind_minutes' => 15, 'tz' => 'UTC',
    ]))->assertSessionHasNoErrors();
    expect($e->fresh()->reminded_at)->not->toBeNull();
    expect(app(EventReminders::class)->sendDue($this->alice))->toBe(0);

    // Moved to a later time (still ahead): the reminder is armed again.
    $later = $local->addHours(2);
    $this->put(route('calendar.events.update', $e), payload([
        'date' => $later->format('Y-m-d'), 'time' => $later->format('H:i'), 'remind_minutes' => 15, 'tz' => 'UTC',
    ]))->assertSessionHasNoErrors();
    expect($e->fresh()->reminded_at)->toBeNull();
});

test('plans are private nobody can see or change someone elses', function () {
    $mine = plan($this->alice, 'Alices private plan', '2026-11-10 09:00:00');

    // Not on anyone else's calendar, not even an admin's.
    signInAs($this->bob)->get(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-10']))->assertOk()->assertDontSee('Alices private plan');
    signInAs($this->admin)->get(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-10']))->assertOk()->assertDontSee('Alices private plan');

    // And not reachable: it looks like it does not exist.
    foreach ([$this->bob, $this->admin] as $intruder) {
        signInAs($intruder)->put(route('calendar.events.update', $mine), payload(['title' => 'Hacked']))->assertNotFound();
        $this->patch(route('calendar.events.done', $mine))->assertNotFound();
        $this->delete(route('calendar.events.destroy', $mine))->assertNotFound();
    }
    $mine->refresh();
    expect($mine->title)->toBe('Alices private plan');
    expect($mine->status)->toBe('planned');
});

test('a reminder is sent once when its time comes and only to the owner', function () {
    $soon = plan($this->alice, 'Stand-up with the team', now()->addMinutes(10)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    $later = plan($this->alice, 'Next week', now()->addDays(7)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    $bobs = plan($this->bob, 'Bobs plan', now()->addMinutes(5)->format('Y-m-d H:i:s'), ['remind_minutes' => 0]);

    $sent = app(EventReminders::class)->sendDue($this->alice);

    expect($sent)->toBe(1);
    $n = $this->alice->notifications()->first();
    expect($n->type)->toBe(EventReminder::class);
    expect($n->data['event_id'])->toBe($soon->event_id);
    expect($soon->fresh()->reminded_at)->not->toBeNull();
    expect($later->fresh()->reminded_at)->toBeNull('not due yet');
    expect($bobs->fresh()->reminded_at)->toBeNull('only this user was checked');
    expect($this->bob->notifications)->toHaveCount(0);

    expect(app(EventReminders::class)->sendDue($this->alice))->toBe(0, 'never twice');
    expect($this->alice->fresh()->notifications)->toHaveCount(1);

    // The reminder time itself arrives: Next week's plan fires 15 minutes before it starts.
    $this->travelTo(now()->addDays(7)->subMinutes(10));
    expect(app(EventReminders::class)->sendDue())->toBe(1, 'Alices next-week plan fires; Bobs old one is a week stale, so it stays quiet');
    expect($this->bob->fresh()->notifications)->toHaveCount(0);
});

test('done plans and plans without a reminder never send one and stale ones stay quiet', function () {
    plan($this->alice, 'Done already', now()->addMinutes(5)->format('Y-m-d H:i:s'), ['remind_minutes' => 15, 'status' => 'done']);
    plan($this->alice, 'No reminder set', now()->addMinutes(5)->format('Y-m-d H:i:s'), ['remind_minutes' => null]);
    $stale = plan($this->alice, 'Long gone', now()->subHours(8)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);

    expect(app(EventReminders::class)->sendDue())->toBe(0);
    expect($this->alice->notifications)->toHaveCount(0);
    expect($stale->fresh()->reminded_at)->not->toBeNull('a stale one is marked, so it is not looked at again');
});

test('planning something already in the past does not fire a reminder straight away', function () {
    signInAs($this->alice)->post(route('calendar.events.store'), payload(['date' => '2026-11-03', 'time' => '09:00', 'tz' => 'UTC']));

    $e = CalendarEvent::firstOrFail();
    expect($e->reminded_at)->not->toBeNull();
    expect(app(EventReminders::class)->sendDue())->toBe(0);
});

test('the bell poll sends due reminders and returns the popup details', function () {
    plan($this->alice, 'Review the report', now()->addMinutes(12)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    plan($this->bob, 'Bobs reminder', now()->addMinutes(2)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);

    $feed = signInAs($this->alice)->getJson(route('notifications.feed'))->assertOk()
        ->assertJsonPath('unread', 1)
        ->assertJsonPath('newest_unread_kind', 'reminder')
        ->assertJsonPath('newest_unread_text', 'Reminder: Review the report');

    $n = $this->alice->notifications()->first();
    $feed->assertJsonPath('newest_unread_url', route('notifications.open', $n->id));
    expect($feed->json('newest_unread_age'))->toBeLessThanOrEqual(5, 'it just came due, so the first poll can pop it up');
    $this->assertStringContainsString('Review the report', VueRenderer::partial('NotificationItems', $feed->json('items')));
    expect($this->bob->notifications)->toHaveCount(0, 'polling only sends the caller their own');

    // Polling again does not repeat it.
    $this->getJson(route('notifications.feed'))->assertJsonPath('unread', 1);
    expect($this->alice->fresh()->notifications)->toHaveCount(1);

    // The full list page also looks for due reminders.
    signInAs($this->bob)->get(route('notifications.index'))->assertOk()->assertSee('Reminder: Bobs reminder');
});

test('the scheduled command sends reminders for everyone', function () {
    plan($this->alice, 'Alice thing', now()->addMinutes(5)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    plan($this->admin, 'Admin thing', now()->addMinutes(5)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);

    $this->artisan('crc:send-reminders')->expectsOutput('2 reminder(s) sent.')->assertSuccessful();

    expect($this->alice->notifications)->toHaveCount(1);
    expect($this->admin->notifications)->toHaveCount(1);
    $this->artisan('crc:send-reminders')->expectsOutput('0 reminder(s) sent.')->assertSuccessful();
});

test('opening a reminder goes to that day in the users own clock', function () {
    $e = plan($this->alice, 'Late night call', '2026-11-10 21:00:00', ['remind_minutes' => 0]);
    // 02:30 on the 11th in Kolkata
    $this->travelTo('2026-11-10 21:00:00');
    app(EventReminders::class)->sendDue($this->alice);
    $n = $this->alice->notifications()->first();

    signInAs($this->alice)->withUnencryptedCookie('crc_tz', 'Asia/Kolkata')->get(route('notifications.open', $n->id))
        ->assertRedirect(route('calendar.index', ['month' => '2026-11', 'day' => '2026-11-11']));
    expect($n->fresh()->read_at)->not->toBeNull();

    // The plan was deleted meanwhile: land on the calendar with a note instead of an error.
    $e->delete();
    $n2 = $this->alice->notifications()->first();
    $this->get(route('notifications.open', $n2->id))->assertRedirect(route('calendar.index'))->assertSessionHas('status');
});

test('the presenter words reminders for timed and all day plans', function () {
    $timed = plan($this->alice, 'Quarterly review', now()->addMinutes(15)->format('Y-m-d H:i:s'), ['remind_minutes' => 15]);
    $allDay = plan($this->alice, 'Training day', now()->format('Y-m-d H:i:s'), ['all_day' => true, 'remind_minutes' => 0]);
    app(EventReminders::class)->sendDue($this->alice);

    $byEvent = $this->alice->notifications->keyBy(fn ($n) => $n->data['event_id']);

    $p = NotificationPresenter::present($byEvent[$timed->event_id]);
    expect($p['text'])->toBe('Reminder: Quarterly review');
    expect($p['detail'])->toBe('15 minutes from now');
    expect([$p['tag'], $p['kind']])->toBe(['Reminder', 'reminder']);

    expect(NotificationPresenter::present($byEvent[$allDay->event_id])['detail'])->toBe('All day today');
});
