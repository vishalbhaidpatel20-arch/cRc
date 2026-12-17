<?php

namespace Tests\Feature\BackupDatabaseTest;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use VishalPatel\DbBackup\Models\BackupRun;

beforeEach(function () {
    $this->dir = storage_path('framework/testing/backups-'.uniqid());
    config(['db-backup.path' => $this->dir, 'db-backup.keep_days' => 14, 'db-backup.mysqldump' => 'mysqldump']);
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

/** Fakes mysqldump: writes $sql to the --result-file it was given and exits with $exit. */
function fakeDump(string $sql = "CREATE TABLE t (x int);\n", int $exit = 0): void
{
    Process::fake(function (PendingProcess $process) use ($sql, $exit) {
        foreach ((array) $process->command as $arg) {
            if ($exit === 0 && str_starts_with($arg, '--result-file=')) {
                file_put_contents(substr($arg, strlen('--result-file=')), $sql);
            }
        }

        return Process::result(errorOutput: $exit ? 'Access denied' : '', exitCode: $exit);
    });
}

test('it writes a gzipped dump and removes the plain file', function () {
    fakeDump("CREATE TABLE tickets (ticket_id int);\n");

    $this->artisan('db:backup')->assertSuccessful();

    $files = File::files($this->dir);
    expect($files)->toHaveCount(1);
    expect($files[0]->getFilename())->toMatch('/^crc-\d{8}-\d{6}\.sql\.gz$/');
    expect(gzdecode(file_get_contents($files[0]->getPathname())))->toBe("CREATE TABLE tickets (ticket_id int);\n");
});

test('the password goes in the environment not the command line', function () {
    config(['database.connections.'.config('database.default').'.password' => 's3cret-pw']);
    fakeDump();

    $this->artisan('db:backup')->assertSuccessful();

    Process::assertRan(function (PendingProcess $process) {
        return ! str_contains(implode(' ', (array) $process->command), 's3cret-pw')
            && ($process->environment['MYSQL_PWD'] ?? null) === 's3cret-pw'
            && in_array('--single-transaction', (array) $process->command, true)
            && in_array('--triggers', (array) $process->command, true);
    });
});

test('a failed dump leaves no file and fails', function () {
    fakeDump(exit: 2);

    $this->artisan('db:backup')->assertFailed();

    expect(File::files($this->dir))->toBe([]);
});

test('old backups are pruned but recent and foreign files are kept', function () {
    File::ensureDirectoryExists($this->dir);
    $old = $this->dir.'/crc-20200101-020000.sql.gz';
    $recent = $this->dir.'/crc-20200102-020000.sql.gz';
    $foreign = $this->dir.'/notes.sql.gz';
    foreach ([$old, $recent, $foreign] as $file) {
        file_put_contents($file, 'x');
    }
    touch($old, now()->subDays(15)->getTimestamp());
    touch($recent, now()->subDays(3)->getTimestamp());
    touch($foreign, now()->subDays(30)->getTimestamp());
    fakeDump();

    $this->artisan('db:backup')->assertSuccessful();

    $this->assertFileDoesNotExist($old);
    expect($recent)->toBeFile();
    expect($foreign)->toBeFile();
    expect(File::files($this->dir))->toHaveCount(3);
    // recent + foreign + the new backup
});

test('the daily backup is scheduled for production only', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command ?? '', 'db:backup'));

    expect($event)->not->toBeNull('db:backup is not scheduled');
    expect($event->expression)->toBe('0 13 * * *');
    expect($event->timezone)->toBe('Asia/Kolkata');
    expect($event->environments)->toBe(['production']);
});

test('a custom prefix names the file and is recorded in the history', function () {
    config(['db-backup.prefix' => 'shop']);
    fakeDump();

    $this->artisan('db:backup')->assertSuccessful();

    $run = BackupRun::sole();
    expect($run->file_name)->toMatch('/^shop-\d{8}-\d{6}\.sql\.gz$/')
        ->and($run->only('status', 'triggered_by'))->toBe(['status' => 'success', 'triggered_by' => 'command']);
});
