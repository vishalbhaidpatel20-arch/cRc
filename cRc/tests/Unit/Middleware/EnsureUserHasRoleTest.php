<?php

namespace Tests\Unit\Middleware\EnsureUserHasRoleTest;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

function pass(?string $userRole, string ...$allowed): Response
{
    $request = Request::create('/x');
    $request->setUserResolver(fn () => $userRole === null ? null : new User(['role' => $userRole]));

    return (new EnsureUserHasRole)->handle($request, fn () => new Response('passed'), ...$allowed);
}

function assertForbidden(callable $fn): void
{
    try {
        $fn();
        test()->fail('Expected a 403.');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
}

test('allows a listed role', function () {
    expect(pass('admin', 'admin')->getContent())->toBe('passed');
});

test('accepts multiple roles', function () {
    expect(pass('agent', 'admin', 'agent')->getContent())->toBe('passed');
    expect(pass('admin', 'admin', 'agent')->getContent())->toBe('passed');
});

test('aborts 403 for an unlisted role', function () {
    assertForbidden(fn () => pass('agent', 'admin'));
});

test('aborts 403 for no user', function () {
    assertForbidden(fn () => pass(null, 'admin', 'agent'));
});

test('aborts 403 when no roles are listed', function () {
    assertForbidden(fn () => pass('admin'));
});
