-- AgriAssist Phase 13 & 14 Migration (Idempotent for MySQL 8.4+)

-- 1. Extend inquiries priority & status enums safely
ALTER TABLE inquiries
    MODIFY COLUMN priority ENUM('low','medium','high','critical','urgent') NOT NULL DEFAULT 'medium',
    MODIFY COLUMN status ENUM('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') NOT NULL DEFAULT 'open';

ALTER TABLE inquiry_status_history
    MODIFY COLUMN old_status ENUM('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') NULL,
    MODIFY COLUMN new_status ENUM('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') NOT NULL;

-- 2. Add inquiry_number, admin_remarks, is_escalated, resolved_at to inquiries if missing
SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'inquiry_number');
SET @sql := IF(@col_exists = 0, 'ALTER TABLE inquiries ADD COLUMN inquiry_number VARCHAR(30) NULL UNIQUE AFTER inquiry_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'admin_remarks');
SET @sql := IF(@col_exists = 0, 'ALTER TABLE inquiries ADD COLUMN admin_remarks TEXT NULL AFTER status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'is_escalated');
SET @sql := IF(@col_exists = 0, 'ALTER TABLE inquiries ADD COLUMN is_escalated TINYINT(1) NOT NULL DEFAULT 0 AFTER admin_remarks', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'resolved_at');
SET @sql := IF(@col_exists = 0, 'ALTER TABLE inquiries ADD COLUMN resolved_at DATETIME NULL AFTER is_escalated', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Add action_url & performance index to notifications if missing
SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'action_url');
SET @sql := IF(@col_exists = 0, 'ALTER TABLE notifications ADD COLUMN action_url VARCHAR(255) NULL AFTER related_type', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_exists := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND INDEX_NAME = 'idx_notifications_user_read_created');
SET @sql := IF(@idx_exists = 0, 'CREATE INDEX idx_notifications_user_read_created ON notifications (user_id, is_read, created_at)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
