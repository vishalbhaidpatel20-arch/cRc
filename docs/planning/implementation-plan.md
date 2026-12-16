# Implementation Plan: Client Support Desk (cRc)

Do each milestone only after the previous one works. Updated 7 December 2026.

| Milestone | Status |
|---|---|
| 1 Project, login, roles | Done |
| 2 Companies and contacts, admin creates agents | Done |
| 3 Tickets and agent-only visibility | Done |
| 4 Conversation log and message templates | Done |
| 5 Admin dashboard | Done |
| 6 Deploy | **Next** |

## Milestone 1: Project, login, roles (done)
Laravel app in `cRc/` with its own Blade login, `admin` and `agent` roles and an `active` check that signs out
deactivated users.

## Milestone 2: Companies and contacts (done)
Company and contact lists, detail pages and pop-up forms. Only admins create agent accounts.

## Milestone 3: Tickets and agent-only visibility (done)
Tickets with priority, due date and a forward-only status; a global scope and `TicketPolicy`; admin-only assign with an
assignment history and an in-app alert. Guessing another agent's ticket URL gives "not found".

## Milestone 4: Conversations and templates (done)
Append-only conversation log from the ticket and contact pages, with templates that fill in the contact and ticket.

## Milestone 5: Dashboard (done)
Summary cards, unassigned queue with inline assign and workload per agent.

## Added after Milestone 5 (done)
Calendar with reminders, team progress, agent profiles, My profile with approval, call and email from the contact page,
global search, Setup page, company logos, phone layout, pins, queued notifications, database backups, Horizon,
Telescope, and a CRM Desk dashboard with sample data. The follow-up system was removed on 28 November 2026.

## Milestone 6: Deploy (next)
- Provision EC2 (Nginx, PHP-FPM, MariaDB or RDS, Redis), set the production `.env`, enable HTTPS.
- On every deploy: `composer install --no-dev`, `npm run build` (`public/build` is not in git),
  `php artisan migrate --force`, `php artisan horizon:terminate`.
- **Queue:** notifications are queued jobs, so a worker must always run. Set `QUEUE_CONNECTION=redis` and run Horizon
  under Supervisor (`cRc/deploy/supervisor/crc-horizon.conf`). Without Redis, use `crc-worker.conf` instead (never
  both) and run `php artisan queue:restart` on each deploy. Watch `php artisan queue:failed`.
- **Scheduler:** install the cron line in `cRc/deploy/cron/crc.cron`
  (`sudo crontab -u www-data deploy/cron/crc.cron`). It sends calendar reminders and runs the backup.
- **Backups:** `php artisan db:backup` runs daily at 1:00 PM India time (07:30 UTC) in production and keeps 14 days
  in `CRC_BACKUP_PATH` (for example `/var/backups/crc`). Still to do: copy them off the server (S3) and verify a restore.
- **Backup dashboard:** `/db-backup` (admins only). Without Horizon, also install
  `cRc/deploy/supervisor/crc-backup-worker.conf`.
- **Mail:** set the SMTP settings in `.env`; with `MAIL_MAILER=log` no email is delivered.

**Done when:** the team uses it in production and a backup restore has been verified.

## After deployment
The CRM Desk has its own plan: `crm-implementation-plan.md`.

## Decisions made
- After reassignment the old agent loses access; the history keeps the record.
- Agents see only the contacts of companies they have a ticket with (this replaced "agents see all contacts").
- Notifications are in-app only.
