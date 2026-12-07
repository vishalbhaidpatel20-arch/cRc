# cRc: Client Support Desk

An internal support desk built with Laravel. A software company uses it to track its client companies, the client
employees it talks to (contacts), support tickets and every conversation with them. Clients never log in; admins and
support agents do.

## Features

- **Roles:** admins manage everything; agents see only the tickets assigned to them and the companies and contacts behind them.
- **Companies and contacts**, with logos, filters and a full conversation history per contact.
- **Tickets** with priorities, due dates, a forward-only status flow and an assignment history.
- **Conversation log** (calls, emails, WhatsApp, meetings) with reusable message templates.
- **Dashboards:** summary cards, an unassigned queue with inline assign, workload per agent and daily team progress.
- **Notifications** sent by queued jobs, a calendar with reminders, and global search.
- **CRM Desk** module (in progress).

## Tech stack

Laravel 13, PHP 8.3, MariaDB, Blade, React + AG Grid (data grids), Pest (tests), Laravel Horizon and Telescope.

## Project layout

- [`cRc/`](cRc): the Laravel application
- [`project-scope.md`](project-scope.md), [`implementation-plan.md`](implementation-plan.md), [`tech-stack.md`](tech-stack.md): Support Desk planning documents
- [`crm-implementation-plan.md`](crm-implementation-plan.md): plan for the CRM Desk module

## Requirements

- PHP 8.3+ and Composer
- MariaDB 10.4+
- Node.js and npm (to build the data grid)

## Setup

```bash
cd cRc
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty database, then in `.env` set `DB_CONNECTION=mysql` (`.env.example` says `sqlite`, which this app cannot
use) and uncomment `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. Then:

```bash
php artisan migrate
npm install
npm run build        # the data grid (Vite + React + AG Grid); public/build is not in git
php artisan serve
```

Sample data (every sample user's password is `password`; the admin is `anita@support.example`):

```bash
mysql -u root -p crc < database/sql/03_seed.sql    # use your database name
```

There is no public sign-up: admins create agent accounts.

### If the tables show as long plain lists

The data grid did not load. Either run `npm run build`, or, if `cRc/public/hot` exists while `npm run dev` is not
running, delete that file. Then reload with Ctrl+F5.

## Background work

Notifications are sent by queued jobs, and calendar reminders run from the scheduler:

```bash
php artisan queue:work --queue=notifications,default --tries=3
php artisan schedule:work
```

On a server, run the worker under Supervisor (`cRc/deploy/supervisor/`) and add the cron line in `cRc/deploy/cron/crc.cron`.
Database backups: `php artisan crc:backup-db`.

## Tests

Every test is written in [Pest](https://pestphp.com) (649 tests). The tests run on their own database, `crc_test`, so
the `crc` data is never touched. Create it once:

```sql
CREATE DATABASE crc_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then, from `cRc/`:

```bash
php artisan test                    # all tests
vendor/bin/pest tests/Feature       # one folder
php artisan test --testdox          # with test names
```

`tests/Pest.php` gives every test the app's `Tests\TestCase` and a fresh database (`RefreshDatabase`).
The data each test uses is listed in [`cRc/e2e-test.md`](cRc/e2e-test.md).

## Author

**Vishal Patel**: [@vishalbhaidpatel20-arch](https://github.com/vishalbhaidpatel20-arch)
