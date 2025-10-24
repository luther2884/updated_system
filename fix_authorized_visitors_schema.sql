-- Fix authorized_visitors table schema mismatch
-- This script will check and fix the table structure

USE jailmanagement_system;

-- Step 1: Check current structure of authorized_visitors table
DESCRIBE authorized_visitors;

-- Step 2: Check what columns exist
SHOW COLUMNS FROM authorized_visitors;

-- Step 3: If the table has old structure, update it
-- Add missing columns if they don't exist
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS first_name VARCHAR(50) AFTER inmate_id,
ADD COLUMN IF NOT EXISTS middle_name VARCHAR(50) AFTER first_name,
ADD COLUMN IF NOT EXISTS last_name VARCHAR(50) AFTER middle_name,
ADD COLUMN IF NOT EXISTS relationship VARCHAR(50) AFTER last_name,
ADD COLUMN IF NOT EXISTS email VARCHAR(100) AFTER relationship,
ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER email,
ADD COLUMN IF NOT EXISTS date_authorized DATE DEFAULT (CURRENT_DATE) AFTER phone,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER date_authorized,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Step 4: If there's a full_name column but no first_name/last_name, split it
-- This is a more complex operation that might need manual intervention

-- Step 5: Check the final structure
DESCRIBE authorized_visitors;
