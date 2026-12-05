# cRc: Client Support Desk

An internal support desk built with Laravel. A software company uses it to track its client companies, the client
employees it talks to (contacts), support tickets and every conversation with them. Clients never log in; admins and
support agents do.

## Features

- **Roles:** admins manage everything; agents see only the tickets assigned to them and the companies and contacts behind them.
- **Companies and contacts**, with logos, filters and a full conversation history per contact.
- **Tickets** with priorities, due dates, a forward-only status flow and an assignment history.
- **Conversation log** (calls, emails, WhatsApp, meetings) with reusable message templates.
- **Dashboards:** summary cards, an unassigned queue with inline assign, workload per agent and daily team progress.
- **Notifications** sent by queued jobs, a calendar with reminders, and global search.
- **CRM Desk** module (in progress).

## Tech stack

Laravel 13, PHP 8.3, MariaDB, Blade, React + AG Grid (data grids), Pest (tests), Laravel Horizon and Telescope.

## Project layout

- [`cRc/`](cRc): the Laravel application
- [`project-scope.md`](project-scope.md), [`implementation-plan.md`](implementation-plan.md), [`tech-stack.md`](tech-stack.md): planning documents

## Author

**Vishal Patel**: [@vishalbhaidpatel20-arch](https://github.com/vishalbhaidpatel20-arch)
