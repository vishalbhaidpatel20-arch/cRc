<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Signed in: straight to the dashboard. Visitors see the public landing page (its navbar has the Log in button).
    return auth()->check()
        ? redirect()->route(auth()->user()->homeRoute())
        : view('landing');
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
        Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::patch('/companies/{company}/active', [CompanyController::class, 'toggleActive'])->name('companies.active');

        Route::get('/contacts/create', [ContactController::class, 'create'])->name('contacts.create');
        Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
        Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
        Route::patch('/contacts/{contact}/active', [ContactController::class, 'toggleActive'])->name('contacts.active');
    });

    // Read-only for every logged-in user. Agents only reach the companies of their tickets and those companies' contacts
    // (global scopes, App\Support\AgentAccess); anything else is a 404.
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('/companies/{company}/logo', [CompanyController::class, 'logo'])->name('companies.logo');
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/progress', \App\Http\Controllers\Admin\ProgressController::class)->name('progress');   // daily check of every agent

        // Only admins can create agent accounts. There is no public /register route.
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');   // an agent's profile
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        // Undo a delete: withTrashed() so the route can find a soft-deleted agent (normal binding skips them).
        Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');

        // Agents' profile changes wait here for approval.
        Route::get('/profile-requests', [\App\Http\Controllers\Admin\ProfileRequestController::class, 'index'])->name('profile-requests.index');
        Route::get('/profile-requests/{profileRequest}/photo', [\App\Http\Controllers\Admin\ProfileRequestController::class, 'photo'])->name('profile-requests.photo');
        Route::post('/profile-requests/{profileRequest}/approve', [\App\Http\Controllers\Admin\ProfileRequestController::class, 'approve'])->name('profile-requests.approve');
        Route::post('/profile-requests/{profileRequest}/reject', [\App\Http\Controllers\Admin\ProfileRequestController::class, 'reject'])->name('profile-requests.reject');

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
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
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
    Route::get('/crm', \App\Http\Controllers\CrmDashboardController::class)->name('crm.dashboard');

    // Setup: the gear icon in the header; settings in cards (most are placeholders for now).
    Route::get('/setup', \App\Http\Controllers\SetupController::class)->name('setup');

    // Global search in the header: only the module being used (?module=support|crm); agent visibility applies.
    Route::get('/search', \App\Http\Controllers\SearchController::class)->name('search');

    // Calendar: tickets by due date and the user's own plans (owner-only, enforced in the controller).
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::put('/calendar/events/{event}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::patch('/calendar/events/{event}/done', [CalendarController::class, 'toggleDone'])->name('calendar.events.done');
    Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');


    // Message templates: admins manage (declared first so /templates/create is not a {template}), everyone reads.
    Route::middleware('role:admin')->group(function () {
        Route::get('/templates/create', [TemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
        Route::get('/templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
        Route::patch('/templates/{template}/active', [TemplateController::class, 'toggleActive'])->name('templates.active');
    });
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
});
