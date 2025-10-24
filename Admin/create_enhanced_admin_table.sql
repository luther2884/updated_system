-- Enhanced Admin System Database Schema
-- This creates the enhanced admin table with profile photos and tracking

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    badge_number VARCHAR(50) UNIQUE NOT NULL,
    rank VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(500) DEFAULT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_badge_number (badge_number),
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced Activity Logs Table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    admin_full_name VARCHAR(255) NOT NULL,
    admin_badge_number VARCHAR(50) NOT NULL,
    admin_photo VARCHAR(500) DEFAULT NULL,
    action_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    module VARCHAR(50) DEFAULT NULL,
    related_id INT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_admin_badge (admin_badge_number),
    INDEX idx_action_type (action_type),
    INDEX idx_timestamp (timestamp),
    INDEX idx_module (module),
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample admin data
INSERT INTO admins (full_name, badge_number, rank, email, password, profile_photo, role) VALUES
('SPO1 John Reyes', 'PNP-2025-0911', 'Senior Police Officer 1', 'john.reyes@pnp.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '/uploads/admins/john_reyes.jpg', 'admin'),
('PO3 Maria Santos', 'PNP-2025-0912', 'Police Officer 3', 'maria.santos@pnp.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '/uploads/admins/maria_santos.jpg', 'admin'),
('PO2 Carlos Mendoza', 'PNP-2025-0913', 'Police Officer 2', 'carlos.mendoza@pnp.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '/uploads/admins/carlos_mendoza.jpg', 'admin');

-- Insert sample activity logs
INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_photo, action_type, description, module, related_id) VALUES
(1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Booking', 'Booked inmate #14 - Juan Dela Cruz', 'Booking', 14),
(2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Update', 'Updated inmate details for #12', 'InmateManagement', 12),
(1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Archive', 'Archived inmate #5', 'InmateManagement', 5),
(3, 'PO2 Carlos Mendoza', 'PNP-2025-0913', '/uploads/admins/carlos_mendoza.jpg', 'Visit Approval', 'Approved visitor request for inmate #8', 'VisitorManagement', 8),
(2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Event Creation', 'Created new event: Court Hearing', 'EventManagement', 1),
(1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Staff Assignment', 'Assigned staff to event #1', 'EventManagement', 1),
(3, 'PO2 Carlos Mendoza', 'PNP-2025-0913', '/uploads/admins/carlos_mendoza.jpg', 'Delete', 'Deleted booking record #15', 'Booking', 15),
(2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Update', 'Updated cell assignment for inmate #20', 'CellManagement', 20);

