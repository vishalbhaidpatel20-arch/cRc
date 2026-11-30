<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The admin's profile page of one agent (click a name on Users or Team progress). */
class AgentProfileTest extends TestCase
{
    use RefreshDatabase;

    private function agent(array $state = []): User
    {
        return User::factory()->agent()->create($state + [
            'full_name' => 'Priya Nair', 'designation' => 'Support Team Lead', 'department' => 'Customer Support',
            'phone' => '9811111111', 'whatsapp_no' => '9811111111',
        ]);
    }

    public function test_only_admins_can_open_an_agent_profile(): void
    {
        $agent = $this->agent();
        $other = User::factory()->agent()->create();

        $this->get(route('admin.users.show', $agent))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('admin.users.show', $agent))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $agent))->assertOk();
    }

    public function test_it_shows_the_details_workload_tickets_and_recent_conversations(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = $this->agent();
        $contact = Contact::factory()->for(Company::factory()->create(['name' => 'Acme Co']))->create(['full_name' => 'Neha Kapoor']);
        Ticket::factory()->assignedTo($agent)->create(['contact_id' => $contact->contact_id, 'title' => 'Open late one', 'due_at' => now()->subDay()]);
        Ticket::factory()->assignedTo($agent)->create(['contact_id' => $contact->contact_id, 'title' => 'Open fine one']);
        Ticket::factory()->assignedTo($agent)->resolved()->create(['contact_id' => $contact->contact_id, 'title' => 'Done one']);
        Ticket::factory()->create(['title' => 'Someone else ticket']);
        Interaction::factory()->create(['user_id' => $agent->user_id, 'contact_id' => $contact->contact_id, 'summary' => 'Spoke about the invoice']);

        $page = $this->actingAs($admin)->get(route('admin.users.show', $agent))->assertOk()
            ->assertSee('Priya Nair')->assertSee('Support Team Lead')->assertSee('Customer Support')->assertSee('9811111111')
            ->assertSee($agent->email)->assertSee('All companies')
            ->assertSee('Open late one')->assertSee('Done one')->assertDontSee('Someone else ticket')
            ->assertSee('Spoke about the invoice')->assertSee('Acme Co');

        $this->assertSame(['open' => 2, 'overdue' => 1, 'resolved_week' => 1, 'resolved_total' => 1], $page->viewData('stats'));
    }

    public function test_a_restricted_agent_lists_the_companies_they_work_with(): void
    {
        $agent = $this->agent(['all_companies' => false]);
        $agent->companies()->sync([Company::factory()->create(['name' => 'Allowed Co'])->company_id]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $agent))
            ->assertSee('1 selected')->assertSee('Works with')->assertSee('Allowed Co');
    }

    public function test_admins_and_deleted_agents_have_no_profile_page(): void
    {
        $admin = User::factory()->admin()->create();
        $gone = $this->agent();
        $gone->delete();

        $this->actingAs($admin)->get(route('admin.users.show', $admin))->assertNotFound();
        $this->get(route('admin.users.show', $gone->user_id))->assertNotFound();
    }

    public function test_names_on_the_users_and_progress_pages_link_to_the_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = $this->agent();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee(route('admin.users.show', $agent), false);
        $this->get(route('admin.progress'))->assertSee(route('admin.users.show', $agent), false);
    }

    public function test_the_new_agent_form_saves_designation_department_and_whatsapp(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'full_name' => 'New Agent', 'email' => 'new.agent@example.com', 'phone' => '9800000000', 'whatsapp_no' => '9800000001',
            'designation' => 'Support Executive', 'department' => 'Customer Support',
            'password' => 'password123', 'password_confirmation' => 'password123', 'all_companies' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'new.agent@example.com', 'designation' => 'Support Executive', 'department' => 'Customer Support', 'whatsapp_no' => '9800000001']);
    }
}
