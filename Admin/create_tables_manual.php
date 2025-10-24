<?php
/**
 * Manual Database Table Creation
 * This script creates the enhanced admin tables manually
 */

// Include database connection
require_once __DIR__ . '/../Includes/db.php';

echo "Creating Enhanced Admin Tables...\n";
echo "================================\n\n";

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
        INDEX idx_module (module)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createActivityLogsTableSQL)) {
        echo "✓ Enhanced activity_logs table created successfully\n";
    } else {
        echo "✗ Error creating activity_logs table: " . $conn->error . "\n";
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
    
    echo "\nEnhanced Admin System tables created successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Try creating an admin account again\n";
    echo "2. Use admin key: ADMIN_CREATE_KEY_2025\n";
    echo "3. The form should now work without the 'Invalid action' error\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

if ($conn) {
    $conn->close();
}
?>

