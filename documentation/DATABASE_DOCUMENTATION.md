# AgriAssist Database Documentation

- **Database Name:** `agriassist`
- **Engine:** InnoDB (`utf8mb4_unicode_ci`)
- **Verified Counts:** 51 tables, 93 foreign key constraints.

## Core Module Tables

| Module | Key Tables | Primary / Unique Keys & Relationships |
|---|---|---|
| **Auth & Users** | `users`, `auth_otps`, `login_attempts`, `password_resets`, `farmer_profiles`, `expert_profiles`, `owner_profiles` | `users.user_id` (PK), `users.email` (UNI), `users.phone` (UNI); profiles FK -> `users.user_id` |
| **Crop Assistance** | `crops`, `crop_cases`, `case_images`, `case_assignments`, `case_responses`, `crop_case_messages`, `crop_case_status_history`, `case_priority_logs` | `crop_cases.case_number` (UNI), FK -> `users(farmer_id)`, `crops(crop_id)` |
| **Equipment & Booking** | `equipment_categories`, `equipment`, `equipment_images`, `equipment_availability`, `equipment_bookings` | `equipment.owner_id` -> `users`, `equipment_bookings.equipment_id` -> `equipment`, `farmer_id` -> `users` |
| **Payments & Refunds** | `payments`, `payment_status_history`, `refunds` | `payments.booking_id` -> `equipment_bookings`, `refunds.payment_id` -> `payments` |
| **Ratings & Reviews** | `reviews` | `reviews.booking_id` (UNI — enforces 1 review per completed booking) |
| **Community Forum** | `forum_categories`, `forum_posts`, `forum_post_images`, `forum_comments`, `forum_likes`, `forum_post_reports` | `uq_forum_likes_post_user (post_id, user_id)` prevents duplicate likes |
| **Agricultural Blogs** | `blog_categories`, `blogs`, `blog_bookmarks`, `blog_views`, `blog_status_history` | `blogs.slug` (UNI), `uq_blog_bookmarks_user_blog (user_id, blog_id)` |
| **Inquiries** | `inquiries`, `inquiry_assignments`, `inquiry_replies`, `inquiry_status_history` | `inquiries.inquiry_number` (UNI), `inquiry_assignments.expert_id` -> `users` |
| **Notifications** | `notifications` | `idx_notifications_user_read_created (user_id, is_read, created_at)` |

## ER Diagram Source (Mermaid)
```mermaid
erDiagram
    users ||--o{ crop_cases : "farmer_id"
    users ||--o{ equipment : "owner_id"
    equipment ||--o{ equipment_bookings : "equipment_id"
    equipment_bookings ||--o{ payments : "booking_id"
    payments ||--o{ refunds : "payment_id"
    equipment_bookings ||--o| reviews : "booking_id"
    users ||--o{ forum_posts : "user_id"
    users ||--o{ blogs : "author_id"
    users ||--o{ inquiries : "farmer_id"
    users ||--o{ notifications : "user_id"
```
