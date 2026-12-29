<?php

namespace Tests\Feature\AgentProfileTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;

function makeAgent(array $state = []): User
{
    return User::factory()->agent()->create($state + [
        'full_name' => 'Priya Nair', 'designation' => 'Support Team Lead', 'department' => 'Customer Support',
        'phone' => '9811111111', 'whatsapp_no' => '9811111111',
    ]);
}

test('only admins can open an agent profile', function () {
    $agent = makeAgent();
    $other = User::factory()->agent()->create();

    $this->get(route('admin.users.show', $agent))->assertRedirect(route('login'));
    $this->actingAs($other)->get(route('admin.users.show', $agent))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $agent))->assertOk();
});

test('it shows the details workload tickets and recent conversations', function () {
    $admin = User::factory()->admin()->create();
    $agent = makeAgent();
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

    expect($page->viewData('context')['stats'])->toBe(['open' => 2, 'overdue' => 1, 'resolved_week' => 1, 'resolved_total' => 1]);
});

test('a restricted agent lists the companies they work with', function () {
    $agent = makeAgent(['all_companies' => false]);
    $agent->companies()->sync([Company::factory()->create(['name' => 'Allowed Co'])->company_id]);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $agent))
        ->assertSee('1 selected')->assertSee('Works with')->assertSee('Allowed Co');
});

test('admins and deleted agents have no profile page', function () {
    $admin = User::factory()->admin()->create();
    $gone = makeAgent();
    $gone->delete();

    $this->actingAs($admin)->get(route('admin.users.show', $admin))->assertNotFound();
    $this->get(route('admin.users.show', $gone->user_id))->assertNotFound();
});

test('names on the users and progress pages link to the profile', function () {
    $admin = User::factory()->admin()->create();
    $agent = makeAgent();

    $this->actingAs($admin)->get(route('admin.users.index'))->assertSee(route('admin.users.show', $agent), false);
    $this->get(route('admin.progress'))->assertSee(route('admin.users.show', $agent), false);
});

test('the new agent form saves designation department and whatsapp', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'full_name' => 'New Agent', 'email' => 'new.agent@example.com', 'phone' => '9800000000', 'whatsapp_no' => '9800000001',
        'designation' => 'Support Executive', 'department' => 'Customer Support',
        'password' => 'password123', 'password_confirmation' => 'password123', 'all_companies' => '1',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['email' => 'new.agent@example.com', 'designation' => 'Support Executive', 'department' => 'Customer Support', 'whatsapp_no' => '9800000001']);
});
