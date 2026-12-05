<?php

use App\Models\User;

test('pages declare a device width viewport', function () {
    $this->get('/login')->assertOk()->assertSee('width=device-width, initial-scale=1', false);
});

test('header links fold into a menu that needs no javascript', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')
        ->assertOk()
        ->assertSee('class="nav-toggle" popovertarget="nav-links"', false)
        ->assertSee('<div id="nav-links" class="nav-links" popover data-sync>', false);
});

test('phones open the sidebar as a drawer from a floating button', function () {
    // User's request: on phones no module row on top of the page, no card floating over it, and the button that opens
    // the sidebar is NOT in the navbar.
    $html = $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->getContent();

    $this->assertStringContainsString('class="side-open" aria-controls="side-menu" aria-expanded="false"', $html);
    $this->assertStringContainsString('<div class="side-scrim" data-side-close aria-hidden="true"></div>', $html);
    expect(strpos($html, 'class="side-open"'))->toBeGreaterThan(strpos($html, '</header>'), 'The drawer button is outside the navbar.');
});

test('the menu carries log out and the agents account link', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'agent']))->get('/agent')->assertOk()->getContent();

    $menu = substr($html, strpos($html, 'class="nav-account"'));
    $menu = substr($menu, 0, strpos($menu, '</nav>'));

    $this->assertStringContainsString(route('account.show'), $menu);
    $this->assertStringContainsString('action="'.route('logout').'"', $menu);
    $this->assertStringContainsString('data-no-ajax', $menu);
});
