-- AgriAssist Phase 9 & 10 Migration (Idempotent for MySQL 8.4+)
-- Extends refunds and reviews with admin_remarks, review_title, and moderation metadata.

-- 1. Extend refunds.status enum to include 'approved' alongside existing values
ALTER TABLE refunds
    MODIFY COLUMN status ENUM('pending','approved','processed','verified','rejected') NOT NULL DEFAULT 'pending';

-- 2. Add admin_remarks to refunds if missing
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'refunds' AND COLUMN_NAME = 'admin_remarks'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE refunds ADD COLUMN admin_remarks TEXT NULL AFTER refund_reason', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Add review_title to reviews if missing
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'review_title'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE reviews ADD COLUMN review_title VARCHAR(150) NULL AFTER rating', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Add admin_remarks to reviews if missing
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'admin_remarks'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE reviews ADD COLUMN admin_remarks TEXT NULL AFTER moderation_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Add moderated_by to reviews if missing
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'moderated_by'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE reviews ADD COLUMN moderated_by INT UNSIGNED NULL AFTER admin_remarks', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6. Add moderated_at to reviews if missing
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'moderated_at'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE reviews ADD COLUMN moderated_at DATETIME NULL AFTER moderated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
