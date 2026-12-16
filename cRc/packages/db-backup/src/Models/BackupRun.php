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
