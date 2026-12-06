-- ============================================================================
-- City Government of Legazpi - GAD Data Repository & Reporting System
-- Database Schema (MySQL 8.0+ / MariaDB 10.4+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `legazpi_gad_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `legazpi_gad_db`;

-- ----------------------------------------------------------------------------
-- 1. Users & Role-Based Access Control (RBAC)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `office_position` VARCHAR(120) NOT NULL DEFAULT 'GAD Staff',
  `email` VARCHAR(150) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'staff', 'viewer') NOT NULL DEFAULT 'staff',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Reference: 40 Barangays of Legazpi City (matching initial_templates)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `barangays` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brgy_no` INT UNSIGNED NOT NULL,
  `brgy_name` VARCHAR(100) NOT NULL,
  `label` VARCHAR(120) NOT NULL,
  `district` VARCHAR(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_barangay_no` (`brgy_no`),
  UNIQUE KEY `uq_barangay_label` (`label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Reference: 25 City Government Departments (Internal_Office Module)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dept_no` INT UNSIGNED NOT NULL,
  `dept_name` VARCHAR(180) NOT NULL,
  `short_code` VARCHAR(30) DEFAULT NULL,
  `sector` VARCHAR(80) DEFAULT 'Administrative & Executive',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dept_no` (`dept_no`),
  UNIQUE KEY `uq_dept_name` (`dept_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Reference: GAD Categories & Sub-Categories (Categories 01 - 09)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gad_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `sheet_name` VARCHAR(100) NOT NULL,
  `source_office` VARCHAR(150) DEFAULT NULL,
  `priority_tier` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `description` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gad_subcategories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `group_header` VARCHAR(150) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `sex_mode` ENUM('mfn', 'female_only', 'hh_head') NOT NULL DEFAULT 'mfn',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subcat_unique` (`category_id`, `group_header`, `name`),
  CONSTRAINT `fk_subcat_category` FOREIGN KEY (`category_id`) REFERENCES `gad_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Upload & Validation Batch History
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `upload_batches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` ENUM('gad_repository', 'drrm', 'internal_office') NOT NULL,
  `category_code` VARCHAR(30) DEFAULT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `calendar_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
  `reporting_period` VARCHAR(40) NOT NULL DEFAULT 'Annual',
  `total_rows_read` INT UNSIGNED NOT NULL DEFAULT 0,
  `valid_rows_imported` INT UNSIGNED NOT NULL DEFAULT 0,
  `error_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('validated', 'imported', 'rejected') NOT NULL DEFAULT 'imported',
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `notes` TEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_batches_module` (`module`, `calendar_year`),
  CONSTRAINT `fk_batches_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Central GAD Repository Records (Categories 01 - 09 by Barangay)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gad_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `barangay_id` INT UNSIGNED NOT NULL,
  `subcategory_id` INT UNSIGNED NOT NULL,
  `calendar_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
  `reporting_period` VARCHAR(40) NOT NULL DEFAULT 'Annual',
  `male_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `female_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `non_binary_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_count` INT UNSIGNED GENERATED ALWAYS AS (`male_count` + `female_count` + `non_binary_count`) STORED,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `encoded_by` INT UNSIGNED DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gad_record_key` (`barangay_id`, `subcategory_id`, `calendar_year`, `reporting_period`),
  KEY `idx_gad_year_period` (`calendar_year`, `reporting_period`),
  KEY `idx_gad_subcat` (`subcategory_id`),
  CONSTRAINT `fk_gad_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `barangays`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gad_subcat` FOREIGN KEY (`subcategory_id`) REFERENCES `gad_subcategories`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gad_batch` FOREIGN KEY (`batch_id`) REFERENCES `upload_batches`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gad_user` FOREIGN KEY (`encoded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Separate Module 1: DRRM (Disaster Risk Reduction and Management)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `drrm_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `disaster_name` VARCHAR(180) NOT NULL,
  `disaster_type` VARCHAR(80) NOT NULL,
  `disaster_date` DATE NOT NULL,
  `alert_level` VARCHAR(60) DEFAULT NULL,
  `status` ENUM('Active Monitoring', 'Response', 'Recovery', 'Closed') NOT NULL DEFAULT 'Closed',
  `remarks` TEXT,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_drrm_event_date` (`disaster_date`),
  CONSTRAINT `fk_drrm_event_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `drrm_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `barangay_id` INT UNSIGNED NOT NULL,
  `indicator_group` ENUM('DISASTER EVACUATION (SADD)', 'RELIEF & RECOVERY (BY HH HEAD SEX)') NOT NULL,
  `indicator_name` VARCHAR(150) NOT NULL,
  `male_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `female_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `non_binary_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_count` INT UNSIGNED GENERATED ALWAYS AS (`male_count` + `female_count` + `non_binary_count`) STORED,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `encoded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_drrm_record` (`event_id`, `barangay_id`, `indicator_name`),
  KEY `idx_drrm_brgy` (`barangay_id`),
  CONSTRAINT `fk_drrm_event` FOREIGN KEY (`event_id`) REFERENCES `drrm_events`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_drrm_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `barangays`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_drrm_batch` FOREIGN KEY (`batch_id`) REFERENCES `upload_batches`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_drrm_user` FOREIGN KEY (`encoded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Separate Module 2: Internal_Office (Personnel Complement by Department)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `internal_office_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `calendar_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
  `reporting_period` VARCHAR(40) NOT NULL DEFAULT 'Annual',
  `perm_male` INT UNSIGNED NOT NULL DEFAULT 0,
  `perm_female` INT UNSIGNED NOT NULL DEFAULT 0,
  `perm_nb` INT UNSIGNED NOT NULL DEFAULT 0,
  `coterm_male` INT UNSIGNED NOT NULL DEFAULT 0,
  `coterm_female` INT UNSIGNED NOT NULL DEFAULT 0,
  `coterm_nb` INT UNSIGNED NOT NULL DEFAULT 0,
  `elective_male` INT UNSIGNED NOT NULL DEFAULT 0,
  `elective_female` INT UNSIGNED NOT NULL DEFAULT 0,
  `elective_nb` INT UNSIGNED NOT NULL DEFAULT 0,
  `jo_male` INT UNSIGNED NOT NULL DEFAULT 0,
  `jo_female` INT UNSIGNED NOT NULL DEFAULT 0,
  `jo_nb` INT UNSIGNED NOT NULL DEFAULT 0,
  `cos_male` INT UNSIGNED NOT NULL DEFAULT 0,
  `cos_female` INT UNSIGNED NOT NULL DEFAULT 0,
  `cos_nb` INT UNSIGNED NOT NULL DEFAULT 0,
  `grand_male` INT UNSIGNED GENERATED ALWAYS AS (`perm_male` + `coterm_male` + `elective_male` + `jo_male` + `cos_male`) STORED,
  `grand_female` INT UNSIGNED GENERATED ALWAYS AS (`perm_female` + `coterm_female` + `elective_female` + `jo_female` + `cos_female`) STORED,
  `grand_nb` INT UNSIGNED GENERATED ALWAYS AS (`perm_nb` + `coterm_nb` + `elective_nb` + `jo_nb` + `cos_nb`) STORED,
  `grand_total` INT UNSIGNED GENERATED ALWAYS AS (
    `perm_male` + `perm_female` + `perm_nb` +
    `coterm_male` + `coterm_female` + `coterm_nb` +
    `elective_male` + `elective_female` + `elective_nb` +
    `jo_male` + `jo_female` + `jo_nb` +
    `cos_male` + `cos_female` + `cos_nb`
  ) STORED,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `encoded_by` INT UNSIGNED DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_internal_dept_year` (`department_id`, `calendar_year`, `reporting_period`),
  CONSTRAINT `fk_io_department` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_io_batch` FOREIGN KEY (`batch_id`) REFERENCES `upload_batches`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_io_user` FOREIGN KEY (`encoded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Security & Activity Audit Log
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(60) DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
