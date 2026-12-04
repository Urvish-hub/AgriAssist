# AgriAssist — Smart Agricultural Assistance & Farm Equipment Rental Platform

**AgriAssist** is a full-stack Core PHP and MySQL web application designed to connect **Farmers**, **Agricultural Experts**, **Equipment Owners**, and **Administrators** on a unified, role-based platform.

It combines crop disease/pest advisory, overlap-safe farm machinery rentals, manual payment and refund verification, completed-booking ratings and reviews, a moderated community forum, expert agricultural blogs, support inquiries, in-app notifications, and live database-driven analytics with CSV exports.

---

## Technology Stack

- **Backend:** Core PHP 8.x (`strict_types=1`, PDO with `ATTR_EMULATE_PREPARES => false`)
- **Database:** MySQL 8.x (InnoDB, `utf8mb4_unicode_ci`, 51 tables, 93 foreign keys)
- **Frontend:** HTML5, CSS3 (FieldTech Premium theme), Bootstrap 5.3, Bootstrap Icons, Vanilla JavaScript, Fetch/AJAX, Chart.js
- **Email / OTP:** PHPMailer via Gmail SMTP (STARTTLS, port 587)
- **Local Environment:** Laragon (Apache + MySQL + PHP)

---

## User Roles & Core Modules

### 1. Authentication, OTP Verification & Super Admin Setup
- **Registration & Email OTP:** 6-digit hashed OTP verification via Gmail SMTP before account activation.
- **Role Approval Workflow:** Farmers activate immediately upon email verification; Agricultural Experts and Equipment Owners require Administrator approval.
- **Password Reset:** OTP-verified password reset flow with hashed tokens in `password_resets`.
- **One-Time Super Admin Setup:** Protected localhost-only web setup (`auth/setup_admin.php`) and CLI script (`database/setup_super_admin.php`) that automatically lock via `config/.admin_setup_locked` after creating the first Admin.

### 2. User Profiles & Complete Admin User CRUD
- **Role Profiles:** Dedicated profile completion & photo upload for Farmers, Experts, and Equipment Owners (`farmer/profile.php`, `expert/profile.php`, `owner/profile.php`).
- **Admin User Management:** Create Farmers/Experts/Owners (`admin/users/form.php`), search by name/email/phone, filter by role/status/verification/approval, edit details, soft-deactivate/activate, block/unblock, trigger 1-hour hashed password reset tokens, and view `admin_audit_logs` (`admin/users/index.php`, `admin/users/view.php`).

### 3. Crop Problem Reporting & Expert Diagnosis (Phase 6)
- **Farmer:** 15-field crop problem reporting with up to 5 JPG/PNG/WEBP images (<= 3 MB each), unique `AG-YYYY-00001` case numbers, rule-based priority scoring, similar-case matching, and messaging (`farmer/submit_crop_case.php`, `farmer/my_crop_cases.php`, `farmer/view_crop_case.php`).
- **Admin:** Case monitoring, priority management, and assignment to active, verified Experts (`admin/cases/index.php`, `admin/cases/view.php`).
- **Expert:** Structured 9-field diagnosis & treatment recommendations, follow-up info requests, and case resolution (`expert/cases.php`, `expert/view_case.php`).

### 4. Equipment Management & Overlap-Safe Booking (Phases 7–8)
- **Equipment Owner:** Add/edit/delete machinery listings, upload up to 5 photos, toggle availability (`available`, `unavailable`, `maintenance`), block maintenance date ranges, and approve/reject/complete bookings (`owner/equipment/`, `owner/bookings/`).
- **Admin:** Approve or reject equipment listings with remarks and monitor/intervene in platform bookings (`admin/equipment/`, `admin/bookings/`).
- **Farmer:** Browse/search approved equipment by category, district, and daily rate; check server-side date availability via AJAX (`ajax/equipment/check_availability.php`); submit booking requests with `FOR UPDATE` transaction locking and price/deposit snapshots (`farmer/equipment/`, `farmer/bookings/`).

### 5. Manual Payments, Refunds & Ratings/Reviews (Phases 9–10)
- **Payments & Refunds:** Farmers submit manual payment records (`cash`, `upi`, `bank_transfer`) with optional proof upload and request refunds on verified payments (`farmer/payments/`). Owners view read-only payment/refund status (`owner/payments/`). Only Admins verify/reject payments and approve/reject/manually process refunds (`admin/payments/`).
- **Ratings & Reviews:** Farmers submit 1–5 star reviews strictly for their own `completed` bookings (1 review per booking). Published averages and counts display on equipment listings and details. Admins can hide/restore reviews without deleting records (`farmer/reviews/`, `owner/reviews/`, `admin/reviews/`).

### 6. Community Forum & Agricultural Blogs (Phases 11–12)
- **Community Forum:** All four roles can create posts (with optional image), comment with nested replies, toggle unique likes, search/filter/paginate, and report inappropriate posts (`forum/index.php`, `forum/view.php`). Admins moderate reported posts (`admin/forum/`).
- **Agricultural Blogs:** Admins publish articles directly; Experts draft and submit blogs for Admin approval (`expert/blogs/`, `admin/blogs/`). Only `published` blogs appear on public pages (`blogs/index.php`, `blogs/view.php`) with 24-hour unique view tracking and user bookmarks (`blogs/bookmarks.php`).

### 7. Support Inquiries, Notifications & Admin Analytics (Phases 13–14)
- **Inquiries:** Farmers submit `INQ-YYYY-00001` support inquiries (`farmer/inquiries/`). Admins assign/reassign active approved Experts and escalate overdue/urgent inquiries (`admin/inquiries/`). Experts respond and update status (`expert/inquiries/`).
- **In-App Notifications:** Unified `NotificationModel` with 60-second duplicate suppression, deep-link `action_url`s, topbar dropdown, paginated Notification Center (`notifications/index.php`), and AJAX mark-read/unread-count (`ajax/notifications/action.php`).
- **Admin Analytics & CSV Reports:** Live SQL overview cards, date range filters (`7d`, `30d`, `90d`, `year`, `custom`), Chart.js aggregations (`admin/analytics/index.php`), and Admin-only UTF-8 CSV exports (`admin/analytics/export.php`) with spreadsheet formula-injection sanitization.

---

## Project Structure

```text
AgriAssist/
├── admin/                  # Admin dashboard, users, cases, equipment, bookings, payments, reviews, forum, blogs, inquiries, analytics
├── ajax/                   # Authenticated & CSRF-protected JSON endpoints (auth, equipment availability, notifications)
├── assets/                 # CSS (FieldTech design system), JS, default images
├── auth/                   # Login, register, OTP verification, forgot/reset password, localhost Super Admin setup
├── blogs/                  # Public blog listing, article detail, and logged-in user bookmarks
├── config/                 # Constants, .env loader, PDO database connection (protected from HTTP)
├── database/               # SQL backup, incremental migrations, CLI Super Admin setup, demo data seeder
├── documentation/          # College project report, DB docs, installation guide, and test report
├── expert/                 # Expert dashboard, profile, crop cases, blogs, inquiries
├── farmer/                 # Farmer dashboard, profile, crop cases, equipment, bookings, payments, reviews, inquiries
├── forum/                  # Shared authenticated Community Forum (all 4 roles)
├── includes/               # Auth/role/CSRF helpers, shared headers, sidebars, footers
├── models/                 # Core PHP PDO models (Auth, AdminUser, Profile, Dashboard, CropCase, Equipment, Booking, Payment, Review, Forum, Blog, Inquiry, Notification, Analytics)
├── notifications/          # Shared paginated Notification Center (all 4 roles)
├── owner/                  # Equipment Owner dashboard, profile, equipment, bookings, payments, reviews
├── uploads/                # Protected upload directories (blogs, crops, equipment, forum, inquiries, payments, profiles)
├── vendor/                 # Composer PHPMailer dependency
├── .env.example            # Environment configuration template (no real credentials)
└── index.php               # Public landing page
```

---

## Installation & Setup (Laragon)

1. **Start Services:** Open Laragon and start **Apache** and **MySQL**.
2. **Place Files:** Put the project folder in `C:\laragon\www\AgriAssist`.
3. **Import Database:**
   - Create database `agriassist` (`utf8mb4_unicode_ci`) in phpMyAdmin or MySQL.
   - Import `database/agriassist_backup.sql`.
4. **Configure Environment:**
   - Copy `.env.example` to `.env` and fill in your local DB and Gmail SMTP App Password settings.
   - `.env` is blocked over HTTP via `.htaccess` and must never be committed or shared.
5. **Create Initial Super Admin (if none exists):**
   - Visit `http://localhost/AgriAssist/auth/setup_admin.php` from `localhost` (or run `php database/setup_super_admin.php`).
   - Setup locks automatically once the first Admin is created.
6. **Optional — Load Realistic Demo Data:**
   ```powershell
   php database/seed_demo_data.php
   ```
   - Seeds 30 demo users (18 Farmers, 6 Experts, 6 Owners), 22 equipment listings, 18 crop cases, 18 bookings, 10 payments, 3 refunds, 6 reviews, 10 forum posts, 8 blogs, 10 inquiries, and notifications.
   - **Demo-only password** for all `@agriassist.example` demo accounts: `Demo@2026`.
   - **Safe rollback** (removes only `@agriassist.example` / `[DEMO]` / `AG-DEMO-` / `INQ-DEMO-` records):
     ```powershell
     php database/seed_demo_data.php --rollback
     ```

---

## Security Highlights

- **SQL Injection Prevention:** 100% PDO prepared statements with `ATTR_EMULATE_PREPARES => false`.
- **Authentication & Passwords:** `password_hash(..., PASSWORD_DEFAULT)`, `password_verify()`, `session_regenerate_id(true)`, and hashed OTP/reset tokens.
- **Authorization & IDOR Protection:** `requireLogin()` and `requireRole()` on all protected routes, plus server-side ownership checks on every record.
- **CSRF & XSS:** `csrfField()` / `requireValidCsrf()` on POST forms and AJAX actions; `htmlspecialchars` output escaping via `e()`.
- **File Uploads & CSV Safety:** `finfo` MIME checks, size limits, randomized filenames, `uploads/.htaccess` blocking PHP execution, and CSV formula-injection neutralization (`'=` prefixing).

---

## Key Testing URLs (Laragon)

- **Public Site & Blogs:** `http://localhost/AgriAssist/` | `http://localhost/AgriAssist/blogs/index.php`
- **Login:** `http://localhost/AgriAssist/auth/login.php`
- **Admin:** `http://localhost/AgriAssist/admin/dashboard.php` | `http://localhost/AgriAssist/admin/users/index.php` | `http://localhost/AgriAssist/admin/analytics/index.php`
- **Farmer:** `http://localhost/AgriAssist/farmer/dashboard.php` | `http://localhost/AgriAssist/farmer/submit_crop_case.php` | `http://localhost/AgriAssist/farmer/equipment/index.php`
- **Expert:** `http://localhost/AgriAssist/expert/dashboard.php` | `http://localhost/AgriAssist/expert/cases.php` | `http://localhost/AgriAssist/expert/inquiries/index.php`
- **Equipment Owner:** `http://localhost/AgriAssist/owner/dashboard.php` | `http://localhost/AgriAssist/owner/equipment/index.php` | `http://localhost/AgriAssist/owner/bookings/index.php`
- **Shared (All Logged-In Roles):** `http://localhost/AgriAssist/forum/index.php` | `http://localhost/AgriAssist/notifications/index.php`

---

## Documentation

- [Project Report](documentation/PROJECT_REPORT.md)
- [Database Documentation](documentation/DATABASE_DOCUMENTATION.md)
- [Installation Guide](documentation/INSTALLATION_GUIDE.md)
- [Test Report](documentation/TEST_REPORT.md)




---

## Visual Overview

### 1. AgriAssist Platform Banner
![AgriAssist Smart Agriculture Assistance Platform](documentation/images/agriassist-banner.jpg)

### 2. Problem & Solution
![AgriAssist Problem and Solution](documentation/images/problem-solution.jpg)

### 3. How AgriAssist Works
![How AgriAssist Works](documentation/images/how-agriassist-works.jpg)

### 4. Features & Modules by Role
![AgriAssist Features and Modules](documentation/images/features-modules.jpg)

### 5. Technology & Architecture
![AgriAssist Technology and Architecture](documentation/images/technology-architecture.jpg)

### 6. Documentation, Installation, Testing & Security Highlights
![AgriAssist Documentation, Installation, Testing and Security](documentation/images/overview-cards.jpg)
