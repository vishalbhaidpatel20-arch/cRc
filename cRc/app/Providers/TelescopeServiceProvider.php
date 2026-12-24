<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

/**
 * Telescope (/telescope): a DEV-ONLY debugging dashboard (requests, queries, jobs, notifications, mail, exceptions...).
 * It is a require-dev package, so AppServiceProvider registers this provider only in the local environment
 * (production installs with --no-dev and never loads it; tests run as "testing" and skip it too).
 */
class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->hideSensitiveRequestDetails();

        $isLocal = $this->app->environment('local');

        Telescope::filter(fn (IncomingEntry $entry) => $isLocal
            || $entry->isReportableException()
            || $entry->isFailedRequest()
            || $entry->isFailedJob()
            || $entry->isScheduledTask()
            || $entry->hasMonitoredTag());
    }

    /**
     * Never record passwords, tokens or session cookies, not even on the dev PC.
     */
    protected function hideSensitiveRequestDetails(): void
    {
        Telescope::hideRequestParameters(['_token', 'password', 'password_confirmation', 'current_password']);

        Telescope::hideRequestHeaders([
            'cookie',
            'set-cookie',
            'x-csrf-token',
            'x-xsrf-token',
        ]);
    }

    /**
     * Who may open Telescope outside the local environment: active admins only (same rule as Horizon).
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', fn ($user = null) => ! tenancy()->initialized
            && $user?->isAdmin() === true
            && $user->isActive());
    }

    /**
     * Use the gate everywhere, the dev PC included: the dashboard shows request data, so agents and guests stay out.
     */
    protected function authorization(): void
    {
        $this->gate();

        Telescope::auth(fn ($request) => Gate::check('viewTelescope', [$request->user()]));
    }
}
