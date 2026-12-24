<?php

namespace App\Providers;

use App\Models\User;
use App\Repositories\Contracts\CalendarEventRepository;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\MessageTemplateRepository;
use App\Repositories\Contracts\ProfileChangeRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Repositories\EloquentCalendarEventRepository;
use App\Repositories\EloquentCompanyRepository;
use App\Repositories\EloquentContactRepository;
use App\Repositories\EloquentCrmAccountRepository;
use App\Repositories\EloquentCrmActivityRepository;
use App\Repositories\EloquentCrmCampaignRepository;
use App\Repositories\EloquentCrmContactRepository;
use App\Repositories\EloquentCrmDealRepository;
use App\Repositories\EloquentCrmLeadRepository;
use App\Repositories\EloquentInteractionRepository;
use App\Repositories\EloquentMessageTemplateRepository;
use App\Repositories\EloquentProfileChangeRepository;
use App\Repositories\EloquentTicketRepository;
use App\Repositories\EloquentUserRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Controllers ask for the interface; this is the one place that says which class answers.
        $this->app->bind(CompanyRepository::class, EloquentCompanyRepository::class);
        $this->app->bind(ContactRepository::class, EloquentContactRepository::class);
        $this->app->bind(MessageTemplateRepository::class, EloquentMessageTemplateRepository::class);
        $this->app->bind(CalendarEventRepository::class, EloquentCalendarEventRepository::class);
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(InteractionRepository::class, EloquentInteractionRepository::class);
        $this->app->bind(TicketRepository::class, EloquentTicketRepository::class);
        $this->app->bind(ProfileChangeRepository::class, EloquentProfileChangeRepository::class);
        $this->app->bind(CrmLeadRepository::class, EloquentCrmLeadRepository::class);
        $this->app->bind(CrmActivityRepository::class, EloquentCrmActivityRepository::class);
        $this->app->bind(CrmAccountRepository::class, EloquentCrmAccountRepository::class);
        $this->app->bind(CrmContactRepository::class, EloquentCrmContactRepository::class);
        $this->app->bind(CrmDealRepository::class, EloquentCrmDealRepository::class);
        $this->app->bind(CrmCampaignRepository::class, EloquentCrmCampaignRepository::class);

        // Telescope is a dev-only package (require-dev, not auto-discovered): load it on the dev PC only.
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production a lazy-loaded relation (an N+1 query) throws, so tests catch it before it ships.
        Model::preventLazyLoading(! $this->app->isProduction());

        // The backup dashboard (/db-backup, package db-backup) holds all the data: active admins only.
        Gate::define('viewDbBackup', fn (User $user) => ! tenancy()->initialized
            && $user->isAdmin()
            && $user->isActive());

        // The sidebar's "Modules" panel lists every product module on each signed-in page.
        View::composer('partials.sidebar', fn ($view) => $view->with('sideModules', app(ContactRepository::class)->modules()));
    }
}
