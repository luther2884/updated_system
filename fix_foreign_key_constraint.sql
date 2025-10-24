-- Fix visiting_schedules foreign key constraint issue
-- This script will fix the foreign key constraint to reference the correct table

USE jailmanagement_system;

-- Step 1: Check what tables exist
SELECT 'Checking existing tables...' as status;

SELECT 
    TABLE_NAME,
    CASE 
        WHEN TABLE_NAME = 'authorized_visitors' THEN '✅ Current table'
        WHEN TABLE_NAME = 'authorized_visitors_old' THEN '⚠️ Old table'
        WHEN TABLE_NAME = 'visiting_schedules' THEN '📅 Schedule table'
        ELSE '📋 Other table'
    END as table_status
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME IN ('authorized_visitors', 'authorized_visitors_old', 'visiting_schedules');

-- Step 2: Check current foreign key constraints
SELECT 'Current foreign key constraints:' as status;

SELECT 
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'visiting_schedules' 
AND REFERENCED_TABLE_NAME IS NOT NULL;

-- Step 3: Create authorized_visitors table if it doesn't exist
SELECT 'Creating authorized_visitors table if needed...' as status;

CREATE TABLE IF NOT EXISTS authorized_visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    relationship VARCHAR(50),
    email VARCHAR(100),
    phone VARCHAR(20),
    date_authorized DATE DEFAULT (CURRENT_DATE),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_inmate_id (inmate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Step 4: Drop the problematic foreign key constraint
SELECT 'Dropping problematic foreign key constraint...' as status;

ALTER TABLE visiting_schedules DROP FOREIGN KEY visiting_schedules_ibfk_2;

-- Step 5: Add the correct foreign key constraint
SELECT 'Adding correct foreign key constraint...' as status;

ALTER TABLE visiting_schedules 
ADD CONSTRAINT fk_visiting_schedules_authorized_visitor 
FOREIGN KEY (authorized_visitor_id) 
REFERENCES authorized_visitors(id) 
ON DELETE CASCADE;

-- Step 6: Verify the fix
SELECT 'Verifying foreign key constraints...' as status;

SELECT 
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'visiting_schedules' 
AND REFERENCED_TABLE_NAME IS NOT NULL;

SELECT '✅ Fix Complete! Foreign key constraint now references authorized_visitors table.' as final_status;
