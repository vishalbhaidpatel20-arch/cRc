<?php

namespace Tests\Feature\TeamProgressTest;

use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AgentProgress;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(now()->setTime(12, 0));

    // never near midnight, so "today" and "yesterday" are stable
    $this->admin = User::factory()->admin()->create();
    $this->anna = User::factory()->agent()->create(['full_name' => 'Anna Agent']);
    $this->ben = User::factory()->agent()->create(['full_name' => 'Ben Agent']);
});

function rows(?string $date = null)
{
    return test()->actingAs(test()->admin)->get(route('admin.progress', $date ? ['date' => $date] : []))->assertOk()->viewData('context')['rows'];
}

function row($rows, User $agent): object
{
    return $rows->firstWhere('agent.user_id', $agent->user_id);
}

function logConversation(User $agent, $at = null): void
{
    Interaction::factory()->create(['user_id' => $agent->user_id, 'interaction_at' => $at ?? now()->subHour()]);
}

test('only admins can open the page', function () {
    $this->get(route('admin.progress'))->assertRedirect(route('login'));
    $this->actingAs($this->anna)->get(route('admin.progress'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.progress'))->assertOk()->assertSee('Team progress');

    // the link lives in the sidebar (not the header), for admins only
    $html = $this->actingAs($this->admin)->get('/admin')->getContent();
    $side = substr($html, strpos($html, '<aside id="side-menu"'));
    $this->assertStringContainsString('href="'.route('admin.progress').'"', substr($side, 0, strpos($side, '</aside>')));
    $this->assertStringNotContainsString('title="Team progress" aria-label="Team progress"', $html);
    // the old header icon
    $this->app['auth']->forgetGuards();
    $agentHtml = $this->actingAs($this->anna)->get(route('agent.dashboard'))->getContent();
    $this->assertStringNotContainsString('href="'.route('admin.progress').'"', $agentHtml);
    $this->actingAs($this->anna)->get(route('agent.dashboard'))->assertDontSee('Team progress');
});

test('it counts what each agent finished and logged on the day', function () {
    Ticket::factory()->assignedTo($this->anna)->resolved()->count(2)->create();
    // resolved today (resolved_at is set by the model)
    $old = Ticket::factory()->assignedTo($this->anna)->resolved()->create();
    DB::table('tickets')->where('ticket_id', $old->ticket_id)->update(['resolved_at' => now()->subDay()]);
    // yesterday
    logConversation($this->anna);
    logConversation($this->anna);
    logConversation($this->anna, now()->subDay());
    // yesterday
    logConversation($this->ben);

    $rows = rows();

    $anna = row($rows, $this->anna);
    expect([$anna->resolved, $anna->conversations])->toBe([2, 2]);
    $ben = row($rows, $this->ben);
    expect([$ben->resolved, $ben->conversations])->toBe([0, 1]);

    // The day before shows the other numbers.
    $yesterday = rows(now()->subDay()->toDateString());
    expect([row($yesterday, $this->anna)->resolved, row($yesterday, $this->anna)->conversations])->toBe([1, 1]);
});

test('planned work is what is due that day and whether it is completed', function () {
    Ticket::factory()->assignedTo($this->anna)->resolved()->create(['due_at' => now()->addHour()]);
    // due today, done
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->addHours(3)]);
    // due today, not done
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->addDays(3)]);

    // another day
    $anna = row(rows(), $this->anna);

    expect([$anna->planned, $anna->plan_done, $anna->plan_percent])->toBe([2, 1, 50]);
    $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('1 of 2 done (50%)');
});

test('the verdict tells who needs attention who is idle and who is on track', function () {
    $cara = User::factory()->agent()->create(['full_name' => 'Cara Agent']);
    $dan = User::factory()->agent()->create(['full_name' => 'Dan Agent']);
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->subDays(2)]);
    // overdue
    Ticket::factory()->assignedTo($this->ben)->create(['due_at' => now()->addDays(5)]);
    // open, not late, but nothing logged
    Ticket::factory()->assignedTo($cara)->create(['due_at' => now()->addDays(5)]);
    logConversation($cara);

    // open work and active
    // Dan has nothing at all.
    $rows = rows();

    expect([row($rows, $this->anna)->verdict, row($rows, $this->anna)->reason])->toBe([AgentProgress::ATTENTION, '1 overdue ticket']);
    expect(row($rows, $this->ben)->verdict)->toBe(AgentProgress::IDLE);
    expect(row($rows, $cara)->verdict)->toBe(AgentProgress::GOOD);
    expect(row($rows, $dan)->verdict)->toBe(AgentProgress::FREE);
    expect($rows->pluck('agent.full_name')->all())->toBe(['Anna Agent', 'Ben Agent', 'Cara Agent', 'Dan Agent']);

    // attention, idle, good, free
    $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('Needs attention')->assertSee('No activity logged, 1 open ticket');
});

test('a past day is judged on what was planned and not completed', function () {
    $yesterday = now()->subDay();
    Ticket::factory()->assignedTo($this->anna)->create(['due_at' => $yesterday]);
    // was due, still not resolved
    Ticket::factory()->assignedTo($this->ben)->resolved()->create(['due_at' => $yesterday]);
    // was due, done
    DB::table('tickets')->where('assigned_to', $this->ben->user_id)->update(['resolved_at' => $yesterday]);

    $rows = rows($yesterday->toDateString());

    expect([row($rows, $this->anna)->verdict, row($rows, $this->anna)->reason])->toBe([AgentProgress::ATTENTION, '1 of 1 planned item was not completed']);
    expect([row($rows, $this->ben)->verdict, row($rows, $this->ben)->reason])->toBe([AgentProgress::GOOD, 'All planned work completed']);
});

test('the date falls back to today when it is invalid or in the future', function () {
    foreach (['2999-01-01', 'not-a-date', '2026-13-45'] as $bad) {
        $page = $this->actingAs($this->admin)->get(route('admin.progress', ['date' => $bad]))->assertOk();
        expect($page->viewData('context')['isToday'])->toBeTrue($bad);
    }
    $this->actingAs($this->admin)->get(route('admin.progress', ['date' => now()->subDays(2)->toDateString()]))->assertOk()->assertViewHas('isToday', false);
});

test('deactivated agents are not listed', function () {
    User::factory()->agent()->inactive()->create(['full_name' => 'Gone Agent']);

    $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('Anna Agent')->assertDontSee('Gone Agent');
});

test('a ticket remembers when it was resolved and forgets when reopened', function () {
    $ticket = Ticket::factory()->assignedTo($this->anna)->create();
    expect($ticket->resolved_at)->toBeNull();

    $ticket->update(['status' => 'resolved']);
    expect($ticket->fresh()->resolved_at)->not->toBeNull();

    $ticket->update(['status' => 'in_progress']);
    expect($ticket->fresh()->resolved_at)->toBeNull();
});

test('the last 7 days view counts the whole week and groups agents', function () {
    $ticket = Ticket::factory()->assignedTo($this->anna)->resolved()->create();
    DB::table('tickets')->where('ticket_id', $ticket->ticket_id)->update(['resolved_at' => now()->subDays(3)]);
    logConversation($this->anna, now()->subDays(5));
    logConversation($this->anna, now()->subDays(9));

    // older than the week
    $day = row(rows(), $this->anna);
    expect([$day->resolved, $day->conversations])->toBe([0, 0]);

    $week = $this->actingAs($this->admin)->get(route('admin.progress', ['days' => 7]))->assertOk()
        ->assertSee('Doing well')->assertSee('Last 7 days');
    $anna = row($week->viewData('context')['rows'], $this->anna);
    expect([$anna->resolved, $anna->conversations])->toBe([1, 1]);
    expect($week->viewData('context')['days'])->toBe(7);
});

test('the summary cards filter the groups and doing well comes first', function () {
    $this->actingAs($this->admin)->get(route('admin.progress'))->assertOk()
        ->assertSee('class="dash-hero" data-banner', false)
        ->assertSeeInOrder(['data-pg-filter="good"', 'data-pg-filter="attention"', 'data-pg-filter="idle"', 'data-pg-filter="free"'], false)
        ->assertSee('aria-pressed="false"', false);
});
