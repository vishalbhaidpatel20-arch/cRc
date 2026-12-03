<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The "Recent" panel behind the cRc logo (partials/recent, js/recent.js). The list itself lives in the browser, so
 * only the markup the script needs is checked here.
 */
class RecentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_have_the_recent_panel_and_the_logo_still_links_home(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
            $this->app['auth']->forgetGuards();

            $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
                ->assertSee('<div id="recent-panel" class="side-panel" popover data-user="'.$user->user_id.'">', false)
                ->assertSee('class="recent-item recent-home" href="'.route($user->homeRoute()).'"', false)
                ->assertSee('<a class="brand" href="'.route($user->homeRoute()).'"', false)   // no-JavaScript fallback
                ->assertSee('js/recent.js" defer></script>', false);
        }
    }

    public function test_guests_do_not_get_it(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertDontSee('id="recent-panel"', false)
            ->assertDontSee('js/recent.js', false);
    }

    public function test_the_history_is_kept_per_module(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('crm.dashboard'))->assertOk()
            ->assertSee('<button type="button" data-recent-tab="support">Support Desk</button>', false)
            ->assertSee('<button type="button" data-recent-tab="crm">CRM Desk</button>', false)
            ->assertSee('href="'.route('crm.dashboard').'" data-recent-home="crm" hidden>CRM dashboard</a>', false);

        $js = file_get_contents(public_path('js/recent.js'));
        $this->assertStringContainsString('module: moduleNow()', $js);              // each visit remembers its module
        $this->assertStringContainsString("(item.module || 'support') === mod", $js);   // and the panel shows one module
    }
}
