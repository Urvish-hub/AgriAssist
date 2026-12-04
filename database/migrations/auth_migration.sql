-- ============================================================================
-- AgriAssist - Phase 4 Authentication Migration (MySQL 8.x Compatible)
-- Safe incremental additions; preserves all existing tables and records.
-- ============================================================================

USE `agriassist`;

-- 1. Add approved_by, approved_at, rejection_remarks to users if missing
SET @col_approved_by := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'agriassist' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'approved_by'
);
SET @sql_col1 := IF(@col_approved_by = 0,
    'ALTER TABLE `users` ADD COLUMN `approved_by` INT UNSIGNED NULL DEFAULT NULL AFTER `approval_status`',
    'SELECT 1'
);
PREPARE s1 FROM @sql_col1; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @col_approved_at := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'agriassist' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'approved_at'
);
SET @sql_col2 := IF(@col_approved_at = 0,
    'ALTER TABLE `users` ADD COLUMN `approved_at` DATETIME NULL DEFAULT NULL AFTER `approved_by`',
    'SELECT 1'
);
PREPARE s2 FROM @sql_col2; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @col_rejection := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'agriassist' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'rejection_remarks'
);
SET @sql_col3 := IF(@col_rejection = 0,
    'ALTER TABLE `users` ADD COLUMN `rejection_remarks` TEXT NULL AFTER `approved_at`',
    'SELECT 1'
);
PREPARE s3 FROM @sql_col3; EXECUTE s3; DEALLOCATE PREPARE s3;

SET @fk_exists := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'agriassist'
      AND TABLE_NAME = 'users'
      AND CONSTRAINT_NAME = 'fk_users_approved_by'
);
SET @sql_fk := IF(@fk_exists = 0,
    'ALTER TABLE `users` ADD CONSTRAINT `fk_users_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE s4 FROM @sql_fk; EXECUTE s4; DEALLOCATE PREPARE s4;

-- 2. Add invalidated_at to auth_otps if missing
SET @col_inv := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'agriassist' AND TABLE_NAME = 'auth_otps' AND COLUMN_NAME = 'invalidated_at'
);
SET @sql_inv := IF(@col_inv = 0,
    'ALTER TABLE `auth_otps` ADD COLUMN `invalidated_at` DATETIME NULL DEFAULT NULL AFTER `consumed_at`',
    'SELECT 1'
);
PREPARE s5 FROM @sql_inv; EXECUTE s5; DEALLOCATE PREPARE s5;

-- 3. Short-lived one-time server-side password reset authorization tokens
CREATE TABLE IF NOT EXISTS `password_resets` (
    `reset_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`reset_id`),
    KEY `idx_password_resets_user` (`user_id`, `expires_at`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
