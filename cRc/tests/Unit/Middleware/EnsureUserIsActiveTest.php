<?php

namespace Tests\Unit\Middleware\EnsureUserIsActiveTest;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

function request(?User $user): Request
{
    test()->session = app('session.store');
    test()->session->start();
    $request = Request::create('/x');
    $request->setLaravelSession(test()->session);
    $request->setUserResolver(fn () => $user);

    return $request;
}

function runMiddleware(Request $request): Response
{
    return (new EnsureUserIsActive)->handle($request, fn () => new Response('passed'));
}

test('active user passes through', function () {
    $user = User::factory()->create();

    expect(runMiddleware(request($user))->getContent())->toBe('passed');
});

test('guest passes through', function () {
    expect(runMiddleware(request(null))->getContent())->toBe('passed');
});

test('inactive user is redirected to login', function () {
    $user = User::factory()->inactive()->create();

    $response = runMiddleware(request($user));

    expect($response)->toBeInstanceOf(RedirectResponse::class);
    expect($response->getTargetUrl())->toBe(route('login'));
});

test('inactive user gets the deactivated message', function () {
    $user = User::factory()->inactive()->create();

    runMiddleware(request($user));

    expect($this->session->get('errors')->first('email'))->toBe('Your account has been deactivated.');
});

test('inactive user is logged out and session invalidated', function () {
    $user = User::factory()->inactive()->create();
    $this->actingAs($user);
    $request = request($user);
    $oldId = $this->session->getId();
    $this->session->put('marker', 'x');

    runMiddleware($request);

    $this->assertGuest();
    $this->assertNotSame($oldId, $this->session->getId());
    expect($this->session->get('marker'))->toBeNull();
});

test('next is not called for inactive user', function () {
    $user = User::factory()->inactive()->create();
    $called = false;

    (new EnsureUserIsActive)->handle(request($user), function () use (&$called) {
        $called = true;

        return new Response;
    });

    expect($called)->toBeFalse();
});
