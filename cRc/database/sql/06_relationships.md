# 06 - Relationship types

## One-to-many (1-M)
**One row on one side can have many rows on the other, but each of those rows belongs to just one parent.**
The "many" table stores the parent's ID as a foreign key.

Examples here:
- One company has many contacts (`contacts.company_id`) and many tickets (`tickets.company_id`).
- One contact has many tickets and many interactions.
- One user (agent) is assigned many tickets (`tickets.assigned_to`).
- One ticket has many comments and many assignment records.
- One interaction can lead to many follow-ups (the table is kept, but the app no longer uses it).
- One user has many calendar plans and profile change requests.

Delete rules: RESTRICT on company/user history (you cannot delete a company that has tickets),
CASCADE for child records (deleting a ticket removes its comments), SET NULL for optional links
(deleting a user leaves the ticket, just unassigned). These are the database rules; the app itself never hard-deletes
users (a deleted agent is soft-deleted) and never deletes tickets.

## One-to-one (1-1)
**One row has at most one matching row on the other side.**
`contact_profiles.contact_id` is both the primary key and the foreign key to `contacts`, so a
contact can have only one profile, and a profile always belongs to one contact. It is kept
separate because the extra details (birthday, notes) are optional and rarely needed, which
keeps the main `contacts` table small. A contact without a profile is allowed (use LEFT JOIN).

## Many-to-many (M-M)
**Rows on both sides can be linked to many rows on the other side.** A database cannot store
this in one column, so a middle ("junction") table holds pairs of IDs; its composite primary key
stops the same pair being stored twice.

Examples here:
- `contact_modules`: one employee can use many modules, and one module is used by many employees.
- `user_companies`: one restricted agent can see many companies, and one company can be seen by many agents.
