-- One-time migration ONLY for the original AI Studio schema. Back up first.
-- Do not run this file after installing the current database.sql.
USE booknest_db;
ALTER TABLE issue_records ADD COLUMN daily_fine_rate DECIMAL(10,2) NOT NULL DEFAULT 2.00 AFTER renewal_count;
-- Existing loans use the current rule because historical rates were not stored.
UPDATE issue_records i JOIN settings s ON s.setting_key='daily_overdue_fine'
SET i.daily_fine_rate=CAST(s.setting_value AS DECIMAL(10,2)) WHERE i.return_date IS NULL;
