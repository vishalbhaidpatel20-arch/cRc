# E2E test data

Single place to keep track of the data the end-to-end tests use, and the data for manual
testing. Update this file whenever a journey test or the seed data changes.

## 1. How the E2E tests run

| Item | Value |
|---|---|
| Location | `tests/Feature/E2E/` |
| Run all E2E | `php artisan test tests/Feature/E2E` |
| Run with test names | `php artisan test tests/Feature/E2E --testdox` |
| Run the whole suite | `php artisan test` |
| Database | `crc_test` (MariaDB), set in `phpunit.xml` |
| Isolation | `RefreshDatabase`: every test starts from empty tables |
| Dev database | `crc`. **Tests never touch it.** Never run `migrate:fresh`/`db:seed` against it from a test. |
| Login in tests | Real `POST /login` (session + middleware), via `JourneyHelpers::loginAs()` |
| Not covered | Real browser, JavaScript, CSRF rejection (Laravel disables CSRF in tests) |

The `crc_test` database must exist once: `CREATE DATABASE crc_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
Tables are created by the migrations on the first test run.

This file covers the data of the E2E journeys (section 3) and of the earlier feature tests (section 3b).

## 2. Where test data comes from

No shared fixtures or seed file: **each test builds its own data**, so tests stay independent.

| Source | Used for |
|---|---|
| `User::factory()` | Users. States: `admin()`, `agent()`, `inactive()`, `invited()` (no password) |
| `Company::factory()` | Companies (random name, code `CMP####`, active) |
| `Contact::factory()` | Contacts (random person, linked company, role `end_user`, channel `email`) |
| `JourneyHelpers` | `makeAdmin()`, `makeAgent()`, `loginAs()`, `logout()`, `browse()`, `submit()` |

**Default password for every factory user: `password`.** (`loginAs($email)` uses it automatically.)
Factory defaults: `role=agent`, `all_companies=1`, `is_active=1`.

## 3. Fixed values used by each journey

Only values the tests assert on are listed. Everything else is random from the factories.

### AdminOnboardingJourneyTest
| Data | Value |
|---|---|
| Admin | name `Boss Admin` (random email), password `password` |
| Companies | `Journey One` (J1), `Journey Two` (J2), `Journey Three` (J3) |
| New agent | `Rita Restricted`, `rita@example.com`, phone `9000000001` |
| Agent temp password | `temp-pass-123` |
| Agent access | restricted (`all_companies=0`) to Journey One + Journey Two |
| Extra field sent | `role=admin` (must be ignored; agent stays `agent`) |
| Bad submission | password `short`, confirmation `nope` (must create nothing) |

### ClientDataEntryJourneyTest
| Data | Value |
|---|---|
| Bystander company | `Bystander Ltd` with contact `Unrelated Uma`, phone `1112223334` (must never match searches for Globex) |
| New company | `Globex Pvt Ltd`, industry `Manufacturing`, city `Surat` (the test also sends `company_code=HACKED`, which must be ignored) |
| Contact 1 | `Alice Anderson`, `alice@globex.example`, `9811100001`, Buyer, primary |
| Contact 2 | `Bob Brown`, `bob@globex.example`, `9822200002`, Manager, primary (takes the flag from Alice) |
| Duplicate-email check | `Dupe` using `alice@globex.example` (must be rejected) |
| Edit | Alice renamed to `Alice Archer`, position `Head of Procurement` |

### AgentReadOnlyJourneyTest
| Data | Value |
|---|---|
| Agent | name `Read Only Rae`, password `password` |
| Companies | `Acme Corp` (Nashik), `Hooli Inc` (Vapi) |
| Contacts | `Carol Clark` (`carol@acme.example`, `9700000001`), `Dan Dixon` (`9700000002`) |
| Ticket-based access | Rae has (resolved) tickets at Carol and Dan, so she sees both clients. A second agent with a ticket only at `Assigned Co` sees `Assigned Person` but not `Unassigned Person` (company `Unassigned Co`, a 404) until a ticket there is assigned to them |

### SecurityJourneyTest
| Data | Value |
|---|---|
| Users | random admin / agent via factories; invited user `invited@example.com` (no password) |
| Other emails | `x@example.com` (bad logins for the throttle test), `target@example.com`, `victim@example.com` |
| Company | `Some Co` plus a random company and contact for the URL list |
| Throttle | 5 bad attempts allowed per minute; the 6th returns 429 |
| Route list | `protectedRoutes()` also lists the ticket routes, `POST /notifications/read`, the conversation and template routes, `/admin/modules` (GET, POST, PUT) and `PATCH /follow-ups/1/done` |

### TicketAssignmentJourneyTest (milestone 3)
| Data | Value |
|---|---|
| Admin | `Boss Admin` (random email), password `password` |
| Agents | `Anna Agent` (`anna@example.com`), `Ben Agent` (`ben@example.com`), password `password` |
| Company / contact | `Initech` / `Peter Gibbons` |
| Decoy ticket | `Ben only: printer jam`, assigned to Ben (must never appear for Anna) |
| Ticket logged | `TPS report totals are wrong`, bug, critical, description `Cover sheet missing` |
| Assignment reasons | `Anna handles Initech`, then `Anna is out` (reassigned to Ben) |
| Second test | agent `Solo Agent` logs `How do I export?` for contact `Samir Nagheenanajar`; it is assigned to them |

### ConversationJourneyTest (milestone 4)
| Data | Value |
|---|---|
| Admin / agents | `Boss Admin` (random email), `Anna Agent` (`anna@example.com`), `Ben Agent` (`ben@example.com`), password `password` |
| Company / contact | `Initech` / `Peter Gibbons` |
| Tickets | `TPS report totals` (Anna), `Ben secret printer fix` (Ben); both for Peter |
| Template | `Progress update`, follow_up, email, subject `Update on {{ticket_no}}`, body `Hi {{name}} from {{company}}, {{agent_name}} is working on {{ticket_title}}.` |
| Bad template | body `Hi {{nmae}}, quick update.` (typo, must be refused) |
| Conversations | email outbound (the filled template), then `Peter called to ask about the export.` (call inbound, topic query) |
| Denied | linking Ben's ticket from Anna's contact form; Ben editing or deleting a log entry (404) |

### DashboardJourneyTest (milestone 5)
| Data | Value |
|---|---|
| Admin / agents | `Boss Admin` (random email), `Busy Bella` (`bella@example.com`), `Free Fred` (`fred@example.com`), password `password` |
| Tickets | Bella: `Bella critical one` (critical) plus 3 high; queue: `Queue: payroll is down` (critical, 2 days old), `Queue: change my logo` (low) |
| Second test | `Waiting in queue` (unassigned), `Late and owned` (due yesterday), `On time and owned` (due in 3 days) |

## 3b. Fixed values used by the earlier (non-E2E) feature tests

These are single-feature tests in `tests/Feature/`. They use the same rules as section 2
(`crc_test`, `RefreshDatabase`, factories, default password `password`).

### AuthTest (milestone 1, 15 tests)
| Data | Value |
|---|---|
| Users | factory admin / agent / inactive / invited users with random emails, password `password` |
| Wrong password | `wrong` |
| Unknown email | `nobody@example.com` (must get the same generic error as a wrong password) |
| Throttle | `x@example.com` with password `bad`, 6 attempts: the 6th returns 429 |
| Invited user | factory `invited()` state (NULL password): login with empty and with `password` must fail |

### AgentManagementTest (admin creates agents, 10 tests)
| Data | Value |
|---|---|
| New agent | `New Agent`, `new.agent@example.com`, phone `9000000099` |
| Temp password | `secret-pass-1` (confirmation must match; stored hashed) |
| Weak password check | `short` (rejected, minimum 8) |
| Duplicate email check | email of an existing factory user |
| Extra field sent | `role=admin` (must be ignored) |
| Companies | `T One` (T1), `T Two` (T2), `T Three` (T3): agent restricted to T1 + T2; restricted with none selected must fail |
| List check | agent named `Listed Agent` appears on the Users page |
| Public registration | `GET`/`POST /register` must return 404 |

### CompanyContactTest (milestone 2, 23 tests)
| Data | Value |
|---|---|
| Logo | `Logo Co`: upload a PNG (stored on the private disk, shown from `companies.logo`), replace it (old file deleted), save without a file (kept), tick `remove_logo` (cleared, route 404); `Bad A/B/C` (SVG, PDF, 3 MB) are refused; an agent gets 404 for the logo of a company they do not work with |
| List and page | `Counted Co` shows "N active · M resolved" with a tooltip per status on the list; the company page lists all its tickets (admin: everyone's, agent: only their own) |
| Visibility check | company `Visible Co`, contact `Visible Person`, viewed by a restricted agent (`all_companies=0`) |
| Agent write attempts | company `Hack Co` and rename `Renamed` (both must be refused, 403, nothing saved) |
| Created company | `Fresh Client`, city `Pune` (code must be `CMP###` built from its id) |
| Unique name check | `Taken Name` |
| Code is read-only | company code `CMP777`; rename to `Renamed Co` with a fake `company_code=HACKED` (code must stay `CMP777`) |
| Contact payload | `Test Person`, `test.person@example.com`, `9811111111`, role `end_user`, channel `call` |
| Contact validation | `dup@example.com` (duplicate), company id `99999` (missing), role `boss` (invalid) |
| Keep own email on edit | `same@example.com`, name changed to `Edited Name` |
| Primary contact | first contact primary, second created primary: the first loses the flag |
| Deactivation | contact `Soon Hidden` (hidden by default, visible under `status=inactive` / `all`) |
| Search | company `Zebra Traders`, contact `Quentin Findme`, `quentin@findme.example`, `9876501234`; decoy `Other Person`. Terms tried: `Quentin`, `findme.example`, `98765012`, `Zebra` |
| Company filter | `In Company A` vs `In Company B` |
| Company search | `Searchable Ltd` (city `Rajkot`, 3 contacts) vs decoy `Different Inc` |
| Wildcard check | search term `%` must not match `Plain Person` |

### TicketVisibilityTest (milestone 3, 13 tests)
| Data | Value |
|---|---|
| Users | admin (random), agents `Alice Agent` and `Bob Agent` (password `password`) |
| Tickets | `Alice invoice problem` (Alice), `Bob printer problem` (Bob), `Nobody owns this problem` (unassigned) |
| Update payload | `Alice retitled`, status `in_progress`, priority `critical`; extra `assigned_to`/`contact_id`/`company_id` must be ignored |
| Leak checks | search `printer`, company filter, `assigned=<Bob id>` and `assigned=unassigned` as Alice must show nothing of Bob's or the queue |
| Ordering | titles `T-low`, `T-crit-new`, `T-crit-old`, `T-high` created 9, 1, 5, 2 days ago: expected order crit-old, crit-new, high, low |
| Resolved | `Already fixed one` (hidden by default, shown with `status=resolved` / `all`) |
| Dashboard | Alice: 1 critical + 1 resolved + the starting ticket = 2 open; Bob's 4 criticals not counted |

### TicketAssignmentTest (milestone 3, 13 tests)
| Data | Value |
|---|---|
| Users | admin (random), `Alice Agent`, `Bob Agent`, plus an inactive agent for rejection checks |
| Ticket payload | bug, high, title `Invoice total is wrong`, description `Tax missing` |
| Invalid values | contact `99999`, inactive contact, topic `rant`, priority `urgent`, empty title, inactive agent, admin as assignee |
| Reasons | `Knows this client`, `Alice on leave` |
| Moving ticket | `Moving ticket` (Alice to Bob); `Alert me please` (assignment alert on Alice's dashboard); `Waiting in queue` vs `Already owned` (assignee filter) |

### InteractionTest (milestone 4, 28 tests)
| Data | Value |
|---|---|
| Users | `Boss Admin`, `Alice Agent`, `Bob Agent` (password `password`) |
| Log payload | topic `query`, channel `call`, direction `inbound`, summary `Asked how to export the report.` |
| Invalid values | empty summary, topic `rant`, channel `pigeon`, direction `sideways`, a future date, `not a date`, 5001-character summary |
| Spoofing | `user_id` of Bob and `contact_id` 99999 posted by Alice are ignored (author = session user) |
| XSS check | summary `<script>alert(1)</script>` must be shown escaped |
| Ticket links | `Alice linkable` (Alice's) vs `Bob hidden one` (Bob's); Bob's ticket and a queue ticket must be refused as links for Alice |
| Log filters | contact `Findable Fiona`; entries `WA bug chat` (alice, whatsapp, bug, 2 days ago) and `Phone query chat` (bob, call, query, 10 days ago) |
| Mine / visibility | `Mine alice entry`, `Bobs entry here`, `Chat about bob ticket` (shows "another agent's ticket" to Alice) |
| Templates | `Status update` (subject `Update on {{ticket_no}}`, body `Hi {{name}} from {{company}}, {{agent_name}} here about {{ticket_title}}.`), contact `Carla Client`, ticket `Printer jam`; `Secret inactive body` (inactive, must not render) |
| Template admin payload | `Fresh`, category bug, email, subject `Hello {{name}}`, body `Dear {{name}}`; renamed to `Renamed`; duplicates `Taken` (email) |
| Bad placeholders | `{{nickname}}` in body, `{{secret}}` in subject (both refused) |
| Template list | `Live template` (agents see) vs `Retired template` (inactive, admins only) |

### ContactPageTest (contact page redesign, follow-ups, modules; 26 tests)
| Data | Value |
|---|---|
| Users | `Boss Admin` (random email), `Alice Agent`, `Bob Agent` (password `password`) |
| Contact | `Rohan Shah`, `Operations manager`, primary, business `Apex Retail Pune`, dept `Operations`, role decision_maker, prefers whatsapp, phone and WhatsApp `9800000210`; profile preferred time `10am to 1pm` |
| Modules | `Billing`, `Reports` (attached), `Unused` (not attached, must not show); `Module 1`, `Module 2` for the edit/create tests |
| Initials | `Rohan Shah` gives RS, `madonna` gives M, `  anna   bell   cole ` gives AB, empty gives ? |
| History | `An earlier chat`; 17 rows for `Busy Bee` (shows "See all 17 conversations"); rows `WA row` (WhatsApp inbound, bug, yesterday 10:45) and `Meeting row` (meeting outbound, customization, 20 days ago) |
| Template picker | `Hello tpl`, subject `Hi {{name}}`, body `Dear {{name}}, welcome.` for contact `Pat Picker` |
| Follow-ups | summary `Talked about invoices.`, follow-up tomorrow (pending, assigned to the author); past date and `soon` rejected; a 500-character summary is shortened to 255 or less |
| Dashboard | `Call Dora back` (due today, shown), `Future one`, `Bobs reminder`, `Already done thing` (all hidden), `Missed call` (3 days overdue, flagged) |
| Modules admin | `Billing`, `Reports`, renamed to `Invoicing`; duplicate, empty and 101-character names rejected |

### AgentProfileTest (6 tests)
| Data | Value |
|---|---|
| Agent | `Priya Nair`, Support Team Lead, Customer Support, phone and WhatsApp 9811111111; tickets: 1 open overdue, 1 open, 1 resolved (+ another agent's ticket that must not show) |
| Checks | agents get 403 and guests go to login; stats open 2, overdue 1, resolved 7 days 1, resolved total 1; a restricted agent lists "Allowed Co"; admins and deleted agents are 404; names link from Users and Team progress; the New agent form saves designation, department and WhatsApp |

### CrmDashboardTest (4 tests)
| Data | Value |
|---|---|
| Sidebar / navbar | the Support logo links to the user's dashboard, the CRM logo to `/crm`; the navbar has no page links |
| CRM | `/crm` for admins and agents, guests go to login; fixed sample values only, never a support desk company or contact |
| Support dashboard | `Late Agent` with an open ticket 2 days overdue and a resolved one: status tiles count 1 resolved, "Team today" shows 1 needing attention ("1 overdue ticket") |

### GlobalSearchTest (6 tests; autocomplete order: names starting with the text first, people before tickets on a tie, typed part in `<mark>`)
| Data | Value |
|---|---|
| Module | the header box searches Support Desk on support pages, CRM Desk on `/crm` (hidden `module` field, placeholder) |
| Support | "zephyr" finds a ticket, `Zephyr Mills`, `Zephyr Contact` and (admins only) `Zephyr Agent`; an agent searching "quasar" finds only their own ticket |
| CRM | "example foods" in CRM finds the sample lead and deal, never a support desk company with that name (and the reverse) |
| Preview | `?preview=1` is only the dropdown list; 1 letter asks for 2, no match says so |

### SetupTest (4 tests)
| Data | Value |
|---|---|
| Header | a gear (`title="Setup"`) on every page, marked active on `/setup` |
| Cards | General ... Developer Hub in order; Users, Modules and Fields, Templates, Personal Settings are links, Audit Log is "coming soon" |
| Agents | no admin pages listed (Users, Modules and Fields, Team progress left out); guests go to login |

### TeamProgressTest (10 tests; white header, four summary cards that filter the groups (Doing well first), then one compact card per agent per group, with a Day or Last 7 days view)
| Data | Value |
|---|---|
| Agents | `Anna Agent`, `Ben Agent` (+ `Cara Agent`, `Dan Agent` for verdicts, a deactivated `Gone Agent`); time frozen at 12:00 so today/yesterday are stable |
| Counts | Anna: 2 resolved today + 1 yesterday, 2 conversations today + 1 yesterday, 1 follow-up done today |
| Last 7 days | Anna: 1 ticket resolved 3 days ago and 1 conversation 5 days ago count in the week (`?days=7`), not in today; a conversation 9 days ago counts in neither |
| Planned work | Anna: ticket due today and resolved, ticket due today open, follow-up due today pending = 1 of 3 (33%); a cancelled follow-up and a ticket due in 3 days do not count |
| Verdicts | Anna overdue ticket + overdue follow-up = attention; Ben open work and no activity = idle; Cara open work and a conversation = on track; Dan nothing = free; order attention, idle, good, free |
| Past day | planned ticket still open = attention ("1 of 1 planned item was not completed"); done = "All planned work completed" |
| Other | agents get 403, guests go to login; invalid or future date shows today; deactivated agents are left out; `resolved_at` is set on resolve and cleared on reopen |

### AdminDashboardTest (milestone 5, 22 tests)
| Data | Value |
|---|---|
| Users | `Boss Admin` (admin), `Anna Agent`, `Ben Agent`; extras `Zed Agent`, `Amy Agent` (ordering), `Gone Agent` (inactive, holds 2 open tickets), `Empty Gone` (inactive, nothing open) |
| Cards | open = not resolved (4 in the card test), unassigned 1, critical 2, overdue 1; resolved tickets count nowhere |
| Queue order | `Q-crit-old` (5 days), `Q-crit-new` (1 day), `Q-high`, `Q-low`; excluded `Q-resolved`, `Q-owned`; cap 10 shown of 13 |
| Workload | Anna: 1 critical, 2 high, 3 medium, 4 low open (10) plus 5 resolved criticals ignored; Ben: 1 high; 7 unassigned criticals belong to nobody |
| Order | busiest first, then name: Zed (3), Ben (1), Amy (0), Anna (0) |
| Overdue | Anna: due 2 hours ago (counts), due tomorrow, no due date, resolved and past due (do not count) |
| Bar scale | Anna 4 open, Ben 2 open: widths 100% and 50% |
| Return target | `from=dashboard` goes back to the dashboard; `from=https://evil.example/` is ignored (goes to the ticket) |
| Agent privacy | `Queue secret title` and `Bens private ticket` must not appear on Anna's dashboard |
| Follow-ups / conversations | one conversation 5 minutes ago (today), one 3 days ago; follow-ups: pending yesterday (overdue), done yesterday, pending today (not overdue) |

### CompanyModalTest and PopupFormsTest (pop-up forms; 16 + 34 tests)
| Data | Value |
|---|---|
| Company pop-up | `Popup Traders` (Retail, Pune); duplicate `Taken Name`; invalid email `not-an-email`; boundary checks with `Alpha 01..25`, `Zulu Last Company`, `Zzz Twentieth`, `Zzz Twenty First`, `AAA First Company`, `Dormant 01..30` (inactive) |
| New agent | `Brand New` (`brand.new@example.com`, password `secret-pass-1`); failed submit `Half Done` (`half@example.com`, password `short` vs `different`) |
| New contact | `Pop Person` (`pop.person@example.com`, module `Module 1`); duplicate email `taken@example.com` with typed name `Typed Name`; page test `Alpha 01..25` plus `Zulu Last`; companies `Pop Company`, `Live Company`, `Dormant Company`, `Preselected Co` |
| New ticket | `Pop-up ticket`, `Agent pop-up ticket`, `Low and late` (25 criticals first, so page 2), `Newest critical`, `Mine alone`, `No contact chosen` (empty contact), contact `Pickable Person`, `Linked Person` |
| Templates | `Pop template`, `Alpha tpl` / `Beta tpl` (edit pop-ups; Beta edited to `Edited beta` with bad placeholder `{{nickname}}`), `Typed new one` (bad `{{oops}}`), `Old name` renamed `New name` |
| Edit pop-ups | company `Edit Me Co` to `Edited Co` (city `Old City` to `New City`); contact `Edit Me` to `Edited Person` (role finance); ticket `Before edit` to `After edit` |

### Unit
`tests/Unit/ExampleTest.php`: Laravel's default placeholder (1 test, no data).

### Unit tests (models, middleware, factories, database, services; 99 tests, plus 128 below)
| Data | Value |
|---|---|
| User | password `plain-secret` (must be hashed, never stored plain); `Fill Test` with `user_id=999` (id must be ignored); factory default password `password` |
| Company search | names `Zebra Traders`, `50% Off Ltd`, `A_c Corp` vs `Abc Corp`; code `XYZ123`; city `Rajkot`; industry `Textiles`; decoy `Decoy`. Terms: `Zebra`, `zEBRA`, `  Zebra  `, `%`, `A_c` |
| Contact search | `Quentin Findme`, `q@findme.example`, phone `9876501234` (term `98765012`), whatsapp `9555500000`, position `Chief Wizard`, business `Gadget Emporium`, company `Zebra Traders`; `100% Owner`, `A_c Person` vs `Abc Person` |
| Contact enums | `PRODUCT_ROLES` / `CHANNELS` are compared with the `contacts` enum columns in `information_schema` |
| Middleware | roles `admin` / `agent`; inactive user must get `Your account has been deactivated.` and a redirect to `route('login')` |
| Trigger | interactions at `2026-03-01 10:00:00`, `2026-03-05 09:30:00`, back-dated `2026-02-01 08:00:00` |
| Schema guards | ticket `TKT-0001`, comment `orphan` (no author, must be rejected by `chk_tc_author`), duplicate email `dup@example.com` |

#### Unit tests added for tickets, policies, follow-ups, interactions, templates and notifications (128 tests)
| Data | Value |
|---|---|
| Fixed clock | `Carbon::setTestNow('2026-06-15 12:00:00')`, reset in `tearDown` |
| Ticket enums | `TOPICS`, `PRIORITIES`, `STATUSES` compared with the `tickets` enum columns in `information_schema` |
| Ticket search | `TKT-ZZ9001`, title `Printer on fire`, description with `quokka`, `100% broken` vs `100 broken`, `A_c failure` vs `Abc failure`; padded term `   Printer   ` |
| Ticket priority order | critical, high, medium, low (created in the order low, critical, medium, high) |
| Ticket overdue | due `2026-06-15 11:59:59` overdue, `12:00:01` not overdue, resolved with past date not overdue |
| Visibility scope | two agents, one admin, one unassigned ticket; `actingAs` plus `$this->app['auth']->forgetGuards()` between users |
| Policy | admin, assigned agent, other agent, unassigned ticket; `assign` is admin only |
| Follow-up labels | now `2026-06-15`: due `06-15` today, `06-16` tomorrow, `06-14` yesterday, `2026-12-05` gives `on 5 Dec`, `2030-12-05` gives `on 5 Dec 2030` |
| Interaction labels | `2026-06-15 08:05` gives `Today, 08:05`, `2026-06-14 23:59` gives `Yesterday, 23:59`, `2026-01-18` gives `18 Jan`, `2025-10-18` gives `18 Oct 2025`; channel `whatsapp` gives `WhatsApp` |
| Initials | `Rohan Shah` RS, `Rohan` R, `Anna Beth Carter` AB, `Ünal Çelik` ÜÇ, empty or blank gives `?` |
| Modules | `Billing`, `Invoicing`, `Reports` (listed alphabetically); profile birthday `1990-04-17`, language `Gujarati` |
| Template | placeholders `name`, `company`, `ticket_no`, `ticket_title`, `agent_name`; `token('name')` is `{{name}}` |
| Notification | ticket `TKT-N0001`, title `Printer on fire`, priority `high`, assigned by `Ada Admin`, reason `Urgent` / `Covering for Bob` / null; channel is `database` only, `read_at` null |

### CalendarTest (calendar and plan reminders; 20 tests)

`GET /calendar` (an icon next to the bell in the header, for admins and agents; it is no longer in the text menu): a Monday-first month grid with tickets by due date (overdue red,
due amber; resolved and undated ones left out; agents only their own tickets), the user's follow-ups and their own plans, plus a day agenda and an
"Overdue now" list; bad `month` / `day` values fall back safely. Plans (`calendar_events`, owner-only: others get 404 on update/done/delete and never
see them, admins included): created with a title, date, optional time or all day, a reminder (none, at the time, 5/10/15/30 min, 1/2 hours, 1 day
before) and notes; the form is validated and a failed submit reopens the pop-up with its errors. Times are stored in UTC and shown in the viewer's
timezone (cookie `crc_tz`, hidden `tz` field; aliases such as `Asia/Calcutta` work, an unknown zone falls back to UTC and never blocks saving).
Reminders (`EventReminders`): sent once as a notification when start minus the reminder has passed, only to the owner, never for done plans or plans
without a reminder, stale ones (more than 6 hours past) stay quiet, scheduling something already past does not fire, editing only the title does not
re-send but moving the plan re-arms it. The bell poll and the notifications page trigger it for the signed-in user, and the scheduled command
`crc:send-reminders` (every minute) covers everyone. The feed returns the pop-up details (kind, url, age), and opening a reminder goes to that day in
the user's own clock (or to the calendar with a note if the plan is gone). The look of the grid and the amber toast are checked by hand in the browser.


### DashboardDesignTest (redesigned dashboards and full-width pages; 8 tests)

Both dashboards are titled "<First name>'s dashboard" (admin and agent) (the browser tab stays "Agent dashboard"); both dashboards use the full page width
(`main:has(.dash-hero)`); the admin dashboard has icon stat cards, "Open tickets by priority" and "by status" panels (bars scaled to the
biggest value, resolved tickets not counted, rows link to the filtered ticket list) and "Recent conversations" (latest five); empty states
for both dashboards; the agent dashboard's overdue count ignores resolved tickets and its cards link to the filtered lists / notifications.

### NotificationTest (notification system; 13 tests)

Assigning a ticket notifies the agent (`TicketAssigned`); an agent resolving a ticket notifies the admin who made the latest
assignment to them (`TicketCompleted`). Covered: only the move to resolved by the agent who holds the ticket counts (not other status
changes, not saving an already resolved ticket again, not an admin resolving); the latest assigner is the one told after a
reassignment; with no assignment record every active admin is told (inactive skipped); the feed JSON (`unread`, newest unread id and
text, HTML) shows only the caller's own; `/notifications/{id}/open` marks read and goes to the ticket, other users get 404;
mark-all-read for AJAX and plain posts, only for the caller; the bell (count, hidden at 0, csrf meta, script) in the header; the full
list shows both kinds and an empty state (checked on the table row, not only the bell); the presenter copes with old and unknown
notifications; an agent who lost the ticket sees only its number ("TKT-0555 (no longer yours)"), never its title, and opening it goes
to their ticket list, not a 404. The live bell (20 s polling, toast, opening in place) is checked by hand in two browser sessions.

### AccountDeletionTest (deleting agents = soft delete, admin restore; 15 tests)

- An admin deletes an agent, or an agent deletes themselves with their password: `users.deleted_at` is set (SoftDeletes), the row
  keeps name, email and phone, open tickets go back to the queue with an "Agent account deleted" history row, pending follow-ups
  are cancelled; private plans and notifications are kept for a restore.
- The deleted agent leaves the Users list (and appears under "Deleted agents" with a Restore button), cannot sign in and cannot
  be given a ticket; history (a resolved ticket, the contact's log) still shows them by name.
- Restore (`PATCH /admin/users/{id}/restore`, admin only): clears `deleted_at`, sets `is_active`, the agent is back in the list and
  signs in again. An agent gets 403; restoring an agent who is not deleted, an admin or an unknown id is a 404.
- Admins cannot be deleted; agents cannot delete others; deleting twice is a 404; a deleted agent's email cannot be reused and
  the error says why.

### TicketStatusFromLogTest (change a ticket's status from the conversation log; 11 tests)

- The Conversations page has a "Ticket status" column (coloured `pill st-<status>`) showing the linked ticket's current status;
  for another agent's ticket it shows nothing (the row already says "another agent's ticket").

- The ticket page's "Log a conversation" form has a "Ticket status" dropdown: "Keep as <current>" (empty, the default) plus the
  other statuses (Open, In progress, Waiting, Resolved). Saving the log with a status changes the ticket in the same
  transaction and the flash says "Conversation logged. TKT-0001 is now In progress."; an empty value keeps the status.
- "Resolved" from the log closes the ticket: it leaves the open lists and counts and shows under the "Resolved" filter.
- An unknown status (e.g. "not_resolved") is rejected and nothing is saved. On the contact page the status applies only to the ticket picked under
  "About ticket"; with no ticket it is an error. Another agent's ticket cannot be changed (404 / cannot be linked); admins can
  change any ticket.
- The holding agent picking "Resolved" dispatches `SendTicketCompletedNotification` (same rule as the Edit form, shared in
  `App\Services\TicketCompletion`); other statuses do not.

### Agent access from assigned tickets (CompanyContactTest, InteractionTest, TicketAssignmentTest, journeys)

- Agents see only the companies of their tickets, those companies' contacts, and conversations on their tickets or logged by
  them with a contact they can still see; everything else is a 404. An agent with no tickets sees no companies/contacts.
  Reassigning the ticket moves the access. Agents cannot log with, or open a ticket for, a contact they cannot see
  ("Choose a contact from a company you work with."). Admins see everything.
- Helpers in `tests/TestCase.php`: `workAt($agent, $contactOrCompany)` (adds a resolved ticket there) and
  `agentsWorkAtEveryNewContact(...)` (page-rendering tests in ContactPageTest and InteractionTest).

### RecentPagesTest ("Recent" panel behind the cRc logo; 2 tests)

- Signed-in pages carry the panel, the script and the logo's plain dashboard link; the login page has none. The list itself
  (remembering pages, opening on hover, closing on leave, log out) is checked by hand in the browser.

### SideMenuTest (left sidebar: page links with Tickets first, then "Modules"; ticket status cards; animated Support Desk logo (still under reduced motion); 7 tests)

- The sidebar has one "Tickets" link (no status list), then Companies, Contacts (and Users / Team progress for admins; no
  Conversations), then the Modules list with every module by name and logo (a general one when no word matches). A CRM module
  carries its eight components (Leads ... Campaigns) in a card beside it; a module with no components has none.
- The ticket page has a card per status (All, Open, In progress, Waiting, Resolved) with counts, scoped to the agent; the shown
  status is marked `dstat-active`. Opening the module cards and the pinned Modules button are checked by hand in the browser.

- Every signed-in page (admin and agent) has the left sidebar (`<aside id="side-menu">`, `js/sidebar.js`) with All / Open /
  In progress / Waiting / Resolved tickets links to `tickets.index?status=...`; the login page has none.
- Each status link lists only that status, and an agent only their own tickets; "all" lists every status. The active link and the
  same-page swap are checked by hand in the browser.

### ResponsiveLayoutTest (phones and tablets; 3 tests)

- The viewport tag is present; signed-in pages have the menu button and `#nav-links` popover; the menu carries Log out and, for
  agents, the account link (admin and agent from factories). Layout itself is checked by hand in the browser at 320, 360, 768,
  1024 and 1366px: no horizontal page scroll, menu, pop-ups, bell, sidebar panels, grid pager, calendar.

### HorizonDashboardTest (2 tests)

- Gate `viewHorizon`: only active admins; guests, agents and deactivated admins are refused.
- `/horizon` is 403 for guests and agents, 200 for an admin (Horizon routes are skipped by the SecurityJourneyTest route list).

### TelescopeDashboardTest (2 tests)

- Telescope is not loaded in the testing environment (no provider, no `viewTelescope` gate, `/telescope` is 404); it loads only when `APP_ENV=local`.
- With it registered by hand: gate `viewTelescope` allows only active admins; `/telescope` is 403 for guests and agents, 200 for an admin.

### NotificationQueueTest (queued notifications; 7 tests) and tests/Unit/Jobs (13 tests)

Notifications are sent by queued jobs (`app/Jobs`, queue `notifications`); the tests use `Queue::fake()` for the dispatching side and
`Notification::fake()` for the jobs. Covered: admin assign dispatches `SendTicketAssignedNotification` with ids only; assigning to
the agent who already holds the ticket, an agent creating their own ticket, and an admin resolving dispatch nothing; admin creating a
ticket for an agent dispatches; an agent resolving their ticket dispatches `SendTicketCompletedNotification`; `sendDue()` dispatches
one `SendEventReminderNotification` per due event and nothing the second time. Jobs: the right user(s) are told; assigned skips a
reassigned ticket, an inactive agent and missing rows (and works with nobody signed in); completed falls back to all active admins;
reminder skips an inactive owner; queue name, tries, backoff and unique id. Other tests run on the sync queue, so they still see the
notification rows straight away.

## 4. Manual-testing data (dev database `crc`)

Loaded from `database/sql/03_seed.sql` after `php artisan migrate`. Not used by the automated tests.

The dataset has **11 users** (1 admin + 10 agents), **15 user-company grants**, **100 tickets** with **96 ticket
assignments**, and exactly **20 rows in every other business table** (companies, product modules, contacts, contact
profiles, contact-module tags, ticket comments, conversations, follow-ups, message templates, notifications, calendar
plans). All sample users have the password `password`.

| Users | Notes |
|---|---|
| `anita@support.example` | admin (assigns tickets in the seed data) |
| `rahul@`, `priya@`, `karan@`, `sneha@`, `amit@`, `divya@`, `rohit@`, `pooja@`, `manish@`, `kavita@support.example` | the 10 agents, all active; Karan, Divya and Manish are restricted to 5 companies each (see `user_companies`), the others see all companies |
| `vishal@example.com` | admin created by hand in `crc` (not in the seed file); password kept by the owner, **not recorded here** |

The seed has no deactivated or invited agent any more: to check that such a login fails, deactivate an agent from
the Users page first (or use the automated tests, which create their own). In `crc` the live data is the seed plus the
hand-made admin (2 admins + 10 agents = 12 users). Companies are
CMP001 Acme Traders ... CMP020 Trident Printing, one main contact each (contact N belongs to company N) and one
ticket each (TKT-0001 ... TKT-0020). Tickets 17 to 20 are unassigned and open, 7 and 14 are resolved, tickets 3, 6, 9
and 12 were reassigned once (that is why there are 20 assignment rows for 16 assigned tickets). Each of those first
20 assignments has one in-app notification. TKT-0021 ... TKT-0100 add 4 more tickets per company (company N has
TKT-0021+4(N-1) open, then in progress, waiting and resolved, in that order). The open ticket of companies 1, 6, 11
and 16 is unassigned; every other new ticket has one "Initial assignment" row by the admin and no notification. Templates are 10 names in both email and WhatsApp. Dates are relative to the day the seed
was loaded, so "today" and "overdue" always have rows.

Rebuild the dev data from scratch: run `database/sql/00_reset.sql`, then `php artisan migrate`,
then load `database/sql/03_seed.sql`. This deletes any records entered by hand.

## Follow-up system removed (2026-11-28)

FollowUpListTest, tests/Unit/Models/FollowUpTest and the follow-up cases in the other test classes were deleted with the
feature (635 tests before, 595 after). Mentions of follow-ups in the sections above describe the old behaviour. The
`follow_ups` table and its seed rows are kept but unused.

## Footer only on long pages

`PartialRefreshTest::test_only_one_table_list_pages_ask_for_no_footer`: list pages carry `data-no-footer`, the dashboard,
users page and calendar do not. Hiding the footer when content fits (`js/footer.js`) is checked by hand in the browser.

## PinTest (pin to top, browser only; 3 tests)

The list, dashboard, progress, company and agent page tables carry the pin buttons (inside a cell, no extra column) and load `js/pins.js`; there is no `pins` table. Pinning, the limit of 3,
staying on top after a sort and surviving a reload are checked by hand in the browser.

## BreadcrumbTest (where am I; 3 tests)

A ticket's path goes Dashboard, Companies, company, contact, ticket number, with links; list pages name themselves; the
dashboard has no path; the header link of the section is marked. Updating after in-place navigation is checked in the browser.

## ListFilterTest (extra list filters; 4 tests)

Factories only. Companies by city and industry (alone and together), an agent's dropdowns list only their companies' values;
contacts by part of the phone or WhatsApp number, part of the email, and each "last contacted" choice.

## ContactReachTest (call and email from the contact page; 7 tests)

Both pop-ups on active contacts only; a saved call is an outgoing call in the log; an email goes to the contact's own
address (never one from the request), reply-to the sender, as plain text, then is logged; the `log` mailer says "not
delivered"; a failed send logs nothing and reopens the pop-up; header injection, missing fields, unfilled template fields,
inactive and hidden contacts send nothing.

## ProfileTest (My profile; 6 tests: name menu contents, date of birth, photo upload)

The header name opens it for admins and agents; own details save without a password, role/active/other user are ignored;
a new email or password needs the current password; taken email, empty name and short password change nothing.

## ProfileApprovalTest (agent profile changes, photo included, need an admin; 7 tests)

Nothing changes until approval and admins are told; approve applies and tells the agent; reject changes nothing;
resending replaces the request (the old one cannot be approved); sending the saved values withdraws it and the agent can
cancel; password changes at once; agents cannot approve; a taken email or deleted account is refused.

## FormRequestTest (validation files; 5 tests)

No controller validates inline; permission comes before validation (someone else's calendar plan 404, another agent's ticket
404, assign 403 for agents); an inactive contact is refused before the other fields; only an active agent can be assigned.

## 5. Rules for keeping this file current

1. New journey or new fixed value in a test: add it to section 3 in the same change.
2. Prefer factories with random data; use fixed names only when the test asserts on them.
3. Never put real client data or real passwords in tests or in this file. Use made-up names.
4. Tests must create their own data. Do not rely on rows from `crc` or on test order.
5. If the seed users or companies change, update section 4.
6. Add a new route? `SecurityJourneyTest` fails until it is added to its protected-URL list. Update the list and
   mention it here if it needs new data.

## 6. Test case index

Suite total: **536 tests** (516 below + 7 NotificationQueueTest + 13 tests/Unit/Jobs; includes 20 CalendarTest, 9 FollowUpListTest, 13 NotificationTest and 8 DashboardDesignTest) = 18 AuthTest + 10 AgentManagementTest + 18 CompanyContactTest + 13 TicketVisibilityTest + 13 TicketAssignmentTest + 28 InteractionTest + 26 ContactPageTest + 1 Unit placeholder + 227 unit tests (99 earlier + 128 new) + 22 AdminDashboardTest + 16 CompanyModalTest + 34 PopupFormsTest + 20 PartialRefreshTest + 19 E2E.
Per-test names for the earlier feature tests: `php artisan test tests/Feature --testdox`.

### Unit test classes (227)
| Class | Tests | Folder |
|---|---|---|
| UserTest | 16 | tests/Unit/Models |
| CompanyTest | 14 | tests/Unit/Models |
| ContactTest | 17 | tests/Unit/Models |
| EnsureUserHasRoleTest | 5 | tests/Unit/Middleware |
| EnsureUserIsActiveTest | 6 | tests/Unit/Middleware |
| FactoryTest | 12 | tests/Unit/Factories |
| InteractionTriggerTest | 4 | tests/Unit/Database |
| SchemaGuardTest | 13 | tests/Unit/Database |
| TemplateRendererTest (placeholders: fill, unknown, no evaluation, variables) | 12 | tests/Unit/Services |
| TicketTest | 32 | tests/Unit/Models |
| TicketPolicyTest | 10 | tests/Unit/Policies |
| TicketAssignmentTest | 7 | tests/Unit/Models |
| FollowUpTest | 17 | tests/Unit/Models |
| ProductModuleTest | 5 | tests/Unit/Models |
| ContactProfileTest | 8 | tests/Unit/Models |
| ContactRelationsTest (Contact::modules, initials) | 13 | tests/Unit/Models |
| InteractionTest | 21 | tests/Unit/Models |
| MessageTemplateTest | 10 | tests/Unit/Models |
| TicketAssignedTest | 5 | tests/Unit/Notifications |
| SendTicketAssignedNotificationTest | 5 | tests/Unit/Jobs |
| SendTicketCompletedNotificationTest | 5 | tests/Unit/Jobs |
| SendEventReminderNotificationTest | 3 | tests/Unit/Jobs |

Per-test names: `php artisan test tests/Unit --testdox`.

### E2E journeys (19)

| # | Test | File |
|---|---|---|
| 1 | Admin onboards a restricted agent who logs in and is kept out of admin areas | AdminOnboardingJourneyTest |
| 2 | Logged-in users are bounced away from the login page | AdminOnboardingJourneyTest |
| 3 | Admin enters a client company and its contacts end to end | ClientDataEntryJourneyTest |
| 4 | Nothing can be deleted, even by an admin in session | ClientDataEntryJourneyTest |
| 5 | Agent browses and searches but cannot change anything | AgentReadOnlyJourneyTest |
| 6 | Agent sees only the clients of tickets the admin assigned to them | AgentReadOnlyJourneyTest |
| 7 | Guest is redirected to login from every protected URL | SecurityJourneyTest |
| 8 | Every registered route is either public or in the protected list | SecurityJourneyTest |
| 9 | There is no registration flow, even when logged in | SecurityJourneyTest |
| 10 | Deactivated agent is logged out mid-session and cannot log in again | SecurityJourneyTest |
| 11 | Invited users without a password cannot log in | SecurityJourneyTest |
| 12 | Login is throttled after five bad attempts | SecurityJourneyTest |
| 13 | Wrong role gets 403 in both directions and the right role recovers | SecurityJourneyTest |
| 14 | Logout really ends the session | SecurityJourneyTest |
| 15 | Admin logs, assigns and reassigns a ticket; the agent sees only theirs; URL guessing is denied; history is kept | TicketAssignmentJourneyTest |
| 16 | An agent logs a ticket for a client and it is assigned to them | TicketAssignmentJourneyTest |
| 17 | Admin creates a template; an agent fills it into a conversation on a ticket and a contact; the log stays append-only | ConversationJourneyTest |

### Milestone 3 feature tests (26)
`TicketVisibilityTest` (13): agent list and URL isolation, search/filter leak checks, global scope, policy, dashboard counts, queue order, resolved filter, guests.
`TicketAssignmentTest` (13): create (admin/agent), validation, assign, reassign, history rows, admin-only assign, assign form visibility, unassigned filter, notifications.
Names: `php artisan test tests/Feature --testdox`.

### Milestone 4 feature tests (28)
`InteractionTest` (28): log from a ticket and from a contact, last-contacted trigger, ticket-link and contact-company rules, agents cannot link/log against tickets they cannot see, validation, author from session, append-only log, XSS escaping, log filters and visibility, template fill (ticket, contact, whatsapp, inactive, unknown), template admin vs agent, placeholder validation.

### Contact page, follow-ups and modules (26)
`ContactPageTest` (26): avatar initials, details, "Main contact" tag, module tags, "Prefers" line; log form above history; history count and link to the full log; row labels (WhatsApp, "Yesterday, 10:45"); templates embedded for the picker; read-only for agents; inactive contact hides the form; follow-up date creates a reminder (and its validation); follow-up tags (tomorrow, overdue, done); dashboard "Follow-ups due" and "Mark done" (owner or admin only); admin-only product modules; modules and best time saved from the contact form.
| 18 | Admin sees the queue and workload, assigns the critical ticket to the lightest agent from the dashboard, the numbers move, the agent never sees the team dashboard | DashboardJourneyTest |
| 19 | Dashboard card links lead to the matching ticket lists (unassigned, overdue, per agent) | DashboardJourneyTest |

### Dashboard feature tests (22)
`AdminDashboardTest` (22): admin-only access, agent dashboard shows no team data, summary cards, conversations today and overdue follow-ups, empty system, queue content/order/cap, assign dropdown with load and without inactive agents, assign from the queue returns to the dashboard, return target cannot be hijacked, per-agent counts by priority, zero-load agents listed, ordering, overdue per agent, deactivated agents holding tickets flagged, admins not listed, bar scaling, links and the overdue filter.

### Pop-up forms (50)
`CompanyModalTest` (16) and `PopupFormsTest` (34): every "create" opens a pop-up on the list page you are on (companies, agents, contacts, tickets, templates) and an edit pop-up on the detail page (company, contact, ticket) or per row (templates). They check: the dialog and its fields are on the page (admins only, tickets also for agents), a successful save redirects back to the list with the new row highlighted and a flash message, the new row lands on the right page of a paginated list (companies and contacts by name, tickets by priority then age, ignoring resolved and other agents' tickets), a failed submit reopens only the pop-up that was submitted with the typed values and errors, `?new=1&company_id=` / `contact_id=` opens a pre-filled pop-up, no leak between several pop-ups on one page, and the stand-alone create/edit pages still work without JavaScript.


### PartialRefreshTest (partial page refresh and data grid, auto search, pagination, footer, no table flash, all tables, users search; 20 tests)

`public/js/partial.js` sends forms and same-page links with `fetch()` and swaps only the `data-region` areas that changed. The tests cover the server side of that contract: the layout loads the script; logout and login forms carry `data-no-ajax`; every list page has a `results` area and a `flash` area; the admin dashboard has `cards`, `queue` and `workload`; the flash message arrives inside the flash area; a failed pop-up submit (followed through the redirect, like `fetch`) returns the dialog marked `data-open` with its errors, and a normal visit does not; `?new=1` marks the create pop-up open; the contact page keeps its `contact-side`, `log` and `conversations` areas even for an inactive contact. Links to other pages load in place too (only `<main>` is swapped, Back/Forward included). The list tables (companies, contacts, tickets, users, templates, conversations) carry `data-grid` (`<th data-flex="3">` asks for a wider column) and stay as plain tables without JavaScript; `resources/js/grid.jsx` (AG Grid, React) turns them into full-width sortable grids and re-mounts them when `partial.js` fires `partial:updated`. Filter bars have no Search/Filter button (it stays inside `<noscript>`), the search box is 250px wide, and `partial.js` applies the filters as you type (300 ms pause) or change a field. Each grid fills the window height and pages on screen with AG Grid's own pager (rows per page fit the screen and stretch to fill the box, so the grid and its pager are fully visible without scrolling); the server sends up to `config('crc.per_page')` rows (200; tests set 20) and only shows its Previous/Next bar when a list has more rows than that. Every page has a footer, below the fold (visible when you scroll down) (20 per page; users and templates included, and a newly created agent or template redirects to the page where it sits). No flash of the unpaginated table: each grid has a same-height placeholder (`grid-skeleton`, sized by `public/js/grid-size.js`), the raw table is hidden by CSS when JavaScript is on, the grid code is requested from `<head>` (second Vite entry `resources/js/grid.jsx`, pushed only on grid pages), and the grid mounts inside the placeholder. Every data table is a grid: the lists above, a company's contacts (full size, all of them), the Modules page, and small embedded grids with a fixed page size (`data-page-size`) for the dashboard cards (unassigned queue, workload, agent "Next up") and a ticket's assignment history. The Users list has a search bar like the other lists (name, email, phone or role; auto-search, "No users found." when empty). A ticket's details (Company, Raised by, Assigned to, Due, Created) are a two-column grid with a Detail/Value header (checked in `test_the_ticket_details_are_a_grid_with_every_field`). The browser behaviour itself is checked by hand.

### CompanyRepositoryTest (repository layer, phase 1; 6 tests)
`tests/Unit/Repositories/CompanyRepositoryTest.php`: the `CompanyRepository` interface is bound to `EloquentCompanyRepository`;
`listing` (status, search, active-contact count), `createWithCode` (CMP### from the new id), `contactsOf` (primary first),
`pageOf` (list page of a name) and `update`. Data: companies and contacts from the factories, no seed data.

### OtherRepositoriesTest (repository layer, phases 2 and 4; 9 tests)
`tests/Unit/Repositories/OtherRepositoriesTest.php`: the Contact, MessageTemplate, FollowUp and CalendarEvent interfaces are bound.
Contacts: `listing` (company, status, search), `formCompanies` (active plus the current one), `createWithExtras` / `updateWithExtras`
(single primary per company, modules, preferred time), `pageOf`. Templates: `listing` (channel, category, status; category sorts in enum
order query, bug, ...) and `pageOf`. Follow-ups: `listing` (every filter, one agent or everyone, search), `pendingBetween`, `dueCount`,
`markDone`, `overdueCount` (everyone), `dueForAgent`. Plans: `forUserBetween` (one owner only), `toggleDone`, `delete`. Data from factories, no seed data.

### TicketUserInteractionRepositoriesTest (repository layer, phase 3; 12 tests)
`tests/Unit/Repositories/TicketUserInteractionRepositoriesTest.php`: the User, Interaction and Ticket interfaces are bound.
Users: lists leave soft-deleted agents out, `deletedAgents`, `pageOf`, `createAgent` forces role "agent" (a passed role is ignored) and saves
companies unless "all", `restore`. Tickets: `createWithNumber` (TKT-####), assignment history, `listing` filters (status, priority, assignee,
company, overdue) in priority order, dashboard counts, unassigned queue, `workloadPerAgent` (zero-load agents kept, inactive-and-empty left
out), calendar helpers, and an AGENT only sees their own tickets through the repository. Interactions: `listing` filters (channel, author,
mine + author both apply, dates), per-contact and per-ticket reads, `create`, and an agent only reads what the scope allows. Data from factories.
