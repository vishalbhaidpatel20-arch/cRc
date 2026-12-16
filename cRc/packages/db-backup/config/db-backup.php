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
