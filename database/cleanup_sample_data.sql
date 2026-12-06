-- ============================================================================
-- City Government of Legazpi - GAD Data Repository & Reporting System
-- Handover Cleanup Script: Removes Prototype Sample Data
-- Preserves: 40 Barangays, 25 Departments, GAD Categories & Subcategories, Users
-- ============================================================================

USE `legazpi_gad_db`;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `gad_records`;
TRUNCATE TABLE `drrm_records`;
TRUNCATE TABLE `drrm_events`;
TRUNCATE TABLE `internal_office_records`;
TRUNCATE TABLE `upload_batches`;

SET FOREIGN_KEY_CHECKS = 1;

-- Optional: Uncomment the line below on handover if you want to remove prototype demo non-admin accounts
-- DELETE FROM `users` WHERE `username` IN ('staff', 'viewer');

INSERT INTO `audit_logs` (`user_id`, `username`, `action`, `module`, `details`, `ip_address`)
VALUES (NULL, 'system', 'HANDOVER_CLEANUP_SQL', 'admin', 'Cleared prototype sample data via cleanup_sample_data.sql; reference tables preserved.', '127.0.0.1');
