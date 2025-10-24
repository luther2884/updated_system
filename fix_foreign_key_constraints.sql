-- Fix for Foreign Key Constraint Issues
-- Run this if you're getting foreign key constraint errors

-- Drop problematic tables if they exist
DROP TABLE IF EXISTS event_attendance;
DROP TABLE IF EXISTS visitor_documents;
DROP TABLE IF EXISTS visitor_bans;

-- Create visitor_documents table (after visitors table exists)
CREATE TABLE IF NOT EXISTS visitor_documents (
    document_id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT NOT NULL,
    document_type ENUM('ID', 'Passport', 'Driver License', 'Other') NOT NULL,
    document_number VARCHAR(100),
    document_path VARCHAR(255),
    status ENUM('Pending', 'Approved', 'Rejected', 'Expired') DEFAULT 'Pending',
    verified_by INT,
    verified_at TIMESTAMP NULL,
    expiry_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (visitor_id) REFERENCES visitors(visitor_id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Create visitor_bans table (after visitors table exists)
CREATE TABLE IF NOT EXISTS visitor_bans (
    ban_id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT NOT NULL,
    reason TEXT NOT NULL,
    banned_items TEXT,
    ban_start_date DATE NOT NULL,
    ban_end_date DATE,
    is_permanent BOOLEAN DEFAULT FALSE,
    banned_by INT NOT NULL,
    status ENUM('Active', 'Expired', 'Revoked') DEFAULT 'Active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (visitor_id) REFERENCES visitors(visitor_id) ON DELETE CASCADE,
    FOREIGN KEY (banned_by) REFERENCES staff(staff_id) ON DELETE CASCADE
);

-- Create event_attendance table (after events and visitors tables exist)
CREATE TABLE IF NOT EXISTS event_attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    inmate_id INT NULL,
    staff_id INT NULL,
    visitor_id INT NULL,
    attendance_type ENUM('inmate', 'staff', 'visitor') NOT NULL,
    status ENUM('Present', 'Absent', 'Late', 'Excused') DEFAULT 'Present',
    check_in_time TIMESTAMP NULL,
    check_out_time TIMESTAMP NULL,
    notes TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE,
    FOREIGN KEY (visitor_id) REFERENCES visitors(visitor_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Verify the tables were created successfully
SHOW CREATE TABLE visitor_documents;
SHOW CREATE TABLE visitor_bans;
SHOW CREATE TABLE event_attendance;
