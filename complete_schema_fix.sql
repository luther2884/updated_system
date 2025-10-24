-- Complete fix for authorized_visitors table schema
-- This will handle both old and new schema formats

USE jailmanagement_system;

-- Step 1: Check current table structure
SELECT 'Current authorized_visitors table structure:' as status;
DESCRIBE authorized_visitors;

-- Step 2: Check what columns exist
SELECT 'Existing columns:' as status;
SHOW COLUMNS FROM authorized_visitors;

-- Step 3: Add missing columns if they don't exist
-- This will work regardless of current schema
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

-- Step 4: If there's a full_name column but no first_name/last_name, populate them
-- This will split existing full_name into first_name and last_name
UPDATE authorized_visitors 
SET 
    first_name = CASE 
        WHEN first_name IS NULL OR first_name = '' THEN
            CASE 
                WHEN full_name IS NOT NULL AND full_name != '' THEN
                    TRIM(SUBSTRING_INDEX(full_name, ' ', 1))
                ELSE 'Unknown'
            END
        ELSE first_name
    END,
    last_name = CASE 
        WHEN last_name IS NULL OR last_name = '' THEN
            CASE 
                WHEN full_name IS NOT NULL AND full_name != '' THEN
                    CASE 
                        WHEN LOCATE(' ', full_name) > 0 THEN
                            TRIM(SUBSTRING(full_name, LOCATE(' ', full_name) + 1))
                        ELSE ''
                    END
                ELSE 'Unknown'
            END
        ELSE last_name
    END
WHERE (first_name IS NULL OR first_name = '' OR last_name IS NULL OR last_name = '');

-- Step 5: Add a generated full_name column if it doesn't exist
-- This creates a computed column that combines first_name and last_name
ALTER TABLE authorized_visitors 
ADD COLUMN IF NOT EXISTS full_name VARCHAR(200) 
GENERATED ALWAYS AS (
    CASE 
        WHEN first_name IS NOT NULL AND last_name IS NOT NULL THEN
            CONCAT(first_name, ' ', last_name)
        ELSE COALESCE(full_name, 'Unknown')
    END
) STORED;

-- Step 6: Check final structure
SELECT 'Final authorized_visitors table structure:' as status;
DESCRIBE authorized_visitors;

-- Step 7: Show sample data to verify
SELECT 'Sample data after fix:' as status;
SELECT id, inmate_id, first_name, last_name, full_name, relationship, phone, email 
FROM authorized_visitors 
LIMIT 5;
