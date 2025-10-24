-- Add phone column to admins table
ALTER TABLE admins ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL AFTER email;

-- Show updated table structure
DESCRIBE admins;
