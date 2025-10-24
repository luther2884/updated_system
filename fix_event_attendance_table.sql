-- Fix for event_attendance table TIMESTAMP issue
-- Run this if you already have the table created and getting the error

-- Drop the table if it exists (this will remove all data)
-- DROP TABLE IF EXISTS event_attendance;

-- Or use ALTER TABLE to fix the columns without losing data
ALTER TABLE event_attendance 
MODIFY COLUMN check_in_time TIMESTAMP NULL,
MODIFY COLUMN check_out_time TIMESTAMP NULL;

-- Verify the table structure
DESCRIBE event_attendance;
