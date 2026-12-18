# Implementation Plan: CRM Desk module

Separate from `implementation-plan.md` (the Support Desk). Do each milestone only after the previous one works.

Status: Milestones 1 to 7 are built (owner scope and sources, accounts, contacts, deals with stage history and a board, leads with conversion, tasks/meetings/calls, campaigns), plus the CRM's own calendar and notifications and the REST API; the dashboard (Milestone 8) still shows sample data. `sales-module-plan.md` covers much of the same ground (with quotations and orders); choose which
plan to follow before Milestone 1.

## Ground rules (from the project's decisions)
- The CRM is a SEPARATE module with its OWN companies and contacts. Never merge it with, or point it at, the support desk's
  `companies.*` / `contacts.*`, tables or models. A CRM contact can later be linked to a support contact only by an explicit,
  optional link (see Milestone 9), never by sharing tables.
- Tables use a `crm_` prefix and named primary keys (`crm_lead_id`, `crm_deal_id`...), like the rest of the app. Models set
  `$primaryKey`; `$timestamps = false` where the table only has `created_at`.
- Same conventions as the support desk: plain Blade, Form Requests in `app/Http/Requests/Crm/` (never `$request->validate()`),
  policies, repositories (interface + Eloquent class + test in `tests/Unit/Repositories/`), pop-up create/edit with `<x-modal>`,
  data grids with `data-grid`, pins, breadcrumbs, partial refresh `data-region`s, and the phone rules (works from 320px).
- Never hard-delete: deactivate with `is_active`, or soft-delete where history matters (use `HasActiveFlag`).
- Authorization in middleware/policies, not in views. Hiding a button is not security.
- Every milestone ends with Pest tests, SQL mirrored in `cRc/database/sql/`, and a CLAUDE.md status line.

## Where it stands today
- `GET /crm` (`CrmDashboardController`) shows a dashboard of SAMPLE data only (leads, deals, tasks, meetings, calls, campaigns).
- The sidebar "CRM Desk" card lists eight components as "coming soon" with no links: Leads, Contacts, Accounts, Deals, Tasks,
  Meetings, Calls, Campaigns.
- Pink theme (`html[data-module=crm]`), "cRm" logo, module search (`module=crm`) are done. Search still returns sample data.

## Decisions to confirm before starting
1. **Who may use the CRM?** Proposed: admins see everything; agents see only records they OWN (`owner_id`), same idea as tickets.
2. **Names.** "Accounts" = CRM companies, "Contacts" = people at an account. Leads convert into an account + contact + deal.
3. **Currency.** INR, stored as integer paise or `decimal(14,2)` (proposed: `decimal(14,2)`).
4. **Pipeline stages** are fixed to start (Qualified, Proposal, Negotiation, Won, Lost); editable stages come later.

## Milestone 1: Foundation and access
- Routes under `/crm/...` with names `crm.*`; middleware `auth`, `active`. Add every route to the breadcrumb `match`.
- `App\Support\CrmAccess` (ONE place for the owner rule) and a global scope `crm_owner_visibility` on CRM models, same pattern as
  `AgentAccess`; admins and code with nobody signed in are unfiltered. Anything not yours is a 404.
- Base migration set `2026_12_*` for the shared pieces: `crm_sources` (Website, Referral, Campaign, Cold call...), `crm_tags` optional.
- Wire the sidebar items to real routes one by one as each milestone lands (remove "coming soon" per item, keep the rest).

**Done when:** a signed-in user opens `/crm`, sees the empty module shell, and the owner scope is covered by a test.

## Milestone 2: Accounts (CRM companies)
- Migration `crm_accounts`: `crm_account_id`, name, industry, website, phone, email, city, state, country, size, `logo_path` (optional,
  same private-disk rule as company logos, no SVG), `owner_id`, `is_active`, `created_at`.
- `CrmAccountRepository` (interface + Eloquent), `CrmAccountPolicy`, Form Requests, `CrmAccountController`.
- List grid with filters (City, Industry, owner for admins), create/edit pop-ups, account detail page (details, contacts, deals,
  activities), deactivate instead of delete, pins kind `crm_account`.

**Done when:** accounts can be created, edited, filtered and deactivated, and an agent never sees another owner's account.

## Milestone 3: Contacts
- Migration `crm_contacts`: `crm_contact_id`, `crm_account_id` (RESTRICT), name, email, phone, whatsapp, designation, department,
  `owner_id`, `is_active`, `last_contacted_at`, `created_at`.
- Same pattern as Milestone 2; contact page with Call / Email / WhatsApp links like the support contact page.
- Filters: phone, email, "last contacted" (today / 7 days / 30 days / older / never).

**Done when:** contacts hang off accounts, can be searched and filtered, and respect the owner scope through their account.

## Milestone 4: Leads
- Migration `crm_leads`: `crm_lead_id`, name, company_name (free text), email, phone, `source_id`, status (New, Contacted, Qualified,
  Lost), score (0-100), `owner_id`, `converted_at`, `converted_account_id`, `converted_contact_id`, `created_at`.
- Status moves forward, like tickets: a `Lead::nextStatuses()` / `canMoveTo()` drives the dropdown and is checked in the request.
- **Convert lead**: one action (inside a DB transaction) creates the account, contact and optionally a deal, marks the lead
  converted and keeps the links. A converted lead is read-only.
- Add a quick "Add lead" pop-up on the dashboard and on the list.

**Done when:** a lead can be created, qualified, converted into an account + contact + deal, and the conversion cannot run twice.

## Milestone 5: Deals and pipeline
- Migration `crm_deals`: `crm_deal_id`, name, `crm_account_id`, `crm_contact_id` (nullable), stage, amount, chance (%), expected
  close date, `owner_id`, `closed_at`, lost_reason, `created_at`; `crm_deal_stage_history` (append-only, who moved it and when).
- List grid plus a stage board (columns per stage, move via a form button; drag and drop is optional and later).
- Won / Lost are final; Lost needs a reason. Weighted value = amount x chance.

**Done when:** deals move through stages with history, and pipeline value and win rate can be computed from real rows.

## Milestone 6: Activities (Tasks, Meetings, Calls)
- One table `crm_activities` with `kind` (task, meeting, call): title, notes, `due_at` / `start_at` (UTC, shown in the user's zone via
  `UserTime`), duration, status (open, done, cancelled), `remind_minutes`, `reminded_at`, and optional links to a lead, account,
  contact or deal. Three sidebar pages are filtered views of this one table.
- Call outcome field (connected, no answer, voicemail). Logging a completed call or meeting updates `last_contacted_at`.
- Reminders reuse the existing pattern: `EventReminders`-style claim (`UPDATE ... WHERE reminded_at IS NULL`), a queued job on the
  `notifications` queue carrying only ids, and a new `CrmActivityReminder` notification plus a case in `NotificationPresenter` and a test.
- Show today's agenda on the CRM dashboard from real rows; optionally show activities on the existing calendar page.

**Done when:** tasks, meetings and calls can be planned, completed and reminded, and the dashboard agenda is real.

## Milestone 7: Campaigns
- Migration `crm_campaigns` (name, channel, status, start/end dates, budget, `owner_id`) and `crm_campaign_members` (lead or contact
  per campaign, status, responded_at). Leads can carry the campaign as their source.
- List, detail page with members, simple results (members, responded, leads created, deals won, amount).
- Sending bulk email is OUT of scope for this milestone (it would need consent handling and a mail provider); only tracking.

**Done when:** a campaign tracks its members and shows how many leads and deals it produced.

## Milestone 8: Real dashboard and search
- Replace `CrmDashboardController::sample()` with queries through repositories: KPI cards and trends, funnel from deal stages,
  source donut from leads, leads and deals tables, agenda. Keep the layout, the two independent columns and the "Sample data"
  marker removed. Keep existing dashboard strings and class names that tests pin; update the tests to real fixtures.
- `SearchController` CRM branch queries leads, accounts, contacts, deals through their repositories' `listing()`, with the same ranking.
- Admin view: totals for everyone plus a per-owner breakdown; agent view: own numbers only.

**Done when:** no sample data is left on `/crm` or in CRM search, and the numbers match the database.

## Milestone 9: Integration, import and polish
- Optional, explicit link from a CRM account/contact to a support company/contact (a nullable `support_company_id` /
  `support_contact_id` on the CRM row, shown as a link only to users who may see the target). Support tables never gain CRM columns.
- CSV import for leads and accounts (validated row by row, a preview step, a report of rejected rows, nothing written on a bad file).
- CSV export of the current grid filters.
- Setup page entries for CRM (sources, stages) once they become editable; pins and breadcrumbs reviewed for every CRM route.
- Responsive pass at 360, 768 and 1366px; reduced-motion check.

**Done when:** the support and CRM data can be linked on purpose, imports are safe, and every CRM page passes the phone check.

## Milestone 10: Deploy and operations
- Nothing new on the server beyond the Support Desk setup: the same queue worker, scheduler cron and daily backup already cover
  the new tables and the reminder job.
- Confirm `db:backup` includes the `crm_` tables; add a restore check that counts a few of them.
- Run `npm run build` on deploy if any grid column or `grid.jsx` change was made.

**Done when:** a restored backup contains the CRM data and CRM reminders arrive from the worker.

## Testing checklist (every milestone)
- Guest redirected to login; agent cannot reach another owner's record (404); admin sees all.
- Form Request rules and the `FormRequestTest` guard still pass (no `$request->validate()`).
- Repository tests for each new query; policy tests for each ability.
- Markup tests for pins, breadcrumbs and the sidebar link that became active.
- `php artisan test` runs only on `crc_test`; never write to `crc` from tests or scripts.

## Suggested order and size
| Milestone | Rough size |
|---|---|
| 1 Foundation and access | small |
| 2 Accounts | medium |
| 3 Contacts | medium |
| 4 Leads (with conversion) | medium |
| 5 Deals and pipeline | large |
| 6 Activities and reminders | large |
| 7 Campaigns | medium |
| 8 Real dashboard and search | medium |
| 9 Integration, import, polish | medium |
| 10 Deploy and operations | small |
