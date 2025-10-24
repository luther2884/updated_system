-- Enhanced Jail Management System Database Schema
-- This file contains all the new tables and enhancements needed for a complete jail management system

-- Create database
CREATE DATABASE IF NOT EXISTS jailmanagement_system;
USE jailmanagement_system;

-- ==============================================
-- EXISTING TABLES (Enhanced)
-- ==============================================

-- Enhanced Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('Admin', 'Officer', 'Staff', 'User') DEFAULT 'Admin',
    reset_token VARCHAR(255) NULL,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Enhanced Staff table
CREATE TABLE IF NOT EXISTS staff (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
    position VARCHAR(50),
    department VARCHAR(50),
    badge_number VARCHAR(20) UNIQUE,
    email VARCHAR(100),
    phone VARCHAR(20),
    status ENUM('Active', 'Inactive', 'Suspended', 'On Leave') DEFAULT 'Active',
    hire_date DATE,
    salary DECIMAL(10,2),
    shift_type ENUM('Day', 'Night', 'Rotating') DEFAULT 'Day',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Enhanced Cells table
CREATE TABLE IF NOT EXISTS cells (
    cell_id INT AUTO_INCREMENT PRIMARY KEY,
    cell_number VARCHAR(20) NOT NULL,
    cell_type ENUM('Normal', 'Temporary', 'Special', 'Isolation', 'Medical') DEFAULT 'Normal',
    capacity INT NOT NULL DEFAULT 4,
    current_occupancy INT DEFAULT 0,
    gender ENUM('Male', 'Female') DEFAULT 'Male',
    status ENUM('Available', 'Full', 'Maintenance', 'Out of Service', 'Quarantine') DEFAULT 'Available',
    cell_condition ENUM('Good', 'Fair', 'Poor', 'Under Repair') DEFAULT 'Good',
    size VARCHAR(50),
    security_level ENUM('Low', 'Medium', 'High', 'Maximum') DEFAULT 'Medium',
    last_cleaned TIMESTAMP NULL,
    last_inspection TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Enhanced Inmates table
CREATE TABLE IF NOT EXISTS inmates (
    inmate_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    suffix VARCHAR(10),
    full_name VARCHAR(150) GENERATED ALWAYS AS (CONCAT(last_name, ', ', first_name, IF(middle_name IS NOT NULL, CONCAT(' ', middle_name), ''), IF(suffix IS NOT NULL, CONCAT(' ', suffix), ''))) STORED,
    date_of_birth DATE,
    age INT,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    status ENUM('Active', 'Awaiting Trial', 'Sentenced', 'Released', 'Transferred', 'Archived', 'Escaped', 'Deceased') DEFAULT 'Active',
    date_admitted DATETIME,
    expected_release_date DATE,
    actual_release_date DATE,
    cell_id INT,
    crime VARCHAR(255),
    height DECIMAL(5,2),
    weight DECIMAL(5,2),
    eye_color VARCHAR(20),
    hair_color VARCHAR(20),
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'),
    profile_picture_path VARCHAR(255),
    security_level ENUM('Low', 'Medium', 'High', 'Maximum') DEFAULT 'Medium',
    risk_level ENUM('Low', 'Medium', 'High', 'Extreme') DEFAULT 'Medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cell_id) REFERENCES cells(cell_id) ON DELETE SET NULL
);

-- ==============================================
-- NEW TABLES FOR ENHANCED FUNCTIONALITY
-- ==============================================

-- Inmate Status History Table
CREATE TABLE IF NOT EXISTS inmate_status_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    previous_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    reason TEXT,
    changed_by INT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Inmate Daily Attendance Table
CREATE TABLE IF NOT EXISTS inmate_daily_attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Medical', 'Court', 'Transfer', 'Other') DEFAULT 'Present',
    check_in_time TIME,
    check_out_time TIME,
    notes TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES staff(staff_id) ON DELETE SET NULL,
    UNIQUE KEY unique_daily_attendance (inmate_id, attendance_date)
);



-- Staff Schedule Table
CREATE TABLE IF NOT EXISTS staff_schedule (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    schedule_date DATE NOT NULL,
    shift_start TIME NOT NULL,
    shift_end TIME NOT NULL,
    shift_type ENUM('Day', 'Night', 'Overtime', 'Special') DEFAULT 'Day',
    status ENUM('Scheduled', 'Present', 'Absent', 'Late', 'Overtime') DEFAULT 'Scheduled',
    check_in_time TIMESTAMP NULL,
    check_out_time TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE,
    UNIQUE KEY unique_daily_schedule (staff_id, schedule_date)
);

-- Release Notifications Table
CREATE TABLE IF NOT EXISTS release_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    release_date DATE NOT NULL,
    notification_type ENUM('Upcoming Release', 'Release Today', 'Release Overdue') NOT NULL,
    days_until_release INT,
    status ENUM('Pending', 'Sent', 'Acknowledged') DEFAULT 'Pending',
    sent_to TEXT, -- JSON array of recipients
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_at TIMESTAMP NULL,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Advancement Queue Table
CREATE TABLE IF NOT EXISTS advancement_queue (
    queue_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    current_facility VARCHAR(100),
    target_facility VARCHAR(100),
    reason TEXT,
    priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
    status ENUM('Pending', 'Approved', 'In Transit', 'Completed', 'Rejected') DEFAULT 'Pending',
    requested_by INT,
    approved_by INT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    transfer_date DATE,
    notes TEXT,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (requested_by) REFERENCES staff(staff_id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Enhanced Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('system_announcement', 'inmate_release', 'event_reminder', 'booking_update', 'medical_alert', 'security_alert', 'maintenance_reminder') DEFAULT 'system_announcement',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('unread', 'read', 'archived') DEFAULT 'unread',
    related_module VARCHAR(50),
    related_id INT,
    expires_at TIMESTAMP NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Notification Preferences Table
CREATE TABLE IF NOT EXISTS notification_preferences (
    preference_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    sentence_alerts BOOLEAN DEFAULT TRUE,
    event_reminders BOOLEAN DEFAULT TRUE,
    system_announcements BOOLEAN DEFAULT TRUE,
    booking_updates BOOLEAN DEFAULT TRUE,
    inmate_updates BOOLEAN DEFAULT TRUE,
    medical_alerts BOOLEAN DEFAULT TRUE,
    security_alerts BOOLEAN DEFAULT TRUE,
    email_notifications BOOLEAN DEFAULT FALSE,
    push_notifications BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_preferences (user_id)
);

-- Enhanced Events Table
CREATE TABLE IF NOT EXISTS events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    event_time TIME,
    end_time TIME,
    location VARCHAR(255),
    event_type ENUM('Court Hearing', 'Medical Checkup', 'Program', 'Meeting', 'Training', 'Maintenance', 'Security Drill', 'Other') DEFAULT 'Other',
    status ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Postponed') DEFAULT 'Scheduled',
    participants_count INT DEFAULT 0,
    max_participants INT,
    resources_required TEXT,
    security_notes TEXT,
    created_by INT,
    assigned_staff TEXT, -- JSON array of staff IDs
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Enhanced Visitors Table
CREATE TABLE IF NOT EXISTS visitors (
    visitor_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
    contact_number VARCHAR(20),
    email VARCHAR(100),
    company VARCHAR(100),
    purpose VARCHAR(255),
    person_to_visit VARCHAR(100),
    inmate_id INT,
    status ENUM('inside', 'out', 'scheduled', 'banned', 'pending_approval') DEFAULT 'scheduled',
    check_in_time DATETIME,
    check_out_time DATETIME,
    queue_number INT,
    qr_code VARCHAR(255),
    age INT,
    relationship_to_inmate VARCHAR(100),
    visit_duration INT DEFAULT 30, -- in minutes
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Visitor Documents Table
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

-- Visitor Bans Table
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

-- Event Attendance Table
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

-- Enhanced Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    charge VARCHAR(255) NOT NULL,
    status ENUM('In Custody', 'Released', 'Transferred', 'Archived') DEFAULT 'In Custody',
    booked_at DATETIME NOT NULL,
    arresting_officer_id INT,
    court_number VARCHAR(50),
    court_date DATE,
    facility_id INT,
    bail_amount DECIMAL(10,2) DEFAULT 0.00,
    case_number VARCHAR(100),
    arresting_agency VARCHAR(100),
    arresting_location VARCHAR(255),
    evidence_collected TEXT,
    medical_clearance BOOLEAN DEFAULT FALSE,
    mental_health_assessment BOOLEAN DEFAULT FALSE,
    last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (arresting_officer_id) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Enhanced Sentences Table
CREATE TABLE IF NOT EXISTS sentences (
    sentence_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    date_arrested DATE,
    date_convicted DATE,
    sentence_length_years INT,
    sentence_length_months INT DEFAULT 0,
    sentence_length_days INT DEFAULT 0,
    credits_months INT DEFAULT 0,
    credits_days INT DEFAULT 0,
    expected_release_date DATE,
    actual_release_date DATE,
    status ENUM('Active', 'Completed', 'Appealed', 'Commuted', 'Paroled') DEFAULT 'Active',
    judge_name VARCHAR(100),
    court_name VARCHAR(100),
    case_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- ==============================================
-- ADDITIONAL ENHANCEMENT TABLES
-- ==============================================

-- Incident Reports Table
CREATE TABLE IF NOT EXISTS incident_reports (
    incident_id INT AUTO_INCREMENT PRIMARY KEY,
    incident_type ENUM('Fight', 'Medical Emergency', 'Escape Attempt', 'Contraband', 'Assault', 'Suicide Attempt', 'Other') NOT NULL,
    incident_date DATETIME NOT NULL,
    location VARCHAR(255),
    description TEXT NOT NULL,
    severity ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    involved_inmates TEXT, -- JSON array of inmate IDs
    involved_staff TEXT, -- JSON array of staff IDs
    reported_by INT NOT NULL,
    status ENUM('Reported', 'Under Investigation', 'Resolved', 'Closed') DEFAULT 'Reported',
    resolution TEXT,
    resolved_by INT,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reported_by) REFERENCES staff(staff_id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Medical Records Table
CREATE TABLE IF NOT EXISTS medical_records (
    record_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    record_date DATE NOT NULL,
    record_type ENUM('Checkup', 'Emergency', 'Medication', 'Treatment', 'Vaccination', 'Mental Health') NOT NULL,
    diagnosis TEXT,
    treatment TEXT,
    medication_prescribed TEXT,
    doctor_name VARCHAR(100),
    nurse_name VARCHAR(100),
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Contraband Log Table
CREATE TABLE IF NOT EXISTS contraband_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT,
    staff_id INT,
    item_description TEXT NOT NULL,
    item_type ENUM('Weapon', 'Drug', 'Alcohol', 'Electronics', 'Money', 'Other') NOT NULL,
    quantity VARCHAR(50),
    location_found VARCHAR(255),
    date_found DATETIME NOT NULL,
    confiscated_by INT NOT NULL,
    disposal_method VARCHAR(100),
    case_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL,
    FOREIGN KEY (confiscated_by) REFERENCES staff(staff_id) ON DELETE CASCADE
);

-- System Logs Table
CREATE TABLE IF NOT EXISTS system_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    record_id INT,
    old_values TEXT, -- JSON
    new_values TEXT, -- JSON
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ==============================================
-- INDEXES FOR PERFORMANCE
-- ==============================================

-- Existing indexes
CREATE INDEX IF NOT EXISTS idx_inmates_status ON inmates(status);
CREATE INDEX IF NOT EXISTS idx_inmates_gender ON inmates(gender);
CREATE INDEX IF NOT EXISTS idx_inmates_cell_id ON inmates(cell_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status);
CREATE INDEX IF NOT EXISTS idx_bookings_booked_at ON bookings(booked_at);
CREATE INDEX IF NOT EXISTS idx_visitors_status ON visitors(status);
CREATE INDEX IF NOT EXISTS idx_visitors_check_in_time ON visitors(check_in_time);
CREATE INDEX IF NOT EXISTS idx_events_event_date ON events(event_date);
CREATE INDEX IF NOT EXISTS idx_events_status ON events(status);

-- New indexes for enhanced functionality
CREATE INDEX IF NOT EXISTS idx_inmate_status_history_inmate_id ON inmate_status_history(inmate_id);
CREATE INDEX IF NOT EXISTS idx_inmate_status_history_changed_at ON inmate_status_history(changed_at);
CREATE INDEX IF NOT EXISTS idx_inmate_attendance_date ON inmate_daily_attendance(attendance_date);
CREATE INDEX IF NOT EXISTS idx_inmate_attendance_status ON inmate_daily_attendance(status);
CREATE INDEX IF NOT EXISTS idx_event_attendance_event_id ON event_attendance(event_id);
CREATE INDEX IF NOT EXISTS idx_visitor_documents_status ON visitor_documents(status);
CREATE INDEX IF NOT EXISTS idx_visitor_bans_status ON visitor_bans(status);
CREATE INDEX IF NOT EXISTS idx_staff_schedule_date ON staff_schedule(schedule_date);
CREATE INDEX IF NOT EXISTS idx_release_notifications_date ON release_notifications(release_date);
CREATE INDEX IF NOT EXISTS idx_advancement_queue_status ON advancement_queue(status);
CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_status ON notifications(status);
CREATE INDEX IF NOT EXISTS idx_incident_reports_date ON incident_reports(incident_date);
CREATE INDEX IF NOT EXISTS idx_medical_records_date ON medical_records(record_date);
CREATE INDEX IF NOT EXISTS idx_contraband_log_date ON contraband_log(date_found);
CREATE INDEX IF NOT EXISTS idx_system_logs_created_at ON system_logs(created_at);

-- ==============================================
-- SAMPLE DATA INSERTION
-- ==============================================

-- Insert sample users
INSERT INTO users (username, password, fullname, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@jail.com', 'admin'),
('officer1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Officer', 'officer1@jail.com', 'officer'),
('staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Staff', 'staff1@jail.com', 'staff');

-- Insert sample staff
INSERT INTO staff (first_name, last_name, position, department, badge_number, email, phone, hire_date, shift_type) VALUES 
('John', 'Doe', 'Senior Officer', 'Security', '001', 'john.doe@jail.com', '09123456789', '2023-01-15', 'Day'),
('Jane', 'Smith', 'Nurse', 'Medical', '002', 'jane.smith@jail.com', '09123456790', '2023-02-20', 'Day'),
('Mike', 'Johnson', 'Officer', 'Security', '003', 'mike.johnson@jail.com', '09123456791', '2023-03-10', 'Night'),
('Sarah', 'Wilson', 'Counselor', 'Rehabilitation', '004', 'sarah.wilson@jail.com', '09123456792', '2023-04-05', 'Day');

-- Insert sample cells
INSERT INTO cells (cell_number, cell_type, capacity, gender, status, security_level) VALUES 
('A-001', 'Normal', 4, 'Male', 'Available', 'Medium'),
('A-002', 'Normal', 4, 'Male', 'Available', 'Medium'),
('A-003', 'Normal', 4, 'Male', 'Available', 'Medium'),
('B-001', 'Normal', 3, 'Female', 'Available', 'Medium'),
('B-002', 'Normal', 3, 'Female', 'Available', 'Medium'),
('T-001', 'Temporary', 2, 'Male', 'Available', 'Low'),
('T-002', 'Temporary', 2, 'Female', 'Available', 'Low'),
('S-001', 'Special', 1, 'Male', 'Available', 'High');

-- Insert sample inmates
INSERT INTO inmates (first_name, last_name, middle_name, date_of_birth, age, gender, status, date_admitted, cell_id, crime, height, weight, eye_color, hair_color, blood_type, security_level, risk_level) VALUES 
('Juan', 'Dela Cruz', 'Santos', '1985-05-15', 38, 'Male', 'Active', '2024-01-10 08:30:00', 1, 'Theft', 170.5, 75.2, 'Brown', 'Black', 'A+', 'Medium', 'Medium'),
('Maria', 'Santos', 'Garcia', '1990-08-22', 33, 'Female', 'Active', '2024-01-12 14:20:00', 4, 'Fraud', 165.0, 60.8, 'Brown', 'Brown', 'O+', 'Low', 'Low'),
('Pedro', 'Reyes', 'Lopez', '1988-12-03', 35, 'Male', 'Active', '2024-01-15 10:15:00', 2, 'Assault', 175.2, 80.1, 'Black', 'Black', 'B+', 'High', 'High'),
('Ana', 'Cruz', 'Mendoza', '1992-03-18', 31, 'Female', 'Active', '2024-01-18 16:45:00', 5, 'Drug Possession', 162.3, 55.5, 'Brown', 'Black', 'AB-', 'Medium', 'Medium');

-- Insert sample bookings
INSERT INTO bookings (inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, case_number, arresting_agency) VALUES 
(1, 'Theft', 'In Custody', '2024-01-10 08:30:00', 1, 50000.00, 'CR-2024-001', 'Caloocan Police Station'),
(2, 'Fraud', 'In Custody', '2024-01-12 14:20:00', 2, 75000.00, 'CR-2024-002', 'Caloocan Police Station'),
(3, 'Assault', 'In Custody', '2024-01-15 10:15:00', 1, 100000.00, 'CR-2024-003', 'Caloocan Police Station'),
(4, 'Drug Possession', 'In Custody', '2024-01-18 16:45:00', 3, 25000.00, 'CR-2024-004', 'Caloocan Police Station');

-- Insert sample sentences
INSERT INTO sentences (inmate_id, date_arrested, date_convicted, sentence_length_years, sentence_length_months, credits_months, expected_release_date, judge_name, court_name, case_number) VALUES 
(1, '2024-01-10', '2024-02-15', 2, 0, 3, '2025-11-15', 'Judge Maria Santos', 'Regional Trial Court', 'CR-2024-001'),
(2, '2024-01-12', '2024-02-20', 3, 0, 6, '2026-08-20', 'Judge Juan Cruz', 'Regional Trial Court', 'CR-2024-002'),
(3, '2024-01-15', '2024-03-01', 1, 0, 2, '2025-01-01', 'Judge Pedro Reyes', 'Regional Trial Court', 'CR-2024-003'),
(4, '2024-01-18', '2024-03-10', 1, 0, 1, '2025-02-10', 'Judge Ana Lopez', 'Regional Trial Court', 'CR-2024-004');

-- Insert sample visitors
INSERT INTO visitors (first_name, last_name, contact_number, company, purpose, person_to_visit, inmate_id, status, relationship_to_inmate, age) VALUES 
('Carlos', 'Dela Cruz', '09123456793', 'Family', 'Visit', 'Juan Dela Cruz', 1, 'out', 'Brother', 35),
('Rosa', 'Santos', '09123456794', 'Family', 'Visit', 'Maria Santos', 2, 'inside', 'Mother', 58),
('Luis', 'Reyes', '09123456795', 'Law Office', 'Legal Consultation', 'Pedro Reyes', 3, 'scheduled', 'Lawyer', 42);

-- Insert sample events
INSERT INTO events (title, description, event_date, event_time, end_time, location, event_type, status, created_by, max_participants) VALUES 
('Court Hearing - Dela Cruz', 'Regular court hearing for theft case', '2024-01-25', '09:00:00', '11:00:00', 'Court Room 1', 'Court Hearing', 'Scheduled', 1, 10),
('Medical Checkup', 'Monthly medical checkup for all inmates', '2024-01-22', '14:00:00', '16:00:00', 'Medical Wing', 'Medical Checkup', 'Scheduled', 2, 50),
('Rehabilitation Program', 'Weekly rehabilitation session', '2024-01-24', '10:00:00', '12:00:00', 'Activity Room', 'Program', 'Scheduled', 4, 20);

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type, priority, related_module, related_id) VALUES 
(1, 'System Maintenance', 'Scheduled maintenance will occur tonight from 11 PM to 1 AM', 'system_announcement', 'medium', 'system', 0),
(1, 'Inmate Release Alert', 'Juan Dela Cruz is scheduled for release tomorrow', 'inmate_release', 'high', 'inmate', 1),
(2, 'Event Reminder', 'Medical checkup scheduled for today at 2 PM', 'event_reminder', 'medium', 'event', 2);

-- Insert sample staff schedules
INSERT INTO staff_schedule (staff_id, schedule_date, shift_start, shift_end, shift_type, status) VALUES 
(1, CURDATE(), '08:00:00', '16:00:00', 'Day', 'Scheduled'),
(2, CURDATE(), '08:00:00', '16:00:00', 'Day', 'Scheduled'),
(3, CURDATE(), '22:00:00', '06:00:00', 'Night', 'Scheduled'),
(4, CURDATE(), '08:00:00', '16:00:00', 'Day', 'Scheduled');

-- Insert sample inmate attendance
INSERT INTO inmate_daily_attendance (inmate_id, attendance_date, status, recorded_by) VALUES 
(1, CURDATE(), 'Present', 1),
(2, CURDATE(), 'Present', 1),
(3, CURDATE(), 'Present', 1),
(4, CURDATE(), 'Present', 1);

-- ==============================================
-- VIEWS FOR COMMON QUERIES
-- ==============================================

-- View for inmate summary with cell and sentence info
CREATE OR REPLACE VIEW inmate_summary AS
SELECT 
    i.inmate_id,
    i.full_name,
    i.age,
    i.gender,
    i.status,
    i.date_admitted,
    i.expected_release_date,
    c.cell_number,
    c.cell_type,
    s.sentence_length_years,
    s.expected_release_date as sentence_release_date,
    DATEDIFF(s.expected_release_date, CURDATE()) as days_until_release
FROM inmates i
LEFT JOIN cells c ON i.cell_id = c.cell_id
LEFT JOIN sentences s ON i.inmate_id = s.inmate_id AND s.status = 'Active'
WHERE i.status != 'Archived';

-- View for daily operations summary
CREATE OR REPLACE VIEW daily_operations_summary AS
SELECT 
    CURDATE() as summary_date,
    (SELECT COUNT(*) FROM inmates WHERE status = 'Active') as total_inmates,
    (SELECT COUNT(*) FROM staff WHERE status = 'Active') as total_staff,
    (SELECT COUNT(*) FROM visitors WHERE DATE(check_in_time) = CURDATE()) as todays_visitors,
    (SELECT COUNT(*) FROM events WHERE event_date = CURDATE()) as todays_events,
    (SELECT COUNT(*) FROM inmate_daily_attendance WHERE attendance_date = CURDATE() AND status = 'Present') as inmates_present,
    (SELECT COUNT(*) FROM staff_schedule WHERE schedule_date = CURDATE() AND status = 'Present') as staff_present;

-- View for upcoming releases
CREATE OR REPLACE VIEW upcoming_releases AS
SELECT 
    i.inmate_id,
    i.full_name,
    i.expected_release_date,
    DATEDIFF(i.expected_release_date, CURDATE()) as days_until_release,
    c.cell_number,
    s.sentence_length_years
FROM inmates i
LEFT JOIN cells c ON i.cell_id = c.cell_id
LEFT JOIN sentences s ON i.inmate_id = s.inmate_id AND s.status = 'Active'
WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced')
AND i.expected_release_date IS NOT NULL
AND i.expected_release_date > CURDATE()
AND DATEDIFF(i.expected_release_date, CURDATE()) <= 30
ORDER BY i.expected_release_date ASC;

-- ==============================================
-- STORED PROCEDURES
-- ==============================================

DELIMITER //

-- Procedure to update cell occupancy
CREATE PROCEDURE UpdateCellOccupancy(IN cell_id INT)
BEGIN
    DECLARE current_count INT DEFAULT 0;
    
    SELECT COUNT(*) INTO current_count 
    FROM inmates 
    WHERE cell_id = cell_id AND status = 'Active';
    
    UPDATE cells 
    SET current_occupancy = current_count,
        status = CASE 
            WHEN current_count >= capacity THEN 'Full'
            WHEN current_count = 0 THEN 'Available'
            ELSE 'Available'
        END
    WHERE cell_id = cell_id;
END //

-- Procedure to generate release notifications
CREATE PROCEDURE GenerateReleaseNotifications()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE inmate_id INT;
    DECLARE full_name VARCHAR(150);
    DECLARE release_date DATE;
    DECLARE days_until INT;
    
    DECLARE release_cursor CURSOR FOR
        SELECT i.inmate_id, i.full_name, i.expected_release_date,
               DATEDIFF(i.expected_release_date, CURDATE()) as days_until
        FROM inmates i
        WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced')
        AND i.expected_release_date IS NOT NULL
        AND i.expected_release_date > CURDATE()
        AND DATEDIFF(i.expected_release_date, CURDATE()) IN (1, 7, 30);
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN release_cursor;
    
    read_loop: LOOP
        FETCH release_cursor INTO inmate_id, full_name, release_date, days_until;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        INSERT INTO release_notifications (inmate_id, release_date, notification_type, days_until_release, message)
        VALUES (
            inmate_id, 
            release_date, 
            CASE 
                WHEN days_until = 1 THEN 'Release Today'
                WHEN days_until <= 7 THEN 'Upcoming Release'
                ELSE 'Upcoming Release'
            END,
            days_until,
            CONCAT('Inmate ', full_name, ' is scheduled for release in ', days_until, ' day(s)')
        )
        ON DUPLICATE KEY UPDATE message = VALUES(message);
        
    END LOOP;
    
    CLOSE release_cursor;
END //

DELIMITER ;

-- ==============================================
-- TRIGGERS
-- ==============================================

-- Trigger to update cell occupancy when inmate is added/removed
DELIMITER //
CREATE TRIGGER update_cell_occupancy_after_inmate_change
AFTER UPDATE ON inmates
FOR EACH ROW
BEGIN
    IF OLD.cell_id != NEW.cell_id OR OLD.status != NEW.status THEN
        IF OLD.cell_id IS NOT NULL THEN
            CALL UpdateCellOccupancy(OLD.cell_id);
        END IF;
        IF NEW.cell_id IS NOT NULL THEN
            CALL UpdateCellOccupancy(NEW.cell_id);
        END IF;
    END IF;
END //
DELIMITER ;

-- Trigger to log inmate status changes
DELIMITER //
CREATE TRIGGER log_inmate_status_change
AFTER UPDATE ON inmates
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO inmate_status_history (inmate_id, previous_status, new_status, changed_at)
        VALUES (NEW.inmate_id, OLD.status, NEW.status, NOW());
    END IF;
END //
DELIMITER ;

-- ==============================================
-- FINAL NOTES
-- ==============================================

-- This enhanced schema provides:
-- 1. Complete inmate lifecycle tracking
-- 2. Comprehensive visitor management with approval system
-- 3. Staff scheduling and attendance tracking
-- 4. Event management with attendance tracking
-- 5. Advanced notification system
-- 6. Incident reporting and medical records
-- 7. Contraband logging
-- 8. System audit trails
-- 9. Performance optimized with proper indexes
-- 10. Automated procedures and triggers for data consistency

-- To apply this schema:
-- 1. Backup your existing database
-- 2. Run this script to create new tables and enhance existing ones
-- 3. Update your application code to use the new features
-- 4. Test all functionality thoroughly
