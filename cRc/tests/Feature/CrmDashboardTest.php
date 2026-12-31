<?php

use App\Models\CrmActivity;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\Ticket;
use App\Models\User;

test('the sidebar module logos open their dashboards and the navbar has no page links', function () {
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->app['auth']->forgetGuards();
        $html = $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()->getContent();
        $side = substr($html, strpos($html, '<aside id="side-menu"'));

        $this->assertStringContainsString('<a href="'.route($user->homeRoute()).'" class="side-entry on" data-fly="support"', $side);
        $this->assertStringContainsString('<a href="'.route('crm.dashboard').'" class="side-entry" data-fly="crm"', $side);

        $nav = substr($html, strpos($html, 'id="nav-links"'));
        $nav = substr($nav, 0, strpos($nav, 'class="nav-account"'));
        $this->assertStringNotContainsString('<a ', $nav);   // no Dashboard / Support / CRM links in the navbar
    }
});

test('the crm dashboard shows current records with owner visibility', function () {
    $agent = User::factory()->agent()->create();
    CrmLead::factory()->ownedBy($agent)->create(['name' => 'My live enquiry']);
    CrmLead::factory()->create(['name' => 'Separate enquiry']);
    foreach ([User::factory()->admin()->create(), $agent] as $user) {
        $this->app['auth']->forgetGuards();
        $response = $this->actingAs($user)->get(route('crm.dashboard'))->assertOk()
            ->assertSee('CRM dashboard')->assertSee('My live enquiry')->assertDontSee('Sample data')
            ->assertSeeInOrder(['Leads', 'Open deals', 'Pipeline value', 'Win rate', 'Sales pipeline', 'Leads by source', 'Most recently added', 'Highest-value open deals', "Today's agenda", 'Meetings', 'Calls', 'Tasks', 'Campaigns'], false)
            ->assertSee('class="side-entry on" data-fly="crm"', false)          // the CRM logo is marked
            ->assertSee('class="side-item open" data-item="crm"', false);       // and its components are shown
        $user->isAdmin() ? $response->assertSee('Separate enquiry') : $response->assertDontSee('Separate enquiry');
    }

    $this->app['auth']->forgetGuards();
    $this->get(route('crm.dashboard'))->assertRedirect(route('login'));
});

test('the crm dashboard never shows support desk records', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->get(route('crm.dashboard'))->assertOk()
        ->assertDontSee($ticket->company->name)->assertDontSee($ticket->contact->full_name);
});

test('the support dashboard shows every status and the team today', function () {
    $agent = User::factory()->agent()->create(['full_name' => 'Late Agent']);
    Ticket::factory()->assignedTo($agent)->create(['status' => 'open', 'due_at' => now()->subDays(2)]);
    Ticket::factory()->assignedTo($agent)->resolved()->create();

    $page = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
        ->assertSeeInOrder(['Tickets by status', 'Open', 'In progress', 'Waiting', 'Resolved', 'Team today', 'Doing well', 'Need attention'])
        ->assertSee('Late Agent')->assertSee('1 overdue ticket')
        ->assertSee(route('tickets.index', ['status' => 'resolved']), false);

    expect((int) $page->viewData('context')['statusCounts']['resolved'])->toBe(1);
    expect($page->viewData('context')['team']['attention'])->toBe(1);
});

test('crm desk pages wear the crm colours and support pages the usual ones', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('crm.dashboard'))->assertOk()
        ->assertSee('<html lang="en" data-module="crm">', false)
        ->assertSee('<span id="module-theme" data-sync hidden>crm</span>', false)
        ->assertSee('<svg class="f-logo logo-dance"', false);

    expect(file_get_contents(resource_path('css/desk.css')))->toContain('html[data-module=crm] header,html[data-module=crm] footer.site{');
    // the footer logo can change colour too
    $this->get(route('search', ['module' => 'crm', 'q' => 'lead']))->assertSee('<html lang="en" data-module="crm">', false);
    $this->get(route('admin.dashboard'))->assertSee('<html lang="en" data-module="support">', false)
        ->assertSee('<span id="module-theme" data-sync hidden>support</span>', false);
});

test('sales figures and the personal agenda reflect the signed in agents records', function () {
    $agent = User::factory()->agent()->create();
    CrmDeal::factory()->ownedBy($agent)->stage('proposal')->create(['amount' => 12000]);
    CrmDeal::factory()->ownedBy($agent)->stage('won')->create();
    CrmDeal::factory()->ownedBy($agent)->stage('lost')->create();
    CrmDeal::factory()->stage('proposal')->create(['amount' => 8000]);
    CrmActivity::factory()->planned('call')->create(['user_id' => $agent->getKey(), 'due_at' => now(), 'title' => 'Confirm order details']);
    CrmActivity::factory()->planned()->create(['user_id' => $agent->getKey(), 'due_at' => now()->addDays(2), 'title' => 'Later follow-up']);

    $this->actingAs($agent)->get(route('crm.dashboard'))->assertOk()
        ->assertSee('₹12,000')->assertSee('₹6,000 weighted')->assertSee('50%')
        ->assertSee('Confirm order details')->assertDontSee('Later follow-up');
});
