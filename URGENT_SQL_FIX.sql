-- URGENT SQL FIX - Run this in phpMyAdmin or MySQL directly
-- This will fix the foreign key constraint error immediately

-- Step 1: Create inmates table if it doesn't exist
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

-- Step 2: Drop and recreate authorized_visitors table with correct structure
DROP TABLE IF EXISTS authorized_visitors;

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
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    INDEX idx_inmate_id (inmate_id),
    INDEX idx_full_name (first_name, last_name),
    UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Step 3: Add test inmate if none exist
INSERT IGNORE INTO inmates (first_name, last_name, age, gender, status, date_admitted) 
VALUES ('Test', 'Inmate', 30, 'Male', 'Active', NOW());

-- Step 4: Test the foreign key constraint
INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
VALUES (1, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE());

-- Clean up test data
DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor';

-- Show success message
SELECT 'FOREIGN KEY CONSTRAINT FIX COMPLETE!' as status;
