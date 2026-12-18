<?php

namespace Tests\Feature\SideMenuTest;

use App\Models\ProductModule;
use App\Models\Ticket;
use App\Models\User;

test('every signed in page has the menu and one Tickets link, not the status links', function () {
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->app['auth']->forgetGuards();
        $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
            ->assertSee('<aside id="side-menu"', false)
            ->assertSee('js/sidebar.js" defer></script>', false)
            ->assertSee('<span class="side-label">Tickets</span>', false)
            ->assertDontSee('data-side-status', false)
            ->assertDontSee('<div class="side-fly-head" data-side-toggle="tickets">', false);
    }
});

test('the ticket list shows status cards with the callers own counts', function () {
    $alice = User::factory()->agent()->create();
    Ticket::factory()->count(2)->assignedTo($alice)->create(['status' => 'waiting']);
    Ticket::factory()->assignedTo($alice)->create(['status' => 'resolved']);
    Ticket::factory()->count(4)->create(['status' => 'waiting']);   // someone else's: not counted

    $this->actingAs($alice)->get(route('tickets.index', ['status' => 'waiting']))->assertOk()
        ->assertSeeInOrder(['All tickets', '03', 'Open', '02', 'In progress', '00', 'Waiting', '02', 'Resolved', '01'])
        ->assertSee('class="crm-card t-amber on"', false)
        ->assertSee('href="'.route('tickets.index', ['status' => 'resolved']).'"', false);
});

test('the sidebar has two main modules support and crm', function () {
    ProductModule::create(['name' => 'Payroll']);

    // product modules (tags on contacts) are not sidebar modules
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->app['auth']->forgetGuards();
        $html = $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
            ->assertSeeInOrder(['side-modules-sec', 'data-item="support"', '>Support Desk</span>', 'data-item="crm"', '>CRM Desk</span>'], false)
            ->getContent();
        $side = substr($html, strpos($html, '<aside id="side-menu"'), strpos($html, '</aside>') - strpos($html, '<aside id="side-menu"'));
        $support = substr($side, strpos($side, 'data-fly-for="support"'), strpos($side, 'data-item="crm"') - strpos($side, 'data-fly-for="support"'));

        expect(substr_count($side, 'class="side-item'))->toBe(2);   // exactly two main modules
        $this->assertStringNotContainsString('Payroll', $side);
        foreach (['Companies', 'Contacts'] as $page) {
            $this->assertStringContainsString('<span class="side-label">'.$page.'</span>', $support);
        }
        expect(str_contains($support, '<span class="side-label">Users</span>'))->toBe($user->isAdmin());
        expect(str_contains($support, '<span class="side-label">Team progress</span>'))->toBe($user->isAdmin());
        $header = substr($html, 0, strpos($html, '<aside id="side-menu"'));
        $this->assertStringNotContainsString('>Companies</a>', $header);   // moved out of the navbar
        $this->assertStringNotContainsString('>Users</a>', $header);
    }
});

test('every module starts open', function () {
    $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.index'))->assertOk()->getContent();
    $support = substr($html, strpos($html, 'data-fly-for="support"'));
    $support = substr($support, 0, strpos($support, 'data-item="crm"'));

    $this->assertStringContainsString('<span class="side-label">Tickets</span>', $support);
    $this->assertStringContainsString('class="side-item open" data-item="support"', $html);

    // open on Companies
    // User's request: every module's items start open on every page; a double click on the module closes them
    // (public/js/sidebar.js, remembered per tab in sessionStorage crc-fly-closed).
    $this->app['auth']->forgetGuards();
    $calendar = $this->actingAs(User::factory()->admin()->create())->get(route('calendar.index'))->getContent();
    $this->assertStringContainsString('class="side-item open" data-item="support"', $calendar);
    $this->assertStringContainsString('class="side-item open" data-item="crm"', $calendar);
    $js = file_get_contents(public_path('js/sidebar.js'));
    $this->assertStringContainsString("var FLY = 'crc-fly-closed';", $js);
    $this->assertStringContainsString('var DOUBLE = 280', $js);
});

test('a module search box sits above the modules', function () {
    // User's request: a module search in the space above "Support Desk", beside the fold button; filtered in the browser.
    $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.index'))->assertOk()->getContent();
    $menu = substr($html, strpos($html, '<aside id="side-menu"'));
    $menu = substr($menu, 0, strpos($menu, '</aside>'));

    $this->assertStringContainsString('data-side-find', $menu);
    expect(strpos($menu, 'data-side-find'))->toBeLessThan(strpos($menu, 'data-side-fold'), 'The search box comes before the fold button.');
    expect(strpos($menu, 'data-side-find'))->toBeLessThan(strpos($menu, 'data-item="support"'), 'The search box is above the modules.');
    $this->assertStringContainsString('<p class="side-none" data-side-none hidden>No modules found</p>', $menu);
    $this->assertStringContainsString('function sideFind(input)', file_get_contents(public_path('js/sidebar.js')));
});

test('hovering the corner fold button does not widen the folded rail', function () {
    // The user recorded a flicker: the corner button moves with the rail's edge, so widening the rail from the button
    // slid it away from the pointer and the rail folded back, over and over. Only the rail itself widens it now.
    $js = file_get_contents(public_path('js/sidebar.js'));

    $this->assertStringContainsString("menu.addEventListener('pointerover'", $js);
    $this->assertStringContainsString("e.target.closest('.side-fold') && !menu.classList.contains('side-hot')", $js);
    $this->assertStringNotContainsString("menu.addEventListener('pointerenter'", $js);
});

test('crm is one main module with its eight components, each linked to its own crm page', function () {
    $html = $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->getContent();
    $crm = substr($html, strpos($html, 'data-fly-for="crm"'));
    $crm = substr($crm, 0, strpos($crm, '</aside>'));

    foreach (['Leads', 'Contacts', 'Accounts', 'Deals', 'Tasks', 'Meetings', 'Calls', 'Campaigns'] as $part) {
        $this->assertStringContainsString('<span class="side-label">'.$part.'</span>', $crm);
    }

    // Every component has its own CRM page; none points at the support desk's companies or contacts.
    preg_match_all('/href="([^"]+)"/', $crm, $links);
    expect(array_values(array_unique($links[1])))->toBe([route('crm.dashboard'), route('crm.leads.index'),
        route('crm.contacts.index'), route('crm.accounts.index'), route('crm.deals.index'), route('crm.tasks.index'),
        route('crm.meetings.index'), route('crm.calls.index'), route('crm.campaigns.index')]);
});

test('the sidebar has a fold button and remembers it before the first paint', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('agent.dashboard'))->assertOk()
        ->assertSee('class="side-fold" data-side-fold', false)                 // open by default, a button folds it to logos only
        ->assertSee("localStorage.getItem('crc-side-collapsed')", false);
    // read in the <head>, so it never jumps
});

test('the footer is full width and the sidebar stops above it', function () {
    $html = $this->actingAs(User::factory()->agent()->create())->get(route('agent.dashboard'))->assertOk()->getContent();

    // the footer is outside .app-body (full width); sidebar.js shortens the sidebar so the footer never pushes it up
    expect($html)->toMatch('~<div class="app-body">.*?</aside>\s*<main>.*?</main>\s*</div>.*?<footer class="site">~s');
    $this->assertStringContainsString('function fitSide()', file_get_contents(public_path('js/sidebar.js')));
});

test('guests do not get the menu', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('<aside id="side-menu"', false)->assertDontSee('js/sidebar.js" defer></script>', false);
});

test('each link lists only tickets with that status and agents only their own', function () {
    $alice = User::factory()->agent()->create();
    $bob = User::factory()->agent()->create();
    foreach (['open', 'in_progress', 'waiting', 'resolved'] as $status) {
        Ticket::factory()->assignedTo($alice)->create(['status' => $status, 'title' => "Alice {$status} ticket"]);
        Ticket::factory()->assignedTo($bob)->create(['status' => $status, 'title' => "Bob {$status} ticket"]);
    }

    foreach (['open', 'in_progress', 'waiting', 'resolved'] as $status) {
        $page = $this->actingAs($alice)->get(route('tickets.index', ['status' => $status]))->assertOk()
            ->assertSee("Alice {$status} ticket")
            ->assertDontSee("Bob {$status} ticket");

        foreach (array_diff(['open', 'in_progress', 'waiting', 'resolved'], [$status]) as $other) {
            $page->assertDontSee("Alice {$other} ticket");
        }
    }

    $this->actingAs($alice)->get(route('tickets.index', ['status' => 'all']))
        ->assertSee('Alice open ticket')->assertSee('Alice resolved ticket')->assertDontSee('Bob open ticket');
});

test('the support desk logo is animated and still for reduced motion', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
        ->assertSee('module-logo sup-logo', false)
        ->assertSee('class="sup-head"', false)
        ->assertSee('@keyframes sup-listen', false)
        ->assertSee('.sup-logo,.sup-logo *', false);
    // the prefers-reduced-motion rule
});
