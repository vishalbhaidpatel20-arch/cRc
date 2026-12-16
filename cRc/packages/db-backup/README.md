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
