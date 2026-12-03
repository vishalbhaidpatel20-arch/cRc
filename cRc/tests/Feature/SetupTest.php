<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setup: a gear icon in the header opens the settings in cards; most items are placeholders for now. */
class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_header_has_a_setup_gear_that_opens_the_setup_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('href="'.route('setup').'" title="Setup"', false)
            // header icons in this order (user's request): calendar, notifications, setup
            ->assertSeeInOrder(['title="Calendar"', 'aria-label="Notifications"', 'title="Setup"'], false);
        $this->get(route('setup'))->assertOk()
            ->assertSee('placeholder="Search Setup"', false)
            ->assertSeeInOrder(['General', 'Security Control', 'Channels', 'Customization', 'Automation', 'Data Administration', 'Reports', 'Marketplace', 'Developer Hub'])
            ->assertSee('class="bell-btn cal-btn active" href="'.route('setup').'"', false);
    }

    public function test_existing_pages_are_linked_and_the_rest_are_placeholders(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('setup'))->assertOk()
            ->assertSee('<a href="'.route('admin.users.index').'">Users</a>', false)
            ->assertSee('<a href="'.route('admin.modules.index').'">Modules and Fields</a>', false)
            ->assertSee('<a href="'.route('templates.index').'">Templates</a>', false)
            ->assertSee('<a href="'.route('account.show').'">Personal Settings</a>', false)
            ->assertSee('<span class="soon" title="Audit Log: coming soon">Audit Log</span>', false);
    }

    public function test_agents_get_no_links_to_admin_pages(): void
    {
        $this->actingAs(User::factory()->agent()->create())->get(route('setup'))->assertOk()
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.modules.index').'"', false)
            ->assertDontSee('href="'.route('admin.progress').'"', false)
            ->assertDontSee('>Team progress<', false)->assertDontSee('>Modules and Fields<', false)   // left out, not "coming soon"
            ->assertSee('<a href="'.route('account.show').'">Personal Settings</a>', false);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('setup'))->assertRedirect(route('login'));
    }
}
