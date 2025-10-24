<?php
/**
 * Add Phone Columns to Database Tables
 * This script adds phone columns to both admins and staff tables
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Add Phone Columns to Database</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

echo "<h1>Add Phone Columns to Database Tables</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed. Please check your MySQL configuration.</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

try {
    // Check current status
    echo "<h2>Current Table Status:</h2>";
    
    // Check admins table
    $checkAdmins = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'admins' 
                    AND COLUMN_NAME = 'phone'";
    
    $result = $conn->query($checkAdmins);
    $adminsHasPhone = $result->fetch_assoc()['count'] > 0;
    
    // Check staff table
    $checkStaff = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'staff' 
                   AND COLUMN_NAME = 'phone'";
    
    $result = $conn->query($checkStaff);
    $staffHasPhone = $result->fetch_assoc()['count'] > 0;
    
    echo "<ul>";
    echo "<li>Admins table phone column: " . ($adminsHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
    echo "<li>Staff table phone column: " . ($staffHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
    echo "</ul>";
    
    // Add phone column to admins table if missing
    if (!$adminsHasPhone) {
        echo "<h3>Adding phone column to admins table...</h3>";
        $addAdminsPhone = "ALTER TABLE admins ADD COLUMN phone VARCHAR(20) NULL AFTER email";
        
        if ($conn->query($addAdminsPhone)) {
            echo "<div class='success'>✅ Phone column added to admins table</div>";
        } else {
            echo "<div class='error'>❌ Error adding phone column to admins: " . $conn->error . "</div>";
        }
    } else {
        echo "<div class='info'>ℹ️ Phone column already exists in admins table</div>";
    }
    
    // Add phone column to staff table if missing
    if (!$staffHasPhone) {
        echo "<h3>Adding phone column to staff table...</h3>";
        $addStaffPhone = "ALTER TABLE staff ADD COLUMN phone VARCHAR(20) NULL AFTER email";
        
        if ($conn->query($addStaffPhone)) {
            echo "<div class='success'>✅ Phone column added to staff table</div>";
        } else {
            echo "<div class='error'>❌ Error adding phone column to staff: " . $conn->error . "</div>";
        }
    } else {
        echo "<div class='info'>ℹ️ Phone column already exists in staff table</div>";
    }
    
    // Show updated table structures
    echo "<h2>Updated Table Structures:</h2>";
    
    // Admins table structure
    echo "<h3>Admins Table Structure:</h3>";
    $columns = $conn->query("DESCRIBE admins");
    if ($columns) {
        echo "<table>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($col = $columns->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Staff table structure
    echo "<h3>Staff Table Structure:</h3>";
    $columns = $conn->query("DESCRIBE staff");
    if ($columns) {
        echo "<table>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($col = $columns->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<div class='success'>";
    echo "<h2>🎉 Migration Complete!</h2>";
    echo "<p>✅ Phone columns have been added to both admins and staff tables.</p>";
    echo "<p>✅ You can now create admin accounts with phone numbers.</p>";
    echo "<p>✅ Staff management will include phone numbers.</p>";
    echo "</div>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ul>";
    echo "<li><a href='Admin/create_admin_account.php'>Test Admin Creation</a></li>";
    echo "<li><a href='StaffManagement/staff_content.php'>Test Staff Management</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "</body></html>";

$conn->close();
?>
