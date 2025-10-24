-- Add Emergency Contact Information fields to bookings table
USE jailmanagement_system;

ALTER TABLE bookings 
ADD COLUMN emergency_last_name VARCHAR(50) NOT NULL DEFAULT '',
ADD COLUMN emergency_first_name VARCHAR(50) NOT NULL DEFAULT '',
ADD COLUMN emergency_middle_initial VARCHAR(1) NOT NULL DEFAULT '',
ADD COLUMN emergency_email VARCHAR(100) NOT NULL DEFAULT '',
ADD COLUMN emergency_phone VARCHAR(20) NOT NULL DEFAULT '',
ADD COLUMN emergency_relationship VARCHAR(50) NOT NULL DEFAULT '';

-- Update existing records to have empty strings for the new fields
-- (This is already handled by the DEFAULT '' values above)
