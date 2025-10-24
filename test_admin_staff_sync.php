<?php
/**
 * Test Admin to Staff Sync
 * This script tests if admin accounts are properly synced to staff management
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Admin to Staff Sync</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

echo "<h1>Test Admin to Staff Sync</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Check table structures
echo "<h2>Database Schema Check:</h2>";

$checkAdmins = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'admins' 
                AND COLUMN_NAME = 'phone'";

$checkStaff = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
               WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'staff' 
               AND COLUMN_NAME = 'phone'";

$checkStaffPhoto = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'staff' 
                    AND COLUMN_NAME = 'profile_photo'";

$adminsHasPhone = $conn->query($checkAdmins)->fetch_assoc()['count'] > 0;
$staffHasPhone = $conn->query($checkStaff)->fetch_assoc()['count'] > 0;
$staffHasPhoto = $conn->query($checkStaffPhoto)->fetch_assoc()['count'] > 0;

echo "<ul>";
echo "<li>Admins table phone column: " . ($adminsHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
echo "<li>Staff table phone column: " . ($staffHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
echo "<li>Staff table profile_photo column: " . ($staffHasPhoto ? "✅ EXISTS" : "❌ MISSING") . "</li>";
echo "</ul>";

if (!$adminsHasPhone || !$staffHasPhone || !$staffHasPhoto) {
    echo "<div class='warning'>⚠️ Missing columns detected. Please run the complete migration:</div>";
    echo "<p><strong>SQL Commands to run in phpMyAdmin:</strong></p>";
    echo "<pre>";
    echo "ALTER TABLE admins ADD COLUMN phone VARCHAR(20) NULL AFTER email;\n";
    echo "ALTER TABLE staff ADD COLUMN phone VARCHAR(20) NULL AFTER email;\n";
    echo "ALTER TABLE staff ADD COLUMN profile_photo VARCHAR(500) NULL AFTER phone;";
    echo "</pre>";
    exit;
}

// Check current data
echo "<h2>Current Data:</h2>";

$adminCount = $conn->query("SELECT COUNT(*) as count FROM admins")->fetch_assoc()['count'];
$staffCount = $conn->query("SELECT COUNT(*) as count FROM staff")->fetch_assoc()['count'];

echo "<ul>";
echo "<li>Total admins: $adminCount</li>";
echo "<li>Total staff: $staffCount</li>";
echo "</ul>";

// Show recent admins
echo "<h3>Recent Admins:</h3>";
$recentAdmins = $conn->query("SELECT id, full_name, badge_number, rank, email, phone, profile_photo FROM admins ORDER BY created_at DESC LIMIT 5");
if ($recentAdmins && $recentAdmins->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Full Name</th><th>Badge Number</th><th>Rank</th><th>Email</th><th>Phone</th><th>Profile Photo</th></tr>";
    while ($admin = $recentAdmins->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$admin['id']}</td>";
        echo "<td>{$admin['full_name']}</td>";
        echo "<td>{$admin['badge_number']}</td>";
        echo "<td>{$admin['rank']}</td>";
        echo "<td>{$admin['email']}</td>";
        echo "<td>{$admin['phone']}</td>";
        echo "<td>" . ($admin['profile_photo'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Show recent staff
echo "<h3>Recent Staff:</h3>";
$recentStaff = $conn->query("SELECT staff_id, full_name, badge_number, position, email, phone, profile_photo FROM staff ORDER BY created_at DESC LIMIT 5");
if ($recentStaff && $recentStaff->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>Staff ID</th><th>Full Name</th><th>Badge Number</th><th>Position</th><th>Email</th><th>Phone</th><th>Profile Photo</th></tr>";
    while ($staff = $recentStaff->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$staff['staff_id']}</td>";
        echo "<td>{$staff['full_name']}</td>";
        echo "<td>{$staff['badge_number']}</td>";
        echo "<td>{$staff['position']}</td>";
        echo "<td>{$staff['email']}</td>";
        echo "<td>{$staff['phone']}</td>";
        echo "<td>" . ($staff['profile_photo'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div class='warning'>⚠️ No staff records found</div>";
}

// Test sync function
echo "<h2>Test Sync Function:</h2>";

// Include the admin API to test sync function
require_once __DIR__ . '/Admin/admin_api.php';

// Get the latest admin
$latestAdmin = $conn->query("SELECT id, full_name, badge_number, rank, email, phone, profile_photo FROM admins ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

if ($latestAdmin) {
    echo "<h3>Testing sync for latest admin:</h3>";
    echo "<p><strong>Admin:</strong> {$latestAdmin['full_name']} ({$latestAdmin['badge_number']})</p>";
    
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
        
        // Check if staff record was created/updated
        $checkStaff = $conn->query("SELECT staff_id, full_name, badge_number, position, email, phone, profile_photo FROM staff WHERE badge_number = '{$latestAdmin['badge_number']}'");
        if ($checkStaff && $checkStaff->num_rows > 0) {
            $staffRecord = $checkStaff->fetch_assoc();
            echo "<div class='success'>✅ Staff record found:</div>";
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
            echo "<div class='error'>❌ No staff record found for this admin</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Sync failed: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='warning'>⚠️ No admins found to test</div>";
}

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='Admin/create_admin_account.php'>Create New Admin Account</a></li>";
echo "<li><a href='StaffManagement/staff_content.php'>Check Staff Management</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>