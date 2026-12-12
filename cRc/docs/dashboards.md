# Dashboards, team progress and agent profile

Part of the project instructions in [`CLAUDE.md`](../CLAUDE.md). Paths are relative to `cRc/`.

## Contents

- [Shared dashboard design](#shared-dashboard-design)
- [Admin dashboard](#admin-dashboard)
- [CRM dashboard](#crm-dashboard)
- [Team progress](#team-progress)
- [Agent profile](#agent-profile)

## Shared dashboard design

The user asked for a "professional" look. The Support (admin and agent) and CRM dashboards share it.

### Header

- The hero is marked `data-banner`: a **white** header card in normal colours. No gradient (the user found the gradient banner ugly).
- Keep `class="dash-hero"` exactly: tests depend on it.
- A small inline script fills in the greeting and date from the browser's clock, because the server runs in UTC.
- Both Support dashboards are headed "`<First name>`'s dashboard". The `<title>` stays "Admin dashboard" / "Agent dashboard".

### Layout and components

- Icon cards: `<x-stat>` (tone: `brand`, `info`, `good`, `warn`, `bad`).
- Blocks: `.panel` in a 2/3 + 1/3 `.dash-grid`.
- Breakdown bars: `partials.dash-bars`.
- Cards have a colour accent and a short entrance animation (CSS block after `.dbar-n` in the layout; nothing moves under `prefers-reduced-motion`).
- `main:has(.dash-hero)` makes the dashboards full width (`main:has(.contact-grid)` does the same for the contact page).
- Do not pair a tall list with a short panel: it leaves a blank. On the admin dashboard, Workload and Recent conversations are full width, with conversations shown as cards (`.hist-grid`).

### Things tests depend on

- Strings: "Welcome, `<name>`", "Unassigned queue", "Workload per agent", "assigned by `<admin>`".
- The quick-link URLs.

### In-place regions (`data-region`)

| Dashboard | Regions |
|---|---|
| Admin | `cards`, `queue`, `workload`, `status-tiles`, `team` |
| Agent | `agent-stats`, `agent-next`, `agent-assigned`, `agent-priority` |

### Blade warning

In a Blade file that has a `@php ... @endphp` block, never use the one-line `@php(...)` form. The block's regex swallows it and the page returns a 500 error.

## Admin dashboard

`Admin\DashboardController`, `/admin`, the "Support" dashboard. Admin only.

| Part | What it shows |
|---|---|
| Summary cards | Open, unassigned, critical, overdue, conversations today |
| Tickets by status | A donut plus one tile per status, resolved included (`countByStatus()`) |
| Team today | Verdict counts from `AgentProgress::forDay` and up to 4 agents needing attention |
| Unassigned queue | Ordered by priority, then oldest, with an inline assign form |
| Workload per agent | Open tickets per agent |

- The inline assign form posts to `tickets.assign` with `from=dashboard` (the only redirect value honoured).
- Workload uses a `LEFT JOIN` with the status condition in `ON`, so agents with no load still appear. A deactivated agent who still holds open tickets is shown and flagged.
- The navbar has no Tickets, Templates or Modules links: admins reach Templates, Modules and Users from the dashboard quick links.
- `tickets.index` accepts `overdue=1`.

## CRM dashboard

Sample data only. In order:

1. KPI cards with trend lines.
2. A sales funnel and a source donut.
3. **Two independent columns** (`.crm-col`; a short Leads panel beside the tall agenda left a big gap):
   - Left: leads table (a plain table, not a grid), then deals.
   - Right: agenda timeline, then campaigns.

## Team progress

`Admin\ProgressController`, `GET /admin/progress` (`admin.progress`). Admin only. Test: `TeamProgressTest`.

It is the admin's daily check of every active agent for one day. It is linked from the sidebar Modules list (admins only), the admin dashboard and the agent profile page, not from the header.

### Date

`?date=YYYY-MM-DD` in the admin's own clock (via `UserTime`). A future or invalid date means today. A "Day" / "Last 7 days" switch uses `?days=7` (`AgentProgress::forDays()`).

### Data

`App\Services\AgentProgress::forDay()` is system/report code and reads the tables directly. Per agent it gives:

- tickets resolved, conversations logged, tickets received;
- planned work (tickets due that day; completed means resolved);
- tickets open and overdue now;
- a verdict.

The verdict is the first that applies:

| Verdict | Meaning |
|---|---|
| `attention` | Overdue now (when the day is today), or planned work not completed (on a past day) |
| `idle` | Open tickets but no activity |
| `good` | Doing well |
| `free` | No work |

`tickets.resolved_at` (migration `2026_11_25_000002`, mirrored in `01_schema.sql`) is set by the `Ticket` saving hook when the status becomes resolved, and cleared for any other status. The report falls back to `updated_at` for older rows.

### Page design

Keep it **simple**: the user's question is "which agent is doing well?". There is no wide table.

- A white header card (`data-banner`).
- Four summary cards (Doing well, Needs attention, Not active, No work) that filter the groups in the browser.
- One compact card per agent: initials, name, a one-line reason, Resolved / Logged / Open / Overdue, and a due-work or load bar.
- "Doing well" comes first, best agents first. The other groups list the worst first.

Regions: `progress-nav`, `progress-cards`, `progress-table`.

## Agent profile

`Admin\UserController::show`, `GET /admin/users/{user}` (`admin.users.show`). Test: `AgentProfileTest`.

- Admin only, and for agents only: an admin or a deleted agent is a 404.
- Laid out like the contact page: profile hero, details, quick Call / Email / WhatsApp links, and "Works with" companies for a restricted agent.
- Also: open / overdue / resolved tiles, all their tickets (`TicketRepository::forAgent`) and their latest conversations (`InteractionRepository::latestByUser`).
- Staff details live on `users`: `whatsapp_no`, `designation`, `department` (migration `2026_11_25_000003`, mirrored in `01_schema.sql`). The New agent form asks for them; all are optional.
- Names on the Users page and Team progress link here.
