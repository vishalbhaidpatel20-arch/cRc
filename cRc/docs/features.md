# Feature notes: profile, contacts, calendar, notifications, search, setup and others

Part of the project instructions in [`CLAUDE.md`](../CLAUDE.md). Paths are relative to `cRc/`.

## Contents

- [My profile](#my-profile)
- [Contact page](#contact-page)
- [Call and email](#call-and-email)
- [Message templates](#message-templates)
- [Company logo](#company-logo)
- [Calendar](#calendar)
- [Notifications](#notifications)
- [Queue and background workers](#queue-and-background-workers)
- [Global search](#global-search)
- [Setup page](#setup-page)
- [Telescope](#telescope)

## My profile

`AccountController`, `/account`, for everyone. Opened from the name in the header, or "My profile" in the phone menu. Tests: `ProfileTest`, `ProfileApprovalTest`.

### Behaviour

- "My profile" shows your details already in a form: no separate page and no separate "edit" option (user's wish).
- `public/js/profile.js` puts the `data-region="profile"` block and flash of `/account` into the `#me-modal` pop-up. `/account` stays as the no-JavaScript page.
- The header name is `data-sync`, so it updates after saving.

### What can be changed (`UpdateProfileRequest`)

- Your **own** name, email, phone, WhatsApp, designation, department and password.
- A new email or password needs the current password.
- Role, active flag and company access cannot be changed here.
- Agents can also delete their account here; admins cannot.

### Approval (user's rule)

| Who | Details | Password |
|---|---|---|
| Admin | Saved at once | Saved at once |
| Agent | Saved only after an admin approves | Saved at once (current password needed) |

- Parts: `profile_change_requests`, `App\Services\ProfileChanges`, `/admin/profile-requests` (a button with a count on the Users page).
- Notifications go both ways.
- One waiting request per agent. Resending makes a **new** row, so an admin never approves unseen values.

## Contact page

`contacts/show`, in two columns:

| Left | Right |
|---|---|
| Details, module tags, "Prefers" | Log form above the history |

- Product modules (`product_modules`) are managed by admins under `/admin/modules` and ticked per contact in the contact form.
- The contact's best time to reach is stored in `contact_profiles.preferred_time`.
- The template picker fills the message box with a few lines of JavaScript (all templates are rendered server-side into `data-` attributes). A `<noscript>` form falls back to `?template=ID`.
- Channel display names come from `Interaction::channelLabel()`.

## Call and email

`contacts/_reach`, active contacts only. Test: `ContactReachTest`.

### Call

"Call" dials (`tel:`) **and** opens "Save this call". A browser cannot know whether a call happened, so the person writes it and saves. Cancel saves nothing.

### Email

"Email" opens a compose pop-up. `POST /contacts/{contact}/email` (`ContactEmailRequest`, `ContactMessage`, throttled):

- sends at once (not queued) to the contact's stored address, with reply-to set to the sender;
- logs only after the message has gone;
- refuses unfilled template fields.

With `MAIL_MAILER=log` nothing is delivered, and both the status message and the log entry say so. Real sending needs SMTP settings in `.env` (see `.env.example`).

### Other links

WhatsApp and the agent profile links are plain links.

A pop-up submit must not fill the log panel: `conversation-panel` ignores old input and errors when `old('_modal')` is set.

## Message templates

- Admins manage them; agents only use active ones.
- Placeholders are a fixed whitelist (`MessageTemplate::PLACEHOLDERS`: `name`, `company`, `ticket_no`, `ticket_title`, `agent_name`).
- `TemplateRenderer` fills them by plain text substitution. Nothing is evaluated.
- A template by itself sends nothing.
- In Blade, never write a literal double-brace pair inside an echo: use `MessageTemplate::token('name')`.

## Company logo

Optional `companies.logo_path` (migration `2026_11_25_000001`, mirrored in `01_schema.sql`).

- **Upload:** in the company create/edit form. PNG, JPG or WebP, max 2 MB, **no SVG**. Upload forms need `enctype="multipart/form-data"` (the `<x-modal>` form has it).
- **Storage:** private default disk, under `company-logos/`.
- **Serving:** only by `GET /companies/{company}/logo` (`companies.logo`). Login is required and the Company scope applies, so an agent gets a 404 for a company they do not work with.
- **Display:** `partials.company-logo` (falls back to a coloured initial). `Company::logoUrl()` gives the URL.
- Replacing or removing (`remove_logo` checkbox) deletes the old file.

## Calendar

`CalendarController`, `/calendar`, a calendar icon beside the bell, for everyone.

### What it shows

A month grid with:

- tickets by due date (overdue in red; agents see only their own, through the `Ticket` scope);
- the user's own **private** plans.

Plans (`calendar_events`) have a title, notes, `start_at` (UTC), all-day, `remind_minutes`, `reminded_at` and status. Every query and change goes through the signed-in user. Everyone else gets a 404, admins included.

Regions: `cal-stats`, `cal-main` (grid), `cal-agenda` (selected day, one edit pop-up per plan), `cal-overdue`.

### Time zones

The server runs in UTC. `App\Support\UserTime` reads the browser's zone from the `crc_tz` cookie or the hidden `tz` field.

- `public/js/notifications.js` writes them.
- The cookie is excluded from encryption in `bootstrap/app.php`.
- Aliases such as `Asia/Calcutta` are accepted. An unknown zone falls back to UTC and never blocks saving.

### Reminders

`App\Services\EventReminders::sendDue()` sends one `EventReminder` notification per plan once start minus `remind_minutes` has passed.

- The plan is claimed with `UPDATE ... WHERE reminded_at IS NULL`, so it is never sent twice.
- Stale ones are marked quietly.
- It runs from the bell poll (`GET /notifications/feed`, every 20 s), from `/notifications`, and from `php artisan crc:send-reminders` (scheduled every minute in `routes/console.php`).
- On the server, add the cron line `* * * * * php artisan schedule:run`, so people who are not in the app are reminded too.

A reminder toast is amber, stays 15 s and is clickable. It also shows on the first poll when it has just come due. The feed gives each toast its kind, URL and age.

Schema: migration `2026_11_04_000015`, mirrored in `database/sql/01_schema.sql`, `00_reset.sql` and `03_seed.sql` (20 sample plans).

## Notifications

In-app only (database channel).

| Type | Sent when | Who is told |
|---|---|---|
| `TicketAssigned` | An admin assigns a ticket | The agent |
| `TicketCompleted` | An agent resolves the ticket they hold | The admin who made the latest assignment to them, else every active admin (`App\Services\TicketCompletion`) |
| `EventReminder` | A calendar plan is due | The plan's owner |

### Header bell

`partials/notification-bell`, `public/js/notifications.js`.

- Unread badge, a dropdown of the latest 8, and a toast for a new one.
- Polls `GET /notifications/feed` every 20 s and after every in-place page update (`partial:updated`).

### Routes

| Route | Does |
|---|---|
| `/notifications` | The full list (a grid) |
| `GET /notifications/{id}/open` | Marks one read and goes to its ticket |
| `POST /notifications/read` | Marks all read |

### Access rules

- Everything goes through `$request->user()->notifications()`, so a user only ever reaches their own.
- Text comes from `App\Support\NotificationPresenter`, where agent-only visibility also applies: if the agent no longer has the ticket, show only its number, never the title, and opening goes to the ticket list.

**New type:** add a class, a case in the presenter and a test.

## Queue and background workers

Notifications are sent by queued jobs in `app/Jobs`, on the `notifications` queue: `SendTicketAssignedNotification`, `SendTicketCompletedNotification`, `SendEventReminderNotification`.

### Job rules

- `ShouldBeUnique`, 3 tries, backoff 10 / 60 / 300 s.
- Jobs carry only ids, never models. The `Ticket` global scope needs `Auth::user()`, which a worker lacks, so jobs load tickets with `Ticket::withoutGlobalScopes()` (system code).
- Jobs re-check the world (inactive user, ticket moved) before sending.
- Controllers dispatch with `->afterCommit()`.
- `EventReminders::sendDue()` keeps the claim and stale checks synchronous.

### Running a worker

Without a worker, notifications wait in the `jobs` table.

| Environment | Setup |
|---|---|
| Dev (database queue) | `php artisan queue:work --queue=notifications,default --tries=3` |
| Windows dev PC | `deploy/windows/install-tasks.ps1` (see below) |
| Production with Redis | Horizon under Supervisor: `deploy/supervisor/crc-horizon.conf` |
| Production without Redis | `deploy/supervisor/crc-worker.conf` |
| Tests | Sync queue (`phpunit.xml`), or `Queue::fake()` to assert dispatching |

Production also needs the cron line in `deploy/cron/crc.cron` (Milestone 6). Run `crc-horizon.conf` **instead of** `crc-worker.conf`, never both.

### Windows scheduled tasks

`install-tasks.ps1` registers three hidden Task Scheduler tasks:

| Task | Runs |
|---|---|
| `cRc queue worker` | At logon, restarted in a loop |
| `cRc scheduler` | At logon, restarted in a loop |
| `cRc DB backup` | Daily at 13:00; catches up if the PC was off |
| `cRc backup worker` | At logon; runs the backups asked for on `/db-backup` |

`uninstall-tasks.ps1` removes them. Logs are in `storage/logs/`: `worker.log`, `scheduler.log`, `backup.log`.

### Horizon

`laravel/horizon`, `/horizon`, active admins only (`HorizonServiceProvider`). Test: `HorizonDashboardTest`.

- **Production only:** it needs Redis and `pcntl`/`posix`, which the Windows dev PC lacks.
- On the dev PC, composer was run with `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix`. On the server, do a normal install.
- Server: set `QUEUE_CONNECTION=redis` and run `php artisan horizon:terminate` after each deploy.
- `horizon:snapshot` is scheduled in production.

## Global search

`partials/global-search` (beside the logo), `public/js/search.js`, `SearchController`, `GET /search?q=&module=`. Test: `GlobalSearchTest`.

### Scope

It searches **only** the module in use (user's request):

| Where you are | What is searched |
|---|---|
| CRM Desk pages (`crm.*`, or results with `module=crm`) | CRM Desk sample data |
| Everywhere else | Support Desk: tickets, companies, contacts through their repositories' `listing()` (so agent scopes apply); Users for admins only |

### Behaviour

- Results show under the box while typing (`?preview=1` returns only `search/_results`). Enter opens `search.index`.
- Arrows, Escape and "/" work.
- The typed part is wrapped in `<mark>` (escaped first). Tests compare visible text (`assertSeeText`).
- The form is `data-sync` (id `global-search`), so the module follows in-place navigation.

### Result order (`SearchController::rank`)

1. Names **starting** with the text.
2. Names with a word starting with it.
3. The rest.

On a tie, people come first: Users, Contacts, Leads, Companies, then tickets.

**New module:** add it to `SearchController::MODULES` and add a branch in the controller.

## Setup page

`SetupController`, `GET /setup` (`setup`), the gear icon beside the calendar, for everyone. Test: `SetupTest`.

- Settings in cards by area (user's screenshot): General, Security Control, Channels, Customization, Automation, Data Administration, Reports, Marketplace, Developer Hub.
- A "Search Setup" box filters the cards in the browser.
- Items with a page link to it: Personal Settings, Users, Modules and Fields, Templates, Team progress.
- Everything else is a placeholder ("soon", no link; user: "data is just dummy, add later").
- Admin-only pages are **left out** for agents.
- **New setting page:** give its item a `url` in the controller.
- Tenant admins get a plan-filtered CSV importer here; it creates rows only, reports duplicates and row errors, and never runs on the central domain. Downloadable templates show each exact header set and defaults. Support company codes are generated; Support contacts/tickets resolve by Support company name, while CRM records resolve only through CRM accounts/contacts. Optional `is_active` values accept `true`/`false`, `1`/`0`, and `yes`/`no` (default `true`) for entities with that column; tickets do not have `is_active`.
- CSV imports require an AI review and explicit confirmation. Configure `GEMINI_API_KEY` and optionally `GEMINI_MODEL` in the ignored `.env`; the default model is `gemini-3.5-flash-lite`. Never put credentials in `.env.example`, source control, the UI or chat. Analysis is local and only sanitized headers plus aggregate column counts go to Gemini, never CSV row values. Review files are stored privately under tenant/admin-scoped random tokens for up to one hour and removed after confirmation. Missing configuration or provider failures stop the flow without importing.

## Telescope

`laravel/telescope`, `/telescope`. Test: `TelescopeDashboardTest`. A **dev-only** debugging dashboard (requests, queries, jobs, notifications, mail, exceptions).

### Loading

- It is `require-dev` and listed in composer `dont-discover`.
- `AppServiceProvider::register` loads it only when `APP_ENV=local`. Production installs with `--no-dev` and never sees it.
- Tests run as `testing`, and `phpunit.xml` sets `TELESCOPE_ENABLED=false`.

### Access and data

- `App\Providers\TelescopeServiceProvider` gates it to active admins **even on the dev PC** (overrides `authorization()`).
- It always hides passwords, `_token` and cookies.
- Entries go to the `telescope_entries` tables in `crc` (Telescope's own migration; dev tooling, **not** mirrored in `database/sql/`).
- `telescope:prune --hours=48` runs daily from the scheduler on the dev PC.
- `TELESCOPE_ENABLED=false` in `.env` turns recording off.
