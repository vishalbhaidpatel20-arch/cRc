<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class LoginController extends Controller
{
    public function show(): Response
    {
        return DeskPage::render('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (RateLimiter::tooManyAttempts('login:'.$request->ip(), 5)) {
            abort(429, 'Too many login attempts');
        }

        $credentials = $request->validated();

        // is_active is part of the lookup, so deactivated users cannot log in.
        // Users who have not accepted their invite have no password and also fail.
        $attempt = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => 1,
        ]);

        if (! $attempt) {
            RateLimiter::hit('login:'.$request->ip(), 60);

            // One generic message: do not reveal whether the email exists or is inactive.
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear('login:'.$request->ip());

        $request->session()->regenerate();

        // Everyone starts on their dashboard, whatever page they were sent away from (an old link, an expired session).
        $request->session()->forget('url.intended');

        return redirect()->route($request->user()->homeRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
