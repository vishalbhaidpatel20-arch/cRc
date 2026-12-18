# Tables, grids, filters, pop-up forms and partial refresh

Part of the project instructions in [`CLAUDE.md`](../CLAUDE.md). Paths are relative to `cRc/`.

## Contents

- [Data grids](#data-grids)
- [Adding a grid table](#adding-a-grid-table)
- [Grid loading without a flash](#grid-loading-without-a-flash)
- [Pins](#pins)
- [List filters and auto search](#list-filters-and-auto-search)
- [Pop-up forms](#pop-up-forms)
- [Partial refresh](#partial-refresh)

## Data grids

**All data tables are grids.** The server sends a plain `<table class="list" data-grid>`, and `resources/js/grid.jsx` (AG Grid + React, loaded by `resources/js/app.js` through `@vite`) replaces it with a sortable grid built from the table's cells. Cell HTML is kept, so links, tags and forms still work. The plain table is the no-JavaScript fallback.

Run `npm run build` after changing `grid.jsx`.

### Two sizes

| Size | Used for | Behaviour |
|---|---|---|
| Full size | List pages, a company's contacts, Modules | Fits the window and widens the page |
| Embedded | Dashboard cards, a ticket's assignment history | Fixed rows per page, as tall as its rows, no page widening |

- Full size: `main` goes full width through `main:has(.grid-host)`. The admin and agent dashboards are also full width (`main:has(.dash-hero)`).
- Embedded: `<x-grid-skeleton :total="..." :page-size="5" />` + `<table ... data-grid data-page-size="5">`.

### Paging

Paging and filtering stay **server-side**.

- Every grid has AG Grid's own pager (first, previous, "Page 1 of N", next, last; no "go to page" box).
- A "Page Size" dropdown offers 6, 10 or 20 (user's request). The default is 6. The choice is one `localStorage` value shared by all grids (`SIZES` in `public/js/grid-size.js`).
- A grid is as tall as the rows on its page (56px rows plus header and pager). `crcGridLayout(total)` is shared by the placeholder and `grid.jsx`.
- The server sends up to `config('crc.per_page')` rows (200, env `CRC_PER_PAGE`; `tests/TestCase.php` sets 20).
- `partials.pager` is only a fallback bar for bigger lists or no JavaScript. It sits inside the `results` area, 20 per page.
- After a create, redirect to the page where the new row sits.

### Fitting the window

The user does **not** want the page to scroll because more rows were chosen.

- On one-table list pages above 860px, rows are compressed to fit the window (down to 36px) and the rest scrolls inside the grid.
- `.grid-compact` keeps **two** lines per cell in smaller type. Never hide or force cell content onto one line (the user saw "Primary" cut to "Pri...").
- Long text is clipped to 2 lines with a hover tip.

### Theme

- The theme is `crcTheme` in `grid.jsx` (`themeQuartz.withParams`): blue header, striped and hover rows, rounded corners.
- Sortable columns always show sort arrows.
- Each column is at least as wide as its header text.
- Ticket Type/Status and user Role/Status cells are pills.
- Do **not** change row, header or pager heights there: `grid-size.js` computes the grid height.

### Status links

All / Open / In progress / Waiting / Resolved link to `tickets.index?status=...` (agents see only their own tickets). They carry `data-swap-main`, so `partial.js` swaps the whole `<main>` even on the same page and the filter bar follows. `sidebar.js` marks the active link after each navigation.

## Adding a grid table

1. Add `data-grid` to the table. List tables go inside the `results` area.
2. Give it a header `<tr>` of `<th>`. Header cells are the columns.
3. Use one `<td>` per column. No `colspan` rows except the empty message.
4. Keep the "No ... found" row for an empty list.
5. Add a [placeholder and the grid assets](#grid-loading-without-a-flash).
6. Add [pins](#pins) if its rows are worth keeping on top.

### Column options

| Option | Effect |
|---|---|
| `data-flex="3"` | Wider column |
| `data-flex` below 1 | Narrow column |
| `data-nosort` | Not sortable |

### Text wrapping

- Cell text wraps to 2 lines. The cell span in `grid.jsx` needs `minWidth: 0` and `whiteSpace: 'normal'`: AG cells are nowrap flex containers, so without these long text is cut off on one line.
- Give a column with long text or pills enough `data-flex` (see the Conversations table).
- From 1440px wide, link names stay on one line (`unbreakableWidth`). Wrap other short labels in `<span class="nw">` for the same.

### Forms inside rows

Inputs and buttons in a row use `form="id"` pointing to a `<form id>` **outside** the table (see Modules).

### Key/value details tables

**Exception (user's request, 2026-12-18):** the CRM task / meeting / call page (`crm.activities.show`) uses a detail
*sheet* instead: status cards on top (`partials/status-cards`), a header with initials (`crm/_avatar`), key facts, tabs without
JavaScript (`crm/_tabs`) and a two-column overview (`dl.crm-kv`). It follows the user's reference screenshot, not an
exact copy. The **lead** page was first built this way and then rolled back at the user's request: it keeps the
grid-based details table. The sidebar's separate Leads status group (All, New, Contacted...) was also removed at the user's request: the CRM card has one "Leads" link.

A details table is a two-column grid too: a `Detail` / `Value` header, one row per field, `data-nosort` (see the ticket page). The grid keeps only the cell content, not the `<td>` class, so wrap an overdue date in `<span class="overdue">` to keep it red.

## Grid loading without a flash

With JavaScript on, the plain table must **never** be painted.

1. Put `<x-grid-skeleton :total="$rows->count()" />` directly before every `data-grid` table.
2. On the page add `@push('assets') @include('partials.grid-assets') @endpush` (this requests the grid chunk from `<head>`, not after `app.js`).

How it works:

- `public/js/grid-size.js` (synchronous, in `<head>`) sets `<html class="js">`, so CSS hides the table next to a placeholder.
- It also owns the sizing rule `crcGridLayout`, so the placeholder and the grid have the same height.
- The grid mounts inside the placeholder. An empty list has no placeholder, so its "No ... found" table shows.
- If the grid cannot load, `app.js` (or an 8-second timer) removes `js` and the plain table shows.
- `partial.js` compares an area with its server HTML (`area._srcHtml`), so an unchanged grid is not rebuilt. It fires `partial:updated` after a swap so grids re-mount.

## Pins

Files: `public/js/pins.js`, `partials/pin-button`. Test: `PinTest` (markup only).

- **Browser only**, at the user's request: `localStorage` per user (kind and id only). No table, route or server code. Do not move pins to the database.
- Where: every data table with rows worth keeping on top (lists, dashboard, progress, company and agent page tables). **Not** the ticket's detail and assignment-history tables.
- Limit: 3 per **kind**, shared between tables of that kind. Kinds: company, contact, interaction, ticket, user, deleted, lead, account, crm_contact (CRM contacts), deal, campaign, template, module, notification.
- New data table: include the button in its name cell and add any new kind to `NAMES` in `pins.js`.
- There is **no pin column** (the user found it extra). The button sits at the right edge of the name cell (Conversations: the When cell). It shows on row hover, always on pinned rows, and faintly on touch screens.
- `grid.jsx` keeps pinned rows on top after sorting.
- A pinned row beyond the server's first 200 rows is not pulled forward.

## List filters and auto search

### Filters

| List | Filters |
|---|---|
| Companies | City, Industry (values from `CompanyRepository::filterValues`, scoped) |
| Contacts | Phone (also matches WhatsApp), email, last contacted (today, 7 days, 30 days, older, never) |

Test: `ListFilterTest`.

### Auto search

- GET filter forms (`form.filters`) have no Search/Filter button (it is kept inside `<noscript>`).
- `partial.js` submits them 300 ms after typing, and at once when a select, checkbox or date changes.
- The newest request wins, and the history entry is replaced, not added.
- The search box is 250px (`.filters input[name=q]`); its hint is in `title`.

## Pop-up forms

New create and edit forms follow this pattern, not a separate page plus redirect.

### Where they live

| Action | Pop-up location |
|---|---|
| Create company, agent, contact, ticket, template | On the list page |
| Edit company, contact, ticket | On the detail page |
| Edit template | Per row |

### Building one

- A native `<dialog>` through the `<x-modal>` component (`resources/views/components/modal.blade.php`).
- The trigger is a normal link to the stand-alone create/edit page (`data-modal="<dialog id>"`), so it works without JavaScript.
- Field markup lives in `_fields.blade.php` partials shared by the pop-up and the stand-alone page.

### After submit

- **Success:** the controller redirects to the **list** (page computed so the new row is visible) with `->with('highlight', $id)` and a flash status. The list marks that row `row-new`.
- **Failure:** redirect back; the pop-up reopens because `old('_modal')` equals its marker.
- A page with several pop-ups must scope old input and errors per pop-up (see `templates/_fields`).

### Opening from another page

`?new=1` (plus `company_id` / `contact_id`) opens the create pop-up pre-filled.

## Partial refresh

`public/js/partial.js` (plain JavaScript, loaded by the layout) avoids full-page reloads. Everything still works without JavaScript as ordinary links and forms.

### Forms and same-page links

Inside a region, it sends them with `fetch()` and swaps only the `data-region="name"` areas whose HTML changed.

| Reply | What happens |
|---|---|
| Different set of areas | Swaps `<main>` |
| Error status | Shows the error page |
| Network failure | Submits normally |

### Navigation

Any same-site link fetches the page and swaps only `<main>`, plus the title, history and scroll position. Back and Forward work the same way. The header and the script stay.

A page's own CSS (`@push('assets')` styles and stylesheet links in `<head>`) is copied into the live `<head>` (`addPageStyles`). Without that, a page such as Calendar shows unstyled when reached by clicking.

### Rules for pages

- A page that changes in place must expose the **same named areas on every request**: use an always-present wrapper, never an `@if`-ed one.
- Common areas: flash messages use `partials/flash` (the `flash` area); lists put table and pager in `results`; dashboards use `cards`, `queue`, `workload`.
- `<x-modal>` sets `data-open` when the pop-up must be open.
- The script's own click handler opens `+ New` / `Edit` links. Never attach per-link handlers in a modal.
- Scripts inside an area re-run when it is swapped, so keep them idempotent.
- Opt out with `data-no-ajax` (logout and login forms).
