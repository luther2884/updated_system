<?php
/**
 * Complete Database Verification for Admin-Staff Sync
 * This script verifies all required columns exist and tests the sync process
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Verification for Admin-Staff Sync</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>";

echo "<h1>Complete Database Verification for Admin-Staff Sync</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Check all required columns
echo "<h2>Database Schema Verification:</h2>";

$requiredColumns = [
    'admins' => ['id', 'full_name', 'badge_number', 'rank', 'email', 'phone', 'password', 'profile_photo', 'role', 'status', 'created_at'],
    'staff' => ['staff_id', 'first_name', 'last_name', 'full_name', 'badge_number', 'position', 'email', 'phone', 'status', 'hire_date', 'profile_photo', 'created_at']
];

$allColumnsExist = true;

foreach ($requiredColumns as $table => $columns) {
    echo "<h3>$table table:</h3>";
    
    foreach ($columns as $column) {
        $checkQuery = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = '$table' 
                       AND COLUMN_NAME = '$column'";
        
        $result = $conn->query($checkQuery);
        $exists = $result->fetch_assoc()['count'] > 0;
        
        $status = $exists ? "✅ EXISTS" : "❌ MISSING";
        $color = $exists ? "green" : "red";
        
        echo "<p style='color: $color;'>$column: $status</p>";
        
        if (!$exists) {
            $allColumnsExist = false;
        }
    }
}

if (!$allColumnsExist) {
    echo "<div class='error'>❌ Missing columns detected. Please run the complete migration:</div>";
    echo "<pre>";
    echo "-- Complete SQL Migration Commands\n";
    echo "ALTER TABLE admins ADD COLUMN phone VARCHAR(20) NULL AFTER email;\n";
    echo "ALTER TABLE staff ADD COLUMN phone VARCHAR(20) NULL AFTER email;\n";
    echo "ALTER TABLE staff ADD COLUMN profile_photo VARCHAR(500) NULL AFTER phone;\n";
    echo "</pre>";
    exit;
}

echo "<div class='success'>✅ All required columns exist</div>";

// Test the sync process
echo "<h2>Testing Sync Process:</h2>";

// Include admin API
require_once __DIR__ . '/Admin/admin_api.php';

// Get the latest admin
$latestAdmin = $conn->query("SELECT id, full_name, badge_number, rank, email, phone, profile_photo FROM admins ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

if ($latestAdmin) {
    echo "<h3>Testing sync for: {$latestAdmin['full_name']}</h3>";
    
    // Check if staff record already exists
    $checkQuery = "SELECT staff_id FROM staff WHERE badge_number = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('s', $latestAdmin['badge_number']);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<div class='info'>ℹ️ Staff record already exists for this admin</div>";
    }
    
    try {
        // Test the sync function
        syncWithStaffManagement(
            $latestAdmin['id'],
            $latestAdmin['full_name'],
            $latestAdmin['badge_number'],
            $latestAdmin['rank'],
            $latestAdmin['email'],
            $latestAdmin['phone'],
            $latestAdmin['profile_photo']
        );
        
        echo "<div class='success'>✅ Sync function executed successfully</div>";
        
        // Verify the staff record
        $staffQuery = "SELECT staff_id, full_name, badge_number, position, email, phone, profile_photo FROM staff WHERE badge_number = ?";
        $staffStmt = $conn->prepare($staffQuery);
        $staffStmt->bind_param('s', $latestAdmin['badge_number']);
        $staffStmt->execute();
        $staffResult = $staffStmt->get_result();
        
        if ($staffResult->num_rows > 0) {
            $staffRecord = $staffResult->fetch_assoc();
            echo "<div class='success'>✅ Staff record verified:</div>";
            echo "<ul>";
            echo "<li>Staff ID: {$staffRecord['staff_id']}</li>";
            echo "<li>Full Name: {$staffRecord['full_name']}</li>";
            echo "<li>Badge Number: {$staffRecord['badge_number']}</li>";
            echo "<li>Position: {$staffRecord['position']}</li>";
            echo "<li>Email: {$staffRecord['email']}</li>";
            echo "<li>Phone: {$staffRecord['phone']}</li>";
            echo "<li>Profile Photo: " . ($staffRecord['profile_photo'] ? 'Yes' : 'No') . "</li>";
            echo "</ul>";
        } else {
            echo "<div class='error'>❌ Staff record not found after sync</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Sync failed: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='warning'>⚠️ No admins found to test</div>";
}

// Show current data counts
echo "<h2>Current Data:</h2>";
$adminCount = $conn->query("SELECT COUNT(*) as count FROM admins")->fetch_assoc()['count'];
$staffCount = $conn->query("SELECT COUNT(*) as count FROM staff")->fetch_assoc()['count'];

echo "<ul>";
echo "<li>Total admins: $adminCount</li>";
echo "<li>Total staff: $staffCount</li>";
echo "</ul>";

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='sync_admins_to_staff.php'>Sync All Existing Admins to Staff</a></li>";
echo "<li><a href='StaffManagement/staff_content.php'>Check Staff Management</a></li>";
echo "<li><a href='Admin/create_admin_account.php'>Create New Admin Account</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>
