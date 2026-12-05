<?php

use App\Models\User;

test('signed in pages have the recent panel and the logo still links home', function () {
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->app['auth']->forgetGuards();

        $this->actingAs($user)->get(route($user->homeRoute()))->assertOk()
            ->assertSee('<div id="recent-panel" class="side-panel" popover data-user="'.$user->user_id.'">', false)
            ->assertSee('class="recent-item recent-home" href="'.route($user->homeRoute()).'"', false)
            ->assertSee('<a class="brand" href="'.route($user->homeRoute()).'"', false)   // no-JavaScript fallback
            ->assertSee('js/recent.js" defer></script>', false);
    }
});

test('guests do not get it', function () {
    $this->get(route('login'))->assertOk()
        ->assertDontSee('id="recent-panel"', false)
        ->assertDontSee('js/recent.js', false);
});

test('the history is kept per module', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('crm.dashboard'))->assertOk()
        ->assertSee('<button type="button" data-recent-tab="support">Support Desk</button>', false)
        ->assertSee('<button type="button" data-recent-tab="crm">CRM Desk</button>', false)
        ->assertSee('href="'.route('crm.dashboard').'" data-recent-home="crm" hidden>CRM dashboard</a>', false);

    $js = file_get_contents(public_path('js/recent.js'));
    $this->assertStringContainsString('module: moduleNow()', $js);
    // each visit remembers its module
    $this->assertStringContainsString("(item.module || 'support') === mod", $js);
    // and the panel shows one module
});
