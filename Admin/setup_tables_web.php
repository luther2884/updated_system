<?php
/**
 * Web-based Database Table Creation
 * Access this through your browser to create the tables
 */

// Include database connection
require_once __DIR__ . '/../Includes/db.php';

echo "<h2>Creating Enhanced Admin Tables...</h2>";
echo "<hr>";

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
        echo "<p style='color: green;'>✓ Enhanced admins table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating admins table: " . $conn->error . "</p>";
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
        echo "<p style='color: green;'>✓ Enhanced activity_logs table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating activity_logs table: " . $conn->error . "</p>";
    }
    
    // Create uploads directory for admin photos
    $uploadsDir = __DIR__ . '/../uploads/admins/';
    if (!is_dir($uploadsDir)) {
        if (mkdir($uploadsDir, 0755, true)) {
            echo "<p style='color: green;'>✓ Created uploads directory for admin photos</p>";
        } else {
            echo "<p style='color: red;'>✗ Error creating uploads directory</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ Uploads directory already exists</p>";
    }
    
    echo "<hr>";
    echo "<h3 style='color: green;'>Enhanced Admin System tables created successfully!</h3>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Go back to the <a href='create_admin_account.php'>Create Admin Account</a> page</li>";
    echo "<li>Use admin key: <strong>ADMIN_CREATE_KEY_2025</strong></li>";
    echo "<li>The form should now work without the 'Invalid action' error</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

if ($conn) {
    $conn->close();
}
?>

