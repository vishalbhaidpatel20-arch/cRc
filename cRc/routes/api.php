<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Crm;
use App\Http\Controllers\Api\Crm\LeadActivityController;
use App\Http\Controllers\Api\Crm\LeadController;
use App\Http\Controllers\Api\Crm\ReportController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
| REST API (prefix /api, idea from mini-crm). Every reply is {success, message, data, errors} (App\Support\ApiResponse,
| bootstrap/app.php for errors). Sign in with POST /api/login, then send "Authorization: Bearer <token>".
| The CRM rules are the web ones: an agent only reaches the records they own (404 otherwise), admins reach all.
*/

Route::name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');

    Route::middleware(['auth:sanctum', 'api.active', 'throttle:120,1'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::prefix('crm')->name('crm.')->group(function () {
            Route::get('/sources', [LeadController::class, 'sources'])->name('sources');

            Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
            Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
            Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
            Route::patch('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
            Route::post('/leads/{lead}/active', [LeadController::class, 'toggleActive'])->name('leads.active');
            Route::post('/leads/{lead}/assign', [LeadController::class, 'assign'])->name('leads.assign');   // admins only

            // Append-only: no edit or delete.
            Route::get('/leads/{lead}/activities', [LeadActivityController::class, 'index'])->name('leads.activities.index');
            Route::post('/leads/{lead}/activities', [LeadActivityController::class, 'store'])->name('leads.activities.store');

            Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');

            Route::get('/reports/owners', [ReportController::class, 'owners'])->name('reports.owners');

            // Accounts, contacts, deals, campaigns: GET list, POST, GET one, PATCH (changed fields only), POST active. No delete.
            Route::get('/deals/pipeline', [Crm\DealController::class, 'pipeline'])->name('deals.pipeline');
            foreach (['accounts' => Crm\AccountController::class, 'contacts' => Crm\ContactController::class,
                'deals' => Crm\DealController::class, 'campaigns' => Crm\CampaignController::class] as $slug => $controller) {
                $param = Str::singular($slug);
                Route::get("/{$slug}", [$controller, 'index'])->name("{$slug}.index");
                Route::post("/{$slug}", [$controller, 'store'])->name("{$slug}.store");
                Route::get("/{$slug}/{{$param}}", [$controller, 'show'])->name("{$slug}.show");
                Route::patch("/{$slug}/{{$param}}", [$controller, 'update'])->name("{$slug}.update");
                Route::post("/{$slug}/{{$param}}/active", [$controller, 'toggleActive'])->name("{$slug}.active");
            }
            Route::post('/deals/{deal}/stage', [Crm\DealController::class, 'stage'])->name('deals.stage');
            Route::get('/campaigns/{campaign}/members', [Crm\CampaignController::class, 'members'])->name('campaigns.members.index');
            Route::post('/campaigns/{campaign}/members', [Crm\CampaignController::class, 'addMembers'])->name('campaigns.members.store');
            Route::get('/campaigns/{campaign}/results', [Crm\CampaignController::class, 'results'])->name('campaigns.results');

            // Tasks, meetings and calls (planned work). Open items change; finishing is once; no delete.
            Route::get('/activities', [Crm\PlannedActivityController::class, 'index'])->name('activities.index');
            Route::post('/activities', [Crm\PlannedActivityController::class, 'store'])->name('activities.store');
            Route::get('/activities/{activity}', [Crm\PlannedActivityController::class, 'show'])->name('activities.show');
            Route::patch('/activities/{activity}', [Crm\PlannedActivityController::class, 'update'])->name('activities.update');
            Route::post('/activities/{activity}/finish', [Crm\PlannedActivityController::class, 'finish'])->name('activities.finish');

            // The CRM's own notifications.
            Route::get('/notifications', [Crm\NotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications/read', [Crm\NotificationController::class, 'markAllRead'])->name('notifications.read');
        });
    });
});
