<?php

use App\Models\User;

test('the header has a setup gear that opens the setup page', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('href="'.route('setup').'" title="Setup"', false)
        // header icons in this order (user's request): calendar, notifications, setup
        ->assertSeeInOrder(['title="Calendar"', 'aria-label="Notifications"', 'title="Setup"'], false);
    $this->get(route('setup'))->assertOk()
        ->assertSee('placeholder="Search Setup"', false)
        ->assertSeeInOrder(['General', 'Security Control', 'Channels', 'Customization', 'Automation', 'Data Administration', 'Reports', 'Marketplace', 'Developer Hub'])
        ->assertSee('class="bell-btn cal-btn active" href="'.route('setup').'"', false);
});

test('existing pages are linked and the rest are placeholders', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('setup'))->assertOk()
        ->assertSee('<a href="'.route('admin.users.index').'">Users</a>', false)
        ->assertSee('<a href="'.route('admin.tenants.index').'">Tenants</a>', false)
        ->assertSee('<a href="'.route('admin.modules.index').'">Modules and Fields</a>', false)
        ->assertSee('<a href="'.route('templates.index').'">Templates</a>', false)
        ->assertSee('<a href="'.route('account.show').'">Personal Settings</a>', false)
        ->assertSee('<span class="soon" title="Audit Log: coming soon">Audit Log</span>', false);
});

test('agents get no links to admin pages', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('setup'))->assertOk()
        ->assertDontSee('href="'.route('admin.users.index').'"', false)
        ->assertDontSee('href="'.route('admin.modules.index').'"', false)
        ->assertDontSee('href="'.route('admin.progress').'"', false)
        ->assertDontSee('>Team progress<', false)->assertDontSee('>Modules and Fields<', false)   // left out, not "coming soon"
        ->assertSee('<a href="'.route('account.show').'">Personal Settings</a>', false);
});

test('guests are sent to login', function () {
    $this->get(route('setup'))->assertRedirect(route('login'));
});
