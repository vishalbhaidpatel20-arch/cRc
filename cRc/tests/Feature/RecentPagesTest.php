<?php

use App\Models\User;

test('signed in pages have the recent panel and the logo still links home', function () {
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->app['auth']->forgetGuards();

        $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
            ->assertSee('<div id="recent-panel" class="side-panel" popover data-user="'.$user->user_id.'">', false)
            ->assertSee('class="recent-item recent-home" href="'.route($user->homeRoute()).'"', false)
            ->assertSee('<a class="brand" href="'.route($user->homeRoute()).'"', false);
        expect(file_get_contents(resource_path('js/inertia.js')))->not->toContain('recent.js');
    }
});

test('guests do not get it', function () {
    $this->get(route('login'))->assertOk()
        ->assertDontSee('id="recent-panel"', false)
        ->assertDontSee('js/recent.js', false);
});

test('the history is kept per module', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('crm.dashboard'))->assertOk()
        ->assertSee('data-recent-tab="support" class="" aria-pressed="false">Support Desk</button>', false)
        ->assertSee('data-recent-tab="crm" class="on" aria-pressed="true">CRM Desk</button>', false)
        ->assertSee('data-recent-home="support" hidden>Dashboard</a>', false)
        ->assertSee('href="'.route('crm.dashboard').'" data-recent-home="crm">CRM dashboard</a>', false);
});
