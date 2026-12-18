# UI layout: header, sidebar, phones, logos, login

Part of the project instructions in [`CLAUDE.md`](../CLAUDE.md). Paths are relative to `cRc/`.

## Contents

- [Phones and tablets](#phones-and-tablets)
- [Navbar and header](#navbar-and-header)
- [Breadcrumbs](#breadcrumbs)
- [Left sidebar](#left-sidebar)
- [Recent pages](#recent-pages)
- [Logos](#logos)
- [Module colours](#module-colours)
- [Login page](#login-page)

## Phones and tablets

- Every page must work from **320px** wide with **no horizontal page scroll** (wide grids scroll inside themselves).
- Check new pages at 360, 768 and 1366px.
- Avoid fixed pixel widths, and `minmax(240px, ..)` without `min(240px, 100%)`.
- The responsive rules are one block near the **end** of the layout `<style>`, so they override the base rules. Page CSS in `@push('assets')` comes later still, so page-specific small-screen rules go in that page's own `<style>`.

Test: `ResponsiveLayoutTest`.

### Breakpoints

| At or below | What changes |
|---|---|
| 1100px | Header links fold into a menu (`.nav-toggle` + `#nav-links`, a native popover; `sidebar.js` closes it after a link) |
| 920px | `.contact-grid` stacks |
| 860px | The sidebar becomes a drawer (see [Phone drawer](#phone-drawer)). `<main>` must stay `flex:1 0 auto`, or the footer covers it |
| 640px | See below |

At 640px:

- Global search is an icon that opens across the navbar when tapped (CSS only; stays open while it has text).
- Name and Log out move into the menu (`.nav-account`: put any new header-bar account link there too).
- Pop-ups and the bell panel use the full width.
- The grid pager drops its row count.
- Calendar entries become coloured bars.

On touch screens, `pointer:coarse` gives 16px fields (stops iOS zoom) and bigger buttons.

## Navbar and header

### Page links

The navbar has **no page links** (user's request). The sidebar module logos are the way in:

| Logo | Opens |
|---|---|
| Support (`<a data-fly="support">`) | Support dashboard (`homeRoute()`) |
| CRM | `crm.dashboard` |

- Wide screens: a click goes to the dashboard and pins the module's items open.
- Phones: the first tap only opens the module's card, which repeats a "Dashboard" link (`.side-dash`, phones only).
- The header menu button shows only under 640px (it holds just the account items).
- Login still lands on the support dashboard.

Test: `CrmDashboardTest`.

### Account menu

Follows the user's screenshot: photo (or initials, `partials/user-avatar`), name and chevron.

The dropdown (`#user-menu` popover) shows **only** these (user's request, no other links):

- photo, name, "Administrator" or "Support agent";
- role, email, phone, date of birth;
- "My profile" and Log out.

Under 640px the menu icon holds just photo, name, "My profile" and Log out.

Details:

- `users.date_of_birth` is set on My profile and kept as a `Y-m-d` string.
- `users.photo_path`: private disk, `user-photos/`, PNG/JPG/WebP, 2 MB, no SVG. Served to the owner and admins only.
- An agent's photo also waits for approval. Unused files are deleted.

## Breadcrumbs

`partials/breadcrumbs` is the first thing in `<main>` and builds "Dashboard › Companies › Company › Contact › Ticket" from the route name.

- **Add every new page route to its `match`.**
- It uses `data-sync`, **not** `data-region`: a new region on every page would break how `partial.js` compares pages.
- The header link of the current section is `active` (`#nav-links` is `data-sync`).

Test: `BreadcrumbTest`.

## Left sidebar

Files: `partials/sidebar`, `public/js/sidebar.js`. Test: `SideMenuTest`.

### Open and folded

- **Open by default:** 210px, with logo + name rows.
- A fold button folds it to logos only (88px, **no names**).
- With the pointer on the folded rail, it widens to 210px, shows the names and **pushes** the page aside. It never covers the page (user: it cut the page off).
- Class `just-folded` stops that widening right after folding.
- The state is stored in `localStorage` (`crc-side-collapsed`). An inline script in `<head>` sets `side-collapsed` on `<html>`. Wide screens only.

### Fold button

- It sits on the sidebar's **top-right corner**, half over its edge (user's drawing).
- It is `position:fixed` at `left:calc(var(--side-w) - 14px)`, because the scrolling sidebar would clip it. It follows the rail as it folds.
- Hovering it must **not** widen the folded rail (the rail slid away from the pointer and flickered). `sidebar.js` widens on `pointerover` except from `.side-fold`.

### Module search box

Above the modules (`.side-top`, full row, 38px tall; the user wanted it bigger). It is `data-side-find`.

- Filters modules and their items in the browser (`sideFind()` in `sidebar.js`).
- A module whose name matches keeps all its items.
- Enter opens the first matching link; Escape clears.
- No match shows "No modules found" (`data-side-none`).
- On the folded rail it is a 38px search icon tile (an empty row looked wrong). A click focuses it, which widens the rail.
- In the phone drawer it is at the top.

### Modules

Under "Modules" there are exactly **two** main modules (user's request):

| Module | Items |
|---|---|
| **Support Desk** | Tickets (one link; the statuses are cards on top of the ticket list, `partials/status-cards`, user's request 2026-12-18), Companies, Contacts and, for admins, Users and Team progress |
| **CRM Desk** | Leads, Contacts, Accounts, Deals, Tasks, Meetings, Calls, Campaigns |

- The Support Desk page links moved here from the navbar, which keeps only Dashboard.
- CRM Desk items: every one has its own page (`crm.leads.index`, `crm.contacts.index`, `crm.accounts.index`, `crm.deals.index`, `crm.tasks.index`, `crm.meetings.index`, `crm.calls.index`, `crm.campaigns.index`). None ever points at the support desk pages.
- On CRM pages (`crm.*`) the header's calendar icon and bell are the CRM's own (`crm.calendar.index`, CRM notifications); everywhere else they are the support desk's.
- Product modules (`/admin/modules`, tags on contacts) are **not** sidebar modules.

### Opening and closing module items

- Every module's items start **open** on every page (user's request; the server renders `side-item open`).
- **Double click** on a module closes its items; another double click opens them (`sessionStorage` `crc-fly-closed`, per tab).
- **Single click** opens the items if closed and goes to the module's dashboard, after a 280 ms wait (`DOUBLE` in `sidebar.js`) that tells it apart from a double click.
- There is no hover reveal: it would undo the closing.

### Sizes

The user asked for "all modules and child module same size".

- Module logos and child icons are one size (38px) in every form.
- Module rows and child rows have the same height, padding and text size:

| Where | Padding | Text |
|---|---|---|
| Desktop | `.22rem .45rem` | `.86rem` |
| Phone drawer | `.35rem .6rem` | `.88rem` |

- Modules stand out by a bold name and white card. Child items sit behind a guide line.

### Things tests depend on

Keep `side-row` (Support page links), `side-row active` (pinned by `BreadcrumbTest`), `st-<status>`, `side-link`, `active` and `data-side-status`.

### Phone drawer

Under 860px (user's request: no module row on top, no card over the page, **no** button in the navbar) the sidebar is a drawer from the left (`html.side-drawer-open`).

| Action | How |
|---|---|
| Open | The round `.side-open` button fixed at the bottom left (outside `<header>`), or a swipe in from the left edge |
| Close | That button (it becomes a close button beside the drawer), `.side-scrim` (`data-side-close`), Escape, a followed link, or a swipe left |

Items show **inside** the drawer under their module, with the same open and double-click rules.

### Scrolling and the footer

- The sidebar scrolls on its own: `overscroll-behavior:contain`, and `sidebar.js` keeps the mouse wheel inside it on wide screens, so the page never moves.
- The footer is **full width** under the sidebar (beside it looked like an overlap).
- So the footer never pushes the sticky sidebar up (user: "the sidebar moves"), `fitSide()` in `sidebar.js` sets the sidebar's max-height on scroll so it ends at the footer's top. The sidebar gets shorter and scrolls inside itself; it never moves.
- Pages with little content must not scroll (no forced `min-height` on `<main>`).

### In-place navigation

`<aside id="side-menu" data-sync>`: `partial.js` redraws it after in-place navigation.

## Recent pages

Files: `partials/recent`, `public/js/recent.js`. Test: `RecentPagesTest` (markup only). It uses the `.side-panel` CSS.

- **Hovering** the header cRc logo (or arrow down from the keyboard) shows a slide-out strip. A click still goes to the dashboard.
- It lists pages visited in this tab, newest first with the date and time of the last visit: up to 50 in one scrolling row, current page left out.
- It has a "Dashboard" link and no "Clear" button (the user had it removed).
- Without JavaScript, and on touch screens, the logo is just the dashboard link.

### Privacy

Browser-only: `sessionStorage` keyed by user id and cleared on log out, because titles can name contacts and tickets. Nothing goes to the server.

### Per module

Each visit is stored with its module (`#module-theme`). The strip shows the module in use, two tabs (Support Desk / CRM Desk) switch history, and the first link is that module's dashboard.

## Logos

### cRc badge (header and login)

- `partials/logo` is the badge as inline SVG, so the c, R, c and the dot "dance" (user's request): every 6 s, non-stop on hover, still under `prefers-reduced-motion`.
- Keep its shapes the same as `public/images/crc-badge.svg` (favicon, footer).

### Support Desk (sidebar, `.sup-logo`)

- The headset tilts as if listening every 6 s, with sound-wave rings and a blinking orange mic dot.
- On hover it bobs, glows and its items slide in one by one (hover only, not on every page change).
- The CSS is after `.crm-badge` in the layout. Nothing moves under `prefers-reduced-motion`.

Test: `SideMenuTest`.

### CRM Desk (`partials/crm-logo`)

The **same** badge as the cRc logo (same shapes, dot and dance) but reading "cRm" on pink `#D6336C`. It is the CRM Desk module logo in the sidebar. Keep the two badges alike when one changes.

## Module colours

CRM Desk pages (`crm.*`, and search with `module=crm`) use CRM pink on the navbar, the cRc logo and the footer. Every other page uses the usual blue.

How it works:

- The layout sets `<html data-module="crm|support">`.
- After in-place navigation, `sidebar.js` copies it from the **text** of the `#module-theme` marker (`data-sync`). `partial.js` copies only `innerHTML`, so never keep such state in an attribute.
- A click on a sidebar module item (or the header logo) switches the colour at once.
- The footer logo is the inline `partials.logo` (class `f-logo`) so it can change colour.
- CSS: the `html[data-module=crm]` rules after `footer.site`.

The navbar and footer have **no** coloured border line in either desk (user's request).

## Login page

`auth/login.blade.php`: a full-bleed split screen (`main:has(.login-shell)` removes the page padding).

- **Left:** indigo brand panel (hidden under 900px).
- **Right:** "Welcome back" form with icon fields, show/hide password toggle, red invalid state, gradient button and a "no public sign-up" note.
- The form keeps `data-no-ajax`.
- Page CSS is pushed to `<head>` with `@push('assets')`. The small-screen `@media` rule must stay **last** so it overrides the base rules.
