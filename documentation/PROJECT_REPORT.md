# AGRIASSIST
## Integrated Agricultural Advisory, Equipment Rental, Community & Analytics Platform

**College Project Submission Report**

- **Project Title:** AgriAssist — Smart Agricultural Assistance & Farm Equipment Rental Platform
- **Technology Stack:** Core PHP 8.x, MySQL 8.x, PDO, HTML5, CSS3, Bootstrap 5, JavaScript, AJAX, PHPMailer
- **Environment:** Laragon (Apache + MySQL + PHP)

---

### [PLACEHOLDER: COLLEGE CERTIFICATE]
> *Insert signed College / Department Project Certificate here before final printing.*

### [PLACEHOLDER: STUDENT DECLARATION]
> *I/We hereby declare that the project work entitled **"AgriAssist"** submitted to [College / University Name] is a bonafide record of work carried out during [Academic Year].*
> *Signature(s): _______________________  Date: ______________*

---

## Acknowledgement
We express our sincere gratitude to our project guide, Head of Department, and faculty members for their guidance, technical feedback, and encouragement throughout the design and implementation of **AgriAssist**.

---

## Abstract
**AgriAssist** is a web-based agricultural assistance and farm mechanization platform built with Core PHP, MySQL (PDO), Bootstrap 5, JavaScript, and AJAX. It connects four key user roles—**Farmers**, **Agricultural Experts**, **Equipment Owners**, and **Administrators**—within a unified role-based workspace. Farmers can report crop problems with photos for structured expert diagnosis, browse and book verified farm machinery with overlap-safe date scheduling, submit manual payment proofs and refund requests, rate completed rentals, participate in a moderated community forum, read expert agricultural blogs, and raise support inquiries. Administrators oversee user approvals, equipment listings, payment verification, refunds, content moderation, and live database-driven analytics with CSV exports.

---

## Table of Contents
1. Introduction
2. Problem Statement
3. Project Objectives
4. Existing System
5. Proposed System
6. System Requirements
7. Technology Stack
8. System Architecture
9. User Roles and Permissions
10. Module Descriptions
11. Functional Requirements
12. Non-Functional Requirements
13. Database Design
14. ER Diagram
15. Data Flow Diagrams (DFD)
16. Use Case Diagram
17. Workflow Diagrams
18. Security Implementation
19. Testing Strategy
20. Test Results
21. Screenshots Checklist (Placeholders)
22. Limitations
23. Future Scope
24. Conclusion
25. References

---

## 1. Introduction
Agriculture requires timely expert intervention for crop health issues and affordable access to modern machinery during peak seasons. **AgriAssist** bridges these gaps by combining crop problem diagnostics, equipment rental management, manual payment verification, community knowledge sharing, and administrative oversight in a single secure web application.

## 2. Problem Statement
Small and medium-scale farmers often face:
- Delayed access to qualified agronomists when crop diseases or pest attacks occur.
- High capital cost of agricultural machinery and lack of transparent local rental availability.
- Fragmented communication channels without structured tracking, receipts, or accountability.

## 3. Project Objectives
- Provide OTP-verified registration and role-based access for Farmers, Experts, Equipment Owners, and Admins.
- Enable structured crop problem reporting with photo attachments, rule-based priority scoring, and expert diagnosis.
- Implement conflict-free farm equipment rental booking with server-side overlap locking and price/deposit snapshots.
- Support auditable manual payment verification, refund workflows, and completed-booking reviews.
- Offer a moderated Community Forum, Expert/Admin Agricultural Blogs, Inquiry Management, In-App Notifications, and Admin Analytics with CSV reports.

## 4. Existing System
Traditional agricultural support relies on ad-hoc phone calls, unverified social media groups, and informal paper registers for equipment rentals, leading to double bookings, lost records, and unverified advice.

## 5. Proposed System
AgriAssist centralizes all workflows in a normalized MySQL database accessed via PDO prepared statements, enforcing role-based authorization (`requireLogin`, `requireRole`), CSRF tokens, and transaction-safe state transitions.

## 6. System Requirements
- **Hardware:** Dual-core CPU or higher, 4 GB RAM minimum, 500 MB free disk space.
- **Software:** Windows 10/11 or Linux, Laragon / XAMPP / Apache 2.4+, PHP 8.1+ (`pdo_mysql`, `fileinfo`, `mbstring`, `openssl`), MySQL 8.0+, modern web browser.

## 7. Technology Stack
- **Backend:** Core PHP 8.x (strict types, MVC-inspired Model + Page controllers)
- **Database:** MySQL 8.4.3 via PDO (`ATTR_EMULATE_PREPARES => false`)
- **Frontend:** HTML5, CSS3 (FieldTech Premium theme), Bootstrap 5.3, Bootstrap Icons, Vanilla JS, Fetch/AJAX, Chart.js
- **Email:** PHPMailer via Gmail SMTP (STARTTLS, port 587)

## 8. System Architecture
The application follows a layered Core PHP architecture:
- `config/`: Environment loader, constants, PDO database connection.
- `includes/`: Authentication (`auth_check.php`), RBAC (`role_check.php`), CSRF (`csrf.php`), escaping (`functions.php`), shared headers/sidebars.
- `models/`: Business logic & database transactions (`AuthModel`, `CropCaseModel`, `EquipmentModel`, `BookingModel`, `PaymentModel`, `ReviewModel`, `ForumModel`, `BlogModel`, `InquiryModel`, `NotificationModel`, `AnalyticsModel`, `DashboardModel`).
- `admin/`, `farmer/`, `expert/`, `owner/`, `forum/`, `blogs/`, `notifications/`, `ajax/`: Role-scoped presentation and AJAX JSON endpoints.

## 9. User Roles and Permissions
- **Admin:** Full platform moderation, user/expert/owner approval, case & inquiry assignment, equipment approval, payment/refund verification, forum/blog/review moderation, analytics & CSV export.
- **Farmer:** Crop case reporting, equipment browsing & booking, manual payment submission, refund requests, completed-booking reviews, forum participation, blog bookmarking, inquiry submission.
- **Agricultural Expert:** Profile management, assigned crop case diagnosis, assigned inquiry responses, blog drafting/submission for approval, forum participation.
- **Equipment Owner:** Equipment CRUD & image uploads, availability/blocked-date management, booking approval/rejection/completion, read-only payment & review visibility, forum participation.

## 10. Module Descriptions
1. **Authentication & One-Time Super Admin Setup:** Gmail SMTP 6-digit OTP verification, password reset, Admin approval for Experts/Owners, localhost-only auto-locking Super Admin setup.
2. **Crop Assistance (Phase 6):** 15-field crop case submission, up to 5 images, `AG-` case numbers, rule-based priority & similar case matching, structured 9-field diagnosis.
3. **Equipment Management & Booking (Phases 7–8):** Owner listings, Admin moderation, inclusive day pricing & snapshots, `FOR UPDATE` overlap prevention.
4. **Manual Payments, Refunds & Reviews (Phases 9–10):** Cash/UPI/Bank Transfer records with proof upload, Admin verification, refund lifecycle, 1–5 star reviews on completed bookings only.
5. **Community Forum & Blogs (Phases 11–12):** Categorized discussions, nested replies, unique likes, post reporting, Admin-approved blogs, 24h unique views, bookmarks.
6. **Inquiries, Notifications & Analytics (Phases 13–14):** `INQ-` tickets, expert assignment & escalation, unified deep-linked notifications, Chart.js analytics, and formula-safe CSV exports.

## 11. Functional Requirements
- Users must verify email via 6-digit OTP before login; Experts and Owners require Admin approval.
- Confirmed bookings must block overlapping dates (`existing.start_date <= requested.end_date AND existing.end_date >= requested.start_date`).
- Only Admins can verify/reject payments and approve/process refunds.
- Only completed bookings can receive one review per booking.

## 12. Non-Functional Requirements
- Responsive layout across desktop, tablet, and mobile viewports.
- Sub-second indexed queries for dashboards and notification counts.
- Strict XSS, CSRF, SQLi, and IDOR prevention.

## 13. Database Design
The `agriassist` database consists of **51 InnoDB tables** with **93 foreign key constraints** ensuring referential integrity. See [DATABASE_DOCUMENTATION.md](DATABASE_DOCUMENTATION.md) for full table details.

## 14. ER Diagram
```mermaid
erDiagram
    USERS ||--o{ CROP_CASES : submits
    USERS ||--o{ EQUIPMENT : owns
    EQUIPMENT ||--o{ EQUIPMENT_BOOKINGS : booked_in
    USERS ||--o{ EQUIPMENT_BOOKINGS : requests
    EQUIPMENT_BOOKINGS ||--o{ PAYMENTS : paid_via
    PAYMENTS ||--o{ REFUNDS : refunded_by
    EQUIPMENT_BOOKINGS ||--o| REVIEWS : reviewed_in
    USERS ||--o{ FORUM_POSTS : authors
    FORUM_POSTS ||--o{ FORUM_COMMENTS : has
    USERS ||--o{ BLOGS : writes
    USERS ||--o{ INQUIRIES : raises
    USERS ||--o{ NOTIFICATIONS : receives
```

## 15. Data Flow Diagrams (DFD)
```mermaid
flowchart LR
    F[Farmer] -->|Submit Case / Booking / Payment / Inquiry| S[AgriAssist Core PHP]
    O[Equipment Owner] -->|List Equipment / Approve Booking| S
    E[Agricultural Expert] -->|Diagnose Case / Reply Inquiry / Draft Blog| S
    A[Admin] -->|Approve Users, Equipment, Payments, Blogs| S
    S <-->|PDO Prepared Statements| DB[(MySQL agriassist)]
```

## 16. Use Case Diagram
```mermaid
flowchart TD
    Farmer((Farmer)) --> UC1[Report Crop Problem]
    Farmer --> UC2[Book Equipment & Pay]
    Farmer --> UC3[Submit Review & Inquiry]
    Owner((Equipment Owner)) --> UC4[Manage Equipment & Approve Bookings]
    Expert((Expert)) --> UC5[Diagnose Cases & Answer Inquiries]
    Admin((Admin)) --> UC6[Verify Payments, Moderate Content & Export Analytics]
```

## 17. Workflow Diagrams
```mermaid
sequenceDiagram
    participant Farmer
    participant System
    participant Admin
    participant Owner
    Farmer->>System: Request Booking (Start-End)
    System->>System: Check Overlap (FOR UPDATE)
    System-->>Owner: Notify New Request
    Owner->>System: Confirm Booking
    Farmer->>System: Submit Manual Payment + Proof
    Admin->>System: Verify Payment
    Owner->>System: Mark Booking Completed
    Farmer->>System: Submit 1-5 Star Review
```

## 18. Security Implementation
- **Authentication:** `password_hash(..., PASSWORD_DEFAULT)`, `password_verify()`, `session_regenerate_id(true)`, OTP hashing & attempt limits.
- **Authorization:** `requireLogin()` and `requireRole()` on all protected routes; IDOR ownership checks on cases, equipment, bookings, payments, inquiries, forum posts, and notifications.
- **SQL & Web Security:** 100% PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), CSRF tokens on all POST forms/AJAX, `htmlspecialchars` escaping via `e()`, `finfo` MIME validation, randomized upload filenames, `.htaccess` blocking `.env` and PHP execution inside `uploads/`.
- **CSV Export Safety:** Formula-injection neutralization (`'=` prefixing) and exclusion of password/OTP fields.

## 19. Testing Strategy
Automated PHP/PDO and HTTP verification scripts were executed against the live Laragon Apache + MySQL stack, alongside `php -l` syntax checks across all project PHP files.

## 20. Test Results
- **PHP Syntax Lint (`php -l`):** 117 PHP files checked (excluding `vendor/`), **0 syntax errors**.
- **Automated Test Suites Executed:**
  - Phase 6 (`test_phase6.php`): 28 passed, 0 failed.
  - Super Admin Setup (`test_super_admin.php`): 19 passed, 0 failed.
  - Phases 7 & 8 (`test_phase7_8.php`): 26 passed, 0 failed.
  - Phases 9 & 10 (`test_phase9_10.php`): 33 passed, 0 failed.
  - Phases 11 & 12 (`test_phase11_12.php`): 33 passed, 0 failed.
  - Phases 13 & 14 (`test_phase13_14.php`): 32 passed, 0 failed.
  - Phase 15 System & Route Audit (`test_phase15_audit.php`): 58 passed, 0 failed.

## 21. Screenshots Checklist (Placeholders)
> *Capture and attach screenshots before binding:*
> 1. `[Screenshot Placeholder: Public Landing Page & Blogs]`
> 2. `[Screenshot Placeholder: Registration & Email OTP Verification]`
> 3. `[Screenshot Placeholder: Farmer Dashboard & Crop Problem Submission]`
> 4. `[Screenshot Placeholder: Equipment Browse, Booking & Payment Submission]`
> 5. `[Screenshot Placeholder: Owner Equipment & Booking Approval]`
> 6. `[Screenshot Placeholder: Expert Diagnosis & Inquiry Response]`
> 7. `[Screenshot Placeholder: Admin Analytics, Charts & Moderation]`

## 22. Limitations
- Payments are recorded manually (Cash, UPI, Bank Transfer) with Admin verification rather than automated payment gateway callbacks.
- Crop similarity matching and priority scoring use deterministic rule-based PHP logic rather than machine learning.

## 23. Future Scope
- Integration with verified payment gateways (e.g., Razorpay/UPI webhooks).
- Real-time WebSocket chat and weather API advisories.
- Multilingual regional language localization (Gujarati, Hindi, etc.).

## 24. Conclusion
AgriAssist successfully delivers a cohesive, secure, database-backed agricultural advisory and equipment rental platform ready for academic demonstration and deployment.

## 25. References
1. PHP 8 Official Documentation — https://www.php.net/docs.php
2. MySQL 8.4 Reference Manual — https://dev.mysql.com/doc/
3. Bootstrap 5 Documentation — https://getbootstrap.com/docs/5.3/
4. PHPMailer Documentation — https://github.com/PHPMailer/PHPMailer
