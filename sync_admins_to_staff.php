<?php
/**
 * Sync All Admins to Staff Management
 * This script manually syncs all existing admins to the staff management table
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Sync Admins to Staff Management</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>";

echo "<h1>Sync Admins to Staff Management</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Include the admin API to use sync functions
require_once __DIR__ . '/Admin/admin_api.php';

try {
    // Get all admins
    $admins = $conn->query("SELECT id, full_name, badge_number, rank, email, phone, profile_photo FROM admins WHERE status = 'active'");
    
    if (!$admins || $admins->num_rows === 0) {
        echo "<div class='warning'>⚠️ No active admins found</div>";
        exit;
    }
    
    echo "<h2>Found {$admins->num_rows} active admins</h2>";
    
    $syncedCount = 0;
    $errorCount = 0;
    
    while ($admin = $admins->fetch_assoc()) {
        echo "<h3>Syncing: {$admin['full_name']} ({$admin['badge_number']})</h3>";
        
        try {
            // Check if staff record already exists
            $checkQuery = "SELECT staff_id FROM staff WHERE badge_number = ? OR LOWER(email) = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param('ss', $admin['badge_number'], strtolower($admin['email']));
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                echo "<div class='info'>ℹ️ Staff record already exists, updating...</div>";
            } else {
                echo "<div class='info'>ℹ️ Creating new staff record...</div>";
            }
            
            // Sync with staff management
            syncWithStaffManagement(
                $admin['id'],
                $admin['full_name'],
                $admin['badge_number'],
                $admin['rank'],
                $admin['email'],
                $admin['phone'],
                $admin['profile_photo']
            );
            
            echo "<div class='success'>✅ Successfully synced {$admin['full_name']}</div>";
            $syncedCount++;
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Failed to sync {$admin['full_name']}: " . $e->getMessage() . "</div>";
            $errorCount++;
        }
    }
    
    echo "<div class='success'>";
    echo "<h2>🎉 Sync Complete!</h2>";
    echo "<p>✅ Successfully synced: $syncedCount admins</p>";
    if ($errorCount > 0) {
        echo "<p>❌ Errors: $errorCount admins</p>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='StaffManagement/staff_content.php'>Check Staff Management</a></li>";
echo "<li><a href='test_admin_staff_sync.php'>Test Sync Function</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>