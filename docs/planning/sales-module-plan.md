# Plan: Sales module

Status: draft for review. Nothing is built yet.

Note: this overlaps `crm-implementation-plan.md` (CRM Desk: leads, accounts, contacts, deals). The two use different
table names (`sales_*` and `crm_*`), access rules and pipeline stages. Choose one before building either.

## 1. Goal
A complete, **self-contained** sales module with the features a sales team normally needs, from the first enquiry to a
won order and its reporting.

## 2. Independence from the support desk
- Own tables (all named `sales_*`), models, controllers, views, routes (`/sales/...`) and access rules.
- Own customers: it does **not** use the support desk's companies, contacts, tickets, conversations or product modules.
- Shared only: login, users, page layout and notifications.
- It can be built, tested and switched off without changing how tickets work.

## 3. Recommended features
| # | Feature | What it does | Phase |
|---|---------|--------------|-------|
| 1 | **Leads** | Record enquiries with source, owner and status; convert a good one into account, contact and deal | 1 |
| 2 | **Accounts and contacts** | The businesses and people you sell to | 1 |
| 3 | **Deals and pipeline** | Stages, value, probability, expected close date, won/lost reason, drag-and-drop board | 1 |
| 4 | **Activities** | Calls, emails, meetings and notes on a lead or deal, plus the next action and its date | 1 |
| 5 | **Products and price list** | Items, unit price, tax rate | 2 |
| 6 | **Quotations** | Build from the price list, discount and tax, PDF, email, accepted or rejected | 2 |
| 7 | **Sales orders** | Created from an accepted quotation | 2 |
| 8 | **Dashboard and reports** | Pipeline by stage, forecast, win rate, lead sources, sales per person | 3 |
| 9 | **Targets** | Monthly target per salesperson against actual | 3 |
| 10 | **Import and export** | Leads from CSV, lists to CSV | 3 |
| Later | Invoices and payments, commission, campaigns, email sync | Add only if needed | - |

## 4. Roles
| Role | Can do |
|------|--------|
| **Admin / sales manager** | Sees everything, assigns leads and deals, manages products and targets, approves large discounts |
| **Salesperson** | Sees and works only their own leads, accounts, deals and quotations |

The app has `admin` and `agent` today. Add a flag on the user, `can_sell`, so an admin chooses which agents use Sales.
Anyone else gets a 404. A separate manager role can come later.

## 5. Flow and rules
`Lead → qualified → converted → Account + Contact + Deal → Quotation → Order`

- Lead status: `new`, `contacted`, `qualified`, `converted`, `unqualified`.
- Deal stages and default probability: `qualification` 20%, `needs_analysis` 40%, `proposal` 60%, `negotiation` 80%,
  then `won` 100% or `lost` 0%.
- Forecast = sum of value × probability of the open deals.
- A lost deal and an unqualified lead need a reason. Won, lost and converted are final.
- A sent quotation is not edited. A change makes a new version.
- Nothing is hard-deleted. Every owner and stage change is recorded in a history table.
- Money is `decimal(12,2)` in one currency (INR). Totals are calculated on the server.
- A lead with an email or phone that already exists shows a duplicate warning.

## 6. Database
| Table | Main columns |
|-------|--------------|
| `sales_leads` | name, company_name, email, phone, source, status, owner_id, next_action, next_action_at, lost_reason, converted_at |
| `sales_accounts` | name, industry, city, email, phone, owner_id, is_active |
| `sales_contacts` | account_id, full_name, email, phone, position, is_active |
| `sales_deals` | deal_no, account_id, contact_id, owner_id, title, stage, value, probability, expected_close_date, lost_reason, closed_at |
| `sales_activities` | lead_id or deal_id, user_id, type, summary, activity_at |
| `sales_history` | record type and id, field, old value, new value, changed_by, changed_at |
| `sales_products` | name, code, unit_price, tax_rate, is_active |
| `sales_quotes` | quote_no, version, deal_id, status, subtotal, discount, tax, total, valid_until |
| `sales_quote_items` | quote_id, product_id, description, quantity, unit_price, discount, tax_rate, line_total |
| `sales_orders` | order_no, quote_id, account_id, total, status, ordered_at |
| `sales_targets` | user_id, month, amount |

Quotation lines copy the price and tax at the time, so a later price change does not alter old quotations.
Schema changes are mirrored in `database/sql/`.

## 7. Code layout
Paths are relative to `cRc/`.

- `app/Models/Sales/`, `app/Http/Controllers/Sales/`, `app/Http/Requests/Sales/`, `app/Policies/Sales/`
- `app/Repositories/Sales/` (interfaces bound in `AppServiceProvider`)
- `app/Services/Sales/`: lead conversion, quotation totals, forecast
- `resources/views/sales/`, `routes/sales.php`, `tests/Feature/Sales/`
- Follows the existing conventions: Form Requests, global scope plus policy, data grids, pop-up forms, 320px screens.

## 8. Build phases
Each one is finished and tested before the next.

1. **Core CRM:** access flag, leads, accounts, contacts, deals, pipeline board, activities.
   *Done when* a lead can be taken all the way to a won or lost deal.
2. **Selling:** products, quotations with PDF and email, orders.
   *Done when* a won deal has an accepted quotation and an order.
3. **Insight:** dashboard, reports, targets, import and export.
   *Done when* the manager can see forecast and results per salesperson.

## 9. Tests
Salesperson sees only their own records (guessed URL is a 404), lead conversion, stage rules, quotation totals and
rounding, quotation versions, reports, and for each new route that guests are sent to login and the wrong role is refused.

## 10. Please confirm
1. Is the phase order right, and is any feature in the table not needed?
2. Invoices and payments are left for later. Do you need them in the first release?
3. The "next action" date on leads and deals is a small follow-up reminder. You had the old follow-up system removed,
   so say if you do not want this either.
4. INR only, with GST as the tax?
5. Should Sales be built before or after deployment (Milestone 6)?
