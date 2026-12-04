-- ============================================================================
-- AgriAssist - Complete MySQL Database Schema (Phase 2)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `agriassist`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `agriassist`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ============================================================================
-- 1. AUTHENTICATION AND USER TABLES
-- ============================================================================

CREATE TABLE `users` (
    `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'farmer', 'expert', 'owner') NOT NULL,
    `status` ENUM('pending_verification', 'pending_approval', 'active', 'inactive', 'blocked') NOT NULL DEFAULT 'pending_verification',
    `email_verified_at` DATETIME NULL DEFAULT NULL,
    `approval_status` ENUM('not_required', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'not_required',
    `profile_image` VARCHAR(255) NULL DEFAULT NULL,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    KEY `idx_users_role_status` (`role`, `status`),
    KEY `idx_users_approval_status` (`approval_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auth_otps` (
    `otp_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `otp_hash` VARCHAR(255) NOT NULL,
    `purpose` ENUM('registration', 'password_reset') NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `sent_at` DATETIME NOT NULL,
    `resend_after` DATETIME NOT NULL,
    `consumed_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`otp_id`),
    KEY `idx_auth_otps_user_purpose` (`user_id`, `purpose`),
    KEY `idx_auth_otps_expires_at` (`expires_at`),
    CONSTRAINT `fk_auth_otps_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
    `attempt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(191) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `success` TINYINT(1) NOT NULL DEFAULT 0,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`attempt_id`),
    KEY `idx_login_attempts_email_time` (`email`, `attempted_at`),
    KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `farmer_profiles` (
    `farmer_id` INT UNSIGNED NOT NULL,
    `village` VARCHAR(100) NULL DEFAULT NULL,
    `taluka` VARCHAR(100) NULL DEFAULT NULL,
    `district` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `pincode` VARCHAR(12) NULL DEFAULT NULL,
    `farm_size` DECIMAL(10, 2) NULL DEFAULT NULL,
    `farm_unit` ENUM('acre', 'hectare', 'bigha', 'guntha') NOT NULL DEFAULT 'acre',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`farmer_id`),
    KEY `idx_farmer_location` (`state`, `district`, `taluka`),
    CONSTRAINT `fk_farmer_profiles_user`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expert_profiles` (
    `expert_id` INT UNSIGNED NOT NULL,
    `qualification` VARCHAR(150) NOT NULL,
    `specialization` VARCHAR(150) NOT NULL,
    `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `district` VARCHAR(100) NOT NULL,
    `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`expert_id`),
    KEY `idx_expert_district_status` (`district`, `verification_status`),
    CONSTRAINT `fk_expert_profiles_user`
        FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `owner_profiles` (
    `owner_id` INT UNSIGNED NOT NULL,
    `business_name` VARCHAR(150) NULL DEFAULT NULL,
    `village` VARCHAR(100) NULL DEFAULT NULL,
    `taluka` VARCHAR(100) NULL DEFAULT NULL,
    `district` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `address` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`owner_id`),
    KEY `idx_owner_location` (`state`, `district`, `taluka`),
    CONSTRAINT `fk_owner_profiles_user`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. CROP ASSISTANCE TABLES
-- ============================================================================

CREATE TABLE `crops` (
    `crop_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_name` VARCHAR(100) NOT NULL,
    `crop_category` VARCHAR(80) NOT NULL,
    `scientific_name` VARCHAR(150) NULL DEFAULT NULL,
    `typical_season` ENUM('kharif', 'rabi', 'zaid', 'perennial', 'all') NOT NULL DEFAULT 'all',
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`crop_id`),
    UNIQUE KEY `uq_crops_name` (`crop_name`),
    KEY `idx_crops_category_active` (`crop_category`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `diseases` (
    `disease_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_id` INT UNSIGNED NULL DEFAULT NULL,
    `disease_name` VARCHAR(150) NOT NULL,
    `pathogen_type` ENUM('fungal', 'bacterial', 'viral', 'pest', 'nutrient_deficiency', 'abiotic', 'other') NOT NULL DEFAULT 'other',
    `description` TEXT NULL,
    `general_prevention` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`disease_id`),
    UNIQUE KEY `uq_diseases_crop_name` (`crop_id`, `disease_name`),
    KEY `idx_diseases_pathogen` (`pathogen_type`),
    CONSTRAINT `fk_diseases_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `symptoms` (
    `symptom_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `symptom_name` VARCHAR(150) NOT NULL,
    `plant_part` ENUM('leaf', 'stem', 'root', 'fruit', 'flower', 'whole_plant', 'soil', 'other') NOT NULL DEFAULT 'leaf',
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`symptom_id`),
    UNIQUE KEY `uq_symptoms_name` (`symptom_name`),
    KEY `idx_symptoms_part` (`plant_part`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `crop_cases` (
    `case_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id` INT UNSIGNED NOT NULL,
    `crop_id` INT UNSIGNED NOT NULL,
    `crop_variety` VARCHAR(100) NULL DEFAULT NULL,
    `sowing_date` DATE NULL DEFAULT NULL,
    `growth_stage` ENUM('seedling', 'vegetative', 'flowering', 'fruiting', 'maturity', 'harvest', 'post_harvest') NOT NULL DEFAULT 'vegetative',
    `problem_title` VARCHAR(180) NOT NULL,
    `problem_description` TEXT NOT NULL,
    `affected_area` DECIMAL(10, 2) NULL DEFAULT NULL,
    `affected_area_unit` ENUM('acre', 'hectare', 'bigha', 'guntha') NOT NULL DEFAULT 'acre',
    `village` VARCHAR(100) NULL DEFAULT NULL,
    `taluka` VARCHAR(100) NULL DEFAULT NULL,
    `district` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `season` ENUM('kharif', 'rabi', 'zaid', 'perennial') NOT NULL,
    `severity` ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
    `priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `status` ENUM('submitted', 'assigned', 'in_progress', 'awaiting_farmer', 'resolved', 'rejected', 'closed', 'escalated') NOT NULL DEFAULT 'submitted',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`case_id`),
    KEY `idx_crop_cases_farmer` (`farmer_id`, `status`),
    KEY `idx_crop_cases_crop_status` (`crop_id`, `status`),
    KEY `idx_crop_cases_location` (`state`, `district`),
    KEY `idx_crop_cases_priority_status` (`priority`, `status`),
    CONSTRAINT `fk_crop_cases_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_crop_cases_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_symptoms` (
    `case_symptom_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `symptom_id` INT UNSIGNED NOT NULL,
    `notes` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`case_symptom_id`),
    UNIQUE KEY `uq_case_symptom` (`case_id`, `symptom_id`),
    KEY `idx_case_symptoms_symptom` (`symptom_id`),
    CONSTRAINT `fk_case_symptoms_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_case_symptoms_symptom`
        FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`symptom_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_images` (
    `image_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(200) NULL DEFAULT NULL,
    `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`image_id`),
    KEY `idx_case_images_case` (`case_id`),
    CONSTRAINT `fk_case_images_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_assignments` (
    `assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `expert_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED NOT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `assignment_remarks` TEXT NULL,
    `assignment_status` ENUM('active', 'reassigned', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    PRIMARY KEY (`assignment_id`),
    KEY `idx_case_assignments_case_status` (`case_id`, `assignment_status`),
    KEY `idx_case_assignments_expert` (`expert_id`, `assignment_status`),
    CONSTRAINT `fk_case_assignments_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_assignments_expert`
        FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_assignments_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_responses` (
    `response_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `expert_id` INT UNSIGNED NOT NULL,
    `disease_id` INT UNSIGNED NULL DEFAULT NULL,
    `diagnosis` TEXT NOT NULL,
    `recommended_treatment` TEXT NOT NULL,
    `prevention_advice` TEXT NULL,
    `additional_remarks` TEXT NULL,
    `responded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`response_id`),
    KEY `idx_case_responses_case` (`case_id`, `responded_at`),
    KEY `idx_case_responses_expert` (`expert_id`),
    CONSTRAINT `fk_case_responses_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_responses_expert`
        FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_responses_disease`
        FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`disease_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_escalations` (
    `escalation_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `escalated_by` INT UNSIGNED NOT NULL,
    `escalated_to_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('open', 'acknowledged', 'resolved') NOT NULL DEFAULT 'open',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`escalation_id`),
    KEY `idx_case_escalations_case_status` (`case_id`, `status`),
    CONSTRAINT `fk_case_escalations_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_escalations_by`
        FOREIGN KEY (`escalated_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_escalations_admin`
        FOREIGN KEY (`escalated_to_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_priority_logs` (
    `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `case_id` INT UNSIGNED NOT NULL,
    `old_priority` ENUM('low', 'medium', 'high', 'urgent') NULL DEFAULT NULL,
    `new_priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `reason` VARCHAR(255) NULL DEFAULT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    KEY `idx_case_priority_logs_case` (`case_id`, `changed_at`),
    CONSTRAINT `fk_case_priority_case`
        FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_case_priority_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `case_similarity_logs` (
    `similarity_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `source_case_id` INT UNSIGNED NOT NULL,
    `matched_case_id` INT UNSIGNED NOT NULL,
    `similarity_score` DECIMAL(5, 2) NOT NULL,
    `match_basis` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`similarity_id`),
    UNIQUE KEY `uq_case_similarity_pair` (`source_case_id`, `matched_case_id`),
    KEY `idx_case_similarity_matched` (`matched_case_id`),
    CONSTRAINT `fk_similarity_source_case`
        FOREIGN KEY (`source_case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_similarity_matched_case`
        FOREIGN KEY (`matched_case_id`) REFERENCES `crop_cases` (`case_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. EQUIPMENT MANAGEMENT TABLES
-- ============================================================================

CREATE TABLE `equipment_categories` (
    `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `uq_equipment_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment` (
    `equipment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `equipment_name` VARCHAR(150) NOT NULL,
    `brand` VARCHAR(100) NULL DEFAULT NULL,
    `model` VARCHAR(100) NULL DEFAULT NULL,
    `manufacturing_year` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `description` TEXT NULL,
    `rental_price_per_day` DECIMAL(10, 2) NOT NULL,
    `security_deposit` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `village` VARCHAR(100) NULL DEFAULT NULL,
    `taluka` VARCHAR(100) NULL DEFAULT NULL,
    `district` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `approval_status` ENUM('pending', 'approved', 'rejected', 'inactive') NOT NULL DEFAULT 'pending',
    `availability_status` ENUM('available', 'unavailable', 'maintenance') NOT NULL DEFAULT 'available',
    `admin_remarks` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`equipment_id`),
    KEY `idx_equipment_owner` (`owner_id`, `approval_status`),
    KEY `idx_equipment_category_status` (`category_id`, `approval_status`, `availability_status`),
    KEY `idx_equipment_location` (`state`, `district`, `taluka`),
    CONSTRAINT `fk_equipment_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_equipment_category`
        FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`category_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment_images` (
    `image_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipment_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`image_id`),
    KEY `idx_equipment_images_equip` (`equipment_id`, `is_primary`),
    CONSTRAINT `fk_equipment_images_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment_availability` (
    `availability_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipment_id` INT UNSIGNED NOT NULL,
    `unavailable_start_date` DATE NOT NULL,
    `unavailable_end_date` DATE NOT NULL,
    `reason` VARCHAR(255) NULL DEFAULT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`availability_id`),
    KEY `idx_equipment_avail_dates` (`equipment_id`, `unavailable_start_date`, `unavailable_end_date`),
    CONSTRAINT `fk_equipment_availability_equip`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_equipment_availability_user`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_availability_date_range` CHECK (`unavailable_end_date` >= `unavailable_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipment_recommendations` (
    `recommendation_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_id` INT UNSIGNED NULL DEFAULT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `equipment_id` INT UNSIGNED NULL DEFAULT NULL,
    `growth_stage` ENUM('seedling', 'vegetative', 'flowering', 'fruiting', 'maturity', 'harvest', 'post_harvest', 'all') NOT NULL DEFAULT 'all',
    `recommendation_notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`recommendation_id`),
    KEY `idx_equip_rec_crop_stage` (`crop_id`, `growth_stage`),
    CONSTRAINT `fk_equip_rec_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_equip_rec_category`
        FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`category_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_equip_rec_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rental_price_history` (
    `price_history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipment_id` INT UNSIGNED NOT NULL,
    `old_price_per_day` DECIMAL(10, 2) NOT NULL,
    `new_price_per_day` DECIMAL(10, 2) NOT NULL,
    `old_security_deposit` DECIMAL(10, 2) NOT NULL,
    `new_security_deposit` DECIMAL(10, 2) NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`price_history_id`),
    KEY `idx_rental_price_history_equip` (`equipment_id`, `changed_at`),
    CONSTRAINT `fk_price_history_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_price_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. BOOKING MANAGEMENT TABLES
-- ============================================================================

CREATE TABLE `equipment_bookings` (
    `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipment_id` INT UNSIGNED NOT NULL,
    `farmer_id` INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `total_rental_days` INT UNSIGNED NOT NULL,
    `rental_price_snapshot` DECIMAL(10, 2) NOT NULL,
    `security_deposit_snapshot` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12, 2) NOT NULL,
    `booking_status` ENUM('pending', 'confirmed', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    `pending_expires_at` DATETIME NULL DEFAULT NULL,
    `farmer_remarks` TEXT NULL,
    `owner_remarks` TEXT NULL,
    `cancellation_reason` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`booking_id`),
    KEY `idx_bookings_equip_status_dates` (`equipment_id`, `booking_status`, `start_date`, `end_date`),
    KEY `idx_bookings_farmer_status` (`farmer_id`, `booking_status`),
    KEY `idx_bookings_pending_exp` (`booking_status`, `pending_expires_at`),
    CONSTRAINT `fk_bookings_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_booking_date_range` CHECK (`end_date` >= `start_date`),
    CONSTRAINT `chk_booking_days` CHECK (`total_rental_days` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_status_history` (
    `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `old_status` ENUM('pending', 'confirmed', 'rejected', 'cancelled', 'completed') NULL DEFAULT NULL,
    `new_status` ENUM('pending', 'confirmed', 'rejected', 'cancelled', 'completed') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_booking_status_history_booking` (`booking_id`, `changed_at`),
    CONSTRAINT `fk_booking_history_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_booking_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_admin_actions` (
    `action_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED NOT NULL,
    `action_type` VARCHAR(80) NOT NULL,
    `action_notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`action_id`),
    KEY `idx_booking_admin_actions_booking` (`booking_id`, `created_at`),
    CONSTRAINT `fk_booking_admin_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_booking_admin_user`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. PAYMENT AND REFUND TABLES
-- ============================================================================

CREATE TABLE `payments` (
    `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `farmer_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(12, 2) NOT NULL,
    `payment_method` ENUM('cash', 'upi', 'bank_transfer') NOT NULL,
    `transaction_reference` VARCHAR(120) NULL DEFAULT NULL,
    `proof_image_path` VARCHAR(255) NULL DEFAULT NULL,
    `payment_date` DATE NOT NULL,
    `payment_status` ENUM('pending', 'submitted', 'verified', 'rejected', 'refunded') NOT NULL DEFAULT 'pending',
    `verified_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `verification_remarks` TEXT NULL,
    `submitted_at` DATETIME NULL DEFAULT NULL,
    `verified_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`payment_id`),
    KEY `idx_payments_booking_status` (`booking_id`, `payment_status`),
    KEY `idx_payments_farmer_status` (`farmer_id`, `payment_status`),
    CONSTRAINT `fk_payments_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_admin`
        FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_payment_positive_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_status_history` (
    `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_id` INT UNSIGNED NOT NULL,
    `old_status` ENUM('pending', 'submitted', 'verified', 'rejected', 'refunded') NULL DEFAULT NULL,
    `new_status` ENUM('pending', 'submitted', 'verified', 'rejected', 'refunded') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_payment_status_history_payment` (`payment_id`, `changed_at`),
    CONSTRAINT `fk_payment_history_payment`
        FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `refunds` (
    `refund_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `payment_id` INT UNSIGNED NULL DEFAULT NULL,
    `farmer_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(12, 2) NOT NULL,
    `refund_reason` TEXT NOT NULL,
    `refund_method` ENUM('cash', 'upi', 'bank_transfer') NOT NULL,
    `transaction_reference` VARCHAR(120) NULL DEFAULT NULL,
    `status` ENUM('pending', 'processed', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `verified_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `verified_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`refund_id`),
    KEY `idx_refunds_booking_status` (`booking_id`, `status`),
    KEY `idx_refunds_farmer` (`farmer_id`),
    CONSTRAINT `fk_refunds_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_refunds_payment`
        FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_refunds_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_refunds_admin`
        FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_refund_positive_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. RATINGS AND REVIEWS
-- ============================================================================

CREATE TABLE `reviews` (
    `review_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `farmer_id` INT UNSIGNED NOT NULL,
    `equipment_id` INT UNSIGNED NOT NULL,
    `owner_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `review_text` TEXT NULL,
    `moderation_status` ENUM('pending', 'approved', 'hidden', 'rejected') NOT NULL DEFAULT 'approved',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`review_id`),
    UNIQUE KEY `uq_reviews_booking` (`booking_id`),
    KEY `idx_reviews_equipment_rating` (`equipment_id`, `moderation_status`, `rating`),
    KEY `idx_reviews_owner_rating` (`owner_id`, `moderation_status`, `rating`),
    CONSTRAINT `fk_reviews_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_review_rating_range` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. FARMER FORUM TABLES
-- ============================================================================

CREATE TABLE `forum_categories` (
    `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `uq_forum_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_posts` (
    `post_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `content` TEXT NOT NULL,
    `moderation_status` ENUM('active', 'hidden', 'flagged', 'deleted') NOT NULL DEFAULT 'active',
    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`post_id`),
    KEY `idx_forum_posts_cat_status` (`category_id`, `moderation_status`, `created_at`),
    KEY `idx_forum_posts_user` (`user_id`),
    CONSTRAINT `fk_forum_posts_category`
        FOREIGN KEY (`category_id`) REFERENCES `forum_categories` (`category_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_posts_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_comments` (
    `comment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `parent_comment_id` INT UNSIGNED NULL DEFAULT NULL,
    `comment_text` TEXT NOT NULL,
    `moderation_status` ENUM('active', 'hidden', 'deleted') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`comment_id`),
    KEY `idx_forum_comments_post` (`post_id`, `moderation_status`, `created_at`),
    KEY `idx_forum_comments_parent` (`parent_comment_id`),
    CONSTRAINT `fk_forum_comments_post`
        FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_comments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_comments_parent`
        FOREIGN KEY (`parent_comment_id`) REFERENCES `forum_comments` (`comment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_likes` (
    `like_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`like_id`),
    UNIQUE KEY `uq_forum_likes_post_user` (`post_id`, `user_id`),
    KEY `idx_forum_likes_user` (`user_id`),
    CONSTRAINT `fk_forum_likes_post`
        FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_post_images` (
    `image_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`image_id`),
    KEY `idx_forum_post_images_post` (`post_id`),
    CONSTRAINT `fk_forum_post_images_post`
        FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_post_reports` (
    `report_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NULL DEFAULT NULL,
    `comment_id` INT UNSIGNED NULL DEFAULT NULL,
    `reported_by` INT UNSIGNED NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('pending', 'reviewed', 'action_taken', 'dismissed') NOT NULL DEFAULT 'pending',
    `reviewed_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`report_id`),
    KEY `idx_forum_reports_status` (`status`, `created_at`),
    CONSTRAINT `fk_forum_reports_post`
        FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_reports_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `forum_comments` (`comment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_reports_user`
        FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_reports_admin`
        FOREIGN KEY (`reviewed_by_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_answers` (
    `answer_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `comment_id` INT UNSIGNED NOT NULL,
    `marked_by` INT UNSIGNED NOT NULL,
    `marked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`answer_id`),
    UNIQUE KEY `uq_forum_answers_post` (`post_id`),
    KEY `idx_forum_answers_comment` (`comment_id`),
    CONSTRAINT `fk_forum_answers_post`
        FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_answers_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `forum_comments` (`comment_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_forum_answers_user`
        FOREIGN KEY (`marked_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. AGRICULTURAL BLOG TABLES
-- ============================================================================

CREATE TABLE `blog_categories` (
    `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `uq_blog_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blogs` (
    `blog_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `author_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(220) NOT NULL,
    `slug` VARCHAR(240) NOT NULL,
    `summary` TEXT NULL,
    `content` LONGTEXT NOT NULL,
    `featured_image_path` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('draft', 'pending', 'published', 'rejected', 'archived') NOT NULL DEFAULT 'draft',
    `approved_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `published_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`blog_id`),
    UNIQUE KEY `uq_blogs_slug` (`slug`),
    KEY `idx_blogs_status_published` (`status`, `published_at`),
    KEY `idx_blogs_author` (`author_id`, `status`),
    KEY `idx_blogs_category` (`category_id`, `status`),
    CONSTRAINT `fk_blogs_category`
        FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`category_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_blogs_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_blogs_admin`
        FOREIGN KEY (`approved_by_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_bookmarks` (
    `bookmark_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `blog_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`bookmark_id`),
    UNIQUE KEY `uq_blog_bookmarks_user_blog` (`user_id`, `blog_id`),
    KEY `idx_blog_bookmarks_blog` (`blog_id`),
    CONSTRAINT `fk_blog_bookmarks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_blog_bookmarks_blog`
        FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_views` (
    `view_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `blog_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `viewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`view_id`),
    KEY `idx_blog_views_blog_time` (`blog_id`, `viewed_at`),
    CONSTRAINT `fk_blog_views_blog`
        FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_blog_views_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_status_history` (
    `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `blog_id` INT UNSIGNED NOT NULL,
    `old_status` ENUM('draft', 'pending', 'published', 'rejected', 'archived') NULL DEFAULT NULL,
    `new_status` ENUM('draft', 'pending', 'published', 'rejected', 'archived') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_blog_status_history_blog` (`blog_id`, `changed_at`),
    CONSTRAINT `fk_blog_history_blog`
        FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_blog_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. INQUIRY MANAGEMENT TABLES
-- ============================================================================

CREATE TABLE `inquiries` (
    `inquiry_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id` INT UNSIGNED NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
    `priority` ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
    `status` ENUM('open', 'assigned', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`inquiry_id`),
    KEY `idx_inquiries_farmer_status` (`farmer_id`, `status`),
    KEY `idx_inquiries_priority_status` (`priority`, `status`),
    CONSTRAINT `fk_inquiries_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiry_replies` (
    `reply_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `inquiry_id` INT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `reply_message` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`reply_id`),
    KEY `idx_inquiry_replies_inquiry` (`inquiry_id`, `created_at`),
    CONSTRAINT `fk_inquiry_replies_inquiry`
        FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_inquiry_replies_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiry_assignments` (
    `assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `inquiry_id` INT UNSIGNED NOT NULL,
    `expert_id` INT UNSIGNED NOT NULL,
    `assigned_by_admin_id` INT UNSIGNED NOT NULL,
    `assignment_status` ENUM('active', 'reassigned', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    `remarks` TEXT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`assignment_id`),
    KEY `idx_inquiry_assignments_inquiry` (`inquiry_id`, `assignment_status`),
    KEY `idx_inquiry_assignments_expert` (`expert_id`, `assignment_status`),
    CONSTRAINT `fk_inquiry_assign_inquiry`
        FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_inquiry_assign_expert`
        FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_inquiry_assign_admin`
        FOREIGN KEY (`assigned_by_admin_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiry_status_history` (
    `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `inquiry_id` INT UNSIGNED NOT NULL,
    `old_status` ENUM('open', 'assigned', 'in_progress', 'resolved', 'closed') NULL DEFAULT NULL,
    `new_status` ENUM('open', 'assigned', 'in_progress', 'resolved', 'closed') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_inquiry_status_history_inq` (`inquiry_id`, `changed_at`),
    CONSTRAINT `fk_inquiry_history_inquiry`
        FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_inquiry_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. NOTIFICATIONS TABLE
-- ============================================================================

CREATE TABLE `notifications` (
    `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `notification_type` VARCHAR(80) NOT NULL,
    `related_id` INT UNSIGNED NULL DEFAULT NULL,
    `related_type` VARCHAR(80) NULL DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`notification_id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
