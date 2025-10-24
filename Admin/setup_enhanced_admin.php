<?php
/**
 * Setup Enhanced Admin System
 * This script creates the enhanced admin tables and adds sample data
 */

require_once __DIR__ . '/../Includes/db.php';

echo "Setting up Enhanced Admin System...\n";
echo "==================================\n\n";

try {
    // Create enhanced admins table
    $createAdminsTableSQL = "
    CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        badge_number VARCHAR(50) UNIQUE NOT NULL,
        rank VARCHAR(100) NOT NULL,
        department VARCHAR(100) NOT NULL,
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createAdminsTableSQL)) {
        echo "✓ Enhanced admins table created successfully\n";
    } else {
        echo "✗ Error creating admins table: " . $conn->error . "\n";
        exit(1);
    }
    
    // Create enhanced activity_logs table
    $createActivityLogsTableSQL = "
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createActivityLogsTableSQL)) {
        echo "✓ Enhanced activity_logs table created successfully\n";
    } else {
        echo "✗ Error creating activity_logs table: " . $conn->error . "\n";
        exit(1);
    }
    
    // Create uploads directory for admin photos
    $uploadsDir = __DIR__ . '/../uploads/admins/';
    if (!is_dir($uploadsDir)) {
        if (mkdir($uploadsDir, 0755, true)) {
            echo "✓ Created uploads directory for admin photos\n";
        } else {
            echo "✗ Error creating uploads directory\n";
        }
    } else {
        echo "✓ Uploads directory already exists\n";
    }
    
    // Check if we have any existing admin data
    $checkResult = $conn->query("SELECT COUNT(*) as count FROM admins");
    $count = $checkResult->fetch_assoc()['count'];
    
    if ($count == 0) {
        echo "\nAdding sample admin data...\n";
        
        // Insert sample admin data
        $sampleAdmins = [
            ['SPO1 John Reyes', 'PNP-2025-0911', 'Senior Police Officer 1', 'Jail Management', 'john.reyes@pnp.gov.ph', password_hash('admin123', PASSWORD_DEFAULT), '/uploads/admins/john_reyes.jpg'],
            ['PO3 Maria Santos', 'PNP-2025-0912', 'Police Officer 3', 'Jail Management', 'maria.santos@pnp.gov.ph', password_hash('admin123', PASSWORD_DEFAULT), '/uploads/admins/maria_santos.jpg'],
            ['PO2 Carlos Mendoza', 'PNP-2025-0913', 'Police Officer 2', 'Jail Management', 'carlos.mendoza@pnp.gov.ph', password_hash('admin123', PASSWORD_DEFAULT), '/uploads/admins/carlos_mendoza.jpg']
        ];
        
        $insertStmt = $conn->prepare("INSERT INTO admins (full_name, badge_number, rank, department, email, password, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sampleAdmins as $admin) {
            $insertStmt->bind_param('sssssss', $admin[0], $admin[1], $admin[2], $admin[3], $admin[4], $admin[5], $admin[6]);
            $insertStmt->execute();
        }
        
        $insertStmt->close();
        echo "✓ Sample admin accounts added successfully\n";
        
        // Add sample activity logs
        echo "\nAdding sample activity logs...\n";
        
        $sampleActivities = [
            [1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Booking', 'Booked inmate #14 - Juan Dela Cruz', 'Booking', 14],
            [2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Update', 'Updated inmate details for #12', 'InmateManagement', 12],
            [1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Archive', 'Archived inmate #5', 'InmateManagement', 5],
            [3, 'PO2 Carlos Mendoza', 'PNP-2025-0913', '/uploads/admins/carlos_mendoza.jpg', 'Visit Approval', 'Approved visitor request for inmate #8', 'VisitorManagement', 8],
            [2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Event Creation', 'Created new event: Court Hearing', 'EventManagement', 1],
            [1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Staff Assignment', 'Assigned staff to event #1', 'EventManagement', 1],
            [3, 'PO2 Carlos Mendoza', 'PNP-2025-0913', '/uploads/admins/carlos_mendoza.jpg', 'Delete', 'Deleted booking record #15', 'Booking', 15],
            [2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Update', 'Updated cell assignment for inmate #20', 'CellManagement', 20],
            [1, 'SPO1 John Reyes', 'PNP-2025-0911', '/uploads/admins/john_reyes.jpg', 'Login', 'Logged into the system', 'Auth', 0],
            [2, 'PO3 Maria Santos', 'PNP-2025-0912', '/uploads/admins/maria_santos.jpg', 'Admin Creation', 'Created new admin account: PO2 Carlos Mendoza', 'Admin', 3]
        ];
        
        $activityStmt = $conn->prepare("INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_photo, action_type, description, module, related_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($sampleActivities as $activity) {
            $activityStmt->bind_param('issssssi', $activity[0], $activity[1], $activity[2], $activity[3], $activity[4], $activity[5], $activity[6], $activity[7]);
            $activityStmt->execute();
        }
        
        $activityStmt->close();
        echo "✓ Sample activity logs added successfully\n";
        
    } else {
        echo "✓ Admin table already contains {$count} records\n";
    }
    
    echo "\nEnhanced Admin System setup completed successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Access the admin account creation form: Admin/create_admin_account.php\n";
    echo "2. View recent activities: Analytics/recent_activities.php\n";
    echo "3. All system activities will be automatically logged with admin details\n";
    echo "4. Admin accounts are automatically synced with Staff Management\n";
    echo "\nDefault admin credentials:\n";
    echo "- Email: john.reyes@pnp.gov.ph | Password: admin123\n";
    echo "- Email: maria.santos@pnp.gov.ph | Password: admin123\n";
    echo "- Email: carlos.mendoza@pnp.gov.ph | Password: admin123\n";
    
} catch (Exception $e) {
    echo "✗ Error setting up Enhanced Admin System: " . $e->getMessage() . "\n";
    exit(1);
}

$conn->close();
?>

