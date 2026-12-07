-- AgriAssist - Booking Disputes & Status History Migration (Idempotent)

CREATE TABLE IF NOT EXISTS `booking_disputes` (
    `dispute_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` INT UNSIGNED NOT NULL,
    `raised_by_user_id` INT UNSIGNED NOT NULL,
    `reason` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `status` ENUM('open','under_review','resolved','rejected') NOT NULL DEFAULT 'open',
    `admin_remarks` TEXT NULL,
    `handled_by_admin_id` INT UNSIGNED NULL,
    `resolved_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`dispute_id`),
    KEY `idx_disputes_booking` (`booking_id`),
    KEY `idx_disputes_status` (`status`),
    KEY `idx_disputes_created` (`created_at`),
    CONSTRAINT `fk_disputes_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_disputes_raiser` FOREIGN KEY (`raised_by_user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_disputes_admin` FOREIGN KEY (`handled_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `booking_dispute_history` (
    `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `dispute_id` INT UNSIGNED NOT NULL,
    `old_status` ENUM('open','under_review','resolved','rejected') NULL,
    `new_status` ENUM('open','under_review','resolved','rejected') NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `remarks` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`),
    KEY `idx_dispute_hist_dispute` (`dispute_id`),
    CONSTRAINT `fk_dispute_hist_dispute` FOREIGN KEY (`dispute_id`) REFERENCES `booking_disputes` (`dispute_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_dispute_hist_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
