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
