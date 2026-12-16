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
