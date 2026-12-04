# AgriAssist Database Setup

This directory will store SQL schema definitions, seed scripts, and database documentation for **AgriAssist**.

## Planned Database Configuration

- **Engine:** MySQL 8.x (InnoDB)
- **Database Name:** `agriassist`
- **Character Set:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci`

## Initial Setup Instructions

The database is intentionally not auto-created by `config/db.php`. Before running database-backed modules in future phases:

1. Start **MySQL** in Laragon.
2. Open **HeidiSQL**, **phpMyAdmin**, or the MySQL CLI.
3. Create the database:
   ```sql
   CREATE DATABASE IF NOT EXISTS agriassist
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```
4. Configure connection settings in `config/constants.php` (or via environment variables `AGRIASSIST_DB_HOST`, `AGRIASSIST_DB_NAME`, `AGRIASSIST_DB_USER`, `AGRIASSIST_DB_PASS`).

SQL schema and seed scripts will be added in the next phase.
