-- Migration: Normalize emails and optionally add unique index
-- Generated: 2025-10-21
-- WARNING: Review and run on a backup copy of your database first.
-- Steps:
-- 1) BACKUP your DB
-- 2) Run the "duplicates check" section below and resolve duplicates manually if any
-- 3) Run the normalization (UPDATE ..)
-- 4) Re-run duplicates check to confirm no duplicates
-- 5) Optionally add generated column + UNIQUE index (MySQL 8+ required for functional index behavior)

-- 0) Set your database name
USE your_database_name; -- << Replace with your DB name

-- 1) Backup current email columns to a helper table (safe-guard)
CREATE TABLE IF NOT EXISTS email_backup (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(64) NOT NULL,
    row_id BIGINT NOT NULL,
    original_email VARCHAR(255) NOT NULL,
    normalized_email VARCHAR(255) NULL,
    backup_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Backup users
INSERT INTO email_backup (table_name, row_id, original_email)
SELECT 'users', user_id, email FROM users;

-- Backup admins
INSERT INTO email_backup (table_name, row_id, original_email)
SELECT 'admins', id, email FROM admins;

-- Backup staff
INSERT INTO email_backup (table_name, row_id, original_email)
SELECT 'staff', staff_id, email FROM staff;

-- 2) Check duplicates that would be introduced after normalization (case-insensitive)
-- Users duplicates
SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM users
GROUP BY LOWER(email)
HAVING cnt > 1;

-- Admins duplicates
SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM admins
GROUP BY LOWER(email)
HAVING cnt > 1;

-- Staff duplicates
SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM staff
GROUP BY LOWER(email)
HAVING cnt > 1;

-- If duplicates exist, resolve them manually (merge/remove duplicates) before proceeding.

-- 3) Normalize email fields (trim + lower)
UPDATE users SET email = LOWER(TRIM(email));
UPDATE admins SET email = LOWER(TRIM(email));
UPDATE staff SET email = LOWER(TRIM(email));

-- 4) Re-check duplicates (should be none if you resolved conflicts)
SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM users
GROUP BY LOWER(email)
HAVING cnt > 1;

SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM admins
GROUP BY LOWER(email)
HAVING cnt > 1;

SELECT LOWER(email) as normalized_email, COUNT(*) as cnt
FROM staff
GROUP BY LOWER(email)
HAVING cnt > 1;

-- 5) Optional: add generated column and unique index (MySQL 8+ recommended)
-- Uncomment and run only if no duplicates remain.

-- ALTER TABLE users ADD COLUMN email_norm VARCHAR(255) GENERATED ALWAYS AS (LOWER(TRIM(email))) STORED;
-- CREATE UNIQUE INDEX uq_users_email_norm ON users(email_norm);

-- ALTER TABLE admins ADD COLUMN email_norm VARCHAR(255) GENERATED ALWAYS AS (LOWER(TRIM(email))) STORED;
-- CREATE UNIQUE INDEX uq_admins_email_norm ON admins(email_norm);

-- ALTER TABLE staff ADD COLUMN email_norm VARCHAR(255) GENERATED ALWAYS AS (LOWER(TRIM(email))) STORED;
-- CREATE UNIQUE INDEX uq_staff_email_norm ON staff(email_norm);

-- End of migration file
