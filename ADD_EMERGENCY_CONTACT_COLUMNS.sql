-- ADD EMERGENCY CONTACT COLUMNS - Run this in phpMyAdmin
-- This will add the missing emergency contact columns to the bookings table

-- Step 1: Check if emergency contact columns exist
SELECT 
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT
FROM 
    INFORMATION_SCHEMA.COLUMNS 
WHERE 
    TABLE_SCHEMA = 'jailmanagement_system' 
    AND TABLE_NAME = 'bookings' 
    AND COLUMN_NAME LIKE 'emergency_%';

-- Step 2: Add emergency contact columns if they don't exist
ALTER TABLE bookings 
ADD COLUMN IF NOT EXISTS emergency_last_name VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS emergency_first_name VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS emergency_middle_name VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS emergency_email VARCHAR(255) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS emergency_phone VARCHAR(20) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS emergency_relationship VARCHAR(100) DEFAULT NULL;

-- Step 3: Verify the columns were added
SELECT 
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT
FROM 
    INFORMATION_SCHEMA.COLUMNS 
WHERE 
    TABLE_SCHEMA = 'jailmanagement_system' 
    AND TABLE_NAME = 'bookings' 
    AND COLUMN_NAME LIKE 'emergency_%'
ORDER BY ORDINAL_POSITION;

-- Step 4: Show success message
SELECT 'EMERGENCY CONTACT COLUMNS ADDED SUCCESSFULLY!' as status;
