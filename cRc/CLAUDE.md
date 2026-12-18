# Project: Client Support Desk (cRc)

An internal support desk. A software company tracks its 10 client companies, the client employees it talks to (contacts), tickets and conversations. Clients never log in.

- Planning docs are in `../docs/planning/`: `project-scope.md`, `implementation-plan.md`, `tech-stack.md`.
- The git repo root is `CDM/`, not `cRc/`.

## Contents

- [Read before changing](#read-before-changing)
- [Status](#status)
- [Safety](#safety)
- [Stack and conventions](#stack-and-conventions)
- [Code structure](#code-structure)
- [Data and deletion](#data-and-deletion)
- [Users and access control](#users-and-access-control)
- [Tickets and conversations](#tickets-and-conversations)
- [CRM and removed features](#crm-and-removed-features)
- [Database](#database)
- [Testing](#testing)

## Read before changing

These files hold project rules and the user's own wishes. They are **as binding as this file**.

| Read | Before changing |
|---|---|
| [`docs/ui-layout.md`](docs/ui-layout.md) | Layout, header, navbar, sidebar, breadcrumbs, recent pages, small screens, logos, module colours, login page |
| [`docs/tables-and-forms.md`](docs/tables-and-forms.md) | Any table, grid, pins, list filter, search-as-you-type, pop-up form or in-place page update |
| [`docs/dashboards.md`](docs/dashboards.md) | Admin, agent or CRM dashboards, team progress, agent profile page |
| [`docs/features.md`](docs/features.md) | My profile, contact page, call and email, company logo, calendar, setup, global search, notifications and queue, message templates, Telescope |

## Status

| Work | State |
|---|---|
| Milestone 1: login, roles | Done |
| Milestone 2: companies and contacts, admin-only agent creation | Done |
| Milestone 3: tickets, agent-only visibility, assignment history, admin-only assign, assignment alerts | Done |
| Milestone 4: conversation log and message templates | Done |
| Milestone 5: admin dashboard (summary cards, unassigned queue with inline assign, workload per agent) | Done |
| Milestone 6: deploy (EC2, backups, queue worker/scheduler) | **Next** |
| CRM Desk | Plan: `../docs/planning/crm-implementation-plan.md`. **Built:** Leads (+ conversion), Accounts, Contacts, Deals (+ pipeline board, stage history), Tasks / Meetings / Calls, Campaigns, the CRM's own calendar and notifications, and the CRM REST API (`/api`, Sanctum). Not yet: the `/crm` dashboard still shows sample data (Milestone 8) |

## Safety

- `.env` is git-ignored. Never commit secrets, real client data or real passwords (not in tests, docs or seed).
- Do not kill all PHP processes (`taskkill /IM php.exe`). Stop only a server you started.
- Commit or push only when the user asks. Commits end with the Co-Authored-By line from the session attribution.
- Never run `migrate:fresh`, `db:seed` or any write against `crc` from tests or scripts.
- Run `00_reset.sql` (wipes all tables) only when the user asks for a rebuild.

## Stack and conventions

- The Laravel Boost block at the end of this file is generated: do not edit it by hand. Where it disagrees with the project rules above it, **the project rules win** (for example, deployment is AWS EC2, not Laravel Cloud).
- Laravel 13, PHP 8.3+, plain Blade views (no Filament, no starter kit), MariaDB 10.4.
- `public/js/partial.js` needs no build. The data grid does (Vite + React + AG Grid): run `npm run build`. `public/build` is git-ignored, so build on deploy.
- Use the Write/Edit tools to create files: very large inline bash heredocs have failed in this environment.

### Every new page

- Add it to the breadcrumbs.
- Make it work from 320px wide.
- Show data tables as grids.
- Use pop-up create/edit forms.
- Keep `data-region` areas stable.

Details are in the [docs above](#read-before-changing).

### Known pitfalls

- **Grid shows as a plain long table** (the sidebar scripts still work): check for a leftover `public/hot`. `npm run dev` writes it and Laravel then loads assets from that dev server; if the server is not running, delete the file. On the dev PC, Docker holds port 5173, so Vite uses 5174.
- **500 error from Blade:** in a file that has a `@php ... @endphp` block, never use the one-line `@php(...)` form.

## Code structure

### Validation

- Every form is checked by a Form Request in `app/Http/Requests/<Area>/`, never `$request->validate()` in a controller (`FormRequestTest` fails if one appears).
- `authorize()` calls the policy (it runs **before** validation). Another user's calendar plan aborts 404 there.
- The inactive-contact refusal is in `prepareForValidation()`.
- Checks needing the whole input go in `after()`, once the other rules have passed.
- Agent-visible records are looked up through their model (never `Rule::exists`).
- Shared rule: `App\Rules\AssignableAgent`.
- Do not name a request method `data()` (Laravel's `Request` has it).
- List filters stay in controllers.

### Repositories

`app/Repositories`: Company, Contact, MessageTemplate, CalendarEvent, User, Interaction, Ticket.

- Controllers take an interface (such as `App\Repositories\Contracts\CompanyRepository`), bound to the Eloquent class in `AppServiceProvider`. Base: `Contracts\Repository` + `EloquentRepository`.
- A repository only reads and writes. It **never decides access** (global scopes and policies stay the single source) and never calls `withoutGlobalScopes()`. Who may see which rows stays in the controller or policy.
- Exception: `TicketRepository::lockedForAssignment()` is the one method that skips the `Ticket` scope (admin assignment lock). Jobs still use `Ticket::withoutGlobalScopes()` themselves.
- `InteractionRepository` has no update or delete (the log is append-only).
- Calendar plans are listed only through the owner id.
- **New query?** Add it to the repository (interface + Eloquent class + a test in `tests/Unit/Repositories/`), not to the controller.

Still direct on purpose:

- Small one-off lookups for pickers and validation (`Company::active()`, `Contact::whereKey()` for the agent-visibility check, `User::findOrFail` after `Rule::exists`).
- `Admin\ModuleController` (ProductModule) and `NotificationController`.
- Jobs and services (`AccountRemoval`, `TicketCompletion`, `EventReminders`) keep using models: they are system code.

## Data and deletion

### Models and tables

- Primary keys are named, not `id`: `user_id`, `company_id`, `contact_id`, `ticket_id`... Models set `$primaryKey`.
- Tables mostly have only `created_at`, so models use `$timestamps = false`.
- Users have `password_hash` (not `password`), `full_name` (not `name`) and no remember token. `User::getAuthPassword()` maps the column. `role` is `admin` or `agent`.

### Active flag

Models with `is_active` (Company, Contact, MessageTemplate, User) use the `App\Models\Concerns\HasActiveFlag` trait. Test: `tests/Unit/Models/HasActiveFlagTest.php`.

- Write `Model::active()` / `->inactive()`, `$model->isActive()`, `$model->toggleActive()`, not `where('is_active', 1)`.
- Exceptions, which a model trait cannot reach: `Rule::exists`, raw `DB::table` and collections.

### Never hard-delete

Never hard-delete users, companies or contacts: deactivate with `is_active`. Foreign keys use RESTRICT for history, CASCADE for child rows and SET NULL for optional links (see `database/sql/01_schema.sql`).

### Deleting an agent is a soft delete

Done by `AccountRemoval`, from the admin Users page or the agent's own Account page.

- `User` uses `SoftDeletes`: the row keeps its details but leaves every Eloquent query, list, picker and login. `User::isRemoved()` means `trashed()`.
- Relations that show history use `->withTrashed()`: `Ticket::assignee`, `TicketAssignment` from/to/by, `Interaction::user`, `CalendarEvent::owner`.
- `Rule::exists('users')` and raw `DB::table('users')` ignore `SoftDeletes`: add `whereNull('deleted_at')`.
- A deleted agent's email stays taken (unique index).
- Admins restore a deleted agent from the "Deleted agents" list on the Users page (`PATCH /admin/users/{user}/restore`, route `->withTrashed()`, `data-region="deleted"`). The account comes back active, but queued tickets are not handed back automatically.

## Users and access control

### Accounts and login

- There is **no public registration**. Only admins create agents (`Admin\UserController`), and the role is forced to `agent` server-side. Do not add a `/register` route.
- Use `$user->homeRoute()` for the post-login redirect. Login **always** lands on the dashboard (no `intended()`; the remembered page is dropped).

### Enforcement

- `role:admin` / `role:agent` middleware, plus `active` (logs out deactivated users).
- Keep authorization in middleware and policies, not scattered in views. Hiding a button is not security.

### What an agent can see

Everything comes from the tickets an admin assigned to them:

| Record | Visible to the agent |
|---|---|
| Tickets | Their own (see [Tickets](#tickets)) |
| Companies | The companies of those tickets |
| Contacts | The contacts of those companies |
| Conversations | Those on their tickets, plus ones they logged with a contact they can still see |

- Global scopes named `agent_visibility` on `Company`, `Contact`, `Interaction`. The rules are in **one place**: `App\Support\AgentAccess`.
- Admins, and code with nobody signed in, are unfiltered.
- Anything else is a **404** (not 403).
- Reassigning a ticket moves the access.
- An agent with no tickets sees no companies or contacts and cannot open a ticket.
- `TicketController::store` checks the contact through the scoped model. `Rule::exists` and `DB::table` **bypass the scopes**: never use them for agent requests.
- Belongs-to relations from a visible row (`Ticket::company/contact`, `Contact::company`, `Interaction::contact`) skip the scope, so a view never gets null.
- The `all_companies` / selected-companies setting on an agent is stored but **not used** for access.
- Test helpers (`tests/TestCase.php`): `$this->workAt($agent, $contactOrCompany)` gives the agent a resolved ticket there; `agentsWorkAtEveryNewContact(...)` is for page tests.

## Tickets and conversations

### Tickets

- Agent-only visibility lives in **one place**: the `Ticket` global scope (`agent_visibility`), backed by `TicketPolicy`. Agents get a 404 for tickets that are not theirs, including unassigned ones. Admins are unfiltered.
- Use `Ticket::withoutGlobalScopes()` only for admin or system code, never for agent requests.
- Only admins assign or reassign (`POST /tickets/{id}/assign`, `TicketPolicy::assign`). Every assignment writes a `ticket_assignments` row and sends the in-app `TicketAssigned` notification.
- A ticket's company always comes from its contact.
- Agent-created tickets are auto-assigned to the agent.
- Tickets are never deleted.

### Ticket statuses

`Ticket::STATUSES`: `open`, `in_progress`, `waiting`, `resolved`. `Ticket::CLOSED_STATUSES` (`resolved`) is final.

- Status only moves **forward** (the user's rule). Skipping is fine; never back, no reopening.
- `Ticket::nextStatuses()` / `canMoveTo()` drive both dropdowns and are checked by `TicketController::update` and the log form. The model itself does not forbid it.
- Use `Ticket::open()` / `isClosed()` rather than comparing with `'resolved'` by hand.
- Show a status with `Ticket::statusLabel()`.

Status changes from either of two places:

1. The ticket Edit pop-up.
2. The "Ticket status" dropdown of the "Log a conversation" form (`ticket_status`, empty = keep; on the contact page only with a ticket picked; `TicketPolicy::update`).

Only "resolved" by the holding agent sends `TicketCompleted` (`App\Services\TicketCompletion`, shared by both forms).

### Conversations (`interactions`)

- An append-only log: no edit or delete routes.
- An agent logs only with contacts they can see, and reads only what the [access rule](#what-an-agent-can-see) allows. Admins read the whole log.
- Linking a conversation to a ticket must go through the `Ticket` model so the visibility scope applies (never `Rule::exists('tickets')`).
- The author (`user_id`) always comes from the session.
- A database trigger keeps `contacts.last_contacted_at` current.

## CRM and removed features

### CRM module

A **separate** module with its own accounts and contacts (user's request: never merged with the support desk's, never pointing at `companies.*` / `contacts.*`).

**Owner rule in one place:** `App\Support\CrmAccess` + global scope `crm_owner_visibility`. Agents see only what they own (anything else 404); admins and code with nobody signed in are unfiltered. Only admins pick or change an owner. Nothing is deleted: records are deactivated (`is_active`).

| Module | Pages | Notes |
|---|---|---|
| Leads | `/crm/leads`, `/crm/leads/{lead}`, owner report `/crm/reports/owners` | Status forward only (`new`, `contacted`, `qualified`, `lost`); `lost` needs one activity first (`CrmLead::NEEDS_ACTIVITY`). Optional campaign. Append-only activity log (`ActivityRequest`). |
| Lead conversion | "Convert" pop-up on a qualified lead (`POST /crm/leads/{lead}/convert`) | `App\Services\CrmLeadConversion`: new or existing account + contact + optional deal, in a transaction with `lockForUpdate` (never twice). A lost or converted lead is final and read-only. |
| Accounts, Contacts, Campaigns | `/crm/{accounts,contacts,campaigns}` + `/{id}` | Campaign members are leads or contacts, once each (`insertOrIgnore` on unique keys); results come from the data (`CrmCampaignRepository::results()`). |
| Deals | `/crm/deals`, `/crm/deals/{deal}`, board `/crm/deals/board` | Stages forward only (`qualified`, `proposal`, `negotiation`, then `won` / `lost`, final; lost needs a reason). **Every** create and stage change goes through `App\Services\CrmDealStages`, which writes `crm_deal_stage_history` and `closed_at` (never mass-assigned). Weighted amount = amount × chance. |
| Tasks, Meetings, Calls | `/crm/{tasks,meetings,calls}`, one item `/crm/activities/{activity}` | Planned work in `crm_activities` (`kind` task/meeting/call, `status` open/done/cancelled). One `CrmActivityController`; the kind is a **route default**, only the calendar's form sends it. Editable while open, then finished once (`finish()`); a done call or meeting with a contact sets its `last_contacted_at`. |
| Calendar | `/crm/calendar` | The CRM's **own** calendar: the user's planned work by due day (admins can view an agent's). The support desk's `/calendar` is unchanged. |
| Notifications | `/crm/notifications`, the header bell | The CRM's **own** notifications (`App\Notifications\Crm\*`, listed in `App\Support\CrmNotifications::TYPES`): a record or planned item given to you by someone else, a reminder (planned work, or a personal plan tagged CRM), an agent's deal won/lost, lead added or converted, or task/meeting/call completed (to admins). Same `notifications` table, told apart by type: `User::crmNotifications()` vs `deskNotifications()`, and the two **lists** (`/notifications`, `/crm/notifications`) stay per desk. The **bell and its pop-up are one** (`App\Support\Bell`): both desks' notifications together, Support rows/pop-ups blue (`mod-support`), CRM ones pink (`mod-crm`), on every page (user's request 2026-12-18). The bell's "Mark all as read" sends `?all=1` (both desks). Personal calendar plans have a `module` (support or crm): CRM-tagged ones are pink and also show on `/crm/calendar`, their reminder is a CRM notification. Reminders: `App\Services\CrmReminders`, `EventReminders` (from either feed and `crc:send-reminders`). |

**Code shape** (reuse it for any new CRM module):

- Models use the `App\Models\Concerns\CrmOwned` trait (scope, `owner()`, `search()` over `$crmSearch`). Activities have their own rule, `CrmAccess::scopeActivities()`: your own, plus those on a lead, account, contact or deal you own.
- Policies extend `CrmOwnedPolicy` and only override `isReadOnly()`.
- Repositories extend `EloquentCrmRepository` (`CrmListing`): `listing($filters, $perPage)` with whitelisted sorts, eager loading and `withCount` in the same query; `pickList()` for pickers.
- Requests extend `App\Http\Requests\Crm\CrmRecordRequest`: owner only for admins, partial PATCH on `api.*`, picked records looked up through the scoped models (`pickable()`).
- Web controllers extend `Crm\CrmRecordController`, API controllers `Api\Crm\RecordController`; both save through `App\Services\CrmRecordSaver` (deal stage history and notifications in one place). Thin actions keep the concrete model type for route binding.
- The task / meeting / call page is a detail *sheet* (status cards, initials, key facts, tabs); the lead list and page keep only the status cards on top (`partials/status-cards`: All, New, Contacted, Qualified, Converted, Lost) with the plain details table, no sheet: see `docs/tables-and-forms.md`.
- Views: `crm/_list` (list page layout), `crm/_form` (fields from an array), `crm/_details`, `crm/_activities`, `crm/_styles` (all CRM pills), `crm/record-form` (the page without JavaScript).
- **`Model::preventLazyLoading()`** is on outside production (`AppServiceProvider`): a lazy-loaded relation throws, so an N+1 fails the tests. Load relations in the repository.

Tests: `tests/Feature/Crm/*`, `tests/Unit/Crm/*`. Demo data for the CRM was added to `crc` by hand (not in `03_seed.sql`).

### REST API (`routes/api.php`, prefix `/api`)

Ideas from the user's mini-crm project. Laravel Sanctum bearer tokens (7 days, `SANCTUM_EXPIRATION`).

- `POST /api/login` (throttled, refuses inactive and deleted users), `GET /api/me`, `POST /api/logout` (revokes the current token). Still no registration.
- Leads: `sources`, `leads` (GET list with `search`, `status`, `source_id`, `owner_id` (admins), `active`, `sort` from `CrmLeadRepository::SORTS`, `direction`, `per_page` ≤ 100; POST), `leads/{lead}` (GET, PATCH with only the changed fields), `leads/{lead}/active`, `leads/{lead}/assign` (admins), `leads/{lead}/activities` (GET, POST), `leads/{lead}/convert`, `reports/owners`.
- `accounts`, `contacts`, `deals`, `campaigns`: GET list (`search`, `active`, `owner_id` (admins), `sort`, `direction`, `per_page`, plus the module's filters), POST, GET/PATCH `{id}`, POST `{id}/active`. Also `deals/{deal}/stage`, `deals/pipeline`, `campaigns/{campaign}/members` (GET, POST), `campaigns/{campaign}/results`.
- `activities` (planned work: GET `?kind=task|meeting|call&status=&due=`, POST, GET/PATCH `{id}`, POST `{id}/finish`), `notifications` (GET, POST `read`).
- Same rules as the web: the same Form Requests, policies and owner scopes (404 for someone else's record).
- Every reply is `{success, message, data, errors}` (`App\Support\ApiResponse`); Laravel's own errors get the same shape in `bootstrap/app.php` (`respond()`). JSON via `App\Http\Resources\Crm\*` (`RecordResource` for the owned records).
- `api.active` middleware (`EnsureApiUserIsActive`): a deactivated user's token is revoked with a 403.
- Tests: `tests/Feature/Crm/LeadApiTest.php`, `CrmModulesApiTest.php`.

### CRM dashboard

- `GET /crm` (`CrmDashboardController`) still shows **sample data only** (`CrmDashboardController::sample()`, marked "Sample data"). Wiring it to the real tables is Milestone 8.

### No follow-up system

Removed at the user's request (2026-11-28). **Do not rebuild it unasked.**

- No `/follow-ups`, model, "Follow up on" field or dashboard cards.
- The `follow_ups` table, its migration and the SQL files are kept so old data is not lost. Nothing in the app reads or writes it.
- `follow_up` is still a conversation topic and template category.

## Database

- Dev database: `crc`. Sample data is in `database/sql/03_seed.sql`; all sample users use the password `password`.
- Schema is managed by Laravel migrations (`database/migrations/2026_11_03_*`), mirrored by hand-written SQL in `database/sql/` (schema, trigger, seed, 10 join queries, indexing review, relationship notes). **Keep both in sync** when the schema changes.
- MariaDB-specific pieces live in migrations and cannot run on SQLite: the `trg_interactions_after_insert` trigger, the `chk_tc_author` CHECK and the FULLTEXT indexes.
- `05_demo_team_progress.sql` is **optional** demo data for Team progress, run by hand by the user. The seed puts every agent in "Needs attention"; this makes Neel Trivedi, Harsh Parmar and Dev Solanki "Doing well" and Meera Chauhan "Not active" for today. The only undo is reloading the seed.

### Backups

Our own package, in its own repository (https://github.com/vishalbhaidpatel20-arch/laravel-db-backup), installed by Composer into `vendor/vishalbhaidpatel20-arch/db-backup`. Change it there, tag a new version, then `composer update vishalbhaidpatel20-arch/db-backup`. It gives `php artisan db:backup` and the `/db-backup` dashboard.

- Writes `crc-YYYYMMDD-HHMMSS.sql.gz` to `CRC_BACKUP_PATH` (mysqldump `--single-transaction --routines --triggers`; password via `MYSQL_PWD`, never on the command line).
- Prunes its own files older than `CRC_BACKUP_KEEP_DAYS` (14). Settings are in `config/db-backup.php` (the file prefix is `crc`: keep it).
- Restore: `gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME`
- Every backup is recorded in `db_backup_runs` (pending, running, success, failed).
- Dashboard: active admins only (`viewDbBackup` gate), linked from Setup > Data Backup. Its page is the package's own, not the cRc layout. No restore.
- "Back up now" is queued on the `db-backup` connection, queue `backups`: it needs its own worker (`crc-backup-worker`), or Horizon's `supervisor-backups`.
- On Windows, Composer needs `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix` (Horizon).
- Tests fake mysqldump (`BackupDatabaseTest`, `BackupDashboardTest`).

| Where | How it runs |
|---|---|
| Dev PC | Into `C:/Users/DELL/Desktop/crc-backups` with XAMPP's `mysqldump.exe`, daily by the "cRc DB backup" task |
| Server | Scheduled in `routes/console.php`, daily at 1:00 PM India time (07:30 UTC), production only |

## Testing

Tests run on a separate MariaDB database, `crc_test` (see `phpunit.xml`).

```bash
php artisan test                          # all tests (prints a one-line JSON summary here)
php artisan test tests/Feature --testdox  # list test names
vendor/bin/pest                           # run Pest directly
```

- Add a test with every behaviour change.
- A new route needs its own test that a guest is redirected to login and the wrong role is refused (the automatic route-list guard is gone).
- The E2E journey tests (`tests/Feature/E2E`, including `SecurityJourneyTest` and its route-list guard) were removed at the user's request (2026-12-05).

### Pest style

Pest 4 (`pestphp/pest`, `pestphp/pest-plugin-laravel`).

- **Every** test is Pest style (`test()` / `it()`, `beforeEach`, `expect()`). No PHPUnit classes (converted 2026-12-05).
- `tests/Pest.php` gives every Feature and Unit test `Tests\TestCase` + `RefreshDatabase`, so files do not repeat `uses(...)`.
- A file with helper functions has its own namespace (`namespace Tests\Feature\FooTest;`), so same-named helpers in two files never clash.
- A helper reaches the running test with `test()` (for example `test()->actingAs($user)`, `test()->ticket`), never `$this`, and uses `app()` for the container.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
