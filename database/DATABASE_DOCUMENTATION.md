# AgriAssist – Database Documentation (Phase 2)

## 1. Overview

- **Database Name:** `agriassist`
- **Storage Engine:** `InnoDB`
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Total Tables:** 47
- **Primary Key Convention:** `INT UNSIGNED AUTO_INCREMENT` (or `BIGINT UNSIGNED AUTO_INCREMENT` for high-volume log/view/notification tables; 1:1 profile tables reuse `users.user_id`).
- **Monetary Precision:** `DECIMAL(10,2)` / `DECIMAL(12,2)` (never `FLOAT` or `DOUBLE`).

---

## 2. Module-by-Module Table Reference

### 2.1 Authentication & User Profiles (6 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `users` | Core account table for all 4 roles (`admin`, `farmer`, `expert`, `owner`). | `user_id` (PK), `email` (UQ), `phone` (UQ), `password`, `role`, `status`, `approval_status`, `email_verified_at` |
| `auth_otps` | Hashed OTP tokens for registration and password reset with attempt & resend throttling. | `otp_id` (PK), `user_id` (FK -> `users`), `otp_hash`, `purpose`, `expires_at`, `attempts`, `max_attempts`, `consumed_at` |
| `login_attempts` | Audit log of login attempts by email and IP for rate limiting. | `attempt_id` (PK), `email`, `ip_address`, `success`, `attempted_at` |
| `farmer_profiles` | 1:1 extended profile for farmers. | `farmer_id` (PK/FK -> `users`), `village`, `taluka`, `district`, `state`, `pincode`, `farm_size`, `farm_unit` |
| `expert_profiles` | 1:1 extended profile & verification status for agricultural experts. | `expert_id` (PK/FK -> `users`), `qualification`, `specialization`, `experience_years`, `district`, `verification_status` |
| `owner_profiles` | 1:1 extended profile for equipment owners. | `owner_id` (PK/FK -> `users`), `business_name`, `village`, `taluka`, `district`, `state`, `address` |

### 2.2 Crop Assistance (11 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `crops` | Master catalog of supported crops. | `crop_id` (PK), `crop_name` (UQ), `crop_category`, `typical_season`, `is_active` |
| `diseases` | Reference diseases/pests linked optionally to a crop. | `disease_id` (PK), `crop_id` (FK -> `crops`), `disease_name`, `pathogen_type` |
| `symptoms` | Standardized plant/soil symptoms for structured reporting & similarity matching. | `symptom_id` (PK), `symptom_name` (UQ), `plant_part` |
| `crop_cases` | Farmer-submitted crop problem reports. | `case_id` (PK), `farmer_id` (FK), `crop_id` (FK), `growth_stage`, `severity`, `priority`, `status` |
| `case_symptoms` | Many-to-many link between crop cases and symptoms. | `case_symptom_id` (PK), `case_id` (FK), `symptom_id` (FK), UQ(`case_id`, `symptom_id`) |
| `case_images` | File paths of uploaded crop problem photos. | `image_id` (PK), `case_id` (FK), `image_path`, `caption` |
| `case_assignments` | History of admin-to-expert assignments for crop cases. | `assignment_id` (PK), `case_id` (FK), `expert_id` (FK), `admin_id` (FK), `assignment_status` |
| `case_responses` | Expert diagnoses, treatment plans, and prevention advice (supports multiple responses). | `response_id` (PK), `case_id` (FK), `expert_id` (FK), `disease_id` (FK), `diagnosis`, `recommended_treatment` |
| `case_escalations` | Escalation records when cases require admin intervention. | `escalation_id` (PK), `case_id` (FK), `escalated_by` (FK), `escalated_to_admin_id` (FK), `status` |
| `case_priority_logs` | Audit trail of case priority changes. | `log_id` (PK), `case_id` (FK), `old_priority`, `new_priority`, `changed_by` (FK) |
| `case_similarity_logs` | Logged similarity matches between crop cases. | `similarity_id` (PK), `source_case_id` (FK), `matched_case_id` (FK), `similarity_score` |

### 2.3 Equipment Management (6 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `equipment_categories` | Master categories of agricultural machinery. | `category_id` (PK), `category_name` (UQ), `is_active` |
| `equipment` | Equipment listings owned by equipment owners and approved by admin. | `equipment_id` (PK), `owner_id` (FK), `category_id` (FK), `rental_price_per_day`, `security_deposit`, `approval_status`, `availability_status` |
| `equipment_images` | File paths for equipment photos (never binary BLOBs). | `image_id` (PK), `equipment_id` (FK), `image_path`, `is_primary` |
| `equipment_availability` | Owner-defined unavailable date ranges. | `availability_id` (PK), `equipment_id` (FK), `unavailable_start_date`, `unavailable_end_date` |
| `equipment_recommendations` | Recommended equipment categories/items by crop & growth stage. | `recommendation_id` (PK), `crop_id` (FK), `category_id` (FK), `equipment_id` (FK), `growth_stage` |
| `rental_price_history` | Audit log of rental price and security deposit changes. | `price_history_id` (PK), `equipment_id` (FK), `old_price_per_day`, `new_price_per_day`, `changed_by` (FK) |

### 2.4 Booking Management (3 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `equipment_bookings` | Rental bookings with price/deposit snapshots and status tracking. | `booking_id` (PK), `equipment_id` (FK), `farmer_id` (FK), `start_date`, `end_date`, `total_rental_days`, `rental_price_snapshot`, `security_deposit_snapshot`, `total_amount`, `booking_status`, `pending_expires_at` |
| `booking_status_history` | Audit trail of all booking status transitions. | `history_id` (PK), `booking_id` (FK), `old_status`, `new_status`, `changed_by` (FK) |
| `booking_admin_actions` | Audit log of administrative interventions on bookings. | `action_id` (PK), `booking_id` (FK), `admin_id` (FK), `action_type`, `action_notes` |

### 2.5 Manual Payments & Refunds (3 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `payments` | Manual payment submissions (`cash`, `upi`, `bank_transfer`) verified only by admin. | `payment_id` (PK), `booking_id` (FK), `farmer_id` (FK), `amount`, `payment_method`, `transaction_reference`, `proof_image_path`, `payment_status`, `verified_by_admin_id` (FK) |
| `payment_status_history` | Audit trail of payment status transitions. | `history_id` (PK), `payment_id` (FK), `old_status`, `new_status`, `changed_by` (FK) |
| `refunds` | Separately auditable refund records linked to bookings and optional payments. | `refund_id` (PK), `booking_id` (FK), `payment_id` (FK, nullable), `farmer_id` (FK), `amount`, `refund_method`, `status`, `verified_by_admin_id` (FK) |

### 2.6 Ratings & Reviews (1 Table)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `reviews` | Farmer reviews for completed bookings (1 review per booking, rating 1–5). | `review_id` (PK), `booking_id` (UQ/FK), `farmer_id` (FK), `equipment_id` (FK), `owner_id` (FK), `rating`, `moderation_status` |

### 2.7 Farmer Community Forum (7 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `forum_categories` | Discussion topic categories. | `category_id` (PK), `category_name` (UQ) |
| `forum_posts` | Community posts created by any authenticated role. | `post_id` (PK), `category_id` (FK), `user_id` (FK), `title`, `content`, `moderation_status`, `is_locked` |
| `forum_comments` | Comments and nested replies (`parent_comment_id`). | `comment_id` (PK), `post_id` (FK), `user_id` (FK), `parent_comment_id` (FK -> `forum_comments`) |
| `forum_likes` | Post likes with unique constraint per `(post_id, user_id)`. | `like_id` (PK), `post_id` (FK), `user_id` (FK) |
| `forum_post_images` | Uploaded image paths attached to forum posts. | `image_id` (PK), `post_id` (FK), `image_path` |
| `forum_post_reports` | User-submitted reports on posts or comments for admin moderation. | `report_id` (PK), `post_id` (FK), `comment_id` (FK), `reported_by` (FK), `status` |
| `forum_answers` | Accepted answer marker (one accepted answer per post). | `answer_id` (PK), `post_id` (UQ/FK), `comment_id` (FK), `marked_by` (FK) |

### 2.8 Agricultural Blogs (5 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `blog_categories` | Categories for agricultural articles. | `category_id` (PK), `category_name` (UQ) |
| `blogs` | Articles authored by experts (requiring admin approval) or admins. | `blog_id` (PK), `category_id` (FK), `author_id` (FK), `slug` (UQ), `status`, `approved_by_admin_id` (FK), `published_at` |
| `blog_bookmarks` | Saved blogs per user with unique constraint `(user_id, blog_id)`. | `bookmark_id` (PK), `user_id` (FK), `blog_id` (FK) |
| `blog_views` | View tracking for published blogs. | `view_id` (PK), `blog_id` (FK), `user_id` (FK, nullable), `ip_address` |
| `blog_status_history` | Publishing and approval audit trail. | `history_id` (PK), `blog_id` (FK), `old_status`, `new_status`, `changed_by` (FK) |

### 2.9 Inquiry Management (4 Tables)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `inquiries` | Private farmer inquiries visible to admin and assigned expert. | `inquiry_id` (PK), `farmer_id` (FK), `category`, `subject`, `priority`, `status` |
| `inquiry_replies` | Threaded replies between farmer, admin, and assigned expert. | `reply_id` (PK), `inquiry_id` (FK), `sender_id` (FK), `reply_message` |
| `inquiry_assignments` | Admin-to-expert assignment history for inquiries. | `assignment_id` (PK), `inquiry_id` (FK), `expert_id` (FK), `assigned_by_admin_id` (FK), `assignment_status` |
| `inquiry_status_history` | Audit trail of inquiry status changes. | `history_id` (PK), `inquiry_id` (FK), `old_status`, `new_status`, `changed_by` (FK) |

### 2.10 Notifications (1 Table)
| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `notifications` | Role-agnostic in-app notifications with read tracking. | `notification_id` (PK), `user_id` (FK), `notification_type`, `related_id`, `related_type`, `is_read`, `read_at` |

---

## 3. Core Business Rules & Security Constraints

1. **Historical & Financial Preservation (`ON DELETE RESTRICT`):**
   - Financial (`payments`, `refunds`), booking (`equipment_bookings`, `booking_status_history`), crop case (`crop_cases`, `case_assignments`, `case_responses`), and inquiry records use `ON DELETE RESTRICT` on user/equipment references. Deactivate records using status flags rather than hard-deleting users or equipment with history.
2. **Booking Overlap Prevention:**
   - Only `confirmed` bookings permanently block date ranges; `pending` bookings may temporarily hold dates until `pending_expires_at`.
   - Application logic must confirm bookings inside a `BEGIN ... COMMIT` transaction using `SELECT ... FOR UPDATE` on overlapping bookings for the same `equipment_id`.
3. **Manual Payments & Overpayment Prevention:**
   - Payments support `cash`, `upi`, and `bank_transfer` only.
   - Only `admin` users may set `payment_status` to `verified` or `rejected`.
   - Never trust browser-supplied totals; compute `total_amount` from `rental_price_snapshot`, `total_rental_days`, and `security_deposit_snapshot` on the server, and verify remaining balance inside a transaction before inserting/verifying payments.
   - No banking passwords, card numbers, or UPI PINs are stored.
4. **No Default Known Admin Password:**
   - `sample_data.sql` intentionally omits any default administrator account with a hardcoded password.

---

## 4. Secure One-Time Admin Provisioning

To create the initial administrator safely in local or production environments:

1. Generate a strong password hash using PHP CLI:
   ```bash
   php -r "echo password_hash('YourStrongUniquePasswordHere', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
2. Insert the admin record via MySQL CLI, HeidiSQL, or phpMyAdmin using the generated hash:
   ```sql
   INSERT INTO `users` (
       `full_name`, `email`, `phone`, `password`, `role`, `status`, `email_verified_at`, `approval_status`
   ) VALUES (
       'System Administrator',
       'admin@agriassist.local',
       '9999999999',
       '<PASTE_GENERATED_PASSWORD_HASH>',
       'admin',
       'active',
       NOW(),
       'approved'
   );
   ```
3. Public registration (`auth/register.php`) must never allow selecting `role = 'admin'`.

---

## 5. Database Import Instructions (Laragon)

### Option A: MySQL CLI
```bash
mysql -u root < C:\laragon\www\AgriAssist\database\agriassist.sql
mysql -u root < C:\laragon\www\AgriAssist\database\sample_data.sql
```

### Option B: phpMyAdmin or HeidiSQL
1. Start **MySQL** in Laragon.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or **HeidiSQL**.
3. Import `database/agriassist.sql` first to create the `agriassist` database and all 47 tables.
4. Import `database/sample_data.sql` next to populate reference categories, crops, diseases, and symptoms.
