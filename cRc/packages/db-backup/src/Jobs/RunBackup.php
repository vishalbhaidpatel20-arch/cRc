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
