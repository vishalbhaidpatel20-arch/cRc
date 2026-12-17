 <?php

/*
 | Settings of the db-backup package (repository laravel-db-backup): `php artisan db:backup` and the /db-backup dashboard.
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
