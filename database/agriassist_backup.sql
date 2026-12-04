-- AgriAssist MySQL Backup
-- Generated: 2026-12-02T14:14:17+00:00

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `admin_audit_logs`;
CREATE TABLE `admin_audit_logs` (
  `log_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int unsigned NOT NULL,
  `target_user_id` int unsigned DEFAULT NULL,
  `action_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_value` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_admin` (`admin_id`,`created_at`),
  KEY `idx_audit_target` (`target_user_id`,`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_audit_target_user` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `auth_otps`;
CREATE TABLE `auth_otps` (
  `otp_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `otp_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` enum('registration','password_reset') COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `max_attempts` tinyint unsigned NOT NULL DEFAULT '5',
  `sent_at` datetime NOT NULL,
  `resend_after` datetime NOT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `invalidated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`otp_id`),
  KEY `idx_auth_otps_user_purpose` (`user_id`,`purpose`),
  KEY `idx_auth_otps_expires_at` (`expires_at`),
  CONSTRAINT `fk_auth_otps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_bookmarks`;
CREATE TABLE `blog_bookmarks` (
  `bookmark_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `blog_id` int unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bookmark_id`),
  UNIQUE KEY `uq_blog_bookmarks_user_blog` (`user_id`,`blog_id`),
  KEY `idx_blog_bookmarks_blog` (`blog_id`),
  CONSTRAINT `fk_blog_bookmarks_blog` FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blog_bookmarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_categories`;
CREATE TABLE `blog_categories` (
  `category_id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_blog_categories_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `blog_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('1', 'Modern Farming Techniques', 'Guides on precision agriculture, crop rotation, and yield optimization.', '1', '2026-12-02 15:56:51');
INSERT INTO `blog_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('2', 'Plant Protection & Advisory', 'Expert articles on identifying and preventing seasonal crop diseases.', '1', '2026-12-02 15:56:51');
INSERT INTO `blog_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('3', 'Farm Machinery Care', 'Maintenance checklists and safe operation tips for agricultural equipment.', '1', '2026-12-02 15:56:51');
INSERT INTO `blog_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('4', 'Sustainable Agriculture', 'Water-saving irrigation, soil health, and eco-friendly farming practices.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `blog_status_history`;
CREATE TABLE `blog_status_history` (
  `history_id` int unsigned NOT NULL AUTO_INCREMENT,
  `blog_id` int unsigned NOT NULL,
  `old_status` enum('draft','pending','published','rejected','archived') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` enum('draft','pending','published','rejected','archived') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_blog_status_history_blog` (`blog_id`,`changed_at`),
  KEY `fk_blog_history_user` (`changed_by`),
  CONSTRAINT `fk_blog_history_blog` FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blog_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_views`;
CREATE TABLE `blog_views` (
  `view_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `blog_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`view_id`),
  KEY `idx_blog_views_blog_time` (`blog_id`,`viewed_at`),
  KEY `fk_blog_views_user` (`user_id`),
  CONSTRAINT `fk_blog_views_blog` FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`blog_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blog_views_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blogs`;
CREATE TABLE `blogs` (
  `blog_id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL,
  `author_id` int unsigned NOT NULL,
  `title` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(240) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `tags` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `featured_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','pending','published','rejected','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `admin_remarks` text COLLATE utf8mb4_unicode_ci,
  `approved_by_admin_id` int unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`blog_id`),
  UNIQUE KEY `uq_blogs_slug` (`slug`),
  KEY `idx_blogs_status_published` (`status`,`published_at`),
  KEY `idx_blogs_author` (`author_id`,`status`),
  KEY `idx_blogs_category` (`category_id`,`status`),
  KEY `fk_blogs_admin` (`approved_by_admin_id`),
  CONSTRAINT `fk_blogs_admin` FOREIGN KEY (`approved_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_blogs_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_blogs_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `booking_admin_actions`;
CREATE TABLE `booking_admin_actions` (
  `action_id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `admin_id` int unsigned NOT NULL,
  `action_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`action_id`),
  KEY `idx_booking_admin_actions_booking` (`booking_id`,`created_at`),
  KEY `fk_booking_admin_user` (`admin_id`),
  CONSTRAINT `fk_booking_admin_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_admin_user` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `booking_status_history`;
CREATE TABLE `booking_status_history` (
  `history_id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `old_status` enum('pending','confirmed','rejected','cancelled','completed') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` enum('pending','confirmed','rejected','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_booking_status_history_booking` (`booking_id`,`changed_at`),
  KEY `fk_booking_history_user` (`changed_by`),
  CONSTRAINT `fk_booking_history_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_assignments`;
CREATE TABLE `case_assignments` (
  `assignment_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `expert_id` int unsigned NOT NULL,
  `admin_id` int unsigned NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `assignment_remarks` text COLLATE utf8mb4_unicode_ci,
  `assignment_status` enum('active','reassigned','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`assignment_id`),
  KEY `idx_case_assignments_case_status` (`case_id`,`assignment_status`),
  KEY `idx_case_assignments_expert` (`expert_id`,`assignment_status`),
  KEY `fk_case_assignments_admin` (`admin_id`),
  CONSTRAINT `fk_case_assignments_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_assignments_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_assignments_expert` FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_escalations`;
CREATE TABLE `case_escalations` (
  `escalation_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `escalated_by` int unsigned NOT NULL,
  `escalated_to_admin_id` int unsigned DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('open','acknowledged','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`escalation_id`),
  KEY `idx_case_escalations_case_status` (`case_id`,`status`),
  KEY `fk_case_escalations_by` (`escalated_by`),
  KEY `fk_case_escalations_admin` (`escalated_to_admin_id`),
  CONSTRAINT `fk_case_escalations_admin` FOREIGN KEY (`escalated_to_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_case_escalations_by` FOREIGN KEY (`escalated_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_escalations_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_images`;
CREATE TABLE `case_images` (
  `image_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`image_id`),
  KEY `idx_case_images_case` (`case_id`),
  CONSTRAINT `fk_case_images_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_priority_logs`;
CREATE TABLE `case_priority_logs` (
  `log_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `old_priority` enum('low','medium','high','urgent') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_priority` enum('low','medium','high','urgent') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_case_priority_logs_case` (`case_id`,`changed_at`),
  KEY `fk_case_priority_user` (`changed_by`),
  CONSTRAINT `fk_case_priority_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_priority_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_responses`;
CREATE TABLE `case_responses` (
  `response_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `expert_id` int unsigned NOT NULL,
  `disease_id` int unsigned DEFAULT NULL,
  `diagnosis_title` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `identified_problem` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preliminary_observations` text COLLATE utf8mb4_unicode_ci,
  `diagnosis` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recommended_treatment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `fertilizer_recommendations` text COLLATE utf8mb4_unicode_ci,
  `pesticide_recommendations` text COLLATE utf8mb4_unicode_ci,
  `application_instructions` text COLLATE utf8mb4_unicode_ci,
  `safety_precautions` text COLLATE utf8mb4_unicode_ci,
  `prevention_advice` text COLLATE utf8mb4_unicode_ci,
  `additional_remarks` text COLLATE utf8mb4_unicode_ci,
  `responded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`response_id`),
  KEY `idx_case_responses_case` (`case_id`,`responded_at`),
  KEY `idx_case_responses_expert` (`expert_id`),
  KEY `fk_case_responses_disease` (`disease_id`),
  CONSTRAINT `fk_case_responses_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_responses_disease` FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`disease_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_case_responses_expert` FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_similarity_logs`;
CREATE TABLE `case_similarity_logs` (
  `similarity_id` int unsigned NOT NULL AUTO_INCREMENT,
  `source_case_id` int unsigned NOT NULL,
  `matched_case_id` int unsigned NOT NULL,
  `similarity_score` decimal(5,2) NOT NULL,
  `match_basis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`similarity_id`),
  UNIQUE KEY `uq_case_similarity_pair` (`source_case_id`,`matched_case_id`),
  KEY `idx_case_similarity_matched` (`matched_case_id`),
  CONSTRAINT `fk_similarity_matched_case` FOREIGN KEY (`matched_case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_similarity_source_case` FOREIGN KEY (`source_case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `case_symptoms`;
CREATE TABLE `case_symptoms` (
  `case_symptom_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `symptom_id` int unsigned NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`case_symptom_id`),
  UNIQUE KEY `uq_case_symptom` (`case_id`,`symptom_id`),
  KEY `idx_case_symptoms_symptom` (`symptom_id`),
  CONSTRAINT `fk_case_symptoms_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_case_symptoms_symptom` FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`symptom_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `crop_case_messages`;
CREATE TABLE `crop_case_messages` (
  `message_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `sender_id` int unsigned NOT NULL,
  `message_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `idx_case_messages_case` (`case_id`,`created_at`),
  KEY `fk_case_msg_sender` (`sender_id`),
  CONSTRAINT `fk_case_msg_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_case_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `crop_case_status_history`;
CREATE TABLE `crop_case_status_history` (
  `history_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `case_id` int unsigned NOT NULL,
  `old_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_case_status_hist_case` (`case_id`,`changed_at`),
  KEY `fk_case_hist_user` (`changed_by`),
  CONSTRAINT `fk_case_hist_case` FOREIGN KEY (`case_id`) REFERENCES `crop_cases` (`case_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_case_hist_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `crop_cases`;
CREATE TABLE `crop_cases` (
  `case_id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_number` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `farmer_id` int unsigned NOT NULL,
  `crop_id` int unsigned NOT NULL,
  `crop_variety` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sowing_date` date DEFAULT NULL,
  `growth_stage` enum('seedling','vegetative','flowering','fruiting','maturity','harvest','post_harvest') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'vegetative',
  `problem_title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `problem_category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Other',
  `problem_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `problem_started_date` date DEFAULT NULL,
  `affected_area` decimal(10,2) DEFAULT NULL,
  `affected_area_unit` enum('acre','hectare','bigha','guntha') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acre',
  `soil_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `irrigation_details` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fertilizer_history` text COLLATE utf8mb4_unicode_ci,
  `pesticide_history` text COLLATE utf8mb4_unicode_ci,
  `village` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taluka` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `season` enum('kharif','rabi','zaid','perennial') COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `priority` enum('low','medium','high','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('submitted','under_review','assigned','in_progress','awaiting_farmer','resolved','rejected','closed','escalated') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `is_flagged_delayed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`case_id`),
  UNIQUE KEY `uq_crop_cases_number` (`case_number`),
  KEY `idx_crop_cases_farmer` (`farmer_id`,`status`),
  KEY `idx_crop_cases_crop_status` (`crop_id`,`status`),
  KEY `idx_crop_cases_location` (`state`,`district`),
  KEY `idx_crop_cases_priority_status` (`priority`,`status`),
  CONSTRAINT `fk_crop_cases_crop` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_crop_cases_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `crops`;
CREATE TABLE `crops` (
  `crop_id` int unsigned NOT NULL AUTO_INCREMENT,
  `crop_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `crop_category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scientific_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `typical_season` enum('kharif','rabi','zaid','perennial','all') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`crop_id`),
  UNIQUE KEY `uq_crops_name` (`crop_name`),
  KEY `idx_crops_category_active` (`crop_category`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('1', 'Wheat', 'Cereals', 'Triticum aestivum', 'rabi', 'Major winter cereal crop grown across irrigated and rainfed regions.', '1', '2026-12-02 15:56:51');
INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('2', 'Rice (Paddy)', 'Cereals', 'Oryza sativa', 'kharif', 'Staple monsoon cereal crop requiring flooded or moist field conditions.', '1', '2026-12-02 15:56:51');
INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('3', 'Cotton', 'Fiber Crops', 'Gossypium hirsutum', 'kharif', 'Commercial fiber crop sensitive to bollworms and sucking pests.', '1', '2026-12-02 15:56:51');
INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('4', 'Sugarcane', 'Cash Crops', 'Saccharum officinarum', 'perennial', 'Long-duration cash crop requiring scheduled irrigation and nutrient care.', '1', '2026-12-02 15:56:51');
INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('5', 'Tomato', 'Vegetables', 'Solanum lycopersicum', 'all', 'High-value horticultural crop prone to blight and viral curl.', '1', '2026-12-02 15:56:51');
INSERT INTO `crops` (`crop_id`, `crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`, `created_at`) VALUES ('6', 'Soybean', 'Oilseeds & Pulses', 'Glycine max', 'kharif', 'Protein-rich oilseed crop grown primarily during the monsoon season.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `diseases`;
CREATE TABLE `diseases` (
  `disease_id` int unsigned NOT NULL AUTO_INCREMENT,
  `crop_id` int unsigned DEFAULT NULL,
  `disease_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pathogen_type` enum('fungal','bacterial','viral','pest','nutrient_deficiency','abiotic','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `description` text COLLATE utf8mb4_unicode_ci,
  `general_prevention` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`disease_id`),
  UNIQUE KEY `uq_diseases_crop_name` (`crop_id`,`disease_name`),
  KEY `idx_diseases_pathogen` (`pathogen_type`),
  CONSTRAINT `fk_diseases_crop` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `diseases` (`disease_id`, `crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`, `created_at`) VALUES ('1', '1', 'Wheat Leaf Rust', 'fungal', 'Orange-brown pustules on wheat leaves reducing photosynthetic area.', 'Use rust-resistant varieties and avoid excessive nitrogen application.', '1', '2026-12-02 15:56:51');
INSERT INTO `diseases` (`disease_id`, `crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`, `created_at`) VALUES ('2', '2', 'Rice Blast', 'fungal', 'Diamond-shaped lesions on leaves and neck rot in paddy.', 'Maintain balanced fertilization, proper spacing, and clean seed treatment.', '1', '2026-12-02 15:56:51');
INSERT INTO `diseases` (`disease_id`, `crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`, `created_at`) VALUES ('3', '3', 'Cotton Leaf Curl', 'viral', 'Upward curling and thickening of veins transmitted by whiteflies.', 'Control whitefly vectors early and remove infected volunteer plants.', '1', '2026-12-02 15:56:51');
INSERT INTO `diseases` (`disease_id`, `crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`, `created_at`) VALUES ('4', '5', 'Early Blight', 'fungal', 'Concentric dark brown rings on older tomato leaves.', 'Practice crop rotation, mulching, and avoid overhead irrigation.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `equipment`;
CREATE TABLE `equipment` (
  `equipment_id` int unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `equipment_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manufacturing_year` smallint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `rental_price_per_day` decimal(10,2) NOT NULL,
  `security_deposit` decimal(10,2) NOT NULL DEFAULT '0.00',
  `village` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taluka` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approval_status` enum('pending','approved','rejected','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `availability_status` enum('available','unavailable','maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `admin_remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`equipment_id`),
  KEY `idx_equipment_owner` (`owner_id`,`approval_status`),
  KEY `idx_equipment_category_status` (`category_id`,`approval_status`,`availability_status`),
  KEY `idx_equipment_location` (`state`,`district`,`taluka`),
  CONSTRAINT `fk_equipment_category` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_equipment_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_availability`;
CREATE TABLE `equipment_availability` (
  `availability_id` int unsigned NOT NULL AUTO_INCREMENT,
  `equipment_id` int unsigned NOT NULL,
  `unavailable_start_date` date NOT NULL,
  `unavailable_end_date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`availability_id`),
  KEY `idx_equipment_avail_dates` (`equipment_id`,`unavailable_start_date`,`unavailable_end_date`),
  KEY `fk_equipment_availability_user` (`created_by`),
  CONSTRAINT `fk_equipment_availability_equip` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_equipment_availability_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_availability_date_range` CHECK ((`unavailable_end_date` >= `unavailable_start_date`))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_bookings`;
CREATE TABLE `equipment_bookings` (
  `booking_id` int unsigned NOT NULL AUTO_INCREMENT,
  `equipment_id` int unsigned NOT NULL,
  `farmer_id` int unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_rental_days` int unsigned NOT NULL,
  `rental_price_snapshot` decimal(10,2) NOT NULL,
  `security_deposit_snapshot` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `booking_status` enum('pending','confirmed','rejected','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `pending_expires_at` datetime DEFAULT NULL,
  `farmer_remarks` text COLLATE utf8mb4_unicode_ci,
  `owner_remarks` text COLLATE utf8mb4_unicode_ci,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  KEY `idx_bookings_equip_status_dates` (`equipment_id`,`booking_status`,`start_date`,`end_date`),
  KEY `idx_bookings_farmer_status` (`farmer_id`,`booking_status`),
  KEY `idx_bookings_pending_exp` (`booking_status`,`pending_expires_at`),
  CONSTRAINT `fk_bookings_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_booking_date_range` CHECK ((`end_date` >= `start_date`)),
  CONSTRAINT `chk_booking_days` CHECK ((`total_rental_days` >= 1))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_categories`;
CREATE TABLE `equipment_categories` (
  `category_id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_equipment_categories_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('1', 'Tractors', 'Utility and heavy-duty tractors for plowing, tilling, and haulage.', '1', '2026-12-02 15:56:51');
INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('2', 'Harvesters', 'Combine harvesters and threshers for efficient grain harvesting.', '1', '2026-12-02 15:56:51');
INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('3', 'Seeders & Planters', 'Precision seed drills, planters, and transplanters.', '1', '2026-12-02 15:56:51');
INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('4', 'Sprayers', 'Boom sprayers, knapsack power sprayers, and mist blowers.', '1', '2026-12-02 15:56:51');
INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('5', 'Tillage Equipment', 'Rotavators, cultivators, disc harrows, and mouldboard plows.', '1', '2026-12-02 15:56:51');
INSERT INTO `equipment_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('6', 'Irrigation Systems', 'Water pumps, sprinkler sets, and drip irrigation accessories.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `equipment_images`;
CREATE TABLE `equipment_images` (
  `image_id` int unsigned NOT NULL AUTO_INCREMENT,
  `equipment_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`image_id`),
  KEY `idx_equipment_images_equip` (`equipment_id`,`is_primary`),
  CONSTRAINT `fk_equipment_images_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_recommendations`;
CREATE TABLE `equipment_recommendations` (
  `recommendation_id` int unsigned NOT NULL AUTO_INCREMENT,
  `crop_id` int unsigned DEFAULT NULL,
  `category_id` int unsigned NOT NULL,
  `equipment_id` int unsigned DEFAULT NULL,
  `growth_stage` enum('seedling','vegetative','flowering','fruiting','maturity','harvest','post_harvest','all') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `recommendation_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`recommendation_id`),
  KEY `idx_equip_rec_crop_stage` (`crop_id`,`growth_stage`),
  KEY `fk_equip_rec_category` (`category_id`),
  KEY `fk_equip_rec_equipment` (`equipment_id`),
  CONSTRAINT `fk_equip_rec_category` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_equip_rec_crop` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_equip_rec_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expert_profiles`;
CREATE TABLE `expert_profiles` (
  `expert_id` int unsigned NOT NULL,
  `qualification` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `specialization` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `experience_years` tinyint unsigned NOT NULL DEFAULT '0',
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expertise_description` text COLLATE utf8mb4_unicode_ci,
  `institution` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certifications` text COLLATE utf8mb4_unicode_ci,
  `verification_status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`expert_id`),
  KEY `idx_expert_district_status` (`district`,`verification_status`),
  CONSTRAINT `fk_expert_profiles_user` FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `farmer_profiles`;
CREATE TABLE `farmer_profiles` (
  `farmer_id` int unsigned NOT NULL,
  `village` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taluka` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pincode` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `farm_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `farm_size` decimal(10,2) DEFAULT NULL,
  `farm_unit` enum('acre','hectare','bigha','guntha') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acre',
  `soil_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_crops` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `farming_experience` tinyint unsigned DEFAULT NULL,
  `short_intro` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`farmer_id`),
  KEY `idx_farmer_location` (`state`,`district`,`taluka`),
  CONSTRAINT `fk_farmer_profiles_user` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `farmer_profiles` (`farmer_id`, `village`, `taluka`, `district`, `state`, `pincode`, `address`, `farm_name`, `farm_size`, `farm_unit`, `soil_type`, `primary_crops`, `farming_experience`, `short_intro`, `created_at`, `updated_at`) VALUES ('28', NULL, NULL, '', '', NULL, NULL, NULL, NULL, 'acre', NULL, NULL, NULL, NULL, '2026-12-02 17:46:35', '2026-12-02 17:46:35');

DROP TABLE IF EXISTS `forum_answers`;
CREATE TABLE `forum_answers` (
  `answer_id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned NOT NULL,
  `comment_id` int unsigned NOT NULL,
  `marked_by` int unsigned NOT NULL,
  `marked_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`answer_id`),
  UNIQUE KEY `uq_forum_answers_post` (`post_id`),
  KEY `idx_forum_answers_comment` (`comment_id`),
  KEY `fk_forum_answers_user` (`marked_by`),
  CONSTRAINT `fk_forum_answers_comment` FOREIGN KEY (`comment_id`) REFERENCES `forum_comments` (`comment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_answers_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_answers_user` FOREIGN KEY (`marked_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `forum_categories`;
CREATE TABLE `forum_categories` (
  `category_id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_forum_categories_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `forum_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('1', 'Crop Health & Pest Control', 'Discuss crop diseases, pest outbreaks, and organic or chemical remedies.', '1', '2026-12-02 15:56:51');
INSERT INTO `forum_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('2', 'Equipment & Mechanization', 'Share experiences with tractors, implements, and rental tips.', '1', '2026-12-02 15:56:51');
INSERT INTO `forum_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('3', 'Soil & Irrigation Management', 'Best practices for soil testing, composting, and water conservation.', '1', '2026-12-02 15:56:51');
INSERT INTO `forum_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('4', 'Market & Seasonal Planning', 'Seasonal crop selection, storage, and local harvest planning.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `forum_comments`;
CREATE TABLE `forum_comments` (
  `comment_id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `parent_comment_id` int unsigned DEFAULT NULL,
  `comment_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `moderation_status` enum('active','hidden','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`comment_id`),
  KEY `idx_forum_comments_post` (`post_id`,`moderation_status`,`created_at`),
  KEY `idx_forum_comments_parent` (`parent_comment_id`),
  KEY `fk_forum_comments_user` (`user_id`),
  CONSTRAINT `fk_forum_comments_parent` FOREIGN KEY (`parent_comment_id`) REFERENCES `forum_comments` (`comment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_comments_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `forum_likes`;
CREATE TABLE `forum_likes` (
  `like_id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`like_id`),
  UNIQUE KEY `uq_forum_likes_post_user` (`post_id`,`user_id`),
  KEY `idx_forum_likes_user` (`user_id`),
  CONSTRAINT `fk_forum_likes_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `forum_post_images`;
CREATE TABLE `forum_post_images` (
  `image_id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`image_id`),
  KEY `idx_forum_post_images_post` (`post_id`),
  CONSTRAINT `fk_forum_post_images_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `forum_post_reports`;
CREATE TABLE `forum_post_reports` (
  `report_id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned DEFAULT NULL,
  `comment_id` int unsigned DEFAULT NULL,
  `reported_by` int unsigned NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','reviewed','action_taken','dismissed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by_admin_id` int unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`report_id`),
  KEY `idx_forum_reports_status` (`status`,`created_at`),
  KEY `fk_forum_reports_post` (`post_id`),
  KEY `fk_forum_reports_comment` (`comment_id`),
  KEY `fk_forum_reports_user` (`reported_by`),
  KEY `fk_forum_reports_admin` (`reviewed_by_admin_id`),
  CONSTRAINT `fk_forum_reports_admin` FOREIGN KEY (`reviewed_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_reports_comment` FOREIGN KEY (`comment_id`) REFERENCES `forum_comments` (`comment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_reports_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_reports_user` FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `forum_posts`;
CREATE TABLE `forum_posts` (
  `post_id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `moderation_status` enum('active','hidden','flagged','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`),
  KEY `idx_forum_posts_cat_status` (`category_id`,`moderation_status`,`created_at`),
  KEY `idx_forum_posts_user` (`user_id`),
  CONSTRAINT `fk_forum_posts_category` FOREIGN KEY (`category_id`) REFERENCES `forum_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_forum_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inquiries`;
CREATE TABLE `inquiries` (
  `inquiry_id` int unsigned NOT NULL AUTO_INCREMENT,
  `inquiry_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `farmer_id` int unsigned NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `priority` enum('low','medium','high','critical','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `admin_remarks` text COLLATE utf8mb4_unicode_ci,
  `is_escalated` tinyint(1) NOT NULL DEFAULT '0',
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`inquiry_id`),
  UNIQUE KEY `inquiry_number` (`inquiry_number`),
  KEY `idx_inquiries_farmer_status` (`farmer_id`,`status`),
  KEY `idx_inquiries_priority_status` (`priority`,`status`),
  CONSTRAINT `fk_inquiries_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inquiry_assignments`;
CREATE TABLE `inquiry_assignments` (
  `assignment_id` int unsigned NOT NULL AUTO_INCREMENT,
  `inquiry_id` int unsigned NOT NULL,
  `expert_id` int unsigned NOT NULL,
  `assigned_by_admin_id` int unsigned NOT NULL,
  `assignment_status` enum('active','reassigned','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_inquiry_assignments_inquiry` (`inquiry_id`,`assignment_status`),
  KEY `idx_inquiry_assignments_expert` (`expert_id`,`assignment_status`),
  KEY `fk_inquiry_assign_admin` (`assigned_by_admin_id`),
  CONSTRAINT `fk_inquiry_assign_admin` FOREIGN KEY (`assigned_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiry_assign_expert` FOREIGN KEY (`expert_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiry_assign_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inquiry_replies`;
CREATE TABLE `inquiry_replies` (
  `reply_id` int unsigned NOT NULL AUTO_INCREMENT,
  `inquiry_id` int unsigned NOT NULL,
  `sender_id` int unsigned NOT NULL,
  `reply_message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reply_id`),
  KEY `idx_inquiry_replies_inquiry` (`inquiry_id`,`created_at`),
  KEY `fk_inquiry_replies_sender` (`sender_id`),
  CONSTRAINT `fk_inquiry_replies_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiry_replies_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `inquiry_status_history`;
CREATE TABLE `inquiry_status_history` (
  `history_id` int unsigned NOT NULL AUTO_INCREMENT,
  `inquiry_id` int unsigned NOT NULL,
  `old_status` enum('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` enum('open','assigned','in_progress','answered','awaiting_farmer','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_inquiry_status_history_inq` (`inquiry_id`,`changed_at`),
  KEY `fk_inquiry_history_user` (`changed_by`),
  CONSTRAINT `fk_inquiry_history_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`inquiry_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiry_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `attempt_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_login_attempts_email_time` (`email`,`attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `related_id` int unsigned DEFAULT NULL,
  `related_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`),
  KEY `idx_notifications_user_read_created` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('41', '90', 'New Equipment Pending Approval', 'New equipment listing \"John Deere 5310 Test Tractor\" (Anand) has been submitted for approval.', 'equipment', '1', 'crop_case', NULL, '0', '2026-12-02 19:00:30', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('45', '90', 'New Equipment Booking', 'Booking #1 submitted for \"John Deere 5310 Test Tractor\".', 'booking', '1', 'crop_case', NULL, '0', '2026-12-02 19:00:30', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('49', '90', 'New Equipment Booking', 'Booking #2 submitted for \"John Deere 5310 Test Tractor\".', 'booking', '2', 'crop_case', NULL, '0', '2026-12-02 19:00:30', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('53', '90', 'New Equipment Pending Approval', 'New equipment listing \"Phase910 Test Tractor\" (Anand) has been submitted for approval.', 'equipment', '2', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('57', '90', 'New Equipment Booking', 'Booking #3 submitted for \"Phase910 Test Tractor\".', 'booking', '3', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('61', '90', 'New Equipment Booking', 'Booking #4 submitted for \"Phase910 Test Tractor\".', 'booking', '4', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('64', '90', 'New Payment Submitted', 'Payment #1 (₹4,000.00) submitted for Booking #3.', 'payment', '1', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('69', '90', 'New Payment Submitted', 'Payment #2 (₹4,000.00) submitted for Booking #4.', 'payment', '2', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('74', '90', 'New Refund Request', 'Refund #1 (₹1,000.00) requested for Payment #1.', 'refund', '1', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('79', '90', 'New Payment Submitted', 'Payment #3 (₹4,000.00) submitted for Booking #4.', 'payment', '3', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('84', '90', 'New Refund Request', 'Refund #2 (₹1,000.00) requested for Payment #3.', 'refund', '2', 'crop_case', NULL, '0', '2026-12-02 19:12:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('91', '90', 'Forum Post Reported', 'Forum post #1 was reported for moderation.', 'forum_post', '1', 'crop_case', NULL, '0', '2026-12-02 19:25:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('93', '90', 'Blog Pending Approval', 'Expert submitted blog \"Expert Rust Advisory 1796219710_822\" for review.', 'blog', '2', 'crop_case', NULL, '0', '2026-12-02 19:25:10', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('97', '90', 'New Farmer Inquiry', 'Inquiry INQ-2026-00001: \"Soil pH test query 1796220465_540\" (Soil & Fertilizer) submitted.', 'inquiry', '1', 'inquiry', 'admin/inquiries/view.php?id=1', '0', '2026-12-02 19:37:45', NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `related_id`, `related_type`, `action_url`, `is_read`, `created_at`, `read_at`) VALUES ('102', '90', 'Inquiry Escalated', 'Inquiry INQ-2026-00001 (\"Soil pH test query 1796220465_540\") escalated to urgent.', 'inquiry', '1', 'inquiry', 'admin/inquiries/view.php?id=1', '0', '2026-12-02 19:37:45', NULL);

DROP TABLE IF EXISTS `owner_profiles`;
CREATE TABLE `owner_profiles` (
  `owner_id` int unsigned NOT NULL,
  `business_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `village` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taluka` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_description` text COLLATE utf8mb4_unicode_ci,
  `equipment_ownership_details` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`owner_id`),
  KEY `idx_owner_location` (`state`,`district`,`taluka`),
  CONSTRAINT `fk_owner_profiles_user` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `reset_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `token_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  KEY `idx_password_resets_user` (`user_id`,`expires_at`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_status_history`;
CREATE TABLE `payment_status_history` (
  `history_id` int unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` int unsigned NOT NULL,
  `old_status` enum('pending','submitted','verified','rejected','refunded') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` enum('pending','submitted','verified','rejected','refunded') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_payment_status_history_payment` (`payment_id`,`changed_at`),
  KEY `fk_payment_history_user` (`changed_by`),
  CONSTRAINT `fk_payment_history_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `payment_id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `farmer_id` int unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('cash','upi','bank_transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_date` date NOT NULL,
  `payment_status` enum('pending','submitted','verified','rejected','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_by_admin_id` int unsigned DEFAULT NULL,
  `verification_remarks` text COLLATE utf8mb4_unicode_ci,
  `submitted_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `idx_payments_booking_status` (`booking_id`,`payment_status`),
  KEY `idx_payments_farmer_status` (`farmer_id`,`payment_status`),
  KEY `fk_payments_admin` (`verified_by_admin_id`),
  CONSTRAINT `fk_payments_admin` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_payment_positive_amount` CHECK ((`amount` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE `refunds` (
  `refund_id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `payment_id` int unsigned DEFAULT NULL,
  `farmer_id` int unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `refund_reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_remarks` text COLLATE utf8mb4_unicode_ci,
  `refund_method` enum('cash','upi','bank_transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','processed','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_by_admin_id` int unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` datetime DEFAULT NULL,
  PRIMARY KEY (`refund_id`),
  KEY `idx_refunds_booking_status` (`booking_id`,`status`),
  KEY `idx_refunds_farmer` (`farmer_id`),
  KEY `fk_refunds_payment` (`payment_id`),
  KEY `fk_refunds_admin` (`verified_by_admin_id`),
  CONSTRAINT `fk_refunds_admin` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_refunds_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_refunds_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_refunds_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_refund_positive_amount` CHECK ((`amount` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `rental_price_history`;
CREATE TABLE `rental_price_history` (
  `price_history_id` int unsigned NOT NULL AUTO_INCREMENT,
  `equipment_id` int unsigned NOT NULL,
  `old_price_per_day` decimal(10,2) NOT NULL,
  `new_price_per_day` decimal(10,2) NOT NULL,
  `old_security_deposit` decimal(10,2) NOT NULL,
  `new_security_deposit` decimal(10,2) NOT NULL,
  `changed_by` int unsigned NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`price_history_id`),
  KEY `idx_rental_price_history_equip` (`equipment_id`,`changed_at`),
  KEY `fk_price_history_user` (`changed_by`),
  CONSTRAINT `fk_price_history_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_price_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `review_id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `farmer_id` int unsigned NOT NULL,
  `equipment_id` int unsigned NOT NULL,
  `owner_id` int unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `review_title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_text` text COLLATE utf8mb4_unicode_ci,
  `moderation_status` enum('pending','approved','hidden','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `admin_remarks` text COLLATE utf8mb4_unicode_ci,
  `moderated_by` int unsigned DEFAULT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_reviews_booking` (`booking_id`),
  KEY `idx_reviews_equipment_rating` (`equipment_id`,`moderation_status`,`rating`),
  KEY `idx_reviews_owner_rating` (`owner_id`,`moderation_status`,`rating`),
  KEY `fk_reviews_farmer` (`farmer_id`),
  CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `equipment_bookings` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_farmer` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_review_rating_range` CHECK ((`rating` between 1 and 5))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `symptoms`;
CREATE TABLE `symptoms` (
  `symptom_id` int unsigned NOT NULL AUTO_INCREMENT,
  `symptom_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plant_part` enum('leaf','stem','root','fruit','flower','whole_plant','soil','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'leaf',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`symptom_id`),
  UNIQUE KEY `uq_symptoms_name` (`symptom_name`),
  KEY `idx_symptoms_part` (`plant_part`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('1', 'Yellowing of Leaves (Chlorosis)', 'leaf', 'General or interveinal yellowing indicating nutrient deficiency or disease.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('2', 'Brown or Black Leaf Spots', 'leaf', 'Necrotic circular or irregular lesions appearing on foliage.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('3', 'Leaf Curling or Puckering', 'leaf', 'Upward or downward curling often associated with sucking pests or viruses.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('4', 'Stem Wilting or Soft Rot', 'stem', 'Sudden drooping or softening of the main stem near soil level.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('5', 'Root Discoloration or Decay', 'root', 'Darkened, brittle, or rotting root system reducing water uptake.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('6', 'Fruit Blemishes or Rot', 'fruit', 'Sunken spots, cracking, or premature fruit drop.', '1', '2026-12-02 15:56:51');
INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `plant_part`, `description`, `is_active`, `created_at`) VALUES ('7', 'Stunted Plant Growth', 'whole_plant', 'Noticeably shorter plants compared to healthy field sections.', '1', '2026-12-02 15:56:51');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','farmer','expert','owner') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending_verification','pending_approval','active','inactive','blocked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_verification',
  `email_verified_at` datetime DEFAULT NULL,
  `approval_status` enum('not_required','pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_required',
  `approved_by` int unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_remarks` text COLLATE utf8mb4_unicode_ci,
  `profile_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_phone` (`phone`),
  KEY `idx_users_role_status` (`role`,`status`),
  KEY `idx_users_approval_status` (`approval_status`),
  KEY `fk_users_approved_by` (`approved_by`),
  CONSTRAINT `fk_users_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `role`, `status`, `email_verified_at`, `approval_status`, `approved_by`, `approved_at`, `rejection_remarks`, `profile_image`, `last_login_at`, `created_at`, `updated_at`) VALUES ('28', 'URVISH SATAPARA', 'usatapara615@rku.ac.in', '6666655555', '$2y$12$Udv6Lv0m59yy1ogaHU5Z9.NI/SoacpoMib5Y68NR4gYRe/n79IhV6', 'farmer', 'active', '2026-12-02 17:46:59', 'not_required', NULL, NULL, NULL, NULL, '2026-12-02 18:05:07', '2026-12-02 17:46:35', '2026-12-02 18:05:07');
INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `role`, `status`, `email_verified_at`, `approval_status`, `approved_by`, `approved_at`, `rejection_remarks`, `profile_image`, `last_login_at`, `created_at`, `updated_at`) VALUES ('90', 'System Admin', 'admin@agriassist.com', '9000036788', '$2y$12$OZ/m6m9afX8Qgj/QybZyeuxJdMklzM.f60ye52OY.Bna6yIGaq8p.', 'admin', 'active', '2026-12-02 18:38:43', 'not_required', NULL, NULL, NULL, NULL, '2026-12-02 18:39:05', '2026-12-02 18:38:43', '2026-12-02 18:39:05');

SET FOREIGN_KEY_CHECKS=1;
