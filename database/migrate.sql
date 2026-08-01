-- ============================================================
-- Migration: Update existing pdap_bi database to new schema
-- Run this AFTER executing pdap_bi_schema.sql for the first time
-- ============================================================

-- Add new columns to users table if they don't exist
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `first_name` VARCHAR(100) DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `last_name` VARCHAR(100) DEFAULT NULL AFTER `first_name`,
  ADD COLUMN IF NOT EXISTS `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

-- Canonical roles use stable machine-readable names throughout the application.
-- The current schema stores role assignments in roles + user_roles; users.role is obsolete.
INSERT INTO `roles` (`name`, `description`, `is_system`) VALUES
  ('super_admin', 'Super Administrator with full access', 1),
  ('admin', 'Administrator', 1),
  ('employee', 'Employee', 1)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `is_system` = 1;

-- Preserve assignments created with legacy display-name roles before removing duplicates.
INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`)
SELECT ur.user_id, canonical.id
FROM `user_roles` ur
INNER JOIN `roles` legacy ON legacy.id = ur.role_id
INNER JOIN `roles` canonical
  ON canonical.name = CASE LOWER(REPLACE(legacy.name, ' ', '_'))
    WHEN 'super_admin' THEN 'super_admin'
    WHEN 'admin' THEN 'admin'
    WHEN 'employee' THEN 'employee'
  END
WHERE LOWER(REPLACE(legacy.name, ' ', '_')) IN ('super_admin', 'admin', 'employee');

DELETE ur FROM `user_roles` ur
INNER JOIN `roles` r ON r.id = ur.role_id
WHERE BINARY r.name IN ('Super Admin', 'Admin', 'Employee');

DELETE FROM `roles` WHERE BINARY `name` IN ('Super Admin', 'Admin', 'Employee');

-- Reinsert canonical rows after legacy case-insensitive duplicates are removed.
INSERT INTO `roles` (`name`, `description`, `is_system`) VALUES
  ('super_admin', 'Super Administrator with full access', 1),
  ('admin', 'Administrator', 1),
  ('employee', 'Employee', 1)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `is_system` = 1;

-- ============================================================
-- New: user_preferences table for persistent user preferences
-- ============================================================
CREATE TABLE IF NOT EXISTS `user_preferences` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `preference_key` VARCHAR(100) NOT NULL,
  `preference_value` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_pref` (`user_id`, `preference_key`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_upref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- New: Ensure transaction_history.module column is usable
-- (Already in schema, but ensure index exists)
-- ============================================================
ALTER TABLE `transaction_history`
  ADD COLUMN IF NOT EXISTS `module` VARCHAR(100) DEFAULT NULL AFTER `action_type`,
  ADD COLUMN IF NOT EXISTS `related_entity` VARCHAR(100) DEFAULT NULL AFTER `description`,
  ADD COLUMN IF NOT EXISTS `related_name` VARCHAR(255) DEFAULT NULL AFTER `related_entity`,
  ADD COLUMN IF NOT EXISTS `user_agent` TEXT DEFAULT NULL AFTER `ip_address`,
  ADD INDEX IF NOT EXISTS `idx_module` (`module`);

-- ============================================================
-- New: Add missing permissions for Dynamic UI module
-- ============================================================
INSERT IGNORE INTO `permissions` (`name`, `module`, `description`) VALUES
  ('manage_dynamic_ui', 'settings', 'Customize Dynamic UI colors and theme'),
  ('view_audit', 'audit', 'View audit logs'),
  ('view_user_management', 'users', 'View user management module'),
  ('view_settings', 'settings', 'View settings module'),
  ('view_data_processing', 'data', 'View data processing module'),
  ('view_sql_scripts', 'data', 'View SQL scripts'),
  ('import_data', 'data', 'Import data files');

-- ============================================================
-- Migration complete
-- ============================================================
