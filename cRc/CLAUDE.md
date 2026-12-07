# Project: Client Support Desk (cRc)

Internal support desk: a software company tracks its 10 client companies, the client employees it talks to
(contacts), tickets and conversations. Clients never log in. Planning docs live one folder up
(`../project-scope.md`, `../implementation-plan.md`, `../tech-stack.md`). The git repo root is `CDM/`, not `cRc/`.

## Status
- Milestone 1 (login, roles): done.
- Milestone 2 (companies and contacts) and admin-only agent creation: done.
- Milestone 3 (tickets, agent-only visibility, assignment history, admin-only assign, assignment alerts): done.
- Milestone 4 (conversation log and message templates): done.
- Milestone 5 (admin dashboard: summary cards, unassigned queue with inline assign, workload per agent): done.
- Next: Milestone 6 (deploy: EC2, backups, queue worker/scheduler).
- CRM Desk: planned only (`../crm-implementation-plan.md`); `/crm` still shows sample data.

## Stack and conventions
- Laravel 13, PHP 8.3+, plain Blade views (no Filament, no starter kit), MariaDB 10.4. `public/js/partial.js` needs no build; the data grid
  does (Vite + React + AG Grid, run `npm run build`; `public/build` is git-ignored, so build on deploy).
- Primary keys are named, not `id`: `user_id`, `company_id`, `contact_id`, `ticket_id`... Models set `$primaryKey`.
  Tables mostly have only `created_at`, so models use `$timestamps = false`.
- Users: `password_hash` (not `password`), `full_name` (not `name`), no remember token. `User::getAuthPassword()`
  maps the column. `role` is `admin` or `agent`. Use `$user->homeRoute()` for the post-login redirect: login ALWAYS lands on the dashboard (no `intended()`, the remembered page is dropped).
- Models with `is_active` (Company, Contact, MessageTemplate, User) use the `App\Models\Concerns\HasActiveFlag` trait: write
  `Model::active()` / `->inactive()`, `$model->isActive()`, `$model->toggleActive()`, not `where('is_active', 1)` (except in
  `Rule::exists`, raw `DB::table` and collections, which a model trait cannot reach). Test: `tests/Unit/Models/HasActiveFlagTest.php`.
- Pins (`public/js/pins.js`, `partials/pin-button`): every data table with rows worth keeping on top has them (lists, dashboard,
  progress, company and agent page tables; NOT the ticket's detail and assignment-history tables). 3 per KIND (company, contact,
  interaction, ticket, user, deleted, template, module, notification), shared between tables of that kind. New data table: include
  the button in its name cell and add a new kind to `NAMES` in `pins.js`. BROWSER ONLY, at the user's request: `localStorage` per user (kind and id only), no table, route or server code.
  Do not move pins to the database. `grid.jsx` keeps pinned rows on top after sorting. NO pin column (the user found it extra):
  the button sits at the right edge of the name cell (Conversations: the When cell), shown on row hover, always on pinned rows
  and faintly on touch screens. A pinned row beyond the server's first 200 rows is not pulled forward. Test: `PinTest` (markup only).
- Where am I: `partials/breadcrumbs` (first thing in `<main>`, `data-sync` NOT `data-region`: a new region on every page would
  break how `partial.js` compares pages) builds "Dashboard › Companies › Company › Contact › Ticket" from the route name; add
  every new page route to its `match`. The header link of the section is `active` (`#nav-links` is `data-sync`). Test: `BreadcrumbTest`.
- List filters: Companies has City and Industry (values from `CompanyRepository::filterValues`, scoped); Contacts has phone (also
  WhatsApp), email and "last contacted" (today / 7 days / 30 days / older / never). Test: `ListFilterTest`.
- Validation: every form is checked by a Form Request in `app/Http/Requests/<Area>/`, never `$request->validate()` in a controller
  (`FormRequestTest` fails if one appears). `authorize()` calls the policy (it runs BEFORE validation); another user's calendar
  plan aborts 404 there; the inactive-contact refusal is in `prepareForValidation()`; checks needing the whole input go in
  `after()` once other rules passed. Agent-visible records are looked up through their model (never `Rule::exists`). Shared rule:
  `App\Rules\AssignableAgent`. Do not name a request method `data()` (Laravel's Request has it). List filters stay in controllers.
- Header and login logo: `partials/logo` is the badge as inline SVG so c, R, c and the dot "dance" (user's request; every 6 s, non-stop on
  hover, still under `prefers-reduced-motion`). Keep its shapes the same as `public/images/crc-badge.svg` (favicon, footer).
- Repositories (`app/Repositories`, Company, Contact, MessageTemplate, CalendarEvent, User, Interaction, Ticket): controllers take an interface (`App\Repositories\Contracts\CompanyRepository`), bound to the Eloquent class in `AppServiceProvider`. A repository only reads and writes; it never decides access (global scopes and policies stay the single source) and never calls `withoutGlobalScopes()`. Base: `Contracts\Repository` + `EloquentRepository`. Test: `tests/Unit/Repositories/`. Who may see which rows stays in the controller or policy ; calendar plans are listed only through the owner id. `TicketRepository::lockedForAssignment()` is the one method that skips the Ticket scope (admin assignment lock); jobs still use `Ticket::withoutGlobalScopes()` themselves. `InteractionRepository` has no update or delete (the log is append-only). New query? Add it to the repository (interface + Eloquent class + a test in `tests/Unit/Repositories/`), not to the controller. Still direct in controllers on purpose: small one-off lookups for pickers and validation (`Company::active()`, `Contact::whereKey()` for the agent-visibility check, `User::findOrFail` after `Rule::exists`), `Admin\ModuleController` (ProductModule), `NotificationController`. Jobs and services (`AccountRemoval`, `TicketCompletion`, `EventReminders`) keep using models: they are system code.
- Never hard-delete users, companies or contacts: deactivate with `is_active`. FKs use RESTRICT for history,
  CASCADE for child rows, SET NULL for optional links (see `database/sql/01_schema.sql`).
- Deleting an agent (`AccountRemoval`, admin Users page or the agent's own Account page) is a SOFT delete: `User` uses
  `SoftDeletes`, so the row keeps its details but leaves every Eloquent query, list, picker and login. Relations that show
  history (`Ticket::assignee`, `TicketAssignment` from/to/by, `Interaction::user`, `CalendarEvent::owner`)
  use `->withTrashed()`. `Rule::exists('users')` and raw `DB::table('users')` ignore SoftDeletes: add `whereNull('deleted_at')`.
  A deleted agent's email stays taken (unique index). `User::isRemoved()` means `trashed()`. Admins restore a deleted agent from
  the "Deleted agents" list on the Users page (`PATCH /admin/users/{user}/restore`, route `->withTrashed()`, `data-region="deleted"`):
  the account comes back active, but queued tickets are not handed back automatically.
- Header account menu (user's screenshot): photo (or initials, `partials/user-avatar`) + name + chevron; the dropdown
  (`#user-menu` popover) shows ONLY (user's request, no other links): photo, name, "Administrator" / "Support agent", role,
  email, phone, date of birth (`users.date_of_birth`, set on My profile, kept as a `Y-m-d` string), "My profile" and Log out. `users.photo_path` (private disk,
  `user-photos/`, PNG/JPG/WebP, 2 MB, no SVG; served to the owner and admins only); an agent's photo also waits for approval,
  and unused files are deleted. Under 640px the menu icon holds photo, name, "My profile" and Log out.
- My profile (`AccountController`, `/account`, everyone; the name in the header and "My profile" in the phone menu): view and
  edit your OWN name (user's wishes: no page opened, no separate "edit" option: "My profile" shows the details already in
  a form; `public/js/profile.js` puts the `data-region="profile"` block and flash of `/account` into the `#me-modal` pop-up;
  `/account` stays as the no-JavaScript page), email, phone, WhatsApp, designation, department and password (`UpdateProfileRequest`; a new email or
  password needs the current one; role, active flag and company access cannot be changed here). ADMINS save at once; an AGENT's details only after an admin
  approves (user's rule): `profile_change_requests`, `App\Services\ProfileChanges`, `/admin/profile-requests` (button on the
  Users page, with a count), notifications both ways. One waiting request per agent; resending makes a NEW row so an admin
  never approves unseen values. An agent's password change is immediate (current password). Test: `ProfileApprovalTest`.
  Agents also delete their
  account there (admins cannot). The header name is `data-sync` so it updates after saving. Test: `ProfileTest`.
- There is NO public registration. Only admins create agents (`Admin\UserController`); role is forced to `agent`
  server-side. Do not add a `/register` route.
- Access control: `role:admin` / `role:agent` middleware plus `active` (logs out deactivated users). Agents see only what
  comes from the tickets an admin assigned to them: their own tickets (Tickets below), the COMPANIES of those tickets, the
  CONTACTS of those companies, and CONVERSATIONS on their tickets plus the ones they logged with a contact they can still
  see. Global scopes `agent_visibility` on `Company`, `Contact`, `Interaction` (rules in ONE place: `App\Support\AgentAccess`);
  admins and code with nobody signed in are unfiltered. Anything else is a 404 (not 403). Reassigning a ticket moves the
  access. An agent with no tickets sees no companies or contacts and cannot open a ticket (`TicketController::store` checks
  the contact through the scoped model: `Rule::exists` and `DB::table` bypass the scopes, never use them for agent requests).
  Belongs-to relations from a visible row (`Ticket::company/contact`, `Contact::company`, `Interaction::contact`) skip the scope so a view never gets null. The `all_companies` / selected-companies setting on an agent
  is stored but not used for access. Tests: `$this->workAt($agent, $contactOrCompany)` gives the agent a resolved ticket
  there; `agentsWorkAtEveryNewContact(...)` for page tests (tests/TestCase.php).
- Tickets: agent-only visibility lives in ONE place, the `Ticket` global scope (`agent_visibility`), backed by
  `TicketPolicy`. Agents therefore get a 404 (not 403) for tickets that are not theirs, including unassigned ones. Admins
  are unfiltered. Use `Ticket::withoutGlobalScopes()` only for admin/system code, never for agent requests. Only admins
  assign or reassign (`POST /tickets/{id}/assign`, `TicketPolicy::assign`); every assignment writes a
  `ticket_assignments` row and sends the in-app `TicketAssigned` notification. A ticket's company always comes from
  its contact. Agent-created tickets are auto-assigned to the agent. Tickets are never deleted.
- Ticket statuses (`Ticket::STATUSES`): open, in_progress, waiting, resolved. `Ticket::CLOSED_STATUSES` (resolved) is final. Status only moves FORWARD (the user's rule: open, in_progress,
  waiting, resolved; skipping is fine, never back, no reopening): `Ticket::nextStatuses()` / `canMoveTo()` drive both
  dropdowns and are checked by `TicketController::update` and the log form; the model itself does not forbid it;
  use `Ticket::open()` / `isClosed()` rather than comparing with `'resolved'` by hand. Show a status with `Ticket::statusLabel()`. The status changes from the ticket Edit pop-up or from the "Ticket status" dropdown of the
  "Log a conversation" form (`ticket_status`, empty = keep; on the contact page only with a ticket picked; `TicketPolicy::update`).
  Only "resolved" by the holding agent sends `TicketCompleted` (`App\Services\TicketCompletion`, shared by both forms).
- Phones and tablets: every page must work from 320px wide with NO horizontal page scroll (wide grids scroll inside themselves). The
  responsive rules are one block near the END of the layout `<style>` (they override the base rules; page CSS in `@push('assets')`
  comes later still, so page-specific small-screen rules go in that page's own `<style>`). Breakpoints: 1100px the header links fold
  into a menu (`.nav-toggle` + `#nav-links`, a native popover; closed by `sidebar.js` after a link); 920px `.contact-grid` stacks;
  860px the sidebar becomes a drawer from the left (see Left sidebar; `<main>` must stay `flex:1 0 auto` there, or the footer covers it); 640px the global search is an icon that opens across the navbar when tapped (CSS only, stays open while it has text) and name and
  Log out move into the menu (`.nav-account`: put any new header-bar account link there too), pop-ups and the bell panel use the
  full width, the grid pager drops its row count, calendar entries become coloured bars. `pointer:coarse` gives 16px fields (stops
  iOS zoom) and bigger buttons. Avoid fixed pixel widths and `minmax(240px,..)` without `min(240px,100%)`. Check new pages at
  360, 768 and 1366px.
- Left sidebar (`partials/sidebar`, `public/js/sidebar.js`, test `SideMenuTest`): OPEN by default (210px, logo + name rows), a fold
  button at its top folds it to logos only (88px, NO names; with the pointer on it the rail widens to 210px and PUSHES the page aside (never covers it; user: it cut the page off) and shows the names, class `just-folded` stops that right after folding; `localStorage` `crc-side-collapsed`, class `side-collapsed` on `<html>` set by an
  inline script in `<head>`; wide screens only). The fold button sits on the sidebar's TOP-RIGHT CORNER, half over its edge (user's drawing; `position:fixed` at `left:calc(var(--side-w) - 14px)` because the scrolling sidebar would clip it, so it follows the rail as it folds). Hovering it must NOT widen the folded rail (it slid away from the pointer and the rail flickered open and shut): `sidebar.js` widens on `pointerover` except from `.side-fold`. Above the modules (`.side-top`, the full row, 38px tall: user wanted it bigger) a module search box (`data-side-find`, user's request) filters the modules and their items in the browser (`sideFind()` in `sidebar.js`; a module whose name matches keeps all its items; Enter opens the first matching link, Escape clears; "No modules found" `data-side-none`); on the folded rail it is a 38px search icon tile (user: the empty row looked wrong); a click focuses it, which widens the rail; at the top of the phone drawer. Module logos and child icons are ONE size (38px) in every form, and module rows and child rows have the SAME height, padding and text size (user: "all modules and child module same size"; desktop .22rem .45rem padding and .86rem text, phone drawer .35rem .6rem and .88rem); modules stand out by bold name and white card, child items sit behind a guide line. Under "Modules" there are exactly
  TWO main modules (user's request), named "Support Desk" and "CRM Desk": "Support Desk" (ticket statuses All / Open / In progress / Waiting / Resolved, then Companies,
  Contacts and, for admins, Users and Team progress: these page links moved here from the navbar, which keeps only Dashboard) and
  "CRM Desk" (Leads, Contacts, Accounts, Deals, Tasks, Meetings, Calls, Campaigns: all "coming soon", NO links, never to the support
  desk pages). Every module's child items start OPEN on every page (user's request; server renders `side-item open`); a DOUBLE click on
  the module closes them and another opens them again (`sessionStorage` `crc-fly-closed`, per tab; no hover reveal, it would undo the closing). A single click opens the module's items again if closed AND
  goes to its dashboard, after a 280 ms wait (`DOUBLE` in `sidebar.js`) that tells it apart from a double click. Page links in Support use `side-row`
  (`BreadcrumbTest` pins `side-row active`); keep `st-<status>` / `side-link` / `active` / `data-side-status` (tests pin them).
  Product modules (`/admin/modules`, tags on contacts) are NOT sidebar modules. `<aside id="side-menu" data-sync>`: `partial.js`
  redraws it after in-place navigation. Under 860px (user's request: no module row on top, no card over the page, NO button in the navbar) it is a drawer from the left (`html.side-drawer-open`), opened by the round `.side-open` button fixed at the bottom left (outside `<header>`; it becomes a close button and moves beside the open drawer) or a swipe in from the left edge; closed by `.side-scrim` (`data-side-close`), Escape, a followed link or a swipe left. In the drawer the items show INSIDE it, under their module (same open/double-click rule). Test: `ResponsiveLayoutTest`. The Recent
  strip uses the `.side-panel` CSS. Pages with little content must not scroll (no forced `min-height` on `<main>`).
  The footer is FULL width under the sidebar (user: beside it looked like an overlap). So the footer never pushes the sticky
  sidebar up (user: "the sidebar moves"), `fitSide()` in `sidebar.js` sets the sidebar's max-height on scroll so it ENDS at the
  footer's top: it gets shorter and scrolls inside itself, it never moves.
- Recent pages (`partials/recent`, `public/js/recent.js`): HOVERING the header cRc logo (arrow down from the keyboard) shows a slide-out strip; a click still goes to the dashboard. The strip has with the pages
  visited in this tab (newest first with the date and time of the last visit, up to 50 in one scrolling row, current one left out), and a "Dashboard" link (no "Clear" button: the user had it removed). Browser-only: `sessionStorage`
  keyed by user id and cleared on log out (titles can name contacts and tickets); nothing goes to the server. Per module (user's request): each visit is stored with its module (`#module-theme`), the strip shows the module being used, and two tabs (Support Desk / CRM Desk) switch history; the first link is that module's dashboard. Without
  JavaScript, and on touch screens, the logo is just the dashboard link. Test: `RecentPagesTest` (markup only).
- Grid look: the AG Grid theme lives in `resources/js/grid.jsx` (`crcTheme`, `themeQuartz.withParams`: blue header, striped and
  hover rows, rounded corners); sortable columns always show sort arrows; each column is at least as wide as its header text.
  Do NOT change row/header/pager heights there (`grid-size.js` computes the grid height). Ticket Type/Status and user
  Role/Status cells are pills. Run `npm run build` after changing `grid.jsx`. Links: All / Open / In progress / Waiting / Resolved tickets
  (`tickets.index?status=...`, agents see only their own). Links carry `data-swap-main` so `partial.js` swaps the whole `<main>`
  even on the same page (the filter bar follows); `sidebar.js` marks the active link after each navigation.
- Conversations (`interactions`): append-only log, no edit/delete routes. An agent logs only with contacts they can see and
  reads only the conversations the access rule above allows; admins read the whole log. Linking a conversation to a ticket must go
  through the `Ticket` model so the visibility scope applies (never `Rule::exists('tickets')`, which bypasses it). The
  author (`user_id`) always comes from the session. The DB trigger keeps `contacts.last_contacted_at` current.
- Call and email from the contact page (`contacts/_reach`, active contacts only; test `ContactReachTest`): "Call" dials (`tel:`) AND
  opens "Save this call" (a browser cannot know whether a call happened, so the person writes it and saves; Cancel saves
  nothing). "Email" opens a compose pop-up; `POST /contacts/{contact}/email` (`ContactEmailRequest`, `ContactMessage`, throttled)
  sends at once (not queued) to the contact's stored address, reply-to the sender, and logs only after it has gone. Unfilled
  template fields are refused. With `MAIL_MAILER=log` nothing is delivered and both the status message and the log entry say
  so. Real sending needs SMTP settings in `.env` (see `.env.example`). WhatsApp and the agent profile links are plain links.
  A pop-up submit must not fill the log panel (`conversation-panel` ignores old input and errors when `old('_modal')` is set).
- Contact page (`contacts/show`): two columns (details, module tags, "Prefers" on the left; log form above the
  history on the right).  Product
  modules (`product_modules`) are managed by admins under `/admin/modules` and ticked per contact in the contact form;
  the contact's best time to reach is stored in `contact_profiles.preferred_time`. The template picker fills the
  message box with a few lines of JavaScript (all templates are rendered server-side into `data-` attributes; a
  `<noscript>` form falls back to `?template=ID`). Channel display names come from `Interaction::channelLabel()`.
- Dashboard look (user: "professional"): the Support (admin, agent) and CRM dashboards mark their hero `data-banner`: a WHITE header card in normal colours (user: the gradient banner looked ugly; no gradient), cards with a colour accent and a short entrance animation (CSS block after `.dbar-n` in the layout; nothing under `prefers-reduced-motion`). Keep `class="dash-hero"` exactly (tests). The admin dashboard has a status donut + tiles; the CRM page has KPI cards with trend lines, a sales funnel, a source donut, then TWO independent columns (`.crm-col`; user: a short Leads panel beside the tall agenda left a big gap): leads table (plain, sample data, not a grid) then deals on the left, agenda timeline then campaigns on the right. In a Blade file that has a `@php ... @endphp` block never use the one-line `@php(...)` form: the block's regex swallows it (500 error).
- The sidebar scrolls on its own: `overscroll-behavior:contain`, and `sidebar.js` keeps the mouse wheel inside it on wide screens, so the page never moves while scrolling the sidebar.
- Dashboard design: both dashboards share one look: a `.dash-hero` header (greeting and date are filled in by a tiny inline script from the
  browser's clock, because the server runs in UTC), `<x-stat>` icon cards (tone: brand/info/good/warn/bad), `.panel` blocks in a 2/3 + 1/3
  `.dash-grid`, `partials.dash-bars` for the breakdown bars. Do not pair a tall list with a short panel (it leaves a blank):
  on the admin dashboard Workload and Recent conversations are full width, the conversations as cards (`.hist-grid`). `main:has(.dash-hero)` makes them full width (and `main:has(.contact-grid)` the contact page). Both dashboards' headings are
  "<First name>'s dashboard" (the `<title>` stays "Admin dashboard" / "Agent dashboard"). Keep the strings the tests pin ("Welcome, <name>", "Unassigned queue",
  "Workload per agent", "assigned by <admin>", the quick-link URLs). Panels that change in place carry `data-region` names (admin: `cards`,
  `queue`, `workload`; agent: `agent-stats`, `agent-next`, `agent-assigned`, `agent-priority`).
- Admin dashboard (`Admin\DashboardController`, `/admin`, the "Support" dashboard): admin only. Cards (open, unassigned, critical, overdue,
  conversations today), a "Tickets by status" tile per status (resolved too, `countByStatus()`, region `status-tiles`), "Team today" (verdict counts
  from `AgentProgress::forDay` and up to 4 agents needing attention, region `team`), the unassigned queue (priority, then oldest) with an inline assign form
  that posts to `tickets.assign` with `from=dashboard` (the only redirect value honoured), and workload per agent
  (LEFT JOIN with the status condition in ON so zero-load agents appear; a deactivated agent still holding open
  tickets is shown and flagged). The navbar has no Tickets/Templates/Modules links: admins reach Templates, Modules
  and Users from the dashboard quick links. `tickets.index` accepts `overdue=1`.
- Company logo: optional `companies.logo_path` (migration `2026_11_25_000001`, mirrored in `01_schema.sql`). Uploaded in the company create/edit form (PNG, JPG or WebP, max 2 MB, NO SVG), stored on the private default disk under `company-logos/` and served only by `GET /companies/{company}/logo` (`companies.logo`: login required, Company scope applies, so an agent gets 404 for a company they do not work with). Show it with `partials.company-logo` (falls back to a coloured initial); `Company::logoUrl()` gives the URL. Replacing or removing (`remove_logo` checkbox) deletes the old file. Forms that upload need `enctype="multipart/form-data"` (the `<x-modal>` form has it).
- Pop-up forms: every "create" (company, agent, contact, ticket, template) is a native `<dialog>` on the list page
  via the `<x-modal>` component (`resources/views/components/modal.blade.php`), and "Edit" is a pop-up on the detail
  page (company, contact, ticket) or per row (templates). The trigger is a normal link to the stand-alone
  create/edit page (`data-modal="<dialog id>"`), so everything still works without JavaScript. Field markup lives in
  `_fields.blade.php` partials shared by the pop-up and the stand-alone page. After a successful create the controller
  redirects to the LIST (page computed so the new row is visible) with `->with('highlight', $id)` and a flash status;
  lists mark that row `row-new`. A failed submit redirects back and the pop-up reopens because `old('_modal')` equals
  its marker; pages with several pop-ups must scope old input and errors per pop-up (see `templates/_fields`).
  `?new=1` (plus `company_id` / `contact_id`) opens the create pop-up pre-filled, which is how other pages link to it.
  New create/edit forms should follow this pattern, not a separate page plus redirect.
- Partial refresh (no full-page reloads): `public/js/partial.js` (plain JS, loaded by the layout) intercepts forms and
  same-page links inside a region, sends them with `fetch()`, and swaps only the `data-region="name"` areas whose HTML
  changed. If the reply has a different set of areas it swaps `<main>`; on an error status it shows the error page; on a
  network failure it submits normally. Every page that changes in place must expose the same named areas on every request
  (an always-present wrapper, never an `@if`-ed one). Flash messages use `partials/flash` (the `flash` area); lists put
  table + pager in a `results` area; dashboards use `cards`/`queue`/`workload`. `<x-modal>` sets `data-open` when the
  pop-up must be open; the `+ New` / `Edit` links are opened by the script's click handler (never attach per-link handlers
  in a modal). Scripts inside an area re-run when it is swapped, so keep them idempotent. Opt out with `data-no-ajax`
  (logout and login forms). Navigation is in place too: any same-site link fetches the page and swaps only `<main>`
  (and the title, history and scroll position; Back/Forward work the same way), while the header and the script stay. A page's own CSS
  (`@push('assets')` styles/stylesheet links in `<head>`) is copied into the live `<head>` on such a swap (`addPageStyles`), otherwise the page
  (e.g. Calendar) shows unstyled when reached by clicking from another page.
  Everything keeps working without JavaScript as ordinary links and forms.
- Auto search: GET filter forms (`form.filters`) have no Search/Filter button (it is kept inside `<noscript>`). `partial.js` submits
  them 300 ms after typing and straight away when a select, checkbox or date changes; the newest request wins and the
  history entry is replaced, not added. The search box is 250px (`.filters input[name=q]`); its hint is in `title`.
- All data tables are grids. Full-size (fit the window, widen the page): the list pages, a company's contacts, Modules. Embedded
  (`<x-grid-skeleton :total="..." :page-size="5" />` + `<table ... data-grid data-page-size="5">`): dashboard cards and a ticket's
  assignment history; fixed rows per page, as tall as its rows, no page widening. Every grid table needs a header `<tr>` of `<th>`
  (`data-flex="3"` wider column, `data-nosort` not sortable). A row's inputs/buttons that need a form use `form="id"` pointing to a
  `<form id>` outside the table (see Modules). A key/value details table is a two-column grid too (`Detail` / `Value` header, one row per field, `data-nosort`; see the ticket page); an overdue date keeps its red styling by wrapping the value in a `<span class="overdue">` (the grid keeps only the cell content, not the `<td>` class).
- Grid without flash: the server still sends the plain `<table class="list" data-grid>` (no-JavaScript fallback), but with JS on it must
  never be painted. Put `<x-grid-skeleton :total="$rows->count()" />` directly before every `data-grid` table and
  `@push('assets') @include('partials.grid-assets') @endpush` on the page (requests the grid chunk from `<head>`, not after `app.js`).
  `public/js/grid-size.js` (sync, in `<head>`) sets `<html class="js">` (CSS hides the table next to a placeholder) and owns the
  sizing rule `crcGridLayout`, shared by the placeholder and `grid.jsx`, so the placeholder and the grid have the same height.
  The grid mounts inside the placeholder. An empty list has no placeholder (its "No ... found" table shows). If the grid cannot
  load, `app.js` (or an 8 s timer) removes `js` so the plain table shows. `partial.js` compares an area with its server HTML
  (`area._srcHtml`) so an unchanged grid is not rebuilt.
- Data grid: list tables (companies, contacts, tickets, users, templates, conversations) are `<table class="list" data-grid>` inside the
  `results` area. `resources/js/grid.jsx` (AG Grid + React, loaded by `resources/js/app.js` through `@vite`) replaces each with a
  full-width sortable grid built from the table's cells (cell HTML is kept, so links, tags and forms still work); `main` goes
  full width via `main:has(.grid-host)`; the admin and agent dashboards are full width too (`main:has(.dash-hero)`). Paging and filtering stay server-side: every grid has AG Grid's own pager (first/previous/"Page 1 of N"/next/last, no "go to page" box) with a "Page Size" dropdown of 6, 10 or 20 (user's request). The choice is one `localStorage` value for all grids (`SIZES` in `public/js/grid-size.js`, 6 by default; `crcGridLayout(total)` is shared by the placeholder and `grid.jsx`): a grid is as tall as its rows on the page (rows of 56px plus header and pager). The user does NOT want the page to scroll because more rows were chosen: on one-table list pages above 860px rows are compressed to fit the window (down to 36px; `.grid-compact` keeps TWO lines per cell in smaller type: never hide or one-line cell content, the user saw "Primary" cut to "Pri...") and the rest scrolls inside the grid, long text clipped to 2 lines with a hover tip. The server sends up to `config('crc.per_page')` rows (200, env `CRC_PER_PAGE`; `tests/TestCase.php` sets 20) and `partials.pager` is only a fallback bar for bigger lists or no JavaScript (inside the `results` area; 20 per page; after a create, redirect to the page where the new row sits). The plain table is the no-JavaScript fallback,
  and empty lists keep their "No ... found" row. `partial.js` fires `partial:updated` after a swap so grids re-mount. New list
  tables: add `data-grid` (`<th data-flex="3">` = wider column; header cells = columns, one `<td>` per column, no colspan rows except the empty message).
  Cell text wraps to 2 lines (the cell span in grid.jsx needs `minWidth: 0` and `whiteSpace: 'normal'`: AG cells are nowrap flex containers,
  and without these long text is cut off on one line); give a column with long text or pills enough `data-flex` (see the Conversations table). From 1440px wide, link names stay on one
  line (`unbreakableWidth`); wrap other short labels in `<span class="nw">` for the same. `data-flex` below 1 = a narrow column.
- Login page (`auth/login.blade.php`): full-bleed split screen (`main:has(.login-shell)` removes the page padding): indigo brand panel on the left,
  "Welcome back" form on the right (icon fields, show/hide password toggle, red invalid state, gradient button, "no public sign-up" note). The
  form keeps `data-no-ajax`. Its page CSS is pushed to `<head>` with `@push('assets')`; the small-screen `@media` rule must stay LAST so it
  overrides the base rules (the brand panel hides under 900px).
- Calendar (`CalendarController`, `/calendar`, a calendar icon beside the bell in the header, for everyone): a month grid of tickets by due date
  (overdue red; agents only their own via the Ticket scope), the user's own PRIVATE plans (`calendar_events`: title, notes, `start_at`
  in UTC, all-day, `remind_minutes`, `reminded_at`, status; every query and change goes through the signed-in user, others get 404, admins included).
  Regions: `cal-stats`, `cal-main` (grid), `cal-agenda` (selected day, one edit pop-up per plan), `cal-overdue`. The server runs in UTC:
  `App\Support\UserTime` reads the browser's zone from the `crc_tz` cookie or the hidden `tz` field (written by `public/js/notifications.js`; the cookie
  is excluded from encryption in `bootstrap/app.php`; aliases like `Asia/Calcutta` are accepted, an unknown zone falls back to UTC and never blocks saving).
  Reminders: `App\Services\EventReminders::sendDue()` sends one `EventReminder` notification per plan when start minus `remind_minutes` has passed
  (claimed with `UPDATE ... WHERE reminded_at IS NULL`, so never twice; stale ones are marked quietly). It runs from the bell poll
  (`GET /notifications/feed`, every 20 s) and `/notifications`, and from `php artisan crc:send-reminders` (scheduled every minute in
  `routes/console.php`; on the server add the cron line `* * * * * php artisan schedule:run` so people who are not in the app are reminded too). The feed gives
  the toast its kind, url and age: a reminder toast is amber, stays 15 s, is clickable, and also shows on the first poll when it just came due. Schema:
  migration `2026_11_04_000015`, mirrored in `database/sql/01_schema.sql`, `00_reset.sql` and `03_seed.sql` (20 sample plans).
- Team progress (`Admin\ProgressController`, `GET /admin/progress`, `admin.progress`, admin only; a chart icon in the header beside the calendar, admins only, and a dashboard button): the admin's daily check of every active agent for one day (`?date=YYYY-MM-DD` in the admin's own clock via `UserTime`, future or invalid = today). `App\Services\AgentProgress::forDay()` (system/report code, reads tables directly) gives per agent: resolved, conversations logged, tickets received, "planned work" (tickets due that day, completed = resolved), open and overdue now, and a verdict: attention (overdue now when the day is today, or planned work not completed on a past day) > idle (open tickets, no activity) > good > free. `tickets.resolved_at` (migration `2026_11_25_000002`, mirrored in `01_schema.sql`) is set by the `Ticket` saving hook when the status becomes resolved and cleared when reopened; the report falls back to `updated_at` for older rows. The page is kept SIMPLE (user's request: "which agent is doing good?"): no wide table: a white header card (`data-banner`), four summary cards (Doing well / Needs attention / Not active / No work) that FILTER the groups in the browser, then one compact card per agent in those groups (initials, name, one-line reason, Resolved / Logged / Open / Overdue, a due-work or load bar); Doing well comes first, best agents first, the other groups worst first, with a "Day" / "Last 7 days" switch (`?days=7`, `AgentProgress::forDays()`). The link is in the sidebar Modules list (admins only), not the header. Regions: `progress-nav`, `progress-cards`, `progress-table`. Test: `TeamProgressTest`.
- Agent profile (`Admin\UserController::show`, `GET /admin/users/{user}`, `admin.users.show`, admin only, agents only: an admin or a deleted agent is a 404): like the contact page (profile hero, details, quick Call/Email/WhatsApp links, "Works with" companies for a restricted agent) plus open / overdue / resolved tiles, all their tickets (`TicketRepository::forAgent`) and their latest conversations (`InteractionRepository::latestByUser`). Staff details live on `users`: `whatsapp_no`, `designation`, `department` (migration `2026_11_25_000003`, mirrored in `01_schema.sql`, asked for in the New agent form, all optional). Names on the Users page and Team progress link to it. Test: `AgentProfileTest`.
- Navbar: NO page links (user's request). The sidebar module logos are the way in: the Support logo (`<a data-fly="support">`)
  opens the support dashboard (`homeRoute()`), the CRM logo `crm.dashboard`; on wide screens a click goes there (and pins the
  module's items open); on phones the first tap only opens the module's card, which repeats a "Dashboard" link (`.side-dash`, phones
  only). The header menu button shows only under 640px (it holds just the account items). Login still lands on the support
  dashboard. Test: `CrmDashboardTest`.
- Support Desk logo (sidebar, `.sup-logo`, user's request): the headset tilts as if listening every 6 s with sound-wave rings and a blinking
  orange mic dot; on hover it bobs, glows and its items slide in one by one (hover only, not on every page change). CSS after `.crm-badge`
  in the layout; nothing moves under `prefers-reduced-motion`. Test: `SideMenuTest`.
- CRM Desk logo (`partials/crm-logo`, user's request): the SAME badge as the cRc logo (`partials/logo`, same shapes, dot and dance) but reading "cRm" on pink `#D6336C`; it is the CRM Desk module logo in the sidebar. Keep the two badges alike when one changes.
- Module colours (user's request): CRM Desk pages (`crm.*`, search with `module=crm`) wear the CRM pink on the navbar, the cRc
  logo and the footer; every other page the usual blue. `<html data-module="crm|support">` is set by the layout and, after in-place
  navigation, copied from the TEXT of the `#module-theme` marker (`data-sync`; partial.js copies only innerHTML, so never keep such state in an attribute) by `sidebar.js`; a click on a sidebar module item (or the header logo) switches it at once. The footer logo is now the inline
  `partials.logo` (class `f-logo`) so it can change colour. CSS: the `html[data-module=crm]` rules after `footer.site`. The navbar and the footer have NO coloured border line in either desk (user's request).
- Setup (`SetupController`, `GET /setup`, `setup`, the gear icon in the header beside the calendar, everyone; test `SetupTest`):
  the app's settings in cards by area (user's screenshot): General, Security Control, Channels, Customization, Automation, Data
  Administration, Reports, Marketplace, Developer Hub, with a "Search Setup" box that filters the cards in the browser. Items with
  a page link to it (Personal Settings, Users, Modules and Fields, Templates, Team progress); everything else is a placeholder
  ("soon", no link, user: "data is just dummy, add later"). Admin-only pages are LEFT OUT for agents. New setting page: give its
  item a `url` in the controller.
- Global search (`partials/global-search` beside the logo, `public/js/search.js`, `SearchController`, `GET /search?q=&module=`, test
  `GlobalSearchTest`): searches ONLY the module being used (user's request): on CRM Desk pages (`crm.*`, or the results page with
  `module=crm`) the CRM Desk sample data, everywhere else the Support Desk (tickets, companies, contacts through their repositories'
  `listing()`, so the agent scopes apply; Users for admins only). Results show under the box while typing (`?preview=1` returns only
  `search/_results`), Enter opens `search.index`; arrows, Escape and "/" work. Autocomplete order (`SearchController::rank`): names STARTING with the text first, then a word starting with it, then the rest; on a tie people first (Users, Contacts, Leads, Companies, then tickets); the typed part is wrapped in `<mark>` (escaped first). Tests compare visible text (`assertSeeText`). The form is `data-sync` (id `global-search`) so the
  module follows in-place navigation. A new module: add it to `SearchController::MODULES` and a branch in the controller.
- CRM module: a SEPARATE module that will have its own companies and contacts (user's request: never merged with the support
  desk's). Nothing is built yet: `GET /crm` (`CrmDashboardController`, everyone signed in) shows a dashboard of SAMPLE data only
  (fixed made-up values in `CrmDashboardController::sample()`, marked "Sample data", no tables, no queries, nothing saved): leads,
  deals, tasks, meetings, calls, campaigns. The sidebar CRM card lists its eight components as "coming soon" with no links. Do not
  point any of it at `companies.*` / `contacts.*`; replace the sample with real data when the CRM is built.
- There is NO follow-up system (removed at the user's request, 2026-11-28): no `/follow-ups`, model, "Follow up on" field or
  dashboard cards. The `follow_ups` table, its migration and the SQL files are kept so old data is not lost; nothing in the
  app reads or writes it. `follow_up` is still a conversation topic and template category. Do not rebuild it unasked.
- Notifications (database channel, in-app only): `TicketAssigned` (admin assigns: the agent is told) and `TicketCompleted` (an agent resolves
  the ticket they hold: the admin who made the latest assignment to them is told, else every active admin; see
  `TicketController::notifyCompleted`) plus `EventReminder`. They are sent by queued jobs in `app/Jobs` on the `notifications` queue
  (`SendTicketAssignedNotification`, `SendTicketCompletedNotification`, `SendEventReminderNotification`; `ShouldBeUnique`, 3 tries,
  backoff 10/60/300 s). Jobs carry only ids, never models: the Ticket global scope needs `Auth::user()`, which a worker lacks, so jobs
  load tickets with `Ticket::withoutGlobalScopes()` (system code) and re-check the world (inactive user, ticket moved) before sending.
  Controllers dispatch with `->afterCommit()`; `EventReminders::sendDue()` keeps the claim and stale checks synchronous. Dev needs a
  worker: `php artisan queue:work --queue=notifications,default --tries=3`. Production (Milestone 6) runs that worker under Supervisor
  (`deploy/supervisor/crc-worker.conf`) plus the cron line in `deploy/cron/crc.cron`. On the Windows dev PC, `deploy/windows/install-tasks.ps1`
  registers three hidden Task Scheduler tasks instead ("cRc queue worker" and "cRc scheduler" at logon, restarted in a loop; "cRc DB backup"
  daily 13:00, catches up if the PC was off; `uninstall-tasks.ps1` removes them; logs in `storage/logs/worker.log`, `scheduler.log`, `backup.log`).
  Horizon (`laravel/horizon`, `/horizon`, active admins only via `HorizonServiceProvider`, test `HorizonDashboardTest`) is for PRODUCTION only: it needs Redis and `pcntl`/`posix`, which the Windows dev PC lacks (composer was run with `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix`; on the server do a normal install). Server: `QUEUE_CONNECTION=redis`, run `deploy/supervisor/crc-horizon.conf` INSTEAD of `crc-worker.conf`, `php artisan horizon:terminate` after each deploy; `horizon:snapshot` is scheduled in production. Dev keeps the database queue. Without a worker, notifications wait in the `jobs` table. Tests use the sync queue
  (`phpunit.xml`), or `Queue::fake()` to assert dispatching. Header bell (`partials/notification-bell`, `public/js/notifications.js`): unread badge, dropdown of the
  latest 8, a toast for a new one, polls `GET /notifications/feed` every 20 s and after every in-place page update (`partial:updated`).
  `/notifications` is the full list (a grid), `GET /notifications/{id}/open` marks one read and goes to its ticket, `POST /notifications/read`
  marks all read. Everything goes through `$request->user()->notifications()`, so a user only ever reaches their own. Text comes from
  `App\Support\NotificationPresenter`; agent-only visibility applies there too: if the agent no longer has the ticket, show only its number,
  never the title, and opening goes to the ticket list. New type: add a class, a case in the presenter and a test.
- Message templates: admins manage, agents only use active ones. Placeholders are a fixed whitelist
  (`MessageTemplate::PLACEHOLDERS`: name, company, ticket_no, ticket_title, agent_name), filled by `TemplateRenderer`
  with plain text substitution (nothing evaluated). A template by itself sends nothing. In Blade never write a literal double-brace pair
  inside an echo: use `MessageTemplate::token('name')`.
- Telescope (`laravel/telescope`, `/telescope`, test `TelescopeDashboardTest`): DEV-ONLY debugging dashboard (requests, queries, jobs,
  notifications, mail, exceptions). It is `require-dev` and in composer `dont-discover`; `AppServiceProvider::register` loads it only when
  `APP_ENV=local` (production installs `--no-dev` and never sees it; tests run as `testing`, and `phpunit.xml` sets `TELESCOPE_ENABLED=false`).
  `App\Providers\TelescopeServiceProvider` gates it to active admins EVEN on the dev PC (overrides `authorization()`) and always hides
  passwords, `_token` and cookies. Entries go to the `telescope_entries` tables in `crc` (Telescope's own migration; dev tooling, NOT
  mirrored in `database/sql/`); `telescope:prune --hours=48` runs daily from the scheduler on the dev PC. `TELESCOPE_ENABLED=false` in `.env` turns recording off.
- Keep authorization in middleware/policies, not scattered in views. Hiding a button is not security.
- Use the Write/Edit tools to create files; very large inline bash heredocs have failed in this environment.
- Grid shows as a plain long table (and the sidebar scripts still work): check for a leftover `public/hot`. `npm run dev`
  writes it and Laravel then loads assets from that dev server; if the server is not running, delete the file. On the dev PC
  Docker holds port 5173, so Vite uses 5174.

## Database
- Dev database `crc` (sample data in `database/sql/03_seed.sql`, all sample users use password `password`).
- Schema is managed by Laravel migrations (`database/migrations/2026_11_03_*`), mirrored by hand-written SQL in
  `database/sql/` (schema, trigger, seed, 10 join queries, indexing review, relationship notes). Keep both in sync
  when the schema changes.
- MariaDB-specific pieces live in migrations: the `trg_interactions_after_insert` trigger, the `chk_tc_author`
  CHECK, FULLTEXT indexes. They cannot run on SQLite.
- `00_reset.sql` wipes all tables: run it only when the user asks for a rebuild.
- `05_demo_team_progress.sql`: OPTIONAL demo data for Team progress (the seed puts every agent in "Needs attention"): makes Neel
  Trivedi, Harsh Parmar and Dev Solanki "Doing well" and Meera Chauhan "Not active" for today. The user runs it by hand; no undo
  but reloading the seed.
- Backups: `php artisan crc:backup-db` (`app/Console/Commands/BackupDatabase.php`) writes `crc-YYYYMMDD-HHMMSS.sql.gz` (mysqldump
  `--single-transaction --routines --triggers`, password via `MYSQL_PWD`, never on the command line) to `CRC_BACKUP_PATH` and prunes its own
  files older than `CRC_BACKUP_KEEP_DAYS` (14). Settings in `config('crc.backup')`. Dev PC: `C:/Users/DELL/Desktop/crc-backups` with XAMPP's
  `mysqldump.exe`, run daily by the "cRc DB backup" task. Server: scheduled daily 1:00 PM India time (07:30 UTC) in `routes/console.php`, production only.
  Restore: `gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME`. Tests fake mysqldump (`BackupDatabaseTest`).

## Testing
- Tests run on a separate MariaDB database `crc_test` (see `phpunit.xml`). **Never run migrate:fresh, db:seed,
  or any write against `crc` from tests or scripts.**
- `php artisan test` (all), `php artisan test tests/Feature --testdox` (with names). The E2E journey tests (`tests/Feature/E2E`, incl. `SecurityJourneyTest` and its route-list guard) were removed at the user's request (2026-12-05).
- Pest 4 (`pestphp/pest`, `pestphp/pest-plugin-laravel`; also `vendor/bin/pest`). EVERY test is Pest style (`test()`/`it()`,
  `beforeEach`, `expect()`); no PHPUnit classes (converted 2026-12-05). `tests/Pest.php` gives every test in Feature and Unit
  `Tests\TestCase` + `RefreshDatabase`, so files do not repeat `uses(...)`. A file with helper functions has its own namespace
  (`namespace Tests\Feature\FooTest;`) so helpers with the same name in two files never clash; a helper reaches the running test
  with `test()` (e.g. `test()->actingAs($user)`, `test()->ticket`), never `$this`, and uses `app()` for the container.
- `php artisan test` prints a one-line JSON summary in this environment; add `--testdox` to list test names.
- Test data and the test index are documented in `e2e-test.md`: update it whenever tests or seed data change.
- Add a test with every behaviour change. A new route needs its own test that a guest is redirected to login and the
  wrong role is refused (the automatic route-list guard went with `SecurityJourneyTest`).

## Safety
- `.env` is git-ignored: never commit secrets or real client data or real passwords (not in tests, docs or seed).
- Do not kill all php processes (`taskkill /IM php.exe`); stop only a server you started.
- Commit or push only when the user asks. Commits end with the Co-Authored-By line from the session attribution.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
