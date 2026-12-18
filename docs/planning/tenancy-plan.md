# Plan: Multi-tenancy

Status: draft for review. Nothing is built yet. Section 9 lists the decisions that need the owner's answer before work starts.

## 1. Goal

Today cRc serves **one** software company: its 10-ish client companies, its agents and admins, its tickets and its CRM.
Tenancy lets **several independent software companies** (the *tenants*) use the same installation, each seeing only its own
data, with no way to read or change another tenant's rows, files, notifications or API results.

**Naming:** in this codebase a "company" already means a *client company* of the support desk (`companies`, `crm_accounts`).
To avoid a clash the new concept is called a **tenant** (table `tenants`, column `tenant_id`). In the UI: "Organization".

### Non-goals (first version)
- Billing, plans and usage limits.
- A tenant admin screen for creating tenants (an Artisan command first, a platform UI later).
- Users who belong to several tenants, per-tenant custom domains, per-tenant branding beyond a name and logo.
- A cross-tenant "super admin" inside the app. Platform work is done from the command line.

## 2. Where we start (facts from the code, 2026-12-18)

- One MariaDB 10.4 database (`crc`), 37 tables, hand-written SQL mirrored in `database/sql/`, Laravel migrations.
- Access is already enforced by **global scopes in one place**: `agent_visibility` (`App\Support\AgentAccess`) on `Company`,
  `Contact`, `Interaction`, `Ticket`, and `crm_owner_visibility` (`App\Support\CrmAccess`) on the CRM models.
  Rule today: *"admins, and code with nobody signed in, are unfiltered."* **Under tenancy that rule becomes dangerous**
  (a job or script with nobody signed in would see every tenant). See section 5.
- Things that **bypass scopes** and must be handled:
  - `withoutGlobalScopes()`: 2 queued jobs (`SendTicketAssigned/CompletedNotification`), `TicketRepository::lockedForAssignment`,
    `AccountRemoval`, `CrmReminders` (2), and about 20 `belongsTo(...)->withoutGlobalScopes()` relations (Ticket, Contact,
    Interaction, TicketAssignment, CrmActivity, CrmLead, CrmDeal, CrmContact, CrmCampaignMember).
  - Raw `DB::table(...)`: `AgentProgress` (6 queries on tickets, interactions, ticket_assignments), `AccountRemoval` (sessions).
  - `Rule::exists` / `Rule::unique` / `unique:` in 21 places (they ignore scopes).
- Global unique indexes that become per-tenant: `companies.company_code`, `companies.name`, `contacts.email`,
  `message_templates(name, channel)`, `product_modules.name`, `crm_sources.name`, `tickets.ticket_no`. `users.email` stays global (section 4).
- Ticket numbers are `TKT-%04d` of the global auto-increment id (`EloquentTicketRepository::create`).
- Company logos are stored on the local disk and served by a login-protected route.
- Queue, cache and sessions use the **database** drivers; Sanctum tokens, notifications and Telescope use shared tables.
- Backups (`vishalbhaidpatel20-arch/db-backup`) dump the whole database; Telescope holds ~200k rows.

## 3. Options and recommendation

| | Shared database, `tenant_id` column | Database per tenant | Schema per tenant |
|---|---|---|---|
| Isolation | Application-enforced (scopes + tests) | Strong (separate DB) | n/a on MariaDB (schema = database) |
| Migrations / SQL mirror | One run, one mirror | Run for every tenant, many databases | same as DB per tenant |
| Backups (our package) | Unchanged | One dump per tenant, package must loop | same |
| Fits our stack (one EC2, XAMPP dev, hand-written SQL) | Yes | Heavy | Heavy |
| Cost to add a tenant | One row | Create + migrate a database | same |

**Recommendation: one shared database with a `tenant_id` column, built by ourselves** (no package):
- It reuses the pattern the project already trusts (a global scope per model, one rule in one class, a test that proves it).
- The project asks for approval before new dependencies; `stancl/tenancy` and `spatie/laravel-multitenancy` are built for
  database-per-tenant or bring much more than needed.
- If a customer later demands a separate database, the `tenant_id` model still migrates to it (export by tenant).

## 4. Design

### Tenant and users
- `tenants`: `tenant_id`, `name`, `slug` (unique), `is_active`, `created_at`. Nothing is deleted; deactivate (like the rest).
- `users.tenant_id` is **required**. A person belongs to exactly one tenant. `users.email` stays globally unique, so login
  (email + password) needs no tenant picker and finds the tenant from the user. A deactivated tenant's users cannot sign in
  (extend the `active` middleware and API `api.active`).
- Roles stay `admin` / `agent`, now **inside** a tenant. `Admin\UserController` creates agents only in the admin's tenant.

### Which tables carry `tenant_id`
- Roots and everything that is queried alone: `users`, `companies`, `contacts`, `tickets`, `interactions`, `message_templates`,
  `calendar_events`, `product_modules`, `profile_change_requests`, `user_companies`, `ticket_assignments`, `ticket_comments`,
  `contact_modules`, `contact_profiles`, `follow_ups` (kept, unused), and the CRM tables (`crm_sources`, `crm_leads`,
  `crm_accounts`, `crm_contacts`, `crm_deals`, `crm_deal_stage_history`, `crm_campaigns`, `crm_campaign_members`, `crm_activities`).
- Children get their own `tenant_id` too (not derived through joins): a missing join can never leak, and the scope stays one `WHERE`.
- **Not tenant-owned** (framework or platform): `migrations`, `jobs`, `failed_jobs`, `job_batches`, `cache*`, `sessions`,
  `password_reset_tokens`, `personal_access_tokens` (the token belongs to a user, who has the tenant), `notifications`
  (notifiable is a user), `telescope_*`, `db_backup_runs`.
- Composite foreign keys `(tenant_id, id)` are **not** used (too heavy for the hand-written SQL). Instead a request can only pick
  related rows through the scoped models, so a foreign key to another tenant's row cannot be chosen (this is already how the
  pickers work). A test per model proves it.

### Uniqueness per tenant
Turn each global unique key from section 2 into `(tenant_id, column)`. Ticket numbers: keep the global `ticket_id` for the
key, and give each tenant its own counter (`tenant_counters` row locked with `lockForUpdate`, `TKT-0001` per tenant) so a tenant
never sees another's volume. (Decision 5.)

## 5. Enforcement (one place, like `AgentAccess`)

1. **`App\Models\Concerns\BelongsToTenant`**: adds the global scope `tenant` (`WHERE <table>.tenant_id = CurrentTenant::id()`),
   fills `tenant_id` on `creating`, and refuses to change it on `updating`. Added to every model in section 4.
2. **`App\Support\CurrentTenant`** (singleton): `set()`, `id()`, `run($tenant, fn)`, `withoutTenancy(fn)`.
   **No tenant set = the scope returns nothing** (`WHERE 0`), never "everything". This reverses today's "nobody signed in = unfiltered".
3. **Middleware `ResolveTenant`** after `auth`: sets the tenant from the signed-in user (web and `auth:sanctum`).
4. **Jobs, notifications, listeners and commands** run without a session: every queued job carries the tenant id
   (a `TenantAware` job trait / job middleware that restores it), and `crc:send-reminders`, `db:backup` and other commands loop
   `foreach tenant: CurrentTenant::run(...)`. Seeders and tests set a tenant explicitly.
5. **Replace the bypasses** (list in section 2):
   - `withoutGlobalScopes()` becomes `withoutGlobalScope('agent_visibility')` (or `crm_owner_visibility`), so the `tenant` scope
     always stays on. A unit test greps `app/` and fails on a bare `withoutGlobalScopes()`.
   - `DB::table(...)` in `AgentProgress` gets `where tenant_id`, or moves to scoped models.
   - `Rule::exists` / `Rule::unique` get one helper (`TenantRule`) adding the tenant condition.
6. **Everything else tenant-specific:** cache keys and `CACHE_PREFIX` include the tenant, logo files move to
   `storage/app/private/tenants/{id}/...` (the logo route authorizes through the scoped `Company`), notification URLs stay relative,
   Telescope entries are tagged with the tenant id, and Sanctum tokens inherit the user's tenant.
7. **Guard tests** (like `FormRequestTest`): every model whose table has `tenant_id` uses `BelongsToTenant`; every migration
   that creates a table lists it as tenant-owned or on the allow-list in section 4.

## 6. Existing data

One migration set, run once on a backed-up database:
1. Create `tenants`, insert tenant 1 ("Existing organization").
2. Add `tenant_id` **nullable** to each table, backfill with 1, then make it `NOT NULL`, add the foreign key to `tenants`
   and an index with `tenant_id` first on the hot filters (`tickets(tenant_id, status)`, `contacts(tenant_id, company_id)`,
   `crm_leads(tenant_id, owner_id, status)`, ...).
3. Replace the global unique indexes by per-tenant ones.
4. Mirror everything in `01_schema.sql`, `00_reset.sql`, `03_seed.sql` (seed: tenant 1; add a second sample tenant to demo isolation).
5. `php artisan tenant:create "Name" --admin-email=...` for new tenants (creates the tenant and its first admin).

## 7. Phases

| Phase | Work | Done when |
|---|---|---|
| 0 | Owner answers section 9 | Decisions recorded here |
| 1 | `tenants`, `CurrentTenant`, `BelongsToTenant`, `ResolveTenant`, `tenant:create`; test helpers (`$this->tenant()`, default tenant in `TestCase`) | A model with the trait only sees its tenant |
| 2 | Migrations and backfill, per-tenant uniques, SQL mirrors | `crc` migrates cleanly; existing suite still green under tenant 1 |
| 3 | Apply to support-desk models; replace the bypasses; `TenantRule`; jobs and commands become tenant-aware; ticket counter | Isolation tests pass for tickets, companies, contacts, interactions, templates, calendar |
| 4 | Apply to the CRM models, the API and the CRM notifications/reminders | Isolation tests for every CRM module and `/api` |
| 5 | Files, cache, Telescope tagging, per-tenant export in the backup command, docs and `CLAUDE.md` rules | A second tenant works end to end on the dev PC |
| 6 | Hardening: guard tests, query-count check, penetration-style test (IDs of another tenant in every route and API call) | All return 404, never 403 or data |

Each phase is its own commit series, with the tests of the behaviour it adds.

## 8. Risks

| Risk | Mitigation |
|---|---|
| A bypass leaks another tenant's rows | Fail-closed scope, no bare `withoutGlobalScopes()` (test), `DB::table` audit, 404 tests for foreign IDs on every route |
| A job runs under the wrong tenant | Tenant id serialized in every job; jobs fail if none is set |
| Slower queries | `tenant_id` leading in indexes; check `EXPLAIN` on the lists and the dashboards |
| Backfill goes wrong | Backup first (`db:backup`), run in a transaction per table, rehearse on `crc_schema_check`-style copy |
| Two tenants clash on emails | `users.email` global (decision 2); contact emails are per-tenant |
| Huge change in one go | The phases above; the app keeps working as a single-tenant installation after phase 2 |

## 9. Decisions needed from the owner

1. **What is a tenant for you?** The plan assumes separate software companies sharing one installation (SaaS). If it means
   something else (for example branches of one company), the data model changes.
2. **One tenant per user?** Recommended yes (email stays globally unique, simple login). Alternative: a user in several tenants with a tenant picker.
3. **How is the tenant found?** Recommended: from the signed-in user. Alternative: a subdomain per tenant (needs DNS and wildcard setup on EC2).
4. **Isolation level.** Recommended: shared database. Choose a database per tenant only if a customer needs it for compliance.
5. **Ticket numbers:** `TKT-0001` per tenant (recommended) or keep one global sequence.
6. **Who creates tenants?** Command line only at first (recommended), or a platform screen straight away.
7. **Does the Milestone 6 deploy (EC2, backups, worker) wait for this?** Tenancy touches the schema, so it is cheaper to do it before the first real data.
