-- OPTIONAL: wipes all tables. Run manually only when you want a clean rebuild.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS personal_access_tokens, crm_campaign_members, crm_deal_stage_history, crm_activities, crm_deals, crm_contacts, crm_leads, crm_campaigns, crm_accounts, crm_sources, db_backup_runs, profile_change_requests, calendar_events, notifications, follow_ups, interactions, ticket_comments, ticket_assignments,
  tickets, user_companies, contact_modules, contact_profiles, contacts,
  message_templates, product_modules, companies, users;
SET FOREIGN_KEY_CHECKS = 1;

