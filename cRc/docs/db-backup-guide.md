# How to build the db-backup package, from A to Z

> **Since then:** the package moved to its own repository, [laravel-db-backup](https://github.com/vishalbhaidpatel20-arch/laravel-db-backup). cRc no longer has `packages/db-backup`; it installs version `^1.0` from that repository (a Composer `"type": "git"` repository). Parts 3 and 6 below show how it was first built inside cRc.

This guide contains every step and all the code used in cRc. Paths are inside `cRc/` unless stated.

## Contents

1. What you get
2. Before you start
3. The package files
4. Connect it to cRc
5. Deploy files
6. Install
7. Tests
8. Documentation changes
9. Check it in the browser
10. Turn it on
11. Problems met and fixes
12. Still to do

## 1. What you get

- `php artisan db:backup`: a compressed database backup, with old backups deleted.
- A dashboard at `/db-backup` for active admins: counts, history, back up now, retry, download, delete.
- Each backup is recorded as pending, running, success or failed.

**Flow:** dashboard button → row saved as `pending` → job on the `backups` queue → worker runs `mysqldump` → file compressed → row saved as `success` or `failed`.

## 2. Before you start

1. Start MySQL in XAMPP.
2. Read the old command (`app/Console/Commands/BackupDatabase.php`), its test, and search for `crc:backup-db`.
3. Create a branch and the folders:

```powershell
git switch -c feature/db-backup-package
```

```powershell
New-Item -ItemType Directory -Force packages\db-backup\config, packages\db-backup\database\migrations, packages\db-backup\routes, packages\db-backup\resources\views, packages\db-backup\src\Commands, packages\db-backup\src\Jobs, packages\db-backup\src\Models, packages\db-backup\src\Http\Controllers
```

## 3. The package files

Create them in this order.

### 3.1. `packages/db-backup/composer.json`

Tells Composer the package name, namespace, requirements and service provider.

```json
{
    "name": "vishalbhaidpatel20-arch/db-backup",
    "description": "Gzipped MySQL/MariaDB backups for Laravel, with a run history and a dashboard.",
    "type": "library",
    "license": "MIT",
    "version": "1.0.0",
    "require": {
        "php": "^8.3",
        "ext-zlib": "*",
        "illuminate/console": "^13.0",
        "illuminate/database": "^13.0",
        "illuminate/process": "^13.0",
        "illuminate/queue": "^13.0",
        "illuminate/routing": "^13.0",
        "illuminate/support": "^13.0"
    },
    "autoload": {
        "psr-4": {
            "VishalPatel\\DbBackup\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "VishalPatel\\DbBackup\\DbBackupServiceProvider"
            ]
        }
    }
}
```

### 3.2. `packages/db-backup/config/db-backup.php`

Default settings.

```php
<?php

return [
    /*
     | Where the backups go (keep it outside public/: a backup holds all the data), the start of each file name
     | (only files with this prefix are ever pruned), how long to keep them and which mysqldump to run.
     */
    'path' => env('DB_BACKUP_PATH') ?: storage_path('backups'),
    'prefix' => env('DB_BACKUP_PREFIX') ?: 'backup',
    'keep_days' => (int) env('DB_BACKUP_KEEP_DAYS', 14),
    'mysqldump' => env('DB_BACKUP_MYSQLDUMP') ?: 'mysqldump',

    /* Seconds mysqldump may take. */
    'timeout' => 900,

    /*
     | Backups started from the dashboard are queued on their own connection, a copy of the default one with a
     | retry_after longer than the timeout, so a long backup is not picked up twice. Run a worker for it:
     |   php artisan queue:work db-backup --queue=backups --timeout=960
     */
    'queue' => [
        'connection' => 'db-backup',
        'name' => 'backups',
    ],

    /* When the daily backup is meant to run. Shown on the dashboard; schedule `db:backup` with the same values. */
    'schedule' => [
        'daily_at' => '13:00',
        'timezone' => 'UTC',
    ],

    /* The dashboard. Access also needs the `viewDbBackup` gate (local environment only unless the app defines it). */
    'dashboard' => [
        'path' => 'db-backup',
        'middleware' => ['web'],
    ],
];
```

### 3.3. `packages/db-backup/database/migrations/2026_12_16_000001_create_db_backup_runs_table.php`

The history table.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('db_backup_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 10)->default('pending')->index();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('triggered_by', 100);
            $table->text('error')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('db_backup_runs');
    }
};
```

### 3.4. `packages/db-backup/src/Models/BackupRun.php`

One row for each backup.

```php
<?php

namespace VishalPatel\DbBackup\Models;

use Illuminate\Database\Eloquent\Model;

/** One backup, from the moment it is asked for: pending, running, success or failed. */
class BackupRun extends Model
{
    public const STATUSES = ['pending', 'running', 'success', 'failed'];

    public const UPDATED_AT = null;

    protected $table = 'db_backup_runs';

    protected $fillable = ['status', 'file_name', 'size_bytes', 'triggered_by', 'error', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime', 'created_at' => 'datetime'];
    }

    /** A run stuck in "running" (killed worker, restored database) is marked failed. */
    public static function failStale(): void
    {
        static::where('status', 'running')
            ->where('started_at', '<', now()->subSeconds((int) config('db-backup.timeout') + 100))
            ->update(['status' => 'failed', 'error' => 'The backup stopped without finishing.', 'finished_at' => now()]);
    }
}
```

### 3.5. `packages/db-backup/src/BackupRunner.php`

The main logic, shared by the command and the job.

```php
<?php

namespace VishalPatel\DbBackup;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;
use VishalPatel\DbBackup\Models\BackupRun;

/**
 * Makes one backup and records it. The command and the queued job both use this, so they behave the same.
 * Read-only on the database apart from the history row. The history must never stop a backup: if its table is
 * missing or unreachable, the backup still runs.
 *
 * The password is passed in the MYSQL_PWD environment variable, never on the command line, so it does not show up in
 * the process list or in logs. Restore: `gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME`.
 */
class BackupRunner
{
    /**
     * @param  string|null  $dir  folder to write to (default: config db-backup.path)
     * @return array{file: string, size: int, pruned: int}
     *
     * @throws RuntimeException when no backup was written
     */
    public function run(?BackupRun $run = null, string $triggeredBy = 'command', ?string $dir = null): array
    {
        $lock = Cache::lock('db-backup:running', (int) config('db-backup.timeout') + 100);

        if (! $lock->get()) {
            $this->record($run, ['status' => 'failed', 'error' => 'Another backup is already running.', 'finished_at' => now()]);

            throw new RuntimeException('Another backup is already running.');
        }

        try {
            $run ??= rescue(fn () => BackupRun::create(['triggered_by' => $triggeredBy]));
            $this->record($run, ['status' => 'running', 'started_at' => now(), 'error' => null]);

            try {
                $result = $this->dump(rtrim($dir ?: config('db-backup.path'), '\\/'));
            } catch (Throwable $e) {
                $this->record($run, ['status' => 'failed', 'error' => $e->getMessage(), 'finished_at' => now()]);

                throw $e;
            }

            $this->record($run, [
                'status' => 'success',
                'file_name' => basename($result['file']),
                'size_bytes' => $result['size'],
                'finished_at' => now(),
            ]);

            return $result;
        } finally {
            $lock->release();
        }
    }

    /** Only files this package wrote with the current prefix match. */
    public static function filePattern(): string
    {
        return '/^'.preg_quote((string) config('db-backup.prefix'), '/').'-\d{8}-\d{6}\.sql\.gz$/';
    }

    private function record(?BackupRun $run, array $values): void
    {
        if ($run) {
            rescue(fn () => $run->update($values));
        }
    }

    /** @return array{file: string, size: int, pruned: int} */
    private function dump(string $dir): array
    {
        $db = config('database.connections.'.config('database.default'));
        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups only support MySQL/MariaDB.');
        }

        File::ensureDirectoryExists($dir);

        $sqlFile = $dir.DIRECTORY_SEPARATOR.config('db-backup.prefix').'-'.now()->format('Ymd-His').'.sql';
        $gzFile = $sqlFile.'.gz';

        try {
            $result = Process::env(['MYSQL_PWD' => (string) ($db['password'] ?? '')])
                ->timeout((int) config('db-backup.timeout'))
                ->run([
                    config('db-backup.mysqldump'),
                    '--host='.$db['host'],
                    '--port='.$db['port'],
                    '--user='.$db['username'],
                    '--single-transaction',
                    '--routines',
                    '--triggers',
                    '--default-character-set=utf8mb4',
                    '--result-file='.$sqlFile,
                    $db['database'],
                ]);

            if ($result->failed() || ! is_file($sqlFile) || filesize($sqlFile) === 0) {
                throw new RuntimeException(trim($result->errorOutput()) ?: 'mysqldump wrote no output.');
            }

            $this->gzip($sqlFile, $gzFile);
        } catch (Throwable $e) {
            File::delete($gzFile);

            throw $e;
        } finally {
            File::delete($sqlFile);
        }

        return ['file' => $gzFile, 'size' => filesize($gzFile), 'pruned' => $this->prune($dir)];
    }

    private function gzip(string $from, string $to): void
    {
        $in = fopen($from, 'rb');
        $out = gzopen($to, 'wb6');
        if (! $in || ! $out) {
            throw new RuntimeException('Cannot open the dump or the .gz file.');
        }

        try {
            while (! feof($in)) {
                gzwrite($out, fread($in, 1024 * 512));
            }
        } finally {
            fclose($in);
            gzclose($out);
        }
    }

    /** Deletes backups (and their history) older than keep_days; 0 or less keeps everything. */
    private function prune(string $dir): int
    {
        $keepDays = (int) config('db-backup.keep_days');
        if ($keepDays <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($keepDays);
        $removed = 0;

        foreach (File::files($dir) as $file) {
            if (preg_match(self::filePattern(), $file->getFilename()) && $file->getMTime() < $cutoff->getTimestamp()) {
                File::delete($file->getPathname());
                $removed++;
            }
        }

        rescue(fn () => BackupRun::whereIn('status', ['success', 'failed'])->where('created_at', '<', $cutoff)->delete());

        return $removed;
    }
}
```

### 3.6. `packages/db-backup/src/Commands/BackupDatabase.php`

The `db:backup` command.

```php
<?php

namespace VishalPatel\DbBackup\Commands;

use Illuminate\Console\Command;
use Throwable;
use VishalPatel\DbBackup\BackupRunner;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--path= : Folder to write to (default: config db-backup.path)}';

    protected $description = 'Write a gzipped mysqldump of the app database and prune old backups';

    public function handle(BackupRunner $runner): int
    {
        try {
            $result = $runner->run(dir: $this->option('path'));
        } catch (Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Backup written: %s (%s KB). %d old backup(s) removed.', $result['file'], number_format($result['size'] / 1024, 1), $result['pruned']));

        return self::SUCCESS;
    }
}
```

### 3.7. `packages/db-backup/src/Jobs/RunBackup.php`

The queued job for "Back up now".

```php
<?php

namespace VishalPatel\DbBackup\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;
use VishalPatel\DbBackup\BackupRunner;
use VishalPatel\DbBackup\Models\BackupRun;

/** A backup asked for on the dashboard. Its history row is created first, so it shows as pending until a worker takes it. */
class RunBackup implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public int $runId)
    {
        $this->timeout = (int) config('db-backup.timeout') + 60;
        $this->onConnection(config('db-backup.queue.connection'));
        $this->onQueue(config('db-backup.queue.name'));
    }

    public function handle(BackupRunner $runner): void
    {
        $run = BackupRun::find($this->runId);

        // Deleted while waiting, or already taken.
        if ($run?->status !== 'pending') {
            return;
        }

        try {
            $runner->run($run);
        } catch (Throwable $e) {
            report($e);   // the row already says why
        }
    }

    public function failed(?Throwable $e): void
    {
        BackupRun::whereKey($this->runId)->whereIn('status', ['pending', 'running'])
            ->update(['status' => 'failed', 'error' => $e?->getMessage() ?: 'The queue job failed.', 'finished_at' => now()]);
    }
}
```

### 3.8. `packages/db-backup/src/Http/Controllers/DashboardController.php`

The dashboard actions.

```php
<?php

namespace VishalPatel\DbBackup\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use VishalPatel\DbBackup\BackupRunner;
use VishalPatel\DbBackup\Jobs\RunBackup;
use VishalPatel\DbBackup\Models\BackupRun;

/**
 * The backup dashboard. Access is decided by the route middleware (viewDbBackup). Actions take a history row id;
 * a file path never comes from the browser. There is deliberately no restore.
 */
class DashboardController
{
    public function index(Request $request): View
    {
        BackupRun::failStale();

        $status = in_array($request->query('status'), BackupRun::STATUSES, true) ? $request->query('status') : null;
        $counts = BackupRun::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $lastSuccess = BackupRun::where('status', 'success')->latest('finished_at')->first();
        $timezone = config('db-backup.schedule.timezone');

        $next = CarbonImmutable::now($timezone)->setTimeFromTimeString(config('db-backup.schedule.daily_at'));

        $warnings = [];
        if (! $lastSuccess || $lastSuccess->finished_at->lt(now()->subDay())) {
            $warnings[] = 'No successful backup in the last 24 hours.';
        }
        if (BackupRun::where('status', 'pending')->where('created_at', '<', now()->subMinutes(2))->exists()) {
            $warnings[] = 'A backup has been waiting for over 2 minutes. Is the backup queue worker running?';
        }

        return view('db-backup::dashboard', [
            'runs' => BackupRun::when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'lastSuccess' => $lastSuccess,
            'spaceBytes' => $this->spaceUsed(),
            'next' => $next->isPast() ? $next->addDay() : $next,
            'timezone' => $timezone,
            'warnings' => $warnings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->queue($request);
    }

    public function retry(Request $request, BackupRun $run): RedirectResponse
    {
        abort_unless($run->status === 'failed', 409);

        return $this->queue($request);
    }

    public function download(BackupRun $run): BinaryFileResponse
    {
        $path = $this->pathOf($run);
        abort_unless($run->status === 'success' && $path && is_file($path), 404);

        return response()->download($path);
    }

    public function destroy(BackupRun $run): RedirectResponse
    {
        if ($run->status === 'running') {
            return back()->with('db-backup.error', 'A running backup cannot be deleted.');
        }

        if ($path = $this->pathOf($run)) {
            File::delete($path);
        }
        $run->delete();

        return back()->with('db-backup.status', 'Backup deleted.');
    }

    /** One backup at a time: nothing new while another is waiting or running. */
    private function queue(Request $request): RedirectResponse
    {
        // The lock stops two clicks at the same moment from both passing the check.
        $queued = Cache::lock('db-backup:queueing', 10)->get(function () use ($request) {
            BackupRun::failStale();

            if (BackupRun::whereIn('status', ['pending', 'running'])->exists()) {
                return false;
            }

            $user = $request->user();
            $run = BackupRun::create(['triggered_by' => $user?->full_name ?? $user?->name ?? 'dashboard']);
            RunBackup::dispatch($run->id);

            return true;
        });

        return redirect()->route('db-backup.index')->with(
            $queued ? 'db-backup.status' : 'db-backup.error',
            $queued ? 'Backup queued.' : 'A backup is already waiting or running.',
        );
    }

    /** The file of a run, or null unless its name is one this package writes. */
    private function pathOf(BackupRun $run): ?string
    {
        return $run->file_name && preg_match(BackupRunner::filePattern(), $run->file_name)
            ? rtrim(config('db-backup.path'), '\\/').DIRECTORY_SEPARATOR.$run->file_name
            : null;
    }

    /** Size of all backup files on disk, including ones made before there was a history. */
    private function spaceUsed(): int
    {
        $dir = config('db-backup.path');

        return File::isDirectory($dir)
            ? collect(File::files($dir))
                ->filter(fn ($f) => preg_match(BackupRunner::filePattern(), $f->getFilename()))
                ->sum(fn ($f) => $f->getSize())
            : 0;
    }
}
```

### 3.9. `packages/db-backup/routes/web.php`

The dashboard addresses, protected by `viewDbBackup`.

```php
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
```

### 3.10. `packages/db-backup/src/DbBackupServiceProvider.php`

Connects everything to Laravel.

```php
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
```

### 3.11. `packages/db-backup/resources/views/dashboard.blade.php`

The dashboard page. No build step is needed.

```blade
@php
    // Not Number::fileSize(): it needs the intl extension, which a PC or server may not have.
    $size = function ($bytes) {
        if ($bytes === null) {
            return '-';
        }
        foreach (['B', 'KB', 'MB'] as $unit) {
            if ($bytes < 1024) {
                return round($bytes, 1).' '.$unit;
            }
            $bytes /= 1024;
        }

        return round($bytes, 1).' GB';
    };
    $when = fn ($time) => $time ? $time->copy()->setTimezone($timezone)->format('d M Y, H:i') : '-';
    $total = $counts->sum();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database backups</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f5fb;color:#1f2933;font-size:15px}
        header{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;padding:.9rem 1rem;background:#1F1A5C;color:#fff}
        header h1{margin:0;font-size:1.15rem}
        header a{color:#cfcbff;text-decoration:none;font-size:.9rem}
        main{max-width:1200px;margin:0 auto;padding:1rem}
        .cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem;margin-bottom:1rem}
        .card{background:#fff;border:1px solid #e6e8f0;border-radius:12px;padding:.75rem .9rem}
        .card span{display:block;color:#69758a;font-size:.8rem}
        .card strong{display:block;font-size:1.25rem;margin-top:.2rem}
        .note{padding:.7rem .9rem;border-radius:10px;margin-bottom:.75rem}
        .warn{background:#fff5d6;border:1px solid #f0d27a}
        .ok{background:#e3f6e8;border:1px solid #a9dcb8}
        .bad{background:#fdeaea;border:1px solid #f2b8b8}
        .bar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.75rem}
        .bar a{padding:.35rem .75rem;border-radius:999px;background:#fff;border:1px solid #dcdfea;text-decoration:none;color:inherit;font-size:.88rem}
        .bar a.on{background:#5B4BDB;border-color:#5B4BDB;color:#fff}
        .bar form{margin-left:auto}
        button,.btn{font:inherit;font-size:.85rem;padding:.35rem .7rem;border-radius:8px;border:1px solid #c9cdf5;background:#fff;color:#1F1A5C;cursor:pointer;text-decoration:none}
        button.primary{background:#5B4BDB;border-color:#5B4BDB;color:#fff;font-size:.92rem;padding:.5rem 1rem}
        button.danger{color:#b42318;border-color:#f2b8b8}
        .table{overflow-x:auto;background:#fff;border:1px solid #e6e8f0;border-radius:12px}
        table{width:100%;border-collapse:collapse;min-width:760px}
        th,td{text-align:left;padding:.6rem .75rem;border-bottom:1px solid #eef0f6;vertical-align:top}
        th{font-size:.78rem;text-transform:uppercase;color:#69758a}
        td.actions{white-space:nowrap}
        td.actions form{display:inline}
        .badge{display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.78rem;font-weight:600}
        .pending{background:#eef0f6}.running{background:#e0e9ff;color:#1d4ed8}.success{background:#e3f6e8;color:#1a7f37}.failed{background:#fdeaea;color:#b42318}
        .error{color:#b42318;font-size:.82rem;max-width:22rem;overflow-wrap:anywhere}
        .pages{display:flex;gap:.5rem;margin-top:.75rem}
    </style>
</head>
<body>
<header>
    <h1>Database backups</h1>
    <a href="{{ url('/') }}">&larr; Back to {{ config('app.name') }}</a>
</header>
<main>
    @if(session('db-backup.status'))<div class="note ok" role="status">{{ session('db-backup.status') }}</div>@endif
    @if(session('db-backup.error'))<div class="note bad" role="alert">{{ session('db-backup.error') }}</div>@endif

    {{-- Refreshed every 5 seconds by the script below. --}}
    <div id="live">
        @foreach($warnings as $warning)<div class="note warn">{{ $warning }}</div>@endforeach

        <div class="cards">
            <div class="card"><span>Total</span><strong>{{ $total }}</strong></div>
            @foreach(\VishalPatel\DbBackup\Models\BackupRun::STATUSES as $name)
                <div class="card"><span>{{ $name === 'success' ? 'Successful' : ucfirst($name) }}</span><strong>{{ $counts[$name] ?? 0 }}</strong></div>
            @endforeach
            <div class="card"><span>Last successful</span><strong>{{ $lastSuccess?->finished_at->diffForHumans() ?? 'Never' }}</strong></div>
            <div class="card"><span>Next scheduled</span><strong>{{ $next->format('d M, H:i') }}</strong><span>{{ $timezone }}</span></div>
            <div class="card"><span>Space used</span><strong>{{ $size($spaceBytes) }}</strong></div>
        </div>

        <div class="bar">
            <a href="{{ route('db-backup.index') }}" @class(['on' => ! $status])>All</a>
            @foreach(\VishalPatel\DbBackup\Models\BackupRun::STATUSES as $name)
                <a href="{{ route('db-backup.index', ['status' => $name]) }}" @class(['on' => $status === $name])>{{ $name === 'success' ? 'Successful' : ucfirst($name) }}</a>
            @endforeach
            <form method="post" action="{{ route('db-backup.store') }}">@csrf<button class="primary">Back up now</button></form>
        </div>

        <div class="table">
            <table>
                <thead><tr><th>Status</th><th>File</th><th>Started</th><th>Duration</th><th>Size</th><th>By</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($runs as $run)
                    <tr>
                        <td><span class="badge {{ $run->status }}">{{ ucfirst($run->status) }}</span></td>
                        <td>{{ $run->file_name ?? '-' }}@if($run->error)<div class="error">{{ $run->error }}</div>@endif</td>
                        <td>{{ $when($run->started_at) }}</td>
                        <td>{{ $run->started_at && $run->finished_at ? (int) $run->started_at->diffInSeconds($run->finished_at).' s' : '-' }}</td>
                        <td>{{ $size($run->size_bytes) }}</td>
                        <td>{{ $run->triggered_by }}</td>
                        <td class="actions">
                            @if($run->status === 'success')
                                <a class="btn" href="{{ route('db-backup.download', $run) }}">Download</a>
                            @elseif($run->status === 'failed')
                                <form method="post" action="{{ route('db-backup.retry', $run) }}">@csrf<button>Retry</button></form>
                            @endif
                            @if($run->status !== 'running')
                                <form method="post" action="{{ route('db-backup.destroy', $run) }}" data-confirm="Delete this backup and its file? This cannot be undone.">@csrf @method('delete')<button class="danger">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No backups here yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pages">
            @unless($runs->onFirstPage())<a class="btn" href="{{ $runs->previousPageUrl() }}">Previous</a>@endunless
            @if($runs->hasMorePages())<a class="btn" href="{{ $runs->nextPageUrl() }}">Next</a>@endif
        </div>
    </div>
</main>
<script>
    document.addEventListener('submit', function (e) {
        var question = e.target.getAttribute('data-confirm');
        if (question && !window.confirm(question)) { e.preventDefault(); }
    });
    setInterval(function () {
        if (document.hidden) { return; }
        fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok && !r.redirected ? r.text() : null; })
            .then(function (html) {
                var fresh = html && new DOMParser().parseFromString(html, 'text/html').getElementById('live');
                if (fresh) { document.getElementById('live').innerHTML = fresh.innerHTML; }
            })
            .catch(function () {});
    }, 5000);
</script>
</body>
</html>
```

### 3.12. `packages/db-backup/README.md`

Instructions for the package.

~~~markdown
# db-backup

Gzipped MySQL/MariaDB backups for Laravel, with a run history and a dashboard.

## Use

```bash
composer require vishalbhaidpatel20-arch/db-backup:@dev   # after adding the "path" repository
php artisan migrate
php artisan db:backup                                      # --path=DIR to write elsewhere
php artisan queue:work db-backup --queue=backups --timeout=960   # for "Back up now" on the dashboard
```

Settings: `php artisan vendor:publish --tag=db-backup-config`, then edit `config/db-backup.php`.

Schedule it in the app:

```php
Schedule::command('db:backup')->dailyAt(config('db-backup.schedule.daily_at'));
```

## Dashboard

`/db-backup`: counts by status, history, back up now, retry, download, delete. There is no restore.

It is open only in the `local` environment until the app says who may see it:

```php
Gate::define('viewDbBackup', fn ($user) => $user->isAdmin());
```

Add `auth` to `dashboard.middleware` so guests are sent to the login page. A backup holds all your data:
keep `path` outside `public/` and use HTTPS.

## Restore

```bash
gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME
```
~~~

## 4. Connect it to cRc

In the diffs, lines starting with `+` were added and lines starting with `-` were removed.

### 4.1. `config/db-backup.php`

New file with the settings for cRc. The prefix stays `crc`.

```php
<?php

/*
 | Settings of the db-backup package (packages/db-backup): `php artisan db:backup` and the /db-backup dashboard.
 | On the server the scheduler runs it daily (production only, see routes/console.php); on a Windows dev PC a Task
 | Scheduler task runs it (deploy/windows/install-tasks.ps1). The .env names are the ones cRc already used.
 */
return [
    // `?:` so an empty `CRC_BACKUP_PATH=` line (as in .env.example) still falls back to the default.
    'path' => env('CRC_BACKUP_PATH') ?: storage_path('backups'),
    // Existing backups are named crc-*.sql.gz: changing this would leave them on disk for ever.
    'prefix' => 'crc',
    'keep_days' => (int) env('CRC_BACKUP_KEEP_DAYS', 14),
    'mysqldump' => env('CRC_MYSQLDUMP') ?: 'mysqldump',
    'timeout' => 900,

    'queue' => [
        'connection' => 'db-backup',
        'name' => 'backups',
    ],

    // 1:00 PM India time.
    'schedule' => [
        'daily_at' => '13:00',
        'timezone' => 'Asia/Kolkata',
    ],

    // Who may open it: the viewDbBackup gate in AppServiceProvider (active admins).
    'dashboard' => [
        'path' => 'db-backup',
        'middleware' => ['web', 'auth', 'active'],
    ],
];
```

### 4.2. `config/crc.php`

Remove the old backup settings.

```diff
@@ -8,15 +8,4 @@
      */
     'per_page' => (int) env('CRC_PER_PAGE', 200),
 
-    /*
-     | Database backups (`php artisan crc:backup-db`): a gzipped mysqldump of the app database, written to `path` and
-     | pruned after `keep_days`. On the server the scheduler runs it daily (production only, see routes/console.php);
-     | on a Windows dev PC a Task Scheduler task runs it (deploy/windows/install-tasks.ps1).
-     */
-    'backup' => [
-        // `?:` so an empty `CRC_BACKUP_PATH=` line (as in .env.example) still falls back to the default.
-        'path' => env('CRC_BACKUP_PATH') ?: storage_path('backups'),
-        'keep_days' => (int) env('CRC_BACKUP_KEEP_DAYS', 14),
-        'mysqldump' => env('CRC_MYSQLDUMP') ?: 'mysqldump',
-    ],
 ];
```

### 4.3. `app/Providers/AppServiceProvider.php`

Allow active admins only.

```diff
@@ -2,6 +2,7 @@
 
 namespace App\Providers;
 
+use App\Models\User;
 use App\Repositories\Contracts\CalendarEventRepository;
 use App\Repositories\Contracts\CompanyRepository;
 use App\Repositories\Contracts\ContactRepository;
@@ -18,6 +19,7 @@
 use App\Repositories\EloquentProfileChangeRepository;
 use App\Repositories\EloquentTicketRepository;
 use App\Repositories\EloquentUserRepository;
+use Illuminate\Support\Facades\Gate;
 use Illuminate\Support\Facades\View;
 use Illuminate\Support\ServiceProvider;
 
@@ -50,6 +52,9 @@ public function register(): void
      */
     public function boot(): void
     {
+        // The backup dashboard (/db-backup, package db-backup) holds all the data: active admins only.
+        Gate::define('viewDbBackup', fn (User $user) => $user->isAdmin() && $user->isActive());
+
         // The sidebar's "Modules" panel lists every product module on each signed-in page.
         View::composer('partials.sidebar', fn ($view) => $view->with('sideModules', app(ContactRepository::class)->modules()));
     }
```

### 4.4. `app/Http/Controllers/SetupController.php`

Link Setup > Data Backup to the dashboard.

```diff
@@ -52,7 +52,7 @@ public function __invoke(Request $request): View
             ['title' => 'Data Administration', 'icon' => 'data', 'items' => [
                 ['label' => 'Import', 'url' => null],
                 ['label' => 'Export', 'url' => null],
-                ['label' => 'Data Backup', 'url' => null],
+                ['label' => 'Data Backup', 'url' => $link('db-backup.index', true)],
                 ['label' => 'Remove sample data', 'url' => null],
                 ['label' => 'Storage', 'url' => null],
                 ['label' => 'Recycle Bin', 'url' => null],
```

### 4.5. `routes/console.php`

Schedule the new command.

```diff
@@ -3,6 +3,7 @@
 use Illuminate\Foundation\Inspiring;
 use Illuminate\Support\Facades\Artisan;
 use Illuminate\Support\Facades\Schedule;
+use Laravel\Telescope\Telescope;
 
 Artisan::command('inspire', function () {
     $this->comment(Inspiring::quote());
@@ -13,11 +14,11 @@
 
 // Daily database backup on the server at 1:00 PM India time (07:30 UTC; the app itself runs in UTC). A dev PC runs it from
 // its own Task Scheduler task instead, so it is limited to production here (otherwise `schedule:work` on the PC would back up twice).
-Schedule::command('crc:backup-db')->dailyAt('13:00')->timezone('Asia/Kolkata')
+Schedule::command('db:backup')->dailyAt(config('db-backup.schedule.daily_at'))->timezone(config('db-backup.schedule.timezone'))
     ->environments('production')->withoutOverlapping()->onOneServer();
 
 // Telescope (dev PC only) keeps two days of entries so its table does not grow without end.
-if (app()->environment('local') && class_exists(\Laravel\Telescope\Telescope::class)) {
+if (app()->environment('local') && class_exists(Telescope::class)) {
     Schedule::command('telescope:prune --hours=48')->daily();
 }
 
```

### 4.6. `config/horizon.php`

Let Horizon run the backups queue on the server.

```diff
@@ -210,6 +210,15 @@
             'timeout' => 60,
             'nice' => 0,
         ],
+        // Backups asked for on /db-backup: their own connection (longer retry_after), one at a time.
+        'supervisor-backups' => [
+            'connection' => 'db-backup',
+            'queue' => ['backups'],
+            'maxProcesses' => 1,
+            'memory' => 128,
+            'tries' => 1,
+            'timeout' => 960,
+        ],
     ],
 
     'environments' => [
```

### 4.7. `database/sql/01_schema.sql`

Keep the SQL schema in step with the migration.

```diff
@@ -312,3 +312,19 @@ CREATE TABLE profile_change_requests (
   CONSTRAINT fk_pcr_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
   CONSTRAINT fk_pcr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (user_id) ON DELETE SET NULL
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
+
+-- 17. db_backup_runs (history of database backups, package db-backup) ---------------------------
+CREATE TABLE db_backup_runs (
+  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
+  status       VARCHAR(10)  NOT NULL DEFAULT 'pending',
+  file_name    VARCHAR(255) NULL,
+  size_bytes   BIGINT UNSIGNED NULL,
+  triggered_by VARCHAR(100) NOT NULL,
+  error        TEXT         NULL,
+  started_at   DATETIME     NULL,
+  finished_at  DATETIME     NULL,
+  created_at   DATETIME     NOT NULL,
+  PRIMARY KEY (id),
+  KEY db_backup_runs_status_index (status),
+  KEY db_backup_runs_created_at_index (created_at)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4.8. `database/sql/00_reset.sql`

Include the new table in the reset.

```diff
@@ -1,6 +1,6 @@
 -- OPTIONAL: wipes all 14 tables. Run manually only when you want a clean rebuild.
 SET FOREIGN_KEY_CHECKS = 0;
-DROP TABLE IF EXISTS profile_change_requests, calendar_events, notifications, follow_ups, interactions, ticket_comments, ticket_assignments,
+DROP TABLE IF EXISTS db_backup_runs, profile_change_requests, calendar_events, notifications, follow_ups, interactions, ticket_comments, ticket_assignments,
   tickets, user_companies, contact_modules, contact_profiles, contacts,
   message_templates, product_modules, companies, users;
 SET FOREIGN_KEY_CHECKS = 1;
```

### 4.9. `.env.example`

Update the comment.

```diff
@@ -67,7 +67,7 @@ AWS_USE_PATH_STYLE_ENDPOINT=false
 
 VITE_APP_NAME="${APP_NAME}"
 
-# Database backups (php artisan crc:backup-db). Server: /var/backups/crc and plain mysqldump.
+# Database backups (php artisan db:backup, dashboard /db-backup). Server: /var/backups/crc and plain mysqldump.
 CRC_BACKUP_PATH=
 CRC_BACKUP_KEEP_DAYS=14
 CRC_MYSQLDUMP=mysqldump
```

### 4.10. Delete the old command

```powershell
git rm app/Console/Commands/BackupDatabase.php
```

## 5. Deploy files

### 5.1. `deploy/windows/crc-backup-worker.cmd`

Worker for dashboard backups on your PC.

```bat
@echo off
rem cRc backup queue worker for a Windows dev PC: runs the backups asked for on /db-backup ("Back up now").
rem Separate from crc-worker.cmd because backups use their own queue connection (longer retry_after).
rem Started at logon by the "cRc backup worker" scheduled task (install-tasks.ps1). Output: storage\logs\backup.log.
setlocal
cd /d "%~dp0..\.."
if "%CRC_PHP%"=="" set "CRC_PHP=php"
:loop
"%CRC_PHP%" artisan queue:work db-backup --queue=backups --tries=1 --timeout=960 --sleep=5 --max-time=3600 >> "storage\logs\backup.log" 2>&1
timeout /t 5 /nobreak > nul
goto loop
```

### 5.2. `deploy/supervisor/crc-backup-worker.conf`

The same for a server without Horizon.

```ini
; Supervisor program for backups asked for on /db-backup, on a server WITHOUT Horizon (use beside crc-worker.conf).
; With Horizon (crc-horizon.conf) do not install this: Horizon runs the backups queue itself (config/horizon.php).
;
;   sudo cp deploy/supervisor/crc-backup-worker.conf /etc/supervisor/conf.d/
;   sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start crc-backup-worker

[program:crc-backup-worker]
command=php /var/www/crc/artisan queue:work db-backup --queue=backups --tries=1 --timeout=960 --sleep=5 --max-time=3600
directory=/var/www/crc
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=1000
redirect_stderr=true
stdout_logfile=/var/www/crc/storage/logs/backup-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
```

### 5.3. `deploy/windows/install-tasks.ps1`

Changes for the new command and worker.

```diff
@@ -1,8 +1,9 @@
 # Registers the cRc background tasks in Windows Task Scheduler for the current user (no admin rights needed).
 # This is the dev-PC stand-in for the server's cron line and Supervisor program:
 #   "cRc queue worker"  at logon, runs crc-worker.cmd     (php artisan queue:work, restarted in a loop)
+#   "cRc backup worker" at logon, runs crc-backup-worker.cmd (backups asked for on /db-backup)
 #   "cRc scheduler"     at logon, runs crc-scheduler.cmd  (php artisan schedule:work: calendar reminders every minute)
-#   "cRc DB backup"     daily at 13:00, runs crc-backup.cmd (php artisan crc:backup-db); if the PC was off, it runs at the next start
+#   "cRc DB backup"     daily at 13:00, runs crc-backup.cmd (php artisan db:backup); if the PC was off, it runs at the next start
 # Each runs hidden (conhost --headless), so no console window pops up. Logs: storage\logs\worker.log, scheduler.log, backup.log.
 #
 # Usage (from the cRc folder):   powershell -ExecutionPolicy Bypass -File deploy\windows\install-tasks.ps1
@@ -34,15 +35,18 @@ $atLogon = New-ScheduledTaskTrigger -AtLogOn -User $user
 
 Register-ScheduledTask -TaskName 'cRc queue worker' -Description 'cRc: php artisan queue:work (notifications queue)' `
     -Action (New-Action 'crc-worker.cmd') -Trigger $atLogon -Settings $longRunning -Principal $principal -Force | Out-Null
+Register-ScheduledTask -TaskName 'cRc backup worker' -Description 'cRc: php artisan queue:work db-backup (backups queue)' `
+    -Action (New-Action 'crc-backup-worker.cmd') -Trigger $atLogon -Settings $longRunning -Principal $principal -Force | Out-Null
 Register-ScheduledTask -TaskName 'cRc scheduler' -Description 'cRc: php artisan schedule:work (calendar reminders)' `
     -Action (New-Action 'crc-scheduler.cmd') -Trigger $atLogon -Settings $longRunning -Principal $principal -Force | Out-Null
-Register-ScheduledTask -TaskName 'cRc DB backup' -Description 'cRc: php artisan crc:backup-db (daily gzipped mysqldump)' `
+Register-ScheduledTask -TaskName 'cRc DB backup' -Description 'cRc: php artisan db:backup (daily gzipped mysqldump)' `
     -Action (New-Action 'crc-backup.cmd') -Trigger (New-ScheduledTaskTrigger -Daily -At $BackupTime) -Settings $daily `
     -Principal $principal -Force | Out-Null
 
 if (-not $NoStart) {
     Start-ScheduledTask -TaskName 'cRc queue worker'
     Start-ScheduledTask -TaskName 'cRc scheduler'
+    Start-ScheduledTask -TaskName 'cRc backup worker'
 }
 
 Get-ScheduledTask -TaskName 'cRc *' | Select-Object TaskName, State | Format-Table -AutoSize
```

### 5.4. `deploy/windows/uninstall-tasks.ps1`

Changes for the new command and worker.

```diff
@@ -12,7 +12,7 @@ foreach ($loop in $loops) {
     Stop-Process -Id $loop.ProcessId -Force -ErrorAction SilentlyContinue
 }
 
-foreach ($name in 'cRc queue worker', 'cRc scheduler', 'cRc DB backup') {
+foreach ($name in 'cRc queue worker', 'cRc backup worker', 'cRc scheduler', 'cRc DB backup') {
     if (Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue) {
         Stop-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
         Unregister-ScheduledTask -TaskName $name -Confirm:$false
```

### 5.5. `deploy/windows/crc-backup.cmd`

Changes for the new command and worker.

```diff
@@ -6,5 +6,5 @@ setlocal
 cd /d "%~dp0..\.."
 if "%CRC_PHP%"=="" set "CRC_PHP=php"
 echo [%date% %time%] >> "storage\logs\backup.log"
-"%CRC_PHP%" artisan crc:backup-db >> "storage\logs\backup.log" 2>&1
+"%CRC_PHP%" artisan db:backup >> "storage\logs\backup.log" 2>&1
 exit /b %errorlevel%
```

### 5.6. `deploy/cron/crc.cron`

Changes for the new command and worker.

```diff
@@ -1,6 +1,6 @@
 # cRc scheduler for the Linux server (EC2). One line runs every scheduled task in routes/console.php:
 #   - crc:send-reminders  every minute (calendar reminders for people who are not in the app)
-#   - crc:backup-db       daily at 1:00 PM India time = 07:30 UTC (production only; gzipped mysqldump, pruned after CRC_BACKUP_KEEP_DAYS)
+#   - db:backup           daily at 1:00 PM India time = 07:30 UTC (production only; gzipped mysqldump, pruned after CRC_BACKUP_KEEP_DAYS)
 #
 # Install as the app user (the same user as Supervisor's `user=`, e.g. www-data):
 #   sudo crontab -u www-data deploy/cron/crc.cron      # replaces that user's crontab
```

## 6. Install

Edit `composer.json` by hand, because the Windows command line can drop the `^` character:

### 6.1. `composer.json`

`laravel/boost` was already installed but not listed, so it is added to keep it.

```diff
@@ -5,14 +5,19 @@
     "description": "The skeleton application for the Laravel framework.",
     "keywords": ["laravel", "framework"],
     "license": "MIT",
+    "repositories": [
+        { "type": "path", "url": "packages/db-backup" }
+    ],
     "require": {
         "php": "^8.3",
         "laravel/framework": "^13.17",
         "laravel/horizon": "^5.51",
-        "laravel/tinker": "^3.0"
+        "laravel/tinker": "^3.0",
+        "vishalbhaidpatel20-arch/db-backup": "^1.0"
     },
     "require-dev": {
         "fakerphp/faker": "^1.23",
+        "laravel/boost": "^2.11",
         "laravel/pail": "^1.2.5",
         "laravel/pao": "^1.0.6",
         "laravel/pint": "^1.27",
```

Then install:

```powershell
composer update vishalbhaidpatel20-arch/db-backup laravel/boost --minimal-changes --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
```

Check that the command and the five routes exist:

```powershell
php artisan list db
```

```powershell
php artisan route:list --path=db-backup
```

## 7. Tests

### 7.1. `tests/Feature/BackupDatabaseTest.php`

The old test now uses the new names, plus one prefix test.

```diff
@@ -6,10 +6,11 @@
 use Illuminate\Process\PendingProcess;
 use Illuminate\Support\Facades\File;
 use Illuminate\Support\Facades\Process;
+use VishalPatel\DbBackup\Models\BackupRun;
 
 beforeEach(function () {
     $this->dir = storage_path('framework/testing/backups-'.uniqid());
-    config(['crc.backup.path' => $this->dir, 'crc.backup.keep_days' => 14, 'crc.backup.mysqldump' => 'mysqldump']);
+    config(['db-backup.path' => $this->dir, 'db-backup.keep_days' => 14, 'db-backup.mysqldump' => 'mysqldump']);
 });
 
 afterEach(function () {
@@ -33,7 +34,7 @@ function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): voi
 test('it writes a gzipped dump and removes the plain file', function () {
     fakeDump("CREATE TABLE tickets (ticket_id int);\n");
 
-    $this->artisan('crc:backup-db')->assertSuccessful();
+    $this->artisan('db:backup')->assertSuccessful();
 
     $files = File::files($this->dir);
     expect($files)->toHaveCount(1);
@@ -45,7 +46,7 @@ function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): voi
     config(['database.connections.'.config('database.default').'.password' => 's3cret-pw']);
     fakeDump();
 
-    $this->artisan('crc:backup-db')->assertSuccessful();
+    $this->artisan('db:backup')->assertSuccessful();
 
     Process::assertRan(function (PendingProcess $process) {
         return ! str_contains(implode(' ', (array) $process->command), 's3cret-pw')
@@ -58,7 +59,7 @@ function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): voi
 test('a failed dump leaves no file and fails', function () {
     fakeDump(exit: 2);
 
-    $this->artisan('crc:backup-db')->assertFailed();
+    $this->artisan('db:backup')->assertFailed();
 
     expect(File::files($this->dir))->toBe([]);
 });
@@ -76,7 +77,7 @@ function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): voi
     touch($foreign, now()->subDays(30)->getTimestamp());
     fakeDump();
 
-    $this->artisan('crc:backup-db')->assertSuccessful();
+    $this->artisan('db:backup')->assertSuccessful();
 
     $this->assertFileDoesNotExist($old);
     expect($recent)->toBeFile();
@@ -87,10 +88,21 @@ function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): voi
 
 test('the daily backup is scheduled for production only', function () {
     $event = collect(app(Schedule::class)->events())
-        ->first(fn ($e) => str_contains($e->command ?? '', 'crc:backup-db'));
+        ->first(fn ($e) => str_contains($e->command ?? '', 'db:backup'));
 
-    expect($event)->not->toBeNull('crc:backup-db is not scheduled');
+    expect($event)->not->toBeNull('db:backup is not scheduled');
     expect($event->expression)->toBe('0 13 * * *');
     expect($event->timezone)->toBe('Asia/Kolkata');
     expect($event->environments)->toBe(['production']);
 });
+
+test('a custom prefix names the file and is recorded in the history', function () {
+    config(['db-backup.prefix' => 'shop']);
+    fakeDump();
+
+    $this->artisan('db:backup')->assertSuccessful();
+
+    $run = BackupRun::sole();
+    expect($run->file_name)->toMatch('/^shop-\d{8}-\d{6}\.sql\.gz$/')
+        ->and($run->only('status', 'triggered_by'))->toBe(['status' => 'success', 'triggered_by' => 'command']);
+});
```

### 7.2. `tests/Feature/BackupDashboardTest.php`

Tests for the dashboard.

```php
<?php

namespace Tests\Feature\BackupDashboardTest;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use VishalPatel\DbBackup\Jobs\RunBackup;
use VishalPatel\DbBackup\Models\BackupRun;

beforeEach(function () {
    $this->dir = storage_path('framework/testing/backups-'.uniqid());
    config(['db-backup.path' => $this->dir]);
    $this->admin = User::factory()->admin()->create();
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

/** A history row, with its file on disk when it has one. */
function backupRun(array $values = []): BackupRun
{
    $run = BackupRun::create($values + ['status' => 'success', 'triggered_by' => 'command', 'file_name' => 'crc-20260101-010000.sql.gz', 'finished_at' => now()]);

    if ($run->file_name) {
        File::ensureDirectoryExists(test()->dir);
        file_put_contents(test()->dir.'/'.$run->file_name, 'backup');
    }

    return $run;
}

test('only an active admin reaches the dashboard and its actions', function (string $method, string $route) {
    $run = backupRun(['status' => 'failed']);
    $url = route($route, in_array($route, ['db-backup.index', 'db-backup.store']) ? [] : [$run]);

    $this->call($method, $url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->call($method, $url)->assertForbidden();

    expect(BackupRun::count())->toBe(1);
})->with([
    ['GET', 'db-backup.index'],
    ['POST', 'db-backup.store'],
    ['POST', 'db-backup.retry'],
    ['GET', 'db-backup.download'],
    ['DELETE', 'db-backup.destroy'],
]);

test('it lists backups and filters them by status', function () {
    backupRun();
    backupRun(['status' => 'failed', 'file_name' => null, 'error' => 'Access denied for backup']);

    $this->actingAs($this->admin)->get(route('db-backup.index'))
        ->assertOk()->assertSee('crc-20260101-010000.sql.gz')->assertSee('Access denied for backup');

    $this->get(route('db-backup.index', ['status' => 'failed']))
        ->assertSee('Access denied for backup')->assertDontSee('crc-20260101-010000.sql.gz');
});

test('it warns when there is no recent backup or a backup is left waiting', function () {
    backupRun(['status' => 'pending', 'file_name' => null])->forceFill(['created_at' => now()->subMinutes(5)])->save();

    $this->actingAs($this->admin)->get(route('db-backup.index'))
        ->assertSee('No successful backup in the last 24 hours.')
        ->assertSee('Is the backup queue worker running?');
});

test('back up now queues one pending backup on the backup connection', function () {
    Queue::fake();

    $this->actingAs($this->admin)->post(route('db-backup.store'))->assertRedirect(route('db-backup.index'));
    $this->post(route('db-backup.store'))->assertSessionHas('db-backup.error');

    expect(BackupRun::sole()->only('status', 'triggered_by'))->toBe(['status' => 'pending', 'triggered_by' => $this->admin->full_name]);
    Queue::assertPushedOn('backups', RunBackup::class, fn (RunBackup $job) => $job->connection === 'db-backup');
    Queue::assertCount(1);
});

test('the queued job makes the backup and records it', function () {
    Process::fake(function ($process) {
        foreach ($process->command as $arg) {
            if (str_starts_with($arg, '--result-file=')) {
                file_put_contents(substr($arg, 14), 'CREATE TABLE t (x int);');
            }
        }

        return Process::result();
    });

    $this->actingAs($this->admin)->post(route('db-backup.store'));

    $run = BackupRun::sole();
    expect($run->status)->toBe('success')
        ->and($run->size_bytes)->toBeGreaterThan(0)
        ->and($this->dir.'/'.$run->file_name)->toBeFile();
});

test('a failed dump is recorded with its error', function () {
    Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));

    $this->actingAs($this->admin)->post(route('db-backup.store'));

    expect(BackupRun::sole()->only('status', 'error'))->toBe(['status' => 'failed', 'error' => 'Access denied']);
});

test('retry queues a new backup for a failed one only', function () {
    Queue::fake();

    $this->actingAs($this->admin)->post(route('db-backup.retry', backupRun()))->assertStatus(409);
    $this->post(route('db-backup.retry', backupRun(['status' => 'failed', 'file_name' => null])));

    Queue::assertCount(1);
    expect(BackupRun::where('status', 'pending')->count())->toBe(1);
});

test('a backup stuck in running is marked failed', function () {
    $run = backupRun(['status' => 'running', 'file_name' => null, 'started_at' => now()->subHour()]);

    $this->actingAs($this->admin)->get(route('db-backup.index'));

    expect($run->fresh()->status)->toBe('failed');
});

test('a successful backup can be downloaded', function () {
    $run = backupRun();

    $this->actingAs($this->admin)->get(route('db-backup.download', $run))->assertDownload($run->file_name);
});

test('a file name this package did not write is never downloaded or deleted', function () {
    File::ensureDirectoryExists($this->dir);
    $run = backupRun(['file_name' => 'notes.txt']);

    $this->actingAs($this->admin)->get(route('db-backup.download', $run))->assertNotFound();
    $this->delete(route('db-backup.destroy', $run));

    expect($this->dir.'/notes.txt')->toBeFile();
    $this->assertModelMissing($run);
});

test('delete removes the file and the record but not a running backup', function () {
    $done = backupRun();
    $running = backupRun(['status' => 'running', 'file_name' => null, 'started_at' => now()]);

    $this->actingAs($this->admin)->delete(route('db-backup.destroy', $done));
    $this->delete(route('db-backup.destroy', $running))->assertSessionHas('db-backup.error');

    $this->assertModelMissing($done);
    $this->assertModelExists($running);
    $this->assertFileDoesNotExist($this->dir.'/'.$done->file_name);
});
```

Format and run:

```powershell
vendor/bin/pint --dirty
```

```powershell
php artisan test
```

Result when this was built: **665 tests, all passed**.

## 8. Documentation changes

These files were updated to mention the package: `CLAUDE.md`, `docs/features.md`, `../README.md`, `../docs/planning/implementation-plan.md`, `tech-stack.md` and `crm-implementation-plan.md`. To see the changes:

```powershell
git diff HEAD -- "*.md" ../README.md ../docs
```

## 9. Check it in the browser

1. Ran the app against a temporary database (`crc_preview`), never `crc`.
2. Logged in as a test admin and opened `/db-backup`.
3. Clicked **Back up now** and saw a successful backup.
4. Checked the page at 320px wide, then made the cards smaller.
5. Stopped the server and removed the temporary database.

## 10. Turn it on

Add the table:

```powershell
php artisan migrate
```

Install the Windows tasks (queue worker, backup worker, scheduler, daily backup):

```powershell
powershell -ExecutionPolicy Bypass -File deploy\windows\install-tasks.ps1
```

Make one backup and open `/db-backup`:

```powershell
php artisan db:backup
```

## 11. Problems met and fixes

| Problem | Fix |
|---|---|
| `composer` not found in Git Bash | Use PowerShell |
| Horizon needs extensions Windows lacks | Add `--ignore-platform-req` |
| `^` lost from the version | Edit `composer.json` by hand |
| `composer.json` "Permission denied" | Run again |
| Composer removed `laravel/boost` | Restore `composer.lock` and list Boost under `require-dev` |
| PHP `intl` extension missing | A small file size formatter in the view |

## 12. Still to do

- Click **Back up now** on the real app, to check the backup worker.
- Restore a backup into an empty test database.
- Test Horizon and Supervisor on the server.
- Copy backups off the server (for example to S3).
- Commit the work.
