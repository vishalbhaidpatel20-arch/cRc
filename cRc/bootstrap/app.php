<?php

use App\Http\Middleware\EnsureApiUserIsActive;
use App\Http\Middleware\EnsureCentralContext;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureTenantModuleAccess;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InitializeTenancyForRegisteredDomain;
use App\Support\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
            'api.active' => EnsureApiUserIsActive::class,
            'central' => EnsureCentralContext::class,
            'tenant' => EnsureTenantContext::class,
        ]);
        $middleware->prependToGroup('web', [
            InitializeTenancyForRegisteredDomain::class,
            EnsureTenantModuleAccess::class,
        ]);
        $middleware->prependToGroup('api', [
            InitializeTenancyForRegisteredDomain::class,
            EnsureTenantModuleAccess::class,
        ]);

        // Inertia errors (404, 419, 500...) in the same {success, message, data, errors} shape as the replies.
        $middleware->appendToGroup('web', [
            HandleInertiaRequests::class,
        ]);

        // The browser's timezone, written by public/js/notifications.js (plain text, so it is not an encrypted cookie).
        $middleware->encryptCookies(except: ['crc_tz']);

        // Already-logged-in users who open /login go to their own dashboard.
        $middleware->redirectUsersTo(fn () => route(auth()->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),

        );
        // API errors (401, 403, 404, 422, 429...) in the same {success, message, data, errors} shape as the replies.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if (! $request->is('api/*') || ! $response instanceof JsonResponse || $response->isSuccessful()) {
                return $response;
            }
            $body = $response->getData(true);
            if (array_key_exists('success', $body)) {
                return $response;
            }
            $message = match ($response->getStatusCode()) {
                401 => 'Unauthenticated. Sign in with POST /api/login and send the bearer token.',
                403 => 'You are not allowed to do this.',
                404 => 'Not found.',
                default => $body['message'] ?? 'Something went wrong.',
            };

            return ApiResponse::envelope(false, $message, null, $body['errors'] ?? null, $response->getStatusCode())
                ->withHeaders($response->headers->all());
        });
    })->create();
