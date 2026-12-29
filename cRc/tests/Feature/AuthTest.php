<?php

use App\Models\User;

test('login page is shown to guests', function () {
    $this->get('/login')->assertOk()->assertSee('Log in');
});

test('the login page is a split screen with a brand panel and a polished form', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    // Brand panel and the welcome form.
    $this->assertStringContainsString('class="login-shell"', $html);
    $this->assertStringContainsString('Good work starts with', $html);
    $this->assertStringContainsString('Welcome back', $html);

    // The form: both fields with their autocomplete hints, the show/hide password toggle, a posting form that is not sent through partial refresh.
    expect($html)->toMatch('/<form method="POST" action="[^"]*\/login" data-no-ajax>/');
    $this->assertStringContainsString('name="email"', $html);
    $this->assertStringContainsString('autocomplete="current-password"', $html);
    $this->assertStringContainsString('data-toggle-password', $html);
    $this->assertStringContainsString('Log in to cRc</button>', $html);

    // No public sign-up, and the page tells people so.
    $this->assertStringContainsString('Use your cRc team account to sign in.', $html);
    $this->assertStringNotContainsString('/register', $html);

    // Small screens: the responsive rule comes after the base rules, so it wins.
    $html = file_get_contents(resource_path('js/pages/Auth/Login.vue'));
    expect(strpos($html, '@media(max-width:900px)'))->toBeGreaterThan(strpos($html, '.login-brand{position:relative'));
});

test('the login error is shown inside the form with the field marked invalid', function () {
    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

    $html = $this->followingRedirects()->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->getContent();

    $this->assertStringContainsString('These credentials do not match our records.', $html);
    expect($html)->toMatch('/class="lg-field\s+invalid\s*"/');
    $this->assertStringContainsString('value="nobody@example.com"', $html, 'the typed email is kept');
});

test('root shows the landing page to guests with a login link', function () {
    $this->get('/')->assertOk()
        ->assertSee('Every client conversation', false)
        ->assertSeeText(['Support Desk', 'Resolved', 'CRM Desk', 'Won or lost'])
        ->assertSee('desk-messenger', false)
        ->assertSee('href="'.route('login').'"', false)
        ->assertDontSee('/register');
    expect(file_get_contents(resource_path('js/pages/Landing.vue')))->toContain('travelTo');
});

test('root sends signed in users to their dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/')->assertRedirect(route($admin->homeRoute()));
});

test('admin logs in and lands on admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('agent logs in and lands on agent dashboard', function () {
    $agent = User::factory()->agent()->create();

    $this->post('/login', ['email' => $agent->email, 'password' => 'password'])
        ->assertRedirect(route('agent.dashboard'));

    $this->assertAuthenticatedAs($agent);
});

test('login always starts on the dashboard even after being sent away from another page', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();

    foreach ([[$admin, 'admin.dashboard'], [$agent, 'agent.dashboard']] as [$user, $dashboard]) {
        // A guest opens a protected page first (an old link, an expired session): Laravel remembers it as "intended".
        $this->get('/tickets')->assertRedirect(route('login'));
        expect(session('url.intended'))->toBe(url('/tickets'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route($dashboard));
        expect(session('url.intended'))->toBeNull('the remembered page is dropped');

        $this->post('/logout');
        $this->app['auth']->forgetGuards();
    }
});

test('wrong password is rejected', function () {
    $user = User::factory()->create();

    $this->from('/login')
        ->post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('unknown email gets the same error as wrong password', function () {
    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

test('inactive user cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('invited user without password cannot log in', function () {
    $user = User::factory()->invited()->create();

    $this->post('/login', ['email' => $user->email, 'password' => ''])
        ->assertSessionHasErrors('password');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('user deactivated mid session is logged out', function () {
    $user = User::factory()->agent()->create();
    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get(route('agent.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('agent cannot open admin pages', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('admin cannot open agent pages', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('agent.dashboard'))
        ->assertForbidden();
});

test('guest is redirected from dashboards', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('agent.dashboard'))->assertRedirect(route('login'));
});

test('logged in user visiting login goes to own dashboard', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get('/login')
        ->assertRedirect(route('agent.dashboard'));
});

test('logout ends the session', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login is throttled after five attempts', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'bad']);
    }

    $this->post('/login', ['email' => 'x@example.com', 'password' => 'bad'])
        ->assertStatus(429);
});
