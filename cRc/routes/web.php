<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\ProfileRequestController;
use App\Http\Controllers\Admin\ProgressController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Crm;
use App\Http\Controllers\CrmDashboardController;
use App\Http\Controllers\CrmLeadController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantImportController;
use App\Http\Controllers\TicketController;
use App\Models\CrmActivity;
use App\Support\DeskPage;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    // Signed in: straight to the dashboard. Visitors see the public landing page (its navbar has the Log in button).
    return auth()->check()
        ? redirect()->route(auth()->user()->homeRoute())
        : DeskPage::render('landing');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Companies and contacts. Admin-only routes are declared first so that
    // /companies/create is not captured by /companies/{company}.
    Route::middleware('role:admin')->group(function () {
        Route::resource('companies', CompanyController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('/companies/{company}/active', [CompanyController::class, 'toggleActive'])->name('companies.active');

        Route::resource('contacts', ContactController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('/contacts/{contact}/active', [ContactController::class, 'toggleActive'])->name('contacts.active');
    });

    // Read-only for every logged-in user. Agents only reach the companies of their tickets and those companies' contacts
    // (global scopes, App\Support\AgentAccess); anything else is a 404.
    Route::resource('companies', CompanyController::class)->only(['index', 'show']);
    Route::get('/companies/{company}/logo', [CompanyController::class, 'logo'])->name('companies.logo');
    Route::resource('contacts', ContactController::class)->only(['index', 'show']);

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/progress', ProgressController::class)->name('progress');   // daily check of every agent

        Route::middleware('central')->group(function () {
            Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
            Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
            Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
            Route::get('/tenants/{tenant}/domain', [TenantController::class, 'editDomain'])->name('tenants.domain.edit');
            Route::put('/tenants/{tenant}/domain', [TenantController::class, 'updateDomain'])->name('tenants.domain.update');
        });

        // Only admins can create agent accounts. There is no public /register route.
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');   // an agent's profile
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        // Undo a delete: withTrashed() so the route can find a soft-deleted agent (normal binding skips them).
        Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');

        // Agents' profile changes wait here for approval.
        Route::get('/profile-requests', [ProfileRequestController::class, 'index'])->name('profile-requests.index');
        Route::get('/profile-requests/{profileRequest}/photo', [ProfileRequestController::class, 'photo'])->name('profile-requests.photo');
        Route::post('/profile-requests/{profileRequest}/approve', [ProfileRequestController::class, 'approve'])->name('profile-requests.approve');
        Route::post('/profile-requests/{profileRequest}/reject', [ProfileRequestController::class, 'reject'])->name('profile-requests.reject');

        // Product modules (names are entered by the admin, never hard-coded).
        Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules', [ModuleController::class, 'store'])->name('modules.store');
        Route::put('/modules/{module}', [ModuleController::class, 'update'])->name('modules.update');
    });

    Route::middleware('role:agent')->prefix('agent')->name('agent.')->group(function () {
        Route::get('/', AgentDashboardController::class)->name('dashboard');
    });

    // "My profile": everyone views and edits their own details (throttled: it asks for the current password).
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::put('/account', [AccountController::class, 'update'])->middleware('throttle:10,1')->name('account.update');
    // A staff photo: its owner and admins only.
    Route::get('/users/{user}/photo', [AccountController::class, 'photo'])->name('users.photo');
    // An agent withdraws their waiting profile change.
    Route::delete('/account/request', [AccountController::class, 'cancelRequest'])->middleware('role:agent')->name('account.request.cancel');
    // An agent can delete their own account (admins delete agents from /admin/users).
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('role:agent')->name('account.destroy');

    // Tickets. Admins and agents both use these routes; what an agent can see is decided by the
    // Ticket global scope + TicketPolicy (agents only ever reach tickets assigned to them).
    // Assigning is admin only, enforced here and again in TicketPolicy::assign.
    Route::resource('tickets', TicketController::class)->except('destroy');   // tickets are never deleted
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])
        ->middleware('role:admin')->name('tickets.assign');

    // Notifications: the header bell polls the feed; opening one marks it read and goes to its ticket.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    // Conversation log. Agents log with and read only what their tickets allow (App\Support\AgentAccess); admins read all.
    // Entries are append-only (no edit/delete routes).
    Route::get('/interactions', [InteractionController::class, 'index'])->name('interactions.index');
    Route::post('/tickets/{ticket}/interactions', [InteractionController::class, 'storeForTicket'])->name('tickets.interactions.store');
    Route::post('/contacts/{contact}/interactions', [InteractionController::class, 'storeForContact'])->name('contacts.interactions.store');
    // Write and send an email from the contact page; it is logged once sent. Throttled: it reaches people outside.
    Route::post('/contacts/{contact}/email', [InteractionController::class, 'sendEmail'])
        ->middleware('throttle:20,1')->name('contacts.email.send');

    // CRM module dashboard: a preview with SAMPLE data only (the CRM has no tables yet; never the support desk's companies/contacts).
    Route::get('/crm', CrmDashboardController::class)->name('crm.dashboard');

    // CRM leads. Everyone signed in; an agent only reaches the leads they own (App\Support\CrmAccess), else 404.
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/reports/owners', [CrmLeadController::class, 'report'])->name('reports.owners');
        Route::resource('leads', CrmLeadController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->parameters(['leads' => 'lead']);
        Route::post('/leads/{lead}/activities', [CrmLeadController::class, 'storeActivity'])->name('leads.activities.store');   // append-only
        Route::patch('/leads/{lead}/active', [CrmLeadController::class, 'toggleActive'])->name('leads.active');
        Route::post('/leads/{lead}/convert', [CrmLeadController::class, 'convert'])->name('leads.convert');

        // Accounts, contacts, deals and campaigns: the same shape (grid + pop-ups, detail page, deactivate, no delete).
        foreach (['accounts' => Crm\CrmAccountController::class, 'contacts' => Crm\CrmContactController::class,
            'deals' => Crm\CrmDealController::class, 'campaigns' => Crm\CrmCampaignController::class] as $slug => $controller) {
            $param = Str::singular($slug);
            if ($slug === 'deals') {
                Route::get('/deals/board', [$controller, 'board'])->name('deals.board');
            }
            Route::resource($slug, $controller)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->parameters([$slug => $param]);
            Route::patch("/{$slug}/{{$param}}/active", [$controller, 'toggleActive'])->name("{$slug}.active");
        }
        Route::post('/deals/{deal}/stage', [Crm\CrmDealController::class, 'moveStage'])->name('deals.stage');
        Route::post('/campaigns/{campaign}/members', [Crm\CrmCampaignController::class, 'addMembers'])->name('campaigns.members.store');
        Route::patch('/campaigns/{campaign}/members/{member}', [Crm\CrmCampaignController::class, 'memberStatus'])->name('campaigns.members.status');

        // Tasks, meetings and calls: planned work in crm_activities, one controller (the kind is a route default).
        foreach (CrmActivity::PLANNED_KINDS as $slug => $kind) {
            Route::get("/{$slug}", [Crm\CrmActivityController::class, 'index'])->defaults('kind', $kind)->name("{$slug}.index");
            Route::post("/{$slug}", [Crm\CrmActivityController::class, 'store'])->defaults('kind', $kind)->name("{$slug}.store");
        }
        Route::get('/activities/{activity}', [Crm\CrmActivityController::class, 'show'])->name('activities.show');
        Route::put('/activities/{activity}', [Crm\CrmActivityController::class, 'update'])->name('activities.update');
        Route::post('/activities/{activity}/finish', [Crm\CrmActivityController::class, 'finish'])->name('activities.finish');

        // The CRM's own calendar and notifications (separate from the support desk's).
        Route::get('/calendar', [Crm\CrmCalendarController::class, 'index'])->name('calendar.index');
        Route::post('/calendar', [Crm\CrmActivityController::class, 'store'])->name('calendar.store');
        Route::get('/notifications', [Crm\CrmNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/feed', [Crm\CrmNotificationController::class, 'feed'])->name('notifications.feed');
        Route::get('/notifications/{id}/open', [Crm\CrmNotificationController::class, 'open'])->name('notifications.open');
        Route::post('/notifications/read', [Crm\CrmNotificationController::class, 'markAllRead'])->name('notifications.read');
    });

    // Setup: the gear icon in the header; settings in cards (most are placeholders for now).
    Route::get('/setup', SetupController::class)->name('setup');
    Route::middleware(['role:admin', 'tenant'])->prefix('setup/import')->name('setup.import.')->group(function () {
        Route::get('/', [TenantImportController::class, 'index'])->name('index');
        Route::post('/analyze', [TenantImportController::class, 'analyze'])->name('analyze');
        Route::post('/preview', [TenantImportController::class, 'previewMapping'])->name('preview');
        Route::post('/cancel', [TenantImportController::class, 'cancelReview'])->name('cancel');
        Route::post('/confirm', [TenantImportController::class, 'confirm'])->name('confirm');
        Route::get('/template/{entity}', [TenantImportController::class, 'template'])->name('template');
    });

    // Global search in the header: only the module being used (?module=support|crm); agent visibility applies.
    Route::get('/search', SearchController::class)->name('search');

    // Calendar: tickets by due date and the user's own plans (owner-only, enforced in the controller).
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::put('/calendar/events/{event}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::patch('/calendar/events/{event}/done', [CalendarController::class, 'toggleDone'])->name('calendar.events.done');
    Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');

    // Message templates: admins manage (declared first so /templates/create is not a {template}), everyone reads.
    Route::middleware('role:admin')->group(function () {
        Route::resource('templates', TemplateController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('/templates/{template}/active', [TemplateController::class, 'toggleActive'])->name('templates.active');
    });
    Route::resource('templates', TemplateController::class)->only('index');
});
