# Implementation Plan: multi-tenancy for cRc (0 to 10 companies)

Written 17 December 2026, updated 18 December 2026 for the CRM and the REST API. Status: proposed, not started.

## Scope and assumption

**Assumption:** cRc becomes a product that several software companies use. Each one is a **tenant** with its own admins,
agents, support-desk data (client companies, contacts, tickets, conversations, templates) and CRM data (leads, accounts,
contacts, deals, activities, campaigns). A tenant sees nothing of the others. Clients still never log in.

**This plan covers 0 to 10 tenants only.** Growing past 10 (sub-domains, self sign-up, billing, plan limits, a database per
tenant, read replicas, partitioning) is decided later. Two cheap hooks are built in now so that growth is not a rewrite:
`tenants.connection` and indexes that start with `tenant_id`.

Use the word `tenant` in code and `tenant_id` in the database. `companies` already means a tenant's clients.

## Decisions

| Decision | Choice | Why |
|---|---|---|
| Data layout | One database (`crc`), shared tables, `tenant_id` column | One set of migrations, backups and workers; 10 tenants do not need more |
| Package | None: `Tenancy`, `BelongsToTenant`, `SetTenant` of our own | Same pattern as `AgentAccess` and `CrmAccess` |
| How the tenant is known | From the signed-in user (web and API; a Sanctum token belongs to a user) | No DNS or wildcard certificate |
| Login | Unchanged. A login email stays unique across all tenants | Login stays email and password |
| User in two tenants | Not supported | Needs a membership table and a switcher |
| Your own company | Becomes tenant 1; nothing moves | No data migration |
| Who creates tenants | An artisan command that also makes the first admin | No public registration |
| Platform owner | `users.is_platform_admin` | Only this user opens `/db-backup`, `/horizon`, `/telescope` |
| Safety rule | Fail closed: querying a tenant model with no tenant set **throws** | Never returns every tenant's rows |
| Built in for later | `tenants.connection` (all `default`), indexes that start with `tenant_id` | Moving a big tenant out later is possible |
| Timing | Before Milestone 6 (deploy) | No production data to move yet |

## What the code review found

1. **22 tables need `tenant_id`.** 13 support-desk tables: `users`, `companies`, `contacts`, `contact_profiles`,
   `product_modules`, `message_templates`, `tickets`, `ticket_assignments`, `ticket_comments`, `interactions`, `follow_ups`,
   `calendar_events`, `profile_change_requests`. 9 CRM tables: `crm_sources`, `crm_leads`, `crm_accounts`, `crm_contacts`,
   `crm_deals`, `crm_deal_stage_history`, `crm_activities`, `crm_campaigns`, `crm_campaign_members`.
   No column on `notifications`, `contact_modules`, `user_companies` (reached only through a scoped parent) or
   `personal_access_tokens` (belongs to a user).
2. **Unique keys that must include the tenant:** `companies.company_code`, `companies.name`, `contacts.email`,
   `product_modules.name`, `message_templates (name, channel)`, `tickets.ticket_no`, `crm_sources.name`.
   `users.email` stays global.
3. **Numbers come from the new row's id.** `EloquentTicketRepository` (`TKT-####`) and `EloquentCompanyRepository`
   (`CMP###`) build them from `ticket_id` / `company_id`, so a tenant would see gaps that reveal others' volume.
4. **Bare `withoutGlobalScopes()` also drops the tenant scope.** Change each to name the scope it means
   (`withoutGlobalScope('agent_visibility')`): `TicketAssignment::ticket()`, `EloquentTicketRepository::lockedForAssignment()`,
   `AccountRemoval`, `SendTicketAssignedNotification`, `SendTicketCompletedNotification`, `CrmReminders` (two places).
   The belongs-to relations that already name `agent_visibility` or `crm_owner_visibility` are safe.
5. **`DB::table()` skips scopes:** `AgentProgress` (six queries), the `AgentAccess` subqueries, the session cleanup in
   `AccountRemoval`.
6. **`Rule::exists` and `Rule::unique` skip scopes:** `ContactRequest`, `StoreTicketRequest`, `CompanyRequest`,
   `ModuleRequest`, `MessageTemplateRequest`, `LeadRequest` (`crm_sources`), `AssignableAgent`, `ActiveUser`.
7. **Admin recipient lists** in `SendProfileChangeNotification`, `SendTicketCompletedNotification` and `CrmNotifier` would
   notify every tenant's admins.
8. **Route-model binding runs before route middleware.** The tenant must be set before bindings (web and API), or
   `{user}`, `{ticket}`, `{module}` resolve across tenants.
9. **Files** (company logos, user photos, profile-change files) are served from shared `Storage` paths.
10. **`/db-backup`, `/horizon`, `/telescope`** are open to any active admin and show every tenant's data.

## Design

### Tenant context
- `App\Support\Tenancy`: the current tenant id, `runAs($tenantId, fn)` and `acrossAllTenants(fn)`.
- `SetTenant` middleware sets it from the signed-in user, ordered **before** `SubstituteBindings`, in the web and `api`
  groups (on the API after Sanctum finds the user). It signs out users of a deactivated tenant.
- `BelongsToTenant` trait: the `tenant` global scope and `tenant_id` filled on create. `tenant_id` is never fillable and
  never read from a request. It sits next to `agent_visibility` and `crm_owner_visibility`; all apply.
- **Fail closed:** no tenant set means an exception, not an unfiltered query. (`agent_visibility` stays unfiltered with
  nobody signed in; the tenant scope does not.)
- `User` is the special case: login and session loading find the user before a tenant is known. The auth provider alone
  skips the scope, and the scope reads `Tenancy`, never `Auth`, which would loop.

### Schema
New tables:
- `tenants`: `tenant_id`, `name`, `slug`, `connection` (default `default`), `is_active`, `created_at`.
- `tenant_sequences`: `tenant_id`, `name`, `next_value`, read with a row lock, for ticket numbers and company codes.

`tenant_id NOT NULL`, foreign key RESTRICT, on the 22 tables above. Unique keys from point 2 become `(tenant_id, …)`.
Indexes used by lists and dashboards start with `tenant_id`. Composite foreign keys such as `contacts (tenant_id,
company_id)` to `companies (tenant_id, company_id)` stop a row pointing into another tenant even if the code has a bug.

## Steps

Do each only after the previous one works. Every step ends with Pest tests, `vendor/bin/pint --dirty` and a green
`php artisan test`. Schema changes are mirrored in `database/sql/`.

### 1. Tenant foundation
- `tenants` table, tenant 1 (your company), nullable `tenant_id` on the 22 tables, backfill with 1, then `NOT NULL`.
- `Tenancy`, `BelongsToTenant`, the `User`/auth-provider exception. Factories and `tests/TestCase.php` use a default tenant.

**Done when:** all existing tests pass with one tenant.

### 2. Isolation of the support desk
- Trait on the 13 support models; `SetTenant` before bindings; deactivated tenants are signed out.
- Fix points 4, 5 and 6 for the support desk.
- `tests/Feature/TenantIsolationTest.php` with two tenants: every list, detail, search, calendar, dashboard, logo, photo and
  form post. Another tenant's record is a **404**.
- A test that fails when a model on a tenant table lacks the trait.

**Done when:** an admin of tenant A cannot read or change anything of tenant B by URL, id or form value.

### 3. Isolation of the CRM and the API
- Trait on the nine CRM models. Fix `LeadRequest`, `CrmNotifier`, `CrmReminders`.
- `SetTenant` in the `api` group after Sanctum.
- Extend the isolation test to every `/crm/*` page and `/api` route.

**Done when:** two tenants have separate leads, deals, campaigns, notifications and API data.

### 4. Background work, numbering and files
- Jobs carry the tenant id and run inside `runAs`. Admin recipient lists are limited to the tenant (point 7).
- `EventReminders` and `CrmReminders` scan with `acrossAllTenants` and handle each row inside its owner's tenant.
- `tenant_sequences` for `TKT-####` and `CMP###`. Existing numbers do not change.
- New uploads go under `tenants/{id}/…`. Old files stay; every serving controller checks the tenant first.

**Done when:** two tenants each get `TKT-0001`, and jobs and notifications stay inside their tenant.

### 5. Platform administration
- `php artisan crc:tenant-create {name} {slug} {admin-email}`: makes the tenant and its first admin, with a one-time
  password shown once.
- `php artisan crc:tenant-deactivate {slug}`: blocks login and revokes its API tokens.
- `users.is_platform_admin`; `viewDbBackup`, `viewHorizon` and `viewTelescope` only for it; hide Setup > Data Backup from
  other admins.

**Done when:** a new company can be set up with no SQL by hand.

### 6. Database guard, backups, docs and rehearsal
- Composite foreign keys and `tenant_id`-first indexes.
- The backup stays a whole-database dump. Write down a per-tenant export (by `tenant_id`) for a client's request.
- Update `database/sql/` (schema, seed with a second tenant, queries, indexing, relationships), `cRc/CLAUDE.md` and
  `project-scope.md`.
- Rehearse the migration on a copy of `crc`; take a backup before running it on the real one.

**Done when:** the migration passes on the copy and the full test suite is green.

## Before onboarding a real client
- Your own tenant passes the isolation test next to a second, empty tenant.
- Deploy (Milestone 6) comes after this plan; on the server the scheduler, queue worker and backup run for every tenant.
- Each client needs a data-handling agreement from you (outside the code).

## Not included (decide after 10 tenants)
Sub-domains or custom domains, self sign-up, billing and plan limits, a database per tenant, read replicas, table
partitioning, restoring a single tenant from backup, and users who belong to several tenants.
