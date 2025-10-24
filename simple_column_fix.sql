-- Simple fix for authorized_visitors table - just add missing columns
-- This script only adds the required columns without trying to split full_name

USE jailmanagement_system;

-- Step 1: Check current table structure
SELECT 'Current authorized_visitors table structure:' as status;
DESCRIBE authorized_visitors;

-- Step 2: Add missing columns one by one (safer approach)
-- Add first_name column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS first_name VARCHAR(50) DEFAULT 'Unknown' AFTER inmate_id;

-- Add middle_name column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS middle_name VARCHAR(50) AFTER first_name;

-- Add last_name column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS last_name VARCHAR(50) DEFAULT 'Unknown' AFTER middle_name;

-- Add relationship column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS relationship VARCHAR(50) AFTER last_name;

-- Add email column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS email VARCHAR(100) AFTER relationship;

-- Add phone column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER email;

-- Add date_authorized column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS date_authorized DATE DEFAULT (CURRENT_DATE) AFTER phone;

-- Add created_at column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER date_authorized;

-- Add updated_at column
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Step 3: Add a computed full_name column for compatibility
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS full_name VARCHAR(200) 
GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED;

-- Step 4: Check final structure
SELECT 'Final authorized_visitors table structure:' as status;
DESCRIBE authorized_visitors;

-- Step 5: Show sample data
SELECT 'Sample data after adding columns:' as status;
SELECT id, inmate_id, first_name, last_name, full_name, relationship, phone, email 
FROM authorized_visitors 
LIMIT 5;
