<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AgentProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The admin's daily check of what each agent planned, finished and logged ("Team progress"). */
class TeamProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $anna;

    private User $ben;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));   // never near midnight, so "today" and "yesterday" are stable

        $this->admin = User::factory()->admin()->create();
        $this->anna = User::factory()->agent()->create(['full_name' => 'Anna Agent']);
        $this->ben = User::factory()->agent()->create(['full_name' => 'Ben Agent']);
    }

    private function rows(?string $date = null)
    {
        return $this->actingAs($this->admin)->get(route('admin.progress', $date ? ['date' => $date] : []))->assertOk()->viewData('rows');
    }

    private function row($rows, User $agent): object
    {
        return $rows->firstWhere('agent.user_id', $agent->user_id);
    }

    private function logConversation(User $agent, $at = null): void
    {
        Interaction::factory()->create(['user_id' => $agent->user_id, 'interaction_at' => $at ?? now()->subHour()]);
    }

    private function followUp(User $agent, string $status, string $due, $completedAt = null): void
    {
        FollowUp::create([
            'contact_id' => Contact::factory()->create()->contact_id, 'assigned_to' => $agent->user_id, 'due_date' => $due,
            'description' => 'Call back', 'status' => $status, 'completed_at' => $completedAt,
        ]);
    }

    public function test_only_admins_can_open_the_page(): void
    {
        $this->get(route('admin.progress'))->assertRedirect(route('login'));
        $this->actingAs($this->anna)->get(route('admin.progress'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.progress'))->assertOk()->assertSee('Team progress');
        $this->actingAs($this->anna)->get(route('agent.dashboard'))->assertDontSee('Team progress');
    }

    public function test_it_counts_what_each_agent_finished_and_logged_on_the_day(): void
    {
        Ticket::factory()->assignedTo($this->anna)->resolved()->count(2)->create();   // resolved today (resolved_at is set by the model)
        $old = Ticket::factory()->assignedTo($this->anna)->resolved()->create();
        DB::table('tickets')->where('ticket_id', $old->ticket_id)->update(['resolved_at' => now()->subDay()]);   // yesterday
        $this->logConversation($this->anna);
        $this->logConversation($this->anna);
        $this->logConversation($this->anna, now()->subDay());                                                   // yesterday
        $this->followUp($this->anna, 'done', now()->toDateString(), now()->subHour());
        $this->logConversation($this->ben);

        $rows = $this->rows();

        $anna = $this->row($rows, $this->anna);
        $this->assertSame([2, 2, 1], [$anna->resolved, $anna->conversations, $anna->followups_done]);
        $ben = $this->row($rows, $this->ben);
        $this->assertSame([0, 1, 0], [$ben->resolved, $ben->conversations, $ben->followups_done]);

        // The day before shows the other numbers.
        $yesterday = $this->rows(now()->subDay()->toDateString());
        $this->assertSame([1, 1], [$this->row($yesterday, $this->anna)->resolved, $this->row($yesterday, $this->anna)->conversations]);
    }

    public function test_planned_work_is_what_is_due_that_day_and_whether_it_is_completed(): void
    {
        Ticket::factory()->assignedTo($this->anna)->resolved()->create(['due_at' => now()->addHour()]);   // due today, done
        Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->addHours(3)]);              // due today, not done
        $this->followUp($this->anna, 'pending', now()->toDateString());                                     // due today, not done
        $this->followUp($this->anna, 'cancelled', now()->toDateString());                                   // cancelled: not planned work
        Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->addDays(3)]);                // another day

        $anna = $this->row($this->rows(), $this->anna);

        $this->assertSame([3, 1, 33], [$anna->planned, $anna->plan_done, $anna->plan_percent]);
        $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('1 of 3 done (33%)');
    }

    public function test_the_verdict_tells_who_needs_attention_who_is_idle_and_who_is_on_track(): void
    {
        $cara = User::factory()->agent()->create(['full_name' => 'Cara Agent']);
        $dan = User::factory()->agent()->create(['full_name' => 'Dan Agent']);
        Ticket::factory()->assignedTo($this->anna)->create(['due_at' => now()->subDays(2)]);   // overdue
        $this->followUp($this->anna, 'pending', now()->subDays(3)->toDateString());              // overdue follow-up
        Ticket::factory()->assignedTo($this->ben)->create(['due_at' => now()->addDays(5)]);    // open, not late, but nothing logged
        Ticket::factory()->assignedTo($cara)->create(['due_at' => now()->addDays(5)]);
        $this->logConversation($cara);                                                           // open work and active
        // Dan has nothing at all.

        $rows = $this->rows();

        $this->assertSame([AgentProgress::ATTENTION, '1 overdue ticket and 1 overdue follow-up'], [$this->row($rows, $this->anna)->verdict, $this->row($rows, $this->anna)->reason]);
        $this->assertSame(AgentProgress::IDLE, $this->row($rows, $this->ben)->verdict);
        $this->assertSame(AgentProgress::GOOD, $this->row($rows, $cara)->verdict);
        $this->assertSame(AgentProgress::FREE, $this->row($rows, $dan)->verdict);
        $this->assertSame(['Anna Agent', 'Ben Agent', 'Cara Agent', 'Dan Agent'], $rows->pluck('agent.full_name')->all());   // attention, idle, good, free

        $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('Needs attention')->assertSee('No activity logged, 1 open ticket');
    }

    public function test_a_past_day_is_judged_on_what_was_planned_and_not_completed(): void
    {
        $yesterday = now()->subDay();
        Ticket::factory()->assignedTo($this->anna)->create(['due_at' => $yesterday]);                 // was due, still not resolved
        Ticket::factory()->assignedTo($this->ben)->resolved()->create(['due_at' => $yesterday]);      // was due, done
        DB::table('tickets')->where('assigned_to', $this->ben->user_id)->update(['resolved_at' => $yesterday]);

        $rows = $this->rows($yesterday->toDateString());

        $this->assertSame([AgentProgress::ATTENTION, '1 of 1 planned item was not completed'], [$this->row($rows, $this->anna)->verdict, $this->row($rows, $this->anna)->reason]);
        $this->assertSame([AgentProgress::GOOD, 'All planned work completed'], [$this->row($rows, $this->ben)->verdict, $this->row($rows, $this->ben)->reason]);
    }

    public function test_the_date_falls_back_to_today_when_it_is_invalid_or_in_the_future(): void
    {
        foreach (['2999-01-01', 'not-a-date', '2026-13-45'] as $bad) {
            $page = $this->actingAs($this->admin)->get(route('admin.progress', ['date' => $bad]))->assertOk();
            $this->assertTrue($page->viewData('isToday'), $bad);
        }
        $this->actingAs($this->admin)->get(route('admin.progress', ['date' => now()->subDays(2)->toDateString()]))->assertOk()->assertViewHas('isToday', false);
    }

    public function test_deactivated_agents_are_not_listed(): void
    {
        User::factory()->agent()->inactive()->create(['full_name' => 'Gone Agent']);

        $this->actingAs($this->admin)->get(route('admin.progress'))->assertSee('Anna Agent')->assertDontSee('Gone Agent');
    }

    public function test_a_ticket_remembers_when_it_was_resolved_and_forgets_when_reopened(): void
    {
        $ticket = Ticket::factory()->assignedTo($this->anna)->create();
        $this->assertNull($ticket->resolved_at);

        $ticket->update(['status' => 'resolved']);
        $this->assertNotNull($ticket->fresh()->resolved_at);

        $ticket->update(['status' => 'in_progress']);
        $this->assertNull($ticket->fresh()->resolved_at);
    }
}
