# Tech Stack: Client Support Desk (cRc)

| Layer | Choice | Notes |
|-------|--------|-------|
| Language | PHP 8.3+ | |
| Framework | **Laravel 13** | Migrations, policies, notifications, queues |
| Pages | **Blade** templates with CSS in the layout | No Filament and no starter kit |
| Browser scripts | Plain JavaScript in `public/js` | No build step; every form and link also works without it |
| Data tables | **React + AG Grid**, built by Vite | Only `resources/js/grid.jsx`; run `npm run build` |
| Database | **MariaDB 10.4** | Trigger, CHECK and FULLTEXT indexes (cannot run on SQLite) |
| Authorization | Global scopes + policies | One place for the agent visibility rule |
| Notifications | Laravel database notifications, sent by queued jobs | In-app only |
| Queue | Database queue on the dev PC; Redis + **Horizon** on the server | |
| Debugging | **Telescope** (dev only, admins) | |
| Local dev | PHP and Composer (Herd), XAMPP MariaDB, Windows Task Scheduler for the worker | |
| Hosting | **AWS EC2** (Nginx, PHP-FPM, MariaDB or RDS) | Planned, not deployed yet |
| Backups | `php artisan db:backup` (own package `db-backup`, dashboard `/db-backup`) | Copy to S3 still to do |
| Testing | **Pest 4** | Separate `crc_test` database |
| Version control | Git + GitHub | Repository root is `CDM/` |

## Key design rules
- Role is stored on `users.role` (`admin` or `agent`), plus `is_active`.
- Agents' access comes from their assigned tickets: `Ticket` scope and `TicketPolicy`, and `App\Support\AgentAccess`
  for companies, contacts and conversations.
- Users, companies and contacts are never hard-deleted.
- Forms are checked by Form Requests; data is read and written through repositories.
- The ticket queue is ordered by priority, then age.
- Secrets live in `.env`, never in git.

## Core tables
`users`, `companies`, `contacts`, `contact_profiles`, `product_modules`, `contact_modules`, `user_companies`,
`tickets`, `ticket_assignments`, `ticket_comments`, `interactions`, `message_templates`, `notifications`,
`calendar_events`, `profile_change_requests`. (`follow_ups` is kept for old data but not used.)
