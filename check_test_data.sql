-- Check authorized_visitors table and create test data if needed
USE jailmanagement_system;

-- Check if authorized_visitors table exists and has data
SELECT 'Checking authorized_visitors table...' as status;

-- Show table structure
DESCRIBE authorized_visitors;

-- Count existing records
SELECT COUNT(*) as total_records FROM authorized_visitors;

-- Show sample data
SELECT * FROM authorized_visitors LIMIT 5;

-- If no records exist, create a test authorized visitor
INSERT IGNORE INTO authorized_visitors (inmate_id, first_name, last_name, relationship, phone, email, date_authorized) 
VALUES (1, 'Test', 'Visitor', 'Family', '1234567890', 'test@example.com', CURDATE());

-- Check inmates table for testing
SELECT 'Checking inmates table...' as status;
SELECT inmate_id, first_name, last_name FROM inmates LIMIT 5;
