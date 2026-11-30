<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Markup the phone and tablet layout depends on. How it looks is a browser matter; this guards the hooks.
 */
class ResponsiveLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_declare_a_device_width_viewport(): void
    {
        $this->get('/login')->assertOk()->assertSee('width=device-width, initial-scale=1', false);
    }

    public function test_header_links_fold_into_a_menu_that_needs_no_javascript(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertOk()
            ->assertSee('class="nav-toggle" popovertarget="nav-links"', false)
            ->assertSee('<div id="nav-links" class="nav-links" popover data-sync>', false);
    }

    public function test_the_menu_carries_log_out_and_the_agents_account_link(): void
    {
        $html = $this->actingAs(User::factory()->create(['role' => 'agent']))->get('/agent')->assertOk()->getContent();

        $menu = substr($html, strpos($html, 'class="nav-account"'));
        $menu = substr($menu, 0, strpos($menu, '</nav>'));

        $this->assertStringContainsString(route('account.show'), $menu);
        $this->assertStringContainsString('action="'.route('logout').'"', $menu);
        $this->assertStringContainsString('data-no-ajax', $menu);
    }
}
