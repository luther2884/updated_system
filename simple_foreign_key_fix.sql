-- Simple fix for visiting_schedules foreign key constraint
-- This script only fixes the foreign key constraint without creating tables

USE jailmanagement_system;

-- Step 1: Check current foreign key constraints
SELECT 
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'visiting_schedules' 
AND REFERENCED_TABLE_NAME IS NOT NULL;

-- Step 2: Drop the problematic foreign key constraint
ALTER TABLE visiting_schedules DROP FOREIGN KEY visiting_schedules_ibfk_2;

-- Step 3: Add the correct foreign key constraint
ALTER TABLE visiting_schedules 
ADD CONSTRAINT fk_visiting_schedules_authorized_visitor 
FOREIGN KEY (authorized_visitor_id) 
REFERENCES authorized_visitors(id) 
ON DELETE CASCADE;

-- Step 4: Verify the fix
SELECT 
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'visiting_schedules' 
AND REFERENCED_TABLE_NAME IS NOT NULL;
