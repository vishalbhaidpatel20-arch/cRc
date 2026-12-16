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
