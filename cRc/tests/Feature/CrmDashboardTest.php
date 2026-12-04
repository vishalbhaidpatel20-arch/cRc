<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The sidebar's two modules: the Support logo opens the support dashboard, the CRM logo a dashboard of SAMPLE data. */
class CrmDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sidebar_module_logos_open_their_dashboards_and_the_navbar_has_no_page_links(): void
    {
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
    }

    public function test_everyone_signed_in_sees_the_crm_dashboard_with_sample_data(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
            $this->app['auth']->forgetGuards();
            $this->actingAs($user)->get(route('crm.dashboard'))->assertOk()
                ->assertSee('CRM dashboard')->assertSee('Sample data')
                ->assertSeeInOrder(['Leads', 'Open deals', 'Pipeline value', 'Win rate', 'Sales pipeline', 'Leads by source', 'The latest ones', 'Biggest open deals', "Today's agenda", 'Meetings', 'Calls', 'Tasks', 'Campaigns'], false)
                ->assertSee('class="side-entry on" data-fly="crm"', false)          // the CRM logo is marked
                ->assertSee('class="side-item open" data-item="crm"', false);       // and its components are shown
        }

        $this->app['auth']->forgetGuards();
        $this->get(route('crm.dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_crm_dashboard_never_shows_support_desk_records(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('crm.dashboard'))->assertOk()
            ->assertDontSee($ticket->company->name)->assertDontSee($ticket->contact->full_name);
    }

    public function test_the_support_dashboard_shows_every_status_and_the_team_today(): void
    {
        $agent = User::factory()->agent()->create(['full_name' => 'Late Agent']);
        Ticket::factory()->assignedTo($agent)->create(['status' => 'open', 'due_at' => now()->subDays(2)]);
        Ticket::factory()->assignedTo($agent)->resolved()->create();

        $page = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Tickets by status', 'Open', 'In progress', 'Waiting', 'Resolved', 'Team today', 'Doing well', 'Need attention'])
            ->assertSee('Late Agent')->assertSee('1 overdue ticket')
            ->assertSee(route('tickets.index', ['status' => 'resolved']), false);

        $this->assertSame(1, (int) $page->viewData('statusCounts')['resolved']);
        $this->assertSame(1, $page->viewData('team')['attention']);
    }

    public function test_crm_desk_pages_wear_the_crm_colours_and_support_pages_the_usual_ones(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('crm.dashboard'))->assertOk()
            ->assertSee('<html lang="en" data-module="crm">', false)
            ->assertSee('<span id="module-theme" data-sync hidden>crm</span>', false)   // content, not an attribute: partial.js copies only innerHTML
            ->assertSee('html[data-module=crm] header,html[data-module=crm] footer.site{', false)
            ->assertSee('<svg class="f-logo logo-dance"', false);                                      // the footer logo can change colour too

        $this->get(route('search', ['module' => 'crm', 'q' => 'lead']))->assertSee('<html lang="en" data-module="crm">', false);
        $this->get(route('admin.dashboard'))->assertSee('<html lang="en" data-module="support">', false)
            ->assertSee('<span id="module-theme" data-sync hidden>support</span>', false);
    }
}
