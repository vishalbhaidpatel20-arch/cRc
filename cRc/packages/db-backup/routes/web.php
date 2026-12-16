<?php

use Illuminate\Support\Facades\Route;
use VishalPatel\DbBackup\Http\Controllers\DashboardController;

Route::middleware([...config('db-backup.dashboard.middleware'), 'can:viewDbBackup'])
    ->prefix(config('db-backup.dashboard.path'))
    ->name('db-backup.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::post('/', [DashboardController::class, 'store'])->name('store');
        Route::post('/{run}/retry', [DashboardController::class, 'retry'])->name('retry');
        Route::get('/{run}/download', [DashboardController::class, 'download'])->name('download');
        Route::delete('/{run}', [DashboardController::class, 'destroy'])->name('destroy');
    });
