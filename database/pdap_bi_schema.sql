-- ============================================================
-- PDAP (BI) Database Schema
-- Database: pdap_bi
-- Execute this file in phpMyAdmin to create all required tables
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pdap_bi` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pdap_bi`;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) DEFAULT NULL,
  `role` ENUM('admin','user','analyst') NOT NULL DEFAULT 'user',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: sql_scripts (predefined SQL scripts)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sql_scripts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `sql_code` MEDIUMTEXT NOT NULL,
  `parameters_json` JSON DEFAULT NULL,
  `status` ENUM('active','disabled') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_status` (`status`),
  KEY `fk_script_creator` (`created_by`),
  CONSTRAINT `fk_script_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: uploaded_sql_files
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `uploaded_sql_files` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `file_type` ENUM('sql','txt') NOT NULL DEFAULT 'sql',
  `content` MEDIUMTEXT DEFAULT NULL,
  `parameters_json` JSON DEFAULT NULL,
  `status` ENUM('uploaded','read','parsed','failed') NOT NULL DEFAULT 'uploaded',
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_uploader` (`uploaded_by`),
  CONSTRAINT `fk_upload_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: sql_parameters
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sql_parameters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `script_id` INT UNSIGNED DEFAULT NULL,
  `uploaded_file_id` INT UNSIGNED DEFAULT NULL,
  `param_name` VARCHAR(100) NOT NULL,
  `param_type` ENUM('date','month','text','number','select','boolean') NOT NULL DEFAULT 'text',
  `param_label` VARCHAR(150) DEFAULT NULL,
  `default_value` VARCHAR(255) DEFAULT NULL,
  `options_json` JSON DEFAULT NULL,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_script` (`script_id`),
  KEY `idx_file` (`uploaded_file_id`),
  CONSTRAINT `fk_param_script` FOREIGN KEY (`script_id`) REFERENCES `sql_scripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_param_file` FOREIGN KEY (`uploaded_file_id`) REFERENCES `uploaded_sql_files` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: notifications
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT DEFAULT NULL,
  `related_entity` VARCHAR(100) DEFAULT NULL,
  `related_id` INT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_read` (`is_read`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: transaction_history
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaction_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `related_entity` VARCHAR(100) DEFAULT NULL,
  `related_name` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('success','failed','pending') NOT NULL DEFAULT 'success',
  `metadata_json` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action_type`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_txn_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Seed data: default admin user (password: admin123)
-- ------------------------------------------------------------
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `role`, `status`)
VALUES ('admin', 'admin@dataprep.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin', 'active')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- ------------------------------------------------------------
-- Seed data: sample predefined scripts
-- ------------------------------------------------------------
INSERT INTO `sql_scripts` (`name`, `description`, `sql_code`, `parameters_json`, `status`) VALUES
('Perf', 'Performance metrics query', 'SELECT * FROM performance_metrics WHERE deal_date = :status_on_date;', JSON_ARRAY(JSON_OBJECT('name','status_on_date','type','date','label','Status On Date','required',1)), 'active'),
('Lesson', 'Lesson progress query', 'SELECT lesson_id, title, status FROM lessons WHERE lesson_date = :date;', JSON_ARRAY(JSON_OBJECT('name','date','type','date','label','Lesson Date','required',1)), 'active'),
('CPL', 'CPL records query', 'SELECT * FROM cpl_records WHERE status = :status;', JSON_ARRAY(JSON_OBJECT('name','status','type','select','label','Status','options',['on','off','hei'],'required',1)), 'active'),
('FT', 'Fault tolerance report', 'SELECT * FROM fault_tolerance WHERE report_date = :date;', JSON_ARRAY(JSON_OBJECT('name','date','type','date','label','Report Date','required',1)), 'active'),
('QHBLE', 'QHBLE data extract', 'SELECT * FROM qhble_data WHERE extract_date = :date;', JSON_ARRAY(JSON_OBJECT('name','date','type','date','label','Extract Date','required',1)), 'active')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);