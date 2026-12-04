# AgriAssist Installation Guide (Laragon / PHP + MySQL)

## Prerequisites
- Laragon (Apache 2.4+, PHP 8.1+, MySQL 8.0+)
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`
- Composer dependencies (`vendor/phpmailer/phpmailer`)

## Step-by-Step Setup
1. **Start Services:** Open Laragon and click **Start All** (Apache & MySQL).
2. **Place Source Code:** Place the project folder at `C:\laragon\www\AgriAssist`.
3. **Create & Import Database:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`) or MySQL CLI.
   - Create database `agriassist` (`utf8mb4_unicode_ci`).
   - Import the SQL backup file (`database/agriassist_backup.sql`).
4. **Configure Environment:**
   - Copy `.env.example` to `.env` inside `C:\laragon\www\AgriAssist\.env`.
   - Set your local database credentials (`AGRIASSIST_DB_HOST`, `AGRIASSIST_DB_NAME`, `AGRIASSIST_DB_USER`, `AGRIASSIST_DB_PASS`).
   - *(Optional for Email OTP)* Enable 2-Step Verification on your Gmail account, generate a 16-character Google App Password, and set `AGRIASSIST_SMTP_USER` and `AGRIASSIST_SMTP_PASS` in `.env`.
5. **Verify Upload Directories:**
   Ensure `uploads/profiles`, `uploads/crops`, `uploads/equipment`, `uploads/payments`, `uploads/blogs`, `uploads/inquiries`, and `uploads/forum` exist and are writable by Apache/PHP.
6. **Open Application:**
   Navigate to `http://localhost/AgriAssist/`.
7. **Initial Super Admin Setup (if no Admin exists yet):**
   - Open `http://localhost/AgriAssist/auth/setup_admin.php` from localhost (or run `php database/setup_super_admin.php` in terminal).
   - Once the first Admin is created, `config/.admin_setup_locked` is written automatically and the setup endpoint is permanently disabled.
8. **Role-Wise Login:**
   Visit `http://localhost/AgriAssist/auth/login.php` to log in as Admin, Farmer, Expert, or Equipment Owner.
