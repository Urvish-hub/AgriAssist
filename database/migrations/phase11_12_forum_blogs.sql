-- AgriAssist Phase 11 & 12 Migration (Idempotent for MySQL 8.4+)
-- Adds tags and admin_remarks to blogs if missing.

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blogs' AND COLUMN_NAME = 'tags'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE blogs ADD COLUMN tags VARCHAR(255) NULL AFTER summary', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blogs' AND COLUMN_NAME = 'admin_remarks'
);
SET @sql := IF(@col_exists = 0, 'ALTER TABLE blogs ADD COLUMN admin_remarks TEXT NULL AFTER status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
