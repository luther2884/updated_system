-- Jail Management System Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS jailmanagement_system;
USE jailmanagement_system;

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('Admin', 'Officer', 'Staff') DEFAULT 'Admin',
    reset_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Staff table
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
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    hire_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Cells table
CREATE TABLE IF NOT EXISTS cells (
    cell_id INT AUTO_INCREMENT PRIMARY KEY,
    cell_number VARCHAR(20) NOT NULL,
    cell_type ENUM('Normal', 'Temporary', 'Special') DEFAULT 'Normal',
    capacity INT NOT NULL DEFAULT 4,
    current_occupancy INT DEFAULT 0,
    gender ENUM('Male', 'Female') DEFAULT 'Male',
    status ENUM('Available', 'Full', 'Maintenance', 'Out of Service') DEFAULT 'Available',
    cell_condition ENUM('Good', 'Fair', 'Poor', 'Under Repair') DEFAULT 'Good',
    size VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Inmates table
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
    status ENUM('Active', 'Awaiting Trial', 'Sentenced', 'Released', 'Transferred', 'Archived') DEFAULT 'Active',
    date_admitted DATETIME,
    expected_release_date DATE,
    cell_id INT,
    crime VARCHAR(255),
    height DECIMAL(5,2),
    weight DECIMAL(5,2),
    eye_color VARCHAR(20),
    hair_color VARCHAR(20),
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'),
    profile_picture_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cell_id) REFERENCES cells(cell_id) ON DELETE SET NULL
);

-- Inmate Medical Information
CREATE TABLE IF NOT EXISTS inmate_medical (
    medical_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    medical_condition TEXT,
    medications TEXT,
    allergies TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Inmate Education Information
CREATE TABLE IF NOT EXISTS inmate_education (
    education_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    level VARCHAR(50),
    school_name VARCHAR(100),
    degree VARCHAR(100),
    honors VARCHAR(255),
    start_year YEAR,
    end_year YEAR,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Inmate Family Information
CREATE TABLE IF NOT EXISTS inmate_family (
    family_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    full_name VARCHAR(100),
    relation VARCHAR(50),
    contact_info TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Bookings table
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
    last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
    FOREIGN KEY (arresting_officer_id) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Booking Files table
CREATE TABLE IF NOT EXISTS booking_files (
    file_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    file_type ENUM('mugshot', 'fingerprint', 'medical_record', 'other', 'evidence') NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- Sentence Tracking table
CREATE TABLE IF NOT EXISTS sentences (
    sentence_id INT AUTO_INCREMENT PRIMARY KEY,
    inmate_id INT NOT NULL,
    date_arrested DATE,
    date_convicted DATE,
    sentence_length_years INT,
    credits_months INT DEFAULT 0,
    expected_release_date DATE,
    status ENUM('Active', 'Completed', 'Appealed') DEFAULT 'Active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
);

-- Visitors table
CREATE TABLE IF NOT EXISTS visitors (
    visitor_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
    contact_number VARCHAR(20),
    company VARCHAR(100),
    purpose VARCHAR(255),
    person_to_visit VARCHAR(100),
    status ENUM('inside', 'out', 'scheduled') DEFAULT 'scheduled',
    check_in_time DATETIME,
    check_out_time DATETIME,
    queue_number INT,
    qr_code VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Events table
CREATE TABLE IF NOT EXISTS events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    event_time TIME,
    location VARCHAR(255),
    event_type ENUM('Court Hearing', 'Medical Checkup', 'Program', 'Meeting', 'Other') DEFAULT 'Other',
    status ENUM('Scheduled', 'Completed', 'Cancelled', 'Postponed') DEFAULT 'Scheduled',
    participants_count INT DEFAULT 0,
    resources_required TEXT,
    security_notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);

-- Facilities table
CREATE TABLE IF NOT EXISTS facilities (
    facility_id INT AUTO_INCREMENT PRIMARY KEY,
    facility_name VARCHAR(100) NOT NULL,
    facility_type ENUM('Jail', 'Prison', 'Detention Center', 'Court') DEFAULT 'Jail',
    address TEXT,
    capacity INT,
    current_occupancy INT DEFAULT 0,
    status ENUM('Active', 'Inactive', 'Maintenance') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample data
INSERT INTO users (username, password, fullname, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@jail.com', 'admin'),
('officer1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Officer', 'officer1@jail.com', 'officer');

INSERT INTO staff (first_name, last_name, position, department, badge_number, email, phone, hire_date) VALUES 
('John', 'Doe', 'Officer', 'Security', '001', 'john.doe@jail.com', '09123456789', '2023-01-15'),
('Jane', 'Smith', 'Nurse', 'Medical', '002', 'jane.smith@jail.com', '09123456790', '2023-02-20'),
('Mike', 'Johnson', 'Officer', 'Security', '003', 'mike.johnson@jail.com', '09123456791', '2023-03-10'),
('Sarah', 'Wilson', 'Counselor', 'Rehabilitation', '004', 'sarah.wilson@jail.com', '09123456792', '2023-04-05');

INSERT INTO facilities (facility_name, facility_type, address, capacity) VALUES 
('Caloocan City Jail', 'Jail', 'Caloocan City, Metro Manila', 200),
('Regional Trial Court', 'Court', 'Caloocan City, Metro Manila', 50);

INSERT INTO cells (cell_number, cell_type, capacity, gender, status) VALUES 
('A-001', 'Normal', 4, 'Male', 'Available'),
('A-002', 'Normal', 4, 'Male', 'Available'),
('A-003', 'Normal', 4, 'Male', 'Available'),
('B-001', 'Normal', 3, 'Female', 'Available'),
('B-002', 'Normal', 3, 'Female', 'Available'),
('T-001', 'Temporary', 2, 'Male', 'Available'),
('T-002', 'Temporary', 2, 'Female', 'Available'),
('S-001', 'Special', 1, 'Male', 'Available');

INSERT INTO inmates (first_name, last_name, middle_name, date_of_birth, age, gender, status, date_admitted, cell_id, crime, height, weight, eye_color, hair_color, blood_type) VALUES 
('Juan', 'Dela Cruz', 'Santos', '1985-05-15', 38, 'Male', 'Active', '2024-01-10 08:30:00', 1, 'Theft', 170.5, 75.2, 'Brown', 'Black', 'A+'),
('Maria', 'Santos', 'Garcia', '1990-08-22', 33, 'Female', 'Active', '2024-01-12 14:20:00', 4, 'Fraud', 165.0, 60.8, 'Brown', 'Brown', 'O+'),
('Pedro', 'Reyes', 'Lopez', '1988-12-03', 35, 'Male', 'Active', '2024-01-15 10:15:00', 2, 'Assault', 175.2, 80.1, 'Black', 'Black', 'B+'),
('Ana', 'Cruz', 'Mendoza', '1992-03-18', 31, 'Female', 'Active', '2024-01-18 16:45:00', 5, 'Drug Possession', 162.3, 55.5, 'Brown', 'Black', 'AB-');

INSERT INTO inmate_medical (inmate_id, medical_condition, medications, allergies, notes) VALUES 
(1, 'Diabetes Type 2', 'Metformin 500mg twice daily', 'Penicillin', 'Regular blood sugar monitoring required'),
(2, 'Hypertension', 'Lisinopril 10mg daily', 'None known', 'Blood pressure checked weekly'),
(3, 'None', 'None', 'Shellfish', 'No current medical issues'),
(4, 'Asthma', 'Albuterol inhaler as needed', 'Dust mites', 'Inhaler kept in medical storage');

INSERT INTO inmate_education (inmate_id, level, school_name, degree, start_year, end_year) VALUES 
(1, 'High School', 'Caloocan High School', 'High School Diploma', 2000, 2003),
(2, 'College', 'University of the Philippines', 'Bachelor of Business Administration', 2008, 2012),
(3, 'Elementary', 'Caloocan Elementary School', 'Elementary Certificate', 1994, 2000),
(4, 'High School', 'Caloocan National High School', 'High School Diploma', 2006, 2010);

INSERT INTO inmate_family (inmate_id, full_name, relation, contact_info, notes) VALUES 
(1, 'Carmen Dela Cruz', 'Mother', '09123456789, 123 Main St, Caloocan City', 'Primary contact person'),
(2, 'Roberto Santos', 'Father', '09123456790, 456 Oak Ave, Caloocan City', 'Emergency contact'),
(3, 'Elena Reyes', 'Wife', '09123456791, 789 Pine St, Caloocan City', 'Spouse contact'),
(4, 'Miguel Cruz', 'Brother', '09123456792, 321 Elm St, Caloocan City', 'Family contact');

INSERT INTO bookings (inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount) VALUES 
(1, 'Theft', 'In Custody', '2024-01-10 08:30:00', 1, 50000.00),
(2, 'Fraud', 'In Custody', '2024-01-12 14:20:00', 2, 75000.00),
(3, 'Assault', 'In Custody', '2024-01-15 10:15:00', 1, 100000.00),
(4, 'Drug Possession', 'In Custody', '2024-01-18 16:45:00', 3, 25000.00);

INSERT INTO sentences (inmate_id, date_arrested, date_convicted, sentence_length_years, credits_months, expected_release_date) VALUES 
(1, '2024-01-10', '2024-02-15', 2, 3, '2025-11-15'),
(2, '2024-01-12', '2024-02-20', 3, 6, '2026-08-20'),
(3, '2024-01-15', '2024-03-01', 1, 2, '2025-01-01'),
(4, '2024-01-18', '2024-03-10', 1, 1, '2025-02-10');

INSERT INTO visitors (first_name, last_name, contact_number, company, purpose, person_to_visit, status, check_in_time, queue_number) VALUES 
('Carlos', 'Dela Cruz', '09123456793', 'Family', 'Visit', 'Juan Dela Cruz', 'out', '2024-01-20 09:00:00', 1),
('Rosa', 'Santos', '09123456794', 'Family', 'Visit', 'Maria Santos', 'inside', '2024-01-20 10:30:00', 2),
('Luis', 'Reyes', '09123456795', 'Lawyer', 'Legal Consultation', 'Pedro Reyes', 'scheduled', NULL, 3);

INSERT INTO events (title, description, event_date, event_time, location, event_type, status, created_by) VALUES 
('Court Hearing - Dela Cruz', 'Regular court hearing for theft case', '2024-01-25', '09:00:00', 'Court Room 1', 'Court Hearing', 'Scheduled', 1),
('Medical Checkup', 'Monthly medical checkup for all inmates', '2024-01-22', '14:00:00', 'Medical Wing', 'Medical Checkup', 'Scheduled', 2),
('Rehabilitation Program', 'Weekly rehabilitation session', '2024-01-24', '10:00:00', 'Activity Room', 'Program', 'Scheduled', 4);

-- Create indexes for better performance
CREATE INDEX idx_inmates_status ON inmates(status);
CREATE INDEX idx_inmates_gender ON inmates(gender);
CREATE INDEX idx_inmates_cell_id ON inmates(cell_id);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_bookings_booked_at ON bookings(booked_at);
CREATE INDEX idx_visitors_status ON visitors(status);
CREATE INDEX idx_visitors_check_in_time ON visitors(check_in_time);
CREATE INDEX idx_events_event_date ON events(event_date);
CREATE INDEX idx_events_status ON events(status);
