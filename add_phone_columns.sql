-- Add phone column to admins and staff tables
-- Run this in phpMyAdmin or MySQL command line

USE jailmanagement_system;

-- Add phone column to admins table
ALTER TABLE admins ADD COLUMN phone VARCHAR(20) NULL AFTER email;

-- Add phone column to staff table (if it doesn't exist)
ALTER TABLE staff ADD COLUMN phone VARCHAR(20) NULL AFTER email;

-- Verify the changes
DESCRIBE admins;
DESCRIBE staff;
