<?php

namespace Tests\Unit\Repositories;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Repositories\EloquentInteractionRepository;
use App\Repositories\EloquentTicketRepository;
use App\Repositories\EloquentUserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Repository layer, phase 3: User, Interaction and Ticket. Includes the rule that agents only see what the scopes allow. */
class TicketUserInteractionRepositoriesTest extends TestCase
{
    use RefreshDatabase;

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user);
    }

    public function test_the_three_interfaces_are_bound_to_their_eloquent_classes(): void
    {
        $this->assertInstanceOf(EloquentUserRepository::class, app(UserRepository::class));
        $this->assertInstanceOf(EloquentInteractionRepository::class, app(InteractionRepository::class));
        $this->assertInstanceOf(EloquentTicketRepository::class, app(TicketRepository::class));
    }

    // ---- users

    public function test_user_lists_leave_deleted_agents_out_and_deleted_agents_lists_only_them(): void
    {
        $admin = User::factory()->admin()->create(['full_name' => 'Ada']);
        $on = User::factory()->agent()->create(['full_name' => 'Bea', 'is_active' => true]);
        $off = User::factory()->agent()->create(['full_name' => 'Cal', 'is_active' => false]);
        $gone = User::factory()->agent()->create(['full_name' => 'Dee']);
        $gone->delete();
        $repo = app(UserRepository::class);

        $this->assertSame(['Bea', 'Cal'], $repo->agents()->pluck('full_name')->all());
        $this->assertSame(['Bea'], $repo->activeAgents()->pluck('full_name')->all());
        $this->assertSame(['Ada', 'Bea'], $repo->activeUsers()->pluck('full_name')->all());
        $this->assertSame(['Dee'], $repo->deletedAgents()->pluck('full_name')->all());
        $this->assertSame([$admin->user_id, $on->user_id, $off->user_id], $repo->listing('', 20)->pluck('user_id')->all());
        $this->assertSame(['Bea'], $repo->listing('Bea', 20)->pluck('full_name')->all());
        $this->assertSame(1, $repo->pageOf($on->user_id, 2));
        $this->assertSame(2, $repo->pageOf($off->user_id, 2));
    }

    public function test_create_agent_forces_the_role_and_saves_companies_unless_all(): void
    {
        $a = Company::factory()->create();
        $repo = app(UserRepository::class);

        $some = $repo->createAgent(['full_name' => 'Some', 'email' => 'some@example.test', 'password_hash' => 'secret-pass-1',
            'all_companies' => false, 'role' => User::ROLE_ADMIN], [$a->company_id]);
        $all = $repo->createAgent(['full_name' => 'All', 'email' => 'all@example.test', 'password_hash' => 'secret-pass-1',
            'all_companies' => true], [$a->company_id]);

        $this->assertSame(User::ROLE_AGENT, $some->fresh()->role);   // a role passed in is ignored
        $this->assertTrue($some->isActive());
        $this->assertSame([$a->company_id], $some->companies()->pluck('companies.company_id')->all());
        $this->assertSame([], $all->companies()->pluck('companies.company_id')->all());
    }

    public function test_restore_brings_a_deleted_agent_back_active(): void
    {
        $agent = User::factory()->agent()->create(['is_active' => false]);
        $agent->delete();

        app(UserRepository::class)->restore($agent);

        $fresh = User::find($agent->user_id);
        $this->assertNotNull($fresh);
        $this->assertTrue($fresh->isActive());
    }

    // ---- tickets

    public function test_ticket_creation_numbers_and_assignment_history(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $contact = Contact::factory()->create();
        $repo = app(TicketRepository::class);

        $ticket = $repo->createWithNumber(['company_id' => $contact->company_id, 'contact_id' => $contact->contact_id,
            'topic' => 'query', 'priority' => 'medium', 'status' => 'open', 'title' => 'Printer', 'assigned_to' => null]);
        $this->assertSame(sprintf('TKT-%04d', $ticket->ticket_id), $ticket->fresh()->ticket_no);

        $repo->recordAssignment($ticket, null, $agent->user_id, $admin->user_id, 'first');
        $repo->recordAssignment($ticket, $agent->user_id, null, $admin->user_id, 'back');

        $this->as($admin);
        $history = $repo->history($ticket);
        $this->assertSame(['first', 'back'], $history->pluck('reason')->all());
        $this->assertSame($ticket->ticket_id, $repo->lockedForAssignment($ticket->ticket_id)->ticket_id);
    }

    public function test_ticket_listing_filters_and_orders_by_priority(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $low = Ticket::factory()->priority('low')->create(['title' => 'Low one']);
        $crit = Ticket::factory()->priority('critical')->assignedTo($agent)->create(['title' => 'Crit one']);
        Ticket::factory()->resolved()->create(['title' => 'Done one']);
        $this->as($admin);
        $repo = app(TicketRepository::class);
        $titles = fn ($p) => $p->pluck('title')->all();

        $this->assertSame(['Crit one', 'Low one'], $titles($repo->listing(['status' => 'open'], 20)));
        $this->assertSame(['Done one'], $titles($repo->listing(['status' => 'resolved'], 20)));
        $this->assertSame(['Crit one'], $titles($repo->listing(['status' => 'open', 'priority' => 'critical'], 20)));
        $this->assertSame(['Low one'], $titles($repo->listing(['status' => 'open', 'assigned' => 'unassigned'], 20)));
        $this->assertSame(['Crit one'], $titles($repo->listing(['status' => 'open', 'assigned' => $agent->user_id], 20)));
        $this->assertSame(['Low one'], $titles($repo->listing(['status' => 'open', 'company_id' => $low->company_id], 20)));
        $this->assertSame([], $titles($repo->listing(['status' => 'open', 'overdue' => true], 20)));
        $this->assertSame(1, $repo->pageOf($crit, 1));
        $this->assertSame(2, $repo->pageOf($low, 1));
    }

    public function test_an_agent_only_sees_their_own_tickets_through_the_repository(): void
    {
        $alice = User::factory()->agent()->create();
        $bob = User::factory()->agent()->create();
        $mine = Ticket::factory()->assignedTo($alice)->create(['title' => 'Alice ticket']);
        Ticket::factory()->assignedTo($bob)->create(['title' => 'Bob ticket']);
        Ticket::factory()->unassigned()->create(['title' => 'Nobody ticket']);
        $repo = app(TicketRepository::class);

        $this->as($alice);

        $this->assertSame(['Alice ticket'], $repo->listing(['status' => 'open'], 20)->pluck('title')->all());
        $this->assertSame(1, $repo->openCount());
        $this->assertSame(0, $repo->unassignedOpenCount());   // the unassigned one is not hers
        $this->assertSame([], $repo->unassignedQueue(10)->all());
        $this->assertNull($repo->find(Ticket::where('title', 'Nobody ticket')->withoutGlobalScopes()->first()->ticket_id));
        $this->assertNull($repo->findForCompany($mine->company_id + 999, $mine->ticket_id));
        $this->assertNotNull($repo->findForCompany($mine->company_id, $mine->ticket_id));
    }

    public function test_dashboard_counts_queue_and_workload(): void
    {
        $admin = User::factory()->admin()->create();
        $busy = User::factory()->agent()->create(['full_name' => 'Busy']);
        User::factory()->agent()->create(['full_name' => 'Idle']);
        User::factory()->agent()->inactive()->create(['full_name' => 'Off Empty']);
        $off = User::factory()->agent()->inactive()->create(['full_name' => 'Off Busy']);
        Ticket::factory()->priority('critical')->assignedTo($busy)->create(['due_at' => now()->subDay()]);
        Ticket::factory()->priority('low')->assignedTo($busy)->create();
        Ticket::factory()->priority('high')->unassigned()->create();
        Ticket::factory()->priority('critical')->unassigned()->create();
        Ticket::factory()->priority('low')->assignedTo($off)->create();
        Ticket::factory()->resolved()->assignedTo($busy)->create();
        $this->as($admin);
        $repo = app(TicketRepository::class);

        $this->assertSame(5, $repo->openCount());
        $this->assertSame(2, $repo->unassignedOpenCount());
        $this->assertSame(2, $repo->criticalOpenCount());
        $this->assertSame(1, $repo->overdueCount());
        $this->assertSame(['critical', 'high'], $repo->unassignedQueue(10)->pluck('priority')->all());   // priority first
        $this->assertSame(2, $repo->openByPriority()['critical']);
        $this->assertSame(5, $repo->openByStatus()['open']);
        $this->assertSame(1, (int) $repo->countByStatus()['resolved']);   // the status cards count resolved ones too
        $this->assertCount(2, $repo->topOpen(2));

        $workload = $repo->workloadPerAgent();
        $this->assertSame(['Busy', 'Off Busy', 'Idle'], $workload->pluck('full_name')->all());   // inactive-and-empty is left out
        $this->assertSame(2, (int) $workload->first()->open_total);
        $this->assertSame(1, (int) $workload->first()->overdue);
    }

    public function test_calendar_ticket_helpers(): void
    {
        $admin = User::factory()->admin()->create();
        $due = Ticket::factory()->create(['title' => 'Due soon', 'due_at' => now()->addHours(2)]);
        Ticket::factory()->create(['title' => 'Late', 'due_at' => now()->subDays(3)]);
        Ticket::factory()->resolved()->create(['title' => 'Closed late', 'due_at' => now()->subDays(3)]);
        $this->as($admin);
        $repo = app(TicketRepository::class);

        $this->assertSame(['Late', 'Due soon'], $repo->openDueBetween(now()->subDays(10)->format('Y-m-d H:i:s'), now()->addDays(10)->format('Y-m-d H:i:s'))->pluck('title')->all());
        $this->assertSame(['Late'], $repo->overdue(8)->pluck('title')->all());
        $this->assertSame(1, $repo->overdueCount());
        $this->assertSame((int) $due->due_at->isSameDay(now()), $repo->dueLaterTodayCount(now()->format('Y-m-d')));
        $this->assertSame([$due->ticket_id], $repo->openForCompany($due->company_id)->pluck('ticket_id')->all());
    }

    // ---- interactions

    public function test_interaction_listing_filters_and_helpers(): void
    {
        $admin = User::factory()->admin()->create();
        $alice = User::factory()->agent()->create();
        $contact = Contact::factory()->create();
        $ticket = Ticket::factory()->create(['contact_id' => $contact->contact_id]);
        $make = fn (User $u, string $summary, string $channel, ?Ticket $t = null, string $at = 'now') => Interaction::factory()->create([
            'contact_id' => $contact->contact_id, 'user_id' => $u->user_id, 'ticket_id' => $t?->ticket_id,
            'channel' => $channel, 'summary' => $summary, 'interaction_at' => $at === 'now' ? now()->subMinute() : $at,
        ]);
        $make($admin, 'first call', 'call', $ticket, now()->subDays(2)->toDateTimeString());
        $make($alice, 'second mail', 'email');
        $this->as($admin);
        $repo = app(InteractionRepository::class);
        $summaries = fn ($p) => $p->pluck('summary')->all();

        $this->assertSame(['second mail', 'first call'], $summaries($repo->listing([], 20)));   // newest first
        $this->assertSame(['first call'], $summaries($repo->listing(['channel' => 'call'], 20)));
        $this->assertSame(['second mail'], $summaries($repo->listing(['user_id' => $alice->user_id], 20)));
        $this->assertSame(['second mail'], $summaries($repo->listing(['mine_user_id' => $alice->user_id], 20)));
        $this->assertSame([], $summaries($repo->listing(['mine_user_id' => $alice->user_id, 'user_id' => $admin->user_id], 20)));   // both apply
        $this->assertSame(['second mail'], $summaries($repo->listing(['from' => now()->subDay()], 20)));
        $this->assertSame(['first call'], $summaries($repo->listing(['to' => now()->subDay()], 20)));
        $this->assertSame(2, $repo->countForContact($contact->contact_id));
        $this->assertSame(['second mail'], $repo->latestForContact($contact->contact_id, 1)->pluck('summary')->all());
        $this->assertSame(['first call'], $repo->forTicket($ticket->ticket_id)->pluck('summary')->all());
        $this->assertCount(2, $repo->latest(5));
        $this->assertSame(1, $repo->countSince(now()->subDay()));
    }

    public function test_an_agent_only_reads_conversations_the_scope_allows(): void
    {
        $alice = User::factory()->agent()->create();
        $seen = Contact::factory()->create();
        $hidden = Contact::factory()->create();
        $this->workAt($alice, $seen);
        Interaction::factory()->create(['contact_id' => $seen->contact_id, 'user_id' => $alice->user_id, 'summary' => 'visible']);
        Interaction::factory()->create(['contact_id' => $hidden->contact_id, 'user_id' => User::factory()->admin()->create()->user_id, 'summary' => 'hidden']);
        $repo = app(InteractionRepository::class);

        $this->as($alice);

        $this->assertSame(['visible'], $repo->listing([], 20)->pluck('summary')->all());
        $this->assertSame(0, $repo->countForContact($hidden->contact_id));
    }

    public function test_creating_a_conversation_appends_a_row(): void
    {
        $user = User::factory()->admin()->create();
        $contact = Contact::factory()->create();

        $row = app(InteractionRepository::class)->create([
            'contact_id' => $contact->contact_id, 'user_id' => $user->user_id, 'topic' => 'query', 'channel' => 'email',
            'direction' => 'outbound', 'summary' => 'Hello', 'interaction_at' => now(),
        ]);

        $this->assertDatabaseHas('interactions', ['interaction_id' => $row->interaction_id, 'summary' => 'Hello']);
    }
}
