<?php

namespace Tests\Feature;

use App\Models\ProductModule;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The left sidebar (partials/sidebar, always visible, not in the header): links to the ticket list by status
 * (all / open / in progress / waiting / resolved) for every signed-in user, in the "Tickets" slide-out panel,
 * and the "Modules" panel listing every product module with its logo.
 */
class SideMenuTest extends TestCase
{
    use RefreshDatabase;

    private const LINKS = [
        'all' => 'All tickets',
        'open' => 'Open tickets',
        'in_progress' => 'In progress tickets',
        'waiting' => 'Waiting tickets',
        'resolved' => 'Resolved tickets',
    ];

    public function test_every_signed_in_page_has_the_menu_button_and_the_status_links(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
            $this->app['auth']->forgetGuards();
            $page = $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
                ->assertSee('<aside id="side-menu"', false)
                ->assertSee('js/sidebar.js" defer></script>', false);

            foreach (self::LINKS as $status => $label) {
                $page->assertSee('href="'.route('tickets.index', ['status' => $status]).'"', false)->assertSee($label);
            }
        }
    }

    public function test_the_shown_list_is_marked_active_and_there_are_no_counts(): void
    {
        $alice = User::factory()->agent()->create();
        Ticket::factory()->count(2)->assignedTo($alice)->create(['status' => 'waiting']);

        $this->actingAs($alice)->get(route('tickets.index', ['status' => 'waiting']))->assertOk()
            ->assertSee('class="side-link st-waiting active"', false)
            ->assertSee('aria-label="Waiting tickets"', false)
            ->assertDontSee('side-count', false)
            ->assertSee('data-sync', false);

        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))
            ->assertDontSee('side-link st-waiting active', false);   // not on the ticket list: nothing active
    }

    public function test_the_sidebar_has_two_main_modules_support_and_crm(): void
    {
        ProductModule::create(['name' => 'Payroll']);   // product modules (tags on contacts) are not sidebar modules

        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
            $this->app['auth']->forgetGuards();
            $html = $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
                ->assertSeeInOrder(['side-modules-sec', 'data-item="support"', '>Support Desk</span>', 'data-item="crm"', '>CRM Desk</span>'], false)
                ->getContent();
            $side = substr($html, strpos($html, '<aside id="side-menu"'), strpos($html, '</aside>') - strpos($html, '<aside id="side-menu"'));
            $support = substr($side, strpos($side, 'data-fly-for="support"'), strpos($side, 'data-item="crm"') - strpos($side, 'data-fly-for="support"'));

            $this->assertSame(2, substr_count($side, 'class="side-item'));   // exactly two main modules
            $this->assertStringNotContainsString('Payroll', $side);
            foreach (['Companies', 'Contacts'] as $page) {
                $this->assertStringContainsString('<span class="side-label">'.$page.'</span>', $support);
            }
            $this->assertSame($user->isAdmin(), str_contains($support, '<span class="side-label">Users</span>'));
            $this->assertSame($user->isAdmin(), str_contains($support, '<span class="side-label">Team progress</span>'));
            $header = substr($html, 0, strpos($html, '<aside id="side-menu"'));
            $this->assertStringNotContainsString('>Companies</a>', $header);   // moved out of the navbar
            $this->assertStringNotContainsString('>Users</a>', $header);
        }
    }

    public function test_support_carries_the_ticket_statuses_and_every_module_starts_open(): void
    {
        $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.index'))->assertOk()->getContent();
        $support = substr($html, strpos($html, 'data-fly-for="support"'));
        $support = substr($support, 0, strpos($support, 'data-item="crm"'));

        foreach (array_keys(self::LINKS) as $status) {
            $this->assertStringContainsString('data-side-status="'.$status.'"', $support);
        }
        $this->assertStringContainsString('class="side-item open" data-item="support"', $html);   // open on Companies

        // User's request: every module's items start open on every page; a double click on the module closes them
        // (public/js/sidebar.js, remembered per tab in sessionStorage crc-fly-closed).
        $this->app['auth']->forgetGuards();
        $calendar = $this->actingAs(User::factory()->admin()->create())->get(route('calendar.index'))->getContent();
        $this->assertStringContainsString('class="side-item open" data-item="support"', $calendar);
        $this->assertStringContainsString('class="side-item open" data-item="crm"', $calendar);
        $js = file_get_contents(public_path('js/sidebar.js'));
        $this->assertStringContainsString("var FLY = 'crc-fly-closed';", $js);
        $this->assertStringContainsString('var DOUBLE = 280', $js);
    }

    public function test_a_module_search_box_sits_above_the_modules(): void
    {
        // User's request: a module search in the space above "Support Desk", beside the fold button; filtered in the browser.
        $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.index'))->assertOk()->getContent();
        $menu = substr($html, strpos($html, '<aside id="side-menu"'));
        $menu = substr($menu, 0, strpos($menu, '</aside>'));

        $this->assertStringContainsString('data-side-find', $menu);
        $this->assertLessThan(strpos($menu, 'data-side-fold'), strpos($menu, 'data-side-find'), 'The search box comes before the fold button.');
        $this->assertLessThan(strpos($menu, 'data-item="support"'), strpos($menu, 'data-side-find'), 'The search box is above the modules.');
        $this->assertStringContainsString('<p class="side-none" data-side-none hidden>No modules found</p>', $menu);
        $this->assertStringContainsString('function sideFind(input)', file_get_contents(public_path('js/sidebar.js')));
    }

    public function test_hovering_the_corner_fold_button_does_not_widen_the_folded_rail(): void
    {
        // The user recorded a flicker: the corner button moves with the rail's edge, so widening the rail from the button
        // slid it away from the pointer and the rail folded back, over and over. Only the rail itself widens it now.
        $js = file_get_contents(public_path('js/sidebar.js'));

        $this->assertStringContainsString("menu.addEventListener('pointerover'", $js);
        $this->assertStringContainsString("e.target.closest('.side-fold') && !menu.classList.contains('side-hot')", $js);
        $this->assertStringNotContainsString("menu.addEventListener('pointerenter'", $js);
    }

    public function test_crm_is_one_main_module_with_its_eight_components_and_no_links(): void
    {
        $html = $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->getContent();
        $crm = substr($html, strpos($html, 'data-fly-for="crm"'));
        $crm = substr($crm, 0, strpos($crm, '</aside>'));

        foreach (['Leads', 'Contacts', 'Accounts', 'Deals', 'Tasks', 'Meetings', 'Calls', 'Campaigns'] as $part) {
            $this->assertStringContainsString('<span class="side-label">'.$part.'</span>', $crm);
        }
        // Nothing built yet: the only link is the CRM dashboard (sample data), never the support desk pages.
        preg_match_all('/href="([^"]+)"/', $crm, $links);
        $this->assertSame([route('crm.dashboard')], array_values(array_unique($links[1])));
    }

    public function test_the_sidebar_has_a_fold_button_and_remembers_it_before_the_first_paint(): void
    {
        $this->actingAs(User::factory()->agent()->create())->get(route('agent.dashboard'))->assertOk()
            ->assertSee('class="side-fold" data-side-fold', false)                 // open by default, a button folds it to logos only
            ->assertSee("localStorage.getItem('crc-side-collapsed')", false);      // read in the <head>, so it never jumps
    }

    public function test_the_footer_is_full_width_and_the_sidebar_stops_above_it(): void
    {
        $html = $this->actingAs(User::factory()->agent()->create())->get(route('agent.dashboard'))->assertOk()->getContent();

        // the footer is outside .app-body (full width); sidebar.js shortens the sidebar so the footer never pushes it up
        $this->assertMatchesRegularExpression('~<div class="app-body">.*?</aside>\s*<main>.*?</main>\s*</div>.*?<footer class="site">~s', $html);
        $this->assertStringContainsString('function fitSide()', file_get_contents(public_path('js/sidebar.js')));
    }

    public function test_guests_do_not_get_the_menu(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('<aside id="side-menu"', false)->assertDontSee('js/sidebar.js" defer></script>', false);
    }

    public function test_each_link_lists_only_tickets_with_that_status_and_agents_only_their_own(): void
    {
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
    }

    public function test_the_support_desk_logo_is_animated_and_still_for_reduced_motion(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('module-logo sup-logo', false)
            ->assertSee('class="sup-head"', false)
            ->assertSee('@keyframes sup-listen', false)
            ->assertSee('.sup-logo,.sup-logo *', false);   // the prefers-reduced-motion rule
    }
}
