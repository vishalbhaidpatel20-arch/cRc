-- =====================================================================
-- 01_schema.sql  -  14 tables, in dependency order (MariaDB 10.4 / MySQL 8)
-- Delete rules:  RESTRICT = protect company/user history (no hard deletes;
--                use is_active instead)
--                CASCADE  = child records die with their parent
--                SET NULL = optional links
-- =====================================================================
SET NAMES utf8mb4;
-- (Run 00_reset.sql first only if you need to rebuild over existing tables.)

-- 1. users -------------------------------------------------------------
CREATE TABLE users (
  user_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(120) NOT NULL,
  email          VARCHAR(190) NOT NULL,
  phone          VARCHAR(30)  NULL,
  whatsapp_no    VARCHAR(30)  NULL,
  designation    VARCHAR(100) NULL,
  department     VARCHAR(100) NULL,
  date_of_birth  DATE         NULL,
  photo_path     VARCHAR(255) NULL,
  password_hash  VARCHAR(255) NULL COMMENT 'NULL until the invite is accepted',
  role           ENUM('admin','agent') NOT NULL DEFAULT 'agent',
  all_companies  TINYINT(1)   NOT NULL DEFAULT 1,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_by     INT UNSIGNED NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at     TIMESTAMP    NULL DEFAULT NULL COMMENT 'Soft delete: set when an agent is deleted; the row stays for history',
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT fk_users_created_by FOREIGN KEY (created_by)
    REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. companies ---------------------------------------------------------
CREATE TABLE companies (
  company_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_code  VARCHAR(20)  NOT NULL,
  name          VARCHAR(150) NOT NULL,
  industry      VARCHAR(100) NULL,
  email         VARCHAR(190) NULL,
  phone         VARCHAR(30)  NULL,
  city          VARCHAR(80)  NULL,
  logo_path     VARCHAR(255) NULL COMMENT 'file on the private local disk, served by companies.logo',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (company_id),
  UNIQUE KEY uq_companies_code (company_code),
  UNIQUE KEY uq_companies_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. product_modules (names are entered by the admin, never hard-coded) -
CREATE TABLE product_modules (
  module_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100) NOT NULL,
  description  VARCHAR(255) NULL,
  PRIMARY KEY (module_id),
  UNIQUE KEY uq_modules_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. contacts (client employees) --------------------------------------
CREATE TABLE contacts (
  contact_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id         INT UNSIGNED NOT NULL,
  full_name          VARCHAR(120) NOT NULL,
  email              VARCHAR(190) NOT NULL,
  phone              VARCHAR(30)  NULL,
  whatsapp_no        VARCHAR(30)  NULL,
  position           VARCHAR(100) NULL,
  department         VARCHAR(100) NULL,
  business_name      VARCHAR(150) NULL,
  product_role       ENUM('end_user','admin','decision_maker','technical','finance') NOT NULL DEFAULT 'end_user',
  preferred_channel  ENUM('call','whatsapp','email','meeting') NOT NULL DEFAULT 'email',
  is_primary         TINYINT(1)   NOT NULL DEFAULT 0,
  is_active          TINYINT(1)   NOT NULL DEFAULT 1,
  last_contacted_at  DATETIME     NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_id),
  UNIQUE KEY uq_contacts_email (email),
  KEY idx_contacts_company_active (company_id, is_active),
  KEY idx_contacts_full_name (full_name),
  KEY idx_contacts_phone (phone),
  KEY idx_contacts_last_contacted (last_contacted_at),
  CONSTRAINT fk_contacts_company FOREIGN KEY (company_id)
    REFERENCES companies (company_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. contact_profiles (1-1 with contacts) -----------------------------
CREATE TABLE contact_profiles (
  contact_id      INT UNSIGNED NOT NULL,
  alt_phone       VARCHAR(30)  NULL,
  birthday        DATE         NULL,
  language        VARCHAR(40)  NULL,
  preferred_time  VARCHAR(40)  NULL,
  notes           TEXT         NULL,
  PRIMARY KEY (contact_id),
  CONSTRAINT fk_profiles_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. contact_modules (M-M contacts <-> product_modules) ----------------
CREATE TABLE contact_modules (
  contact_id  INT UNSIGNED NOT NULL,
  module_id   INT UNSIGNED NOT NULL,
  PRIMARY KEY (contact_id, module_id),
  KEY idx_cm_module (module_id),
  CONSTRAINT fk_cm_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_module FOREIGN KEY (module_id)
    REFERENCES product_modules (module_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. user_companies (M-M users <-> companies) --------------------------
CREATE TABLE user_companies (
  user_id     INT UNSIGNED NOT NULL,
  company_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, company_id),
  KEY idx_uc_company (company_id),
  CONSTRAINT fk_uc_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_uc_company FOREIGN KEY (company_id)
    REFERENCES companies (company_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. tickets -----------------------------------------------------------
CREATE TABLE tickets (
  ticket_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_no    VARCHAR(20)  NOT NULL,
  company_id   INT UNSIGNED NOT NULL,
  contact_id   INT UNSIGNED NOT NULL,
  assigned_to  INT UNSIGNED NULL COMMENT 'NULL = unassigned',
  topic        ENUM('query','bug','customization') NOT NULL DEFAULT 'query',
  priority     ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  status       ENUM('open','in_progress','waiting','resolved') NOT NULL DEFAULT 'open',
  title        VARCHAR(200) NOT NULL,
  description  TEXT         NULL,
  due_at       DATETIME     NULL,
  resolved_at  DATETIME     NULL COMMENT 'when the status became resolved (team progress report)',
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ticket_id),
  UNIQUE KEY uq_tickets_no (ticket_no),
  KEY idx_tickets_assignee_status (assigned_to, status),
  KEY idx_tickets_assignee_resolved (assigned_to, resolved_at),
  KEY idx_tickets_status_priority (status, priority),
  KEY idx_tickets_company_status (company_id, status),
  KEY idx_tickets_contact (contact_id),
  KEY idx_tickets_status_due (status, due_at),
  KEY idx_tickets_created (created_at),
  FULLTEXT KEY ft_tickets_text (title, description),
  CONSTRAINT fk_tickets_company FOREIGN KEY (company_id)
    REFERENCES companies (company_id) ON DELETE RESTRICT,
  CONSTRAINT fk_tickets_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE RESTRICT,
  CONSTRAINT fk_tickets_assignee FOREIGN KEY (assigned_to)
    REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. ticket_assignments (reassignment history) -------------------------
CREATE TABLE ticket_assignments (
  assignment_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id      INT UNSIGNED NOT NULL,
  from_user      INT UNSIGNED NULL COMMENT 'NULL on first assignment',
  to_user        INT UNSIGNED NULL,
  assigned_by    INT UNSIGNED NOT NULL,
  reason         VARCHAR(255) NULL,
  assigned_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (assignment_id),
  KEY idx_ta_ticket_time (ticket_id, assigned_at),
  KEY idx_ta_from (from_user),
  KEY idx_ta_to (to_user),
  KEY idx_ta_by (assigned_by),
  CONSTRAINT fk_ta_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE,
  CONSTRAINT fk_ta_from FOREIGN KEY (from_user)
    REFERENCES users (user_id) ON DELETE SET NULL,
  CONSTRAINT fk_ta_to FOREIGN KEY (to_user)
    REFERENCES users (user_id) ON DELETE SET NULL,
  CONSTRAINT fk_ta_by FOREIGN KEY (assigned_by)
    REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. ticket_comments --------------------------------------------------
-- user_id / contact_id use RESTRICT (not SET NULL): SET NULL could null both
-- columns and break the CHECK; and we never hard-delete users/contacts anyway.
CREATE TABLE ticket_comments (
  comment_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id    INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NULL,
  contact_id   INT UNSIGNED NULL,
  message      TEXT         NOT NULL,
  is_internal  TINYINT(1)   NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comment_id),
  KEY idx_tc_ticket_time (ticket_id, created_at),
  KEY idx_tc_user (user_id),
  KEY idx_tc_contact (contact_id),
  CONSTRAINT chk_tc_author CHECK (user_id IS NOT NULL OR contact_id IS NOT NULL),
  CONSTRAINT fk_tc_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE CASCADE,
  CONSTRAINT fk_tc_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_tc_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. interactions (daily conversation log) ----------------------------
CREATE TABLE interactions (
  interaction_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contact_id      INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  ticket_id       INT UNSIGNED NULL,
  topic           ENUM('query','bug','customization','follow_up','general') NOT NULL DEFAULT 'general',
  channel         ENUM('call','whatsapp','email','meeting') NOT NULL,
  direction       ENUM('inbound','outbound') NOT NULL,
  summary         TEXT         NOT NULL,
  interaction_at  DATETIME     NOT NULL,
  PRIMARY KEY (interaction_id),
  KEY idx_int_contact_time (contact_id, interaction_at),
  KEY idx_int_user_time (user_id, interaction_at),
  KEY idx_int_ticket (ticket_id),
  KEY idx_int_time (interaction_at),
  FULLTEXT KEY ft_int_summary (summary),
  CONSTRAINT fk_int_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE RESTRICT,
  CONSTRAINT fk_int_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_int_ticket FOREIGN KEY (ticket_id)
    REFERENCES tickets (ticket_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. follow_ups -------------------------------------------------------
CREATE TABLE follow_ups (
  follow_up_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contact_id      INT UNSIGNED NOT NULL,
  interaction_id  INT UNSIGNED NULL,
  assigned_to     INT UNSIGNED NOT NULL,
  due_date        DATE         NOT NULL,
  description     VARCHAR(255) NOT NULL,
  status          ENUM('pending','done','cancelled') NOT NULL DEFAULT 'pending',
  completed_at    DATETIME     NULL,
  PRIMARY KEY (follow_up_id),
  KEY idx_fu_assignee_status_due (assigned_to, status, due_date),
  KEY idx_fu_contact (contact_id),
  KEY idx_fu_interaction (interaction_id),
  CONSTRAINT fk_fu_contact FOREIGN KEY (contact_id)
    REFERENCES contacts (contact_id) ON DELETE CASCADE,
  CONSTRAINT fk_fu_interaction FOREIGN KEY (interaction_id)
    REFERENCES interactions (interaction_id) ON DELETE SET NULL,
  CONSTRAINT fk_fu_assignee FOREIGN KEY (assigned_to)
    REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. message_templates ------------------------------------------------
CREATE TABLE message_templates (
  template_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(120) NOT NULL,
  category     ENUM('query','bug','customization','follow_up','general') NOT NULL DEFAULT 'general',
  channel      ENUM('email','whatsapp') NOT NULL,
  subject      VARCHAR(200) NULL,
  body         TEXT         NOT NULL COMMENT 'placeholders like {{name}}',
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (template_id),
  UNIQUE KEY uq_templates_name_channel (name, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. notifications (Laravel database notifications: "new assignment" alerts) -
CREATE TABLE notifications (
  id               CHAR(36)        NOT NULL,
  type             VARCHAR(255)    NOT NULL,
  notifiable_type  VARCHAR(255)    NOT NULL,
  notifiable_id    BIGINT UNSIGNED NOT NULL,
  data             TEXT            NOT NULL,
  read_at          TIMESTAMP       NULL,
  created_at       TIMESTAMP       NULL,
  updated_at       TIMESTAMP       NULL,
  PRIMARY KEY (id),
  KEY notifications_notifiable_type_notifiable_id_index (notifiable_type, notifiable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. calendar_events (each user's own plans on the calendar; start_at is UTC) ------------------
CREATE TABLE calendar_events (
  event_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  module          ENUM('support','crm') NOT NULL DEFAULT 'support' COMMENT 'which desk: shown blue (support) or pink (crm)',
  title           VARCHAR(150) NOT NULL,
  notes           TEXT         NULL,
  start_at        DATETIME     NOT NULL COMMENT 'UTC',
  all_day         TINYINT(1)   NOT NULL DEFAULT 0,
  remind_minutes  SMALLINT UNSIGNED NULL COMMENT 'minutes before start_at; NULL = no reminder',
  reminded_at     DATETIME     NULL COMMENT 'set once the reminder notification was sent',
  status          ENUM('planned','done') NOT NULL DEFAULT 'planned',
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id),
  KEY idx_ce_user_start (user_id, start_at),
  KEY idx_ce_user_module_start (user_id, module, start_at),
  KEY idx_ce_reminders (status, reminded_at, start_at),
  CONSTRAINT fk_ce_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. profile_change_requests (an agent's profile change waiting for an admin) -------------------
CREATE TABLE profile_change_requests (
  request_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  new_values   TEXT         NOT NULL COMMENT 'JSON: field => new value',
  status       ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by  INT UNSIGNED NULL,
  reviewed_at  DATETIME     NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (request_id),
  KEY idx_pcr_status (status, created_at),
  KEY idx_pcr_user (user_id, status),
  CONSTRAINT fk_pcr_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_pcr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 17. db_backup_runs (history of database backups, package db-backup) ---------------------------
CREATE TABLE db_backup_runs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  status       VARCHAR(10)  NOT NULL DEFAULT 'pending',
  file_name    VARCHAR(255) NULL,
  size_bytes   BIGINT UNSIGNED NULL,
  triggered_by VARCHAR(100) NOT NULL,
  error        TEXT         NULL,
  started_at   DATETIME     NULL,
  finished_at  DATETIME     NULL,
  created_at   DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY db_backup_runs_status_index (status),
  KEY db_backup_runs_created_at_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 18. crm_sources (where CRM leads come from; shared reference data) ----------------------------
CREATE TABLE crm_sources (
  crm_source_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(60)  NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (crm_source_id),
  UNIQUE KEY uq_crm_sources_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CRM Desk tables reference each other both ways (a lead points at the deal it became, a deal at its lead), so they
-- are created with foreign key checks off; they are switched back on at the end of the file.
SET FOREIGN_KEY_CHECKS = 0;

-- 19. crm_leads (CRM Desk leads; an agent only sees the ones they own; converted_* once converted) --------
CREATE TABLE `crm_leads` (
  `crm_lead_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `company_name` varchar(150) DEFAULT NULL COMMENT 'free text: a lead has no CRM account yet',
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `crm_source_id` int(10) unsigned DEFAULT NULL,
  `crm_campaign_id` int(10) unsigned DEFAULT NULL,
  `status` enum('new','contacted','qualified','lost') NOT NULL DEFAULT 'new',
  `score` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '0-100',
  `owner_id` int(10) unsigned NOT NULL COMMENT 'the user who owns the lead; agents only see their own',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `converted_at` datetime DEFAULT NULL COMMENT 'UTC; a converted lead is read-only',
  `converted_account_id` int(10) unsigned DEFAULT NULL,
  `converted_contact_id` int(10) unsigned DEFAULT NULL,
  `converted_deal_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_lead_id`),
  KEY `idx_crm_leads_owner_status` (`owner_id`,`status`),
  KEY `idx_crm_leads_source` (`crm_source_id`),
  KEY `idx_crm_leads_created` (`created_at`),
  KEY `idx_crm_leads_campaign` (`crm_campaign_id`),
  KEY `fk_crm_leads_conv_account` (`converted_account_id`),
  KEY `fk_crm_leads_conv_contact` (`converted_contact_id`),
  KEY `fk_crm_leads_conv_deal` (`converted_deal_id`),
  CONSTRAINT `fk_crm_leads_campaign` FOREIGN KEY (`crm_campaign_id`) REFERENCES `crm_campaigns` (`crm_campaign_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_leads_conv_account` FOREIGN KEY (`converted_account_id`) REFERENCES `crm_accounts` (`crm_account_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_leads_conv_contact` FOREIGN KEY (`converted_contact_id`) REFERENCES `crm_contacts` (`crm_contact_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_leads_conv_deal` FOREIGN KEY (`converted_deal_id`) REFERENCES `crm_deals` (`crm_deal_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_leads_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_crm_leads_source` FOREIGN KEY (`crm_source_id`) REFERENCES `crm_sources` (`crm_source_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. crm_activities (lead log entries, done from the start, and planned tasks/meetings/calls) -----------
CREATE TABLE `crm_activities` (
  `crm_activity_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `crm_lead_id` int(10) unsigned DEFAULT NULL,
  `crm_account_id` int(10) unsigned DEFAULT NULL,
  `crm_contact_id` int(10) unsigned DEFAULT NULL,
  `crm_deal_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL COMMENT 'who logged it (always the signed-in user)',
  `kind` enum('call','email','meeting','note','task') NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `due_at` datetime DEFAULT NULL COMMENT 'UTC; when planned work is due or starts',
  `duration_minutes` smallint(5) unsigned DEFAULT NULL,
  `status` enum('open','done','cancelled') NOT NULL DEFAULT 'done',
  `outcome` enum('connected','no_answer','voicemail') DEFAULT NULL COMMENT 'calls',
  `remind_minutes` smallint(5) unsigned DEFAULT NULL COMMENT 'remind this long before due_at; NULL = no reminder',
  `reminded_at` datetime DEFAULT NULL COMMENT 'UTC; set once the reminder is claimed',
  `occurred_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_activity_id`),
  KEY `idx_crm_activities_lead` (`crm_lead_id`,`occurred_at`),
  KEY `idx_crm_activities_user` (`user_id`),
  KEY `idx_crm_activities_plan` (`user_id`,`status`,`due_at`),
  KEY `idx_crm_activities_remind` (`status`,`reminded_at`,`due_at`),
  KEY `idx_crm_activities_kind` (`kind`,`status`,`due_at`),
  KEY `idx_crm_activities_account` (`crm_account_id`),
  KEY `idx_crm_activities_contact` (`crm_contact_id`),
  KEY `idx_crm_activities_deal` (`crm_deal_id`),
  CONSTRAINT `fk_crm_activities_account` FOREIGN KEY (`crm_account_id`) REFERENCES `crm_accounts` (`crm_account_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_activities_contact` FOREIGN KEY (`crm_contact_id`) REFERENCES `crm_contacts` (`crm_contact_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_activities_deal` FOREIGN KEY (`crm_deal_id`) REFERENCES `crm_deals` (`crm_deal_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_activities_lead` FOREIGN KEY (`crm_lead_id`) REFERENCES `crm_leads` (`crm_lead_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. personal_access_tokens (API bearer tokens, Laravel Sanctum) --------------------------------
CREATE TABLE personal_access_tokens (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id   BIGINT UNSIGNED NOT NULL,
  name           TEXT         NOT NULL,
  token          VARCHAR(64)  NOT NULL COMMENT 'SHA-256 of the token; the plain token is shown once',
  abilities      TEXT         NULL,
  last_used_at   TIMESTAMP    NULL,
  expires_at     TIMESTAMP    NULL,
  created_at     TIMESTAMP    NULL,
  updated_at     TIMESTAMP    NULL,
  PRIMARY KEY (id),
  UNIQUE KEY personal_access_tokens_token_unique (token),
  KEY personal_access_tokens_tokenable_type_tokenable_id_index (tokenable_type, tokenable_id),
  KEY personal_access_tokens_expires_at_index (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 22. crm_accounts (CRM companies; separate from the support desk's companies) ---------------------------
CREATE TABLE `crm_accounts` (
  `crm_account_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `website` varchar(190) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `country` varchar(80) DEFAULT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_account_id`),
  KEY `idx_crm_accounts_owner` (`owner_id`,`is_active`),
  KEY `idx_crm_accounts_name` (`is_active`,`name`),
  KEY `idx_crm_accounts_city` (`city`),
  KEY `idx_crm_accounts_industry` (`industry`),
  CONSTRAINT `fk_crm_accounts_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. crm_contacts (people at CRM accounts; separate from the support desk's contacts) -------------------
CREATE TABLE `crm_contacts` (
  `crm_contact_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `crm_account_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_contacted_at` datetime DEFAULT NULL COMMENT 'UTC; set when a call or meeting with them is done',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_contact_id`),
  KEY `idx_crm_contacts_account` (`crm_account_id`,`is_active`),
  KEY `idx_crm_contacts_owner` (`owner_id`,`is_active`),
  KEY `idx_crm_contacts_name` (`is_active`,`name`),
  CONSTRAINT `fk_crm_contacts_account` FOREIGN KEY (`crm_account_id`) REFERENCES `crm_accounts` (`crm_account_id`),
  CONSTRAINT `fk_crm_contacts_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. crm_deals (the pipeline; stages only move forward, won/lost are final) -----------------------------
CREATE TABLE `crm_deals` (
  `crm_deal_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `crm_account_id` int(10) unsigned NOT NULL,
  `crm_contact_id` int(10) unsigned DEFAULT NULL,
  `crm_lead_id` int(10) unsigned DEFAULT NULL COMMENT 'the lead it was converted from',
  `stage` enum('qualified','proposal','negotiation','won','lost') NOT NULL DEFAULT 'qualified',
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'INR',
  `chance` tinyint(3) unsigned NOT NULL DEFAULT 20 COMMENT '0-100 %',
  `expected_close` date DEFAULT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `closed_at` datetime DEFAULT NULL COMMENT 'UTC; set when won or lost',
  `lost_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_deal_id`),
  KEY `idx_crm_deals_owner_stage` (`owner_id`,`stage`),
  KEY `idx_crm_deals_stage_close` (`is_active`,`stage`,`expected_close`),
  KEY `idx_crm_deals_account` (`crm_account_id`),
  KEY `idx_crm_deals_contact` (`crm_contact_id`),
  KEY `idx_crm_deals_lead` (`crm_lead_id`),
  CONSTRAINT `fk_crm_deals_account` FOREIGN KEY (`crm_account_id`) REFERENCES `crm_accounts` (`crm_account_id`),
  CONSTRAINT `fk_crm_deals_contact` FOREIGN KEY (`crm_contact_id`) REFERENCES `crm_contacts` (`crm_contact_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_deals_lead` FOREIGN KEY (`crm_lead_id`) REFERENCES `crm_leads` (`crm_lead_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_crm_deals_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. crm_deal_stage_history (a row when a deal is created and one for every stage change) ---------------
CREATE TABLE `crm_deal_stage_history` (
  `crm_deal_stage_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `crm_deal_id` int(10) unsigned NOT NULL,
  `from_stage` enum('qualified','proposal','negotiation','won','lost') DEFAULT NULL COMMENT 'NULL = created',
  `to_stage` enum('qualified','proposal','negotiation','won','lost') NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_deal_stage_id`),
  KEY `idx_crm_dsh_deal` (`crm_deal_id`,`changed_at`),
  KEY `fk_crm_dsh_user` (`user_id`),
  CONSTRAINT `fk_crm_dsh_deal` FOREIGN KEY (`crm_deal_id`) REFERENCES `crm_deals` (`crm_deal_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_dsh_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. crm_campaigns (tracking only: nothing is sent from the app) ----------------------------------------
CREATE TABLE `crm_campaigns` (
  `crm_campaign_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `channel` enum('email','whatsapp','sms','event','social','other') NOT NULL DEFAULT 'email',
  `status` enum('planned','active','completed','cancelled') NOT NULL DEFAULT 'planned',
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `budget` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'INR',
  `owner_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_campaign_id`),
  KEY `idx_crm_campaigns_owner` (`owner_id`,`status`),
  KEY `idx_crm_campaigns_status` (`is_active`,`status`,`starts_on`),
  CONSTRAINT `fk_crm_campaigns_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. crm_campaign_members (a lead or a contact in a campaign, once each) --------------------------------
CREATE TABLE `crm_campaign_members` (
  `crm_campaign_member_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `crm_campaign_id` int(10) unsigned NOT NULL,
  `crm_lead_id` int(10) unsigned DEFAULT NULL,
  `crm_contact_id` int(10) unsigned DEFAULT NULL,
  `status` enum('added','contacted','responded') NOT NULL DEFAULT 'added',
  `responded_at` datetime DEFAULT NULL COMMENT 'UTC',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`crm_campaign_member_id`),
  UNIQUE KEY `uq_crm_cm_lead` (`crm_campaign_id`,`crm_lead_id`),
  UNIQUE KEY `uq_crm_cm_contact` (`crm_campaign_id`,`crm_contact_id`),
  KEY `idx_crm_cm_status` (`crm_campaign_id`,`status`),
  KEY `fk_crm_cm_lead` (`crm_lead_id`),
  KEY `fk_crm_cm_contact` (`crm_contact_id`),
  CONSTRAINT `fk_crm_cm_campaign` FOREIGN KEY (`crm_campaign_id`) REFERENCES `crm_campaigns` (`crm_campaign_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_cm_contact` FOREIGN KEY (`crm_contact_id`) REFERENCES `crm_contacts` (`crm_contact_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_crm_cm_lead` FOREIGN KEY (`crm_lead_id`) REFERENCES `crm_leads` (`crm_lead_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
