-- ============================================================================
-- AgriAssist - Phase 6 Migration: Crop Problem Reporting & Expert Assistance
-- Safely extends existing crop_cases & case_responses and adds messaging &
-- status history tables without dropping or resetting existing data.
-- ============================================================================

USE `agriassist`;

-- 1. Extend crop_cases
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='case_number');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `case_number` VARCHAR(32) NULL DEFAULT NULL AFTER `case_id`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @idx := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND INDEX_NAME='uq_crop_cases_number');
SET @s := IF(@idx=0, 'ALTER TABLE `crop_cases` ADD UNIQUE KEY `uq_crop_cases_number` (`case_number`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='problem_category');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `problem_category` VARCHAR(80) NOT NULL DEFAULT "Other" AFTER `problem_title`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='problem_started_date');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `problem_started_date` DATE NULL DEFAULT NULL AFTER `problem_description`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='soil_type');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `soil_type` VARCHAR(100) NULL DEFAULT NULL AFTER `affected_area_unit`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='irrigation_details');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `irrigation_details` VARCHAR(255) NULL DEFAULT NULL AFTER `soil_type`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='fertilizer_history');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `fertilizer_history` TEXT NULL AFTER `irrigation_details`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='pesticide_history');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `pesticide_history` TEXT NULL AFTER `fertilizer_history`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='crop_cases' AND COLUMN_NAME='is_flagged_delayed');
SET @s := IF(@c=0, 'ALTER TABLE `crop_cases` ADD COLUMN `is_flagged_delayed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

ALTER TABLE `crop_cases`
    MODIFY COLUMN `status` ENUM('submitted','under_review','assigned','in_progress','awaiting_farmer','resolved','rejected','closed','escalated') NOT NULL DEFAULT 'submitted';

-- 2. Extend case_responses for full diagnosis structure
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='diagnosis_title');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `diagnosis_title` VARCHAR(180) NULL DEFAULT NULL AFTER `disease_id`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='identified_problem');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `identified_problem` VARCHAR(180) NULL DEFAULT NULL AFTER `diagnosis_title`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='preliminary_observations');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `preliminary_observations` TEXT NULL AFTER `identified_problem`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='fertilizer_recommendations');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `fertilizer_recommendations` TEXT NULL AFTER `recommended_treatment`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='pesticide_recommendations');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `pesticide_recommendations` TEXT NULL AFTER `fertilizer_recommendations`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='application_instructions');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `application_instructions` TEXT NULL AFTER `pesticide_recommendations`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='agriassist' AND TABLE_NAME='case_responses' AND COLUMN_NAME='safety_precautions');
SET @s := IF(@c=0, 'ALTER TABLE `case_responses` ADD COLUMN `safety_precautions` TEXT NULL AFTER `application_instructions`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 3. Case Communication Messages
CREATE TABLE IF NOT EXISTS `crop_case_messages` (
    `message_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `message_text` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`message_id`),
    KEY `idx_case_messages_case` (`case_id`, `created_at`),
    CONSTRAINT `fk_case_msg_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_case_msg_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Case Status History
CREATE TABLE IF NOT EXISTS `crop_case_status_history` (
    `history_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(40) NULL DEFAULT NULL,
    `new_status` VARCHAR(40) NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_case_status_hist_case` (`case_id`, `changed_at`),
    CONSTRAINT `fk_case_hist_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_case_hist_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
