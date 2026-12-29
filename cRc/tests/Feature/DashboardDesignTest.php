<?php

namespace Tests\Feature\DashboardDesignTest;

use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Anita Shah']);
    $this->divya = User::factory()->agent()->create(['full_name' => 'Divya Menon']);
});

function signInAs(User $user)
{
    app()['auth']->forgetGuards();

    return test()->actingAs($user);
}

test('the admin dashboard is titled with the admins first name', function () {
    signInAs(User::factory()->admin()->create(['full_name' => 'Vishal Patel']))->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Vishal&#39;s dashboard', false)
        ->assertSee('Welcome, Vishal Patel.')
        ->assertSee('<title>Admin dashboard - cRc</title>', false);
    // the browser tab keeps the generic title
});

test('the agent dashboard is titled with the agents first name', function () {
    signInAs($this->divya)->get(route('agent.dashboard'))->assertOk()
        ->assertSee('Divya&#39;s dashboard', false)
        ->assertSee('Welcome, Divya Menon.')
        ->assertSee('<title>Agent dashboard - cRc</title>', false);

    // the browser tab keeps the generic title
    signInAs(User::factory()->agent()->create(['full_name' => 'Zoe']))->get(route('agent.dashboard'))
        ->assertSee('Zoe&#39;s dashboard', false);
});

test('both dashboards use the full page width', function () {
    $rule = 'main:has(.dash-hero),main:has(.contact-grid){max-width:none;padding:0 1.5rem}';

    expect(file_get_contents(resource_path('css/desk.css')))->toContain($rule);
    signInAs($this->admin)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('class="dash-hero"', false);
    signInAs($this->divya)->get(route('agent.dashboard'))->assertOk()
        ->assertSee('class="dash-hero"', false);
});

test('the admin dashboard has icon stat cards and breakdown panels', function () {
    Ticket::factory()->unassigned()->priority('critical')->create(['status' => 'open']);
    Ticket::factory()->assignedTo($this->divya)->priority('critical')->create(['status' => 'in_progress']);
    Ticket::factory()->assignedTo($this->divya)->priority('low')->create(['status' => 'waiting']);
    Ticket::factory()->assignedTo($this->divya)->priority('low')->resolved()->create();

    // resolved: not counted
    $r = signInAs($this->admin)->get(route('admin.dashboard'))->assertOk();
    $r->assertSee('class="dstat tone-', false)->assertSee('dstat-ico', false)
        ->assertSee('Open tickets by priority')->assertSee('Open tickets by status')
        ->assertSee('Recent conversations');

    expect((int) $r->viewData('context')['byPriority']['critical'])->toBe(2);
    expect((int) $r->viewData('context')['byPriority']['low'])->toBe(1);
    expect($r->viewData('context')['byStatus']->map(fn ($n) => (int) $n)->sortKeys()->all())->toEqual(['in_progress' => 1, 'open' => 1, 'waiting' => 1]);

    // The bars are scaled to the biggest value (critical = 2 -> 100%, low = 1 -> 50%).
    $r->assertSee('width:100%;background:#d94b4b', false)->assertSee('width:50%;background:#b5bcc6', false);

    // The breakdown rows link to the filtered ticket list.
    $r->assertSee(route('tickets.index', ['priority' => 'critical']), false)
        ->assertSee(route('tickets.index', ['status' => 'in_progress']), false);
});

test('the admin dashboard lists the latest five conversations', function () {
    foreach (range(1, 7) as $i) {
        Interaction::factory()->create(['summary' => "Conversation number {$i}", 'interaction_at' => now()->subHours(10 - $i)]);
    }

    $r = signInAs($this->admin)->get(route('admin.dashboard'))->assertOk();

    expect($r->viewData('context')['recent'])->toHaveCount(5);
    $r->assertSee('Conversation number 7')->assertSee('Conversation number 3')
        ->assertDontSee('Conversation number 2')->assertDontSee('Conversation number 1');
});

test('empty dashboards show friendly empty states', function () {
    signInAs($this->admin)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('No open tickets right now.')->assertSee('No conversations logged yet.');

    signInAs($this->divya)->get(route('agent.dashboard'))->assertOk()
        ->assertSee('No open tickets. Nice work.')->assertSee('No new assignments.');
});

test('the agent dashboard counts overdue and links cards', function () {
    Ticket::factory()->assignedTo($this->divya)->create(['due_at' => now()->subDay()]);
    Ticket::factory()->assignedTo($this->divya)->create(['due_at' => now()->addDays(3)]);
    Ticket::factory()->assignedTo($this->divya)->resolved()->create(['due_at' => now()->subDays(5)]);

    // resolved: not overdue
    $r = signInAs($this->divya)->get(route('agent.dashboard'))->assertOk();

    expect($r->viewData('context')['openCount'])->toBe(2);
    expect($r->viewData('context')['overdueCount'])->toBe(1);
    $r->assertSee(route('tickets.index', ['overdue' => 1]), false)->assertSee(route('notifications.index'), false)
        ->assertSee('My tickets by priority');
});

test('the contact page uses the full page width', function () {
    $contact = Contact::factory()->create();

    signInAs($this->admin)->get(route('contacts.show', $contact))->assertOk()
        ->assertSee('class="contact-grid"', false);
    expect(file_get_contents(resource_path('css/desk.css')))->toContain('main:has(.contact-grid){max-width:none;padding:0 1.5rem}');
});
