<?php

namespace VishalPatel\DbBackup;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use VishalPatel\DbBackup\Commands\BackupDatabase;

class DbBackupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/db-backup.php', 'db-backup');
    }

    public function boot(): void
    {
        $this->registerQueueConnection();

        // Closed by default outside local; the app defines its own rule.
        if (! Gate::has('viewDbBackup')) {
            Gate::define('viewDbBackup', fn ($user = null) => $this->app->environment('local'));
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'db-backup');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([BackupDatabase::class]);
            $this->publishes([__DIR__.'/../config/db-backup.php' => config_path('db-backup.php')], 'db-backup-config');
        }
    }

    /** A copy of the default queue connection that waits longer than a backup takes before retrying. */
    private function registerQueueConnection(): void
    {
        $name = config('db-backup.queue.connection');

        if (config("queue.connections.{$name}") === null) {
            config(["queue.connections.{$name}" => [
                ...config('queue.connections.'.config('queue.default'), ['driver' => 'sync']),
                'retry_after' => (int) config('db-backup.timeout') + 100,
            ]]);
        }
    }
}
