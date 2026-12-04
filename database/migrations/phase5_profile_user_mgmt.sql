-- ============================================================================
-- AgriAssist - Phase 5 Migration: Role Profiles & Admin Audit Logs
-- Safe incremental additions for MySQL 8.x; preserves all existing records.
-- ============================================================================

USE `agriassist`;

-- Helper procedure-free conditional column additions
-- 1. farmer_profiles additions
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='address');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `address` VARCHAR(255) NULL DEFAULT NULL AFTER `pincode`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='farm_name');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `farm_name` VARCHAR(150) NULL DEFAULT NULL AFTER `address`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='soil_type');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `soil_type` VARCHAR(100) NULL DEFAULT NULL AFTER `farm_unit`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='primary_crops');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `primary_crops` VARCHAR(255) NULL DEFAULT NULL AFTER `soil_type`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='farming_experience');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `farming_experience` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `primary_crops`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='farmer_profiles' AND COLUMN_NAME='short_intro');
SET @s := IF(@c=0, 'ALTER TABLE `farmer_profiles` ADD COLUMN `short_intro` TEXT NULL AFTER `farming_experience`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 2. expert_profiles additions
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='expert_profiles' AND COLUMN_NAME='address');
SET @s := IF(@c=0, 'ALTER TABLE `expert_profiles` ADD COLUMN `address` VARCHAR(255) NULL DEFAULT NULL AFTER `district`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='expert_profiles' AND COLUMN_NAME='expertise_description');
SET @s := IF(@c=0, 'ALTER TABLE `expert_profiles` ADD COLUMN `expertise_description` TEXT NULL AFTER `address`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='expert_profiles' AND COLUMN_NAME='institution');
SET @s := IF(@c=0, 'ALTER TABLE `expert_profiles` ADD COLUMN `institution` VARCHAR(180) NULL DEFAULT NULL AFTER `expertise_description`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='expert_profiles' AND COLUMN_NAME='certifications');
SET @s := IF(@c=0, 'ALTER TABLE `expert_profiles` ADD COLUMN `certifications` TEXT NULL AFTER `institution`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 3. owner_profiles additions
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='owner_profiles' AND COLUMN_NAME='business_description');
SET @s := IF(@c=0, 'ALTER TABLE `owner_profiles` ADD COLUMN `business_description` TEXT NULL AFTER `address`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='owner_profiles' AND COLUMN_NAME='equipment_ownership_details');
SET @s := IF(@c=0, 'ALTER TABLE `owner_profiles` ADD COLUMN `equipment_ownership_details` TEXT NULL AFTER `business_description`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 4. Admin Audit Logs table
CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
    `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED NOT NULL,
    `target_user_id` INT UNSIGNED NULL DEFAULT NULL,
    `action_type` VARCHAR(60) NOT NULL,
    `old_value` VARCHAR(100) NULL DEFAULT NULL,
    `new_value` VARCHAR(100) NULL DEFAULT NULL,
    `remarks` TEXT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    KEY `idx_audit_admin` (`admin_id`, `created_at`),
    KEY `idx_audit_target` (`target_user_id`, `created_at`),
    CONSTRAINT `fk_audit_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_audit_target_user`
        FOREIGN KEY (`target_user_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
