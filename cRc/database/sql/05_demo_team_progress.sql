-- Demo data for the Team progress page (dev database `crc` only; run it yourself, by hand).
-- The seed makes every agent "Needs attention" (they all hold overdue tickets). This turns a few agents into the other
-- groups so the page can be checked. Times are UTC, like the app. Run it again any day: it uses "now" each time.
--
--   Doing well : Neel Trivedi, Harsh Parmar, Dev Solanki (nothing late; work logged and resolved today)
--   Not active : Meera Chauhan (open tickets, none late, nothing logged today)
--
-- Run:  mysql -u root -p crc < database/sql/05_demo_team_progress.sql
-- Undo: there is no undo script; reload the seed (00_reset.sql, migrate, 03_seed.sql) if you need the original data back.

SET @neel  = (SELECT user_id FROM users WHERE full_name = 'Neel Trivedi'  AND role = 'agent' LIMIT 1);
SET @harsh = (SELECT user_id FROM users WHERE full_name = 'Harsh Parmar'  AND role = 'agent' LIMIT 1);
SET @dev   = (SELECT user_id FROM users WHERE full_name = 'Dev Solanki'   AND role = 'agent' LIMIT 1);
SET @meera = (SELECT user_id FROM users WHERE full_name = 'Meera Chauhan' AND role = 'agent' LIMIT 1);

-- 1. Nothing late for these four: their open tickets are due in 3 to 5 days.
UPDATE tickets
   SET due_at = UTC_TIMESTAMP() + INTERVAL (3 + ticket_id % 3) DAY
 WHERE assigned_to IN (@neel, @harsh, @dev, @meera)
   AND status <> 'resolved';

-- 2. Resolved today: Harsh's ticket and one of Dev's.
UPDATE tickets
   SET status = 'resolved', resolved_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
 WHERE assigned_to = @harsh AND status <> 'resolved'
 LIMIT 1;
UPDATE tickets
   SET status = 'resolved', resolved_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
 WHERE assigned_to = @dev AND status <> 'resolved'
 ORDER BY ticket_id
 LIMIT 1;

-- 3. Conversations logged today (on their own tickets, with that ticket's contact).
INSERT INTO interactions (contact_id, user_id, ticket_id, topic, channel, direction, summary, interaction_at)
SELECT t.contact_id, t.assigned_to, t.ticket_id, 'query', 'call', 'outbound',
       'Called the client and went through the steps; they will confirm by evening.', UTC_TIMESTAMP() - INTERVAL 2 HOUR
  FROM tickets t
 WHERE t.assigned_to IN (@neel, @harsh, @dev)
   AND t.ticket_id = (SELECT MIN(t2.ticket_id) FROM tickets t2 WHERE t2.assigned_to = t.assigned_to);

INSERT INTO interactions (contact_id, user_id, ticket_id, topic, channel, direction, summary, interaction_at)
SELECT t.contact_id, t.assigned_to, t.ticket_id, 'general', 'whatsapp', 'inbound',
       'Client sent the screenshots on WhatsApp; checked and replied.', UTC_TIMESTAMP() - INTERVAL 1 HOUR
  FROM tickets t
 WHERE t.assigned_to = @neel
   AND t.ticket_id = (SELECT MIN(t2.ticket_id) FROM tickets t2 WHERE t2.assigned_to = @neel);

-- What the page should now show (Day = today):
SELECT u.full_name,
       SUM(t.status <> 'resolved') AS open_now,
       SUM(t.status <> 'resolved' AND t.due_at < UTC_TIMESTAMP()) AS overdue_now
  FROM users u LEFT JOIN tickets t ON t.assigned_to = u.user_id
 WHERE u.user_id IN (@neel, @harsh, @dev, @meera)
 GROUP BY u.user_id, u.full_name;
