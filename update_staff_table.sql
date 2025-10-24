-- Migration script to update staff table for simplified Staff Management
-- This removes unnecessary columns and ensures the table matches the new form structure

-- Step 1: Remove columns that are no longer needed
ALTER TABLE staff DROP COLUMN IF EXISTS department;
ALTER TABLE staff DROP COLUMN IF EXISTS role;
ALTER TABLE staff DROP COLUMN IF EXISTS shift_type;
ALTER TABLE staff DROP COLUMN IF EXISTS salary;
ALTER TABLE staff DROP COLUMN IF EXISTS created_at;
ALTER TABLE staff DROP COLUMN IF EXISTS updated_at;

-- Step 2: Ensure required columns exist with correct structure
-- Note: These ALTER statements won't fail if columns already exist

-- Check if fullname column exists, if not, add it
ALTER TABLE staff ADD COLUMN IF NOT EXISTS fullname VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED AFTER last_name;

-- Ensure profile_photo column exists
ALTER TABLE staff ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(500) DEFAULT NULL AFTER phone;

-- Ensure created_at column exists (will be added back for tracking)
ALTER TABLE staff ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER hire_date;

-- Step 3: Update the hire_date column to default to current date if not set
ALTER TABLE staff MODIFY COLUMN hire_date DATE DEFAULT (CURRENT_DATE);

-- Step 4: Ensure status column has correct default
ALTER TABLE staff MODIFY COLUMN status ENUM('Active', 'Inactive', 'Suspended', 'Archived') DEFAULT 'Active';

-- Step 5: Show the final table structure
DESCRIBE staff;

-- Success message
SELECT 'Staff table updated successfully!' AS message;
