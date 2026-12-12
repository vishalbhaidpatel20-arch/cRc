# Project Scope: Client Support Desk (cRc)

Updated 7 December 2026 to match what is built.

## 1. Background
Our company sells a software product to client companies. Each client has multiple businesses and a few employees who
use the product daily. We talk to those employees about queries, bugs and customization requests. This project is an
internal support desk to record and manage all of it.

## 2. Goals
- Keep one record of every client company and only the employees we talk to (contacts), not its whole staff.
- Log every query, bug and customization request as a ticket.
- Assign tickets to support agents. An agent sees **only** the work that comes from their own tickets.
- Log daily conversations and reuse message templates.
- Give the admin a view of the unassigned queue, each agent's workload and daily progress.

## 3. Users and roles
| Role | Can do |
|------|--------|
| **Admin** | Sees everything. Creates and removes agents, manages companies, contacts, templates and product modules, assigns and reassigns tickets, approves agents' profile changes, views the dashboards. |
| **Agent** | Sees the tickets assigned to them, the companies of those tickets, those companies' contacts, and conversations on their tickets (plus ones they logged with a contact they can still see). Logs conversations and uses templates. **Cannot assign or reassign tickets.** |

Anything an agent may not see answers "not found". Clients do not log in: they are records only. There is no public
sign-up.

## 4. In scope (built)
1. **Login and roles** (admin / agent, active flag). Only admins create users.
2. **Companies and contacts**, with company logos, filters, product module tags and a contact page with call and email.
3. **Tickets**: number, title, description, type (query / bug / customization), priority (critical / high / medium / low),
   due date, status, company, raised-by contact and assigned agent.
   - Statuses move forward only: open, in progress, waiting, resolved. Resolved is final.
   - Reassigning moves the access to the new agent; a history table records who handled the ticket.
4. **Conversation log** per contact and ticket (channel, direction, notes). Entries cannot be edited or deleted.
5. **Message templates** with a fixed list of placeholders.
6. **Notifications** in the app: ticket assigned, ticket completed, calendar reminder.
7. **Dashboards**: summary cards, unassigned queue with inline assign, workload per agent, team progress.
8. **Calendar** with ticket due dates and private plans with reminders.
9. **My profile** (an agent's changes need admin approval), global search and a Setup page.

## 5. Still to do
- **Deployment** to AWS EC2 with database backups (Milestone 6).
- **CRM Desk**: only a dashboard of sample data exists. See `crm-implementation-plan.md`.

## 6. Data relationships
- Company **1-M** Contacts and Company **1-M** Tickets
- Contact **1-M** Tickets (raised by)
- User (agent) **1-M** Tickets (assigned to)
- Ticket **1-M** Conversations and Ticket **1-M** Assignment records
- Contact **M-M** Product module
- Contact **1-1** Profile (optional)

## 7. Out of scope (for now)
- Client-facing portal or login
- Email-to-ticket ingestion, WhatsApp integration (WhatsApp is a plain link only)
- Email notifications (notifications are in-app only)
- A follow-up reminder system (built once, then removed on 28 November 2026)
- SLA timers, billing, a native mobile app (the web pages work on phones)
- Multi-language support

## 8. Success criteria
- An admin can create agents, and agents cannot reach the Users page.
- An agent opening another agent's ticket by URL or ID is refused.
- Every client conversation is logged and searchable.
- The team uses it in production on EC2, with backups running and a restore checked.
