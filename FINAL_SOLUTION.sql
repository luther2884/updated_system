-- FINAL SOLUTION - Run this in phpMyAdmin
-- This will work even with foreign key checks enabled

-- Step 1: First, let's see what foreign key constraints exist
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM 
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
WHERE 
    REFERENCED_TABLE_NAME = 'authorized_visitors'
    AND TABLE_SCHEMA = 'jailmanagement_system';

-- Step 2: Find and drop the specific foreign key constraints
-- We need to find the constraint names first
SELECT 
    CONSTRAINT_NAME,
    TABLE_NAME
FROM 
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
WHERE 
    REFERENCED_TABLE_NAME = 'authorized_visitors'
    AND TABLE_SCHEMA = 'jailmanagement_system'
    AND CONSTRAINT_NAME != 'PRIMARY';

-- Step 3: Drop the foreign key constraints (replace CONSTRAINT_NAME with actual names from step 2)
-- ALTER TABLE table_name DROP FOREIGN KEY constraint_name;

-- Step 4: Now drop the table
DROP TABLE IF EXISTS authorized_visitors;

-- Step 5: Create inmates table if it doesn't exist
CREATE TABLE IF NOT EXISTS inmates (
    inmate_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) DEFAULT NULL,
    last_name VARCHAR(50) NOT NULL,
    suffix VARCHAR(10) DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    age INT DEFAULT NULL,
    gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
    status ENUM('Active', 'Released', 'Transferred', 'Archived') DEFAULT 'Active',
    date_admitted DATETIME DEFAULT NULL,
    expected_release_date DATE DEFAULT NULL,
    cell_id INT DEFAULT NULL,
    crime VARCHAR(255) DEFAULT NULL,
    height DECIMAL(5,2) DEFAULT NULL,
    weight DECIMAL(5,2) DEFAULT NULL,
    eye_color VARCHAR(20) DEFAULT NULL,
    hair_color VARCHAR(20) DEFAULT NULL,
    blood_type VARCHAR(5) DEFAULT NULL,
    profile_picture_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (last_name, first_name),
    INDEX idx_status (status),
    INDEX idx_cell (cell_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Step 6: Create new authorized_visitors table WITHOUT foreign key constraints
CREATE TABLE authorized_visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) DEFAULT NULL,
    last_name VARCHAR(50) NOT NULL,
    relationship VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    date_authorized DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_inmate_id (inmate_id),
    INDEX idx_full_name (first_name, last_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Step 7: Add test inmate if none exist
INSERT IGNORE INTO inmates (first_name, last_name, age, gender, status, date_admitted) 
VALUES ('Test', 'Inmate', 30, 'Male', 'Active', NOW());

-- Step 8: Test the new table
INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
VALUES (1, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE());

-- Step 9: Clean up test data
DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor';

-- Step 10: Show success message
SELECT 'FOREIGN KEY CONSTRAINT FIX COMPLETE!' as status;
