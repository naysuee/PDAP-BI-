-- ============================================================
-- Migration: Update existing pdap_bi database to new schema
-- Run this AFTER executing pdap_bi_schema.sql for the first time
-- ============================================================

-- Add new columns to users table if they don't exist
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `first_name` VARCHAR(100) DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `last_name` VARCHAR(100) DEFAULT NULL AFTER `first_name`,
  ADD COLUMN IF NOT EXISTS `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

-- Migrate data from old `role` column to new `user_roles` table
-- First, create roles from existing role values
INSERT IGNORE INTO `roles` (`name`, `description`, `is_system`)
SELECT DISTINCT
  `role` as name,
  CONCAT('Migrated from old schema: ', `role`) as description,
  1 as is_system
FROM `users`
WHERE `role` IS NOT NULL;

-- Assign roles to users
INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`)
SELECT
  u.id as user_id,
  r.id as role_id
FROM `users` u
INNER JOIN `roles` r ON r.name = u.role;

-- Drop old role column
ALTER TABLE `users` DROP COLUMN IF EXISTS `role`;

-- ============================================================
-- Migration complete
-- ============================================================