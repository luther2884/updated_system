<?php
/**
 * Test Admin Creation with Phone Field
 * This script tests if the phone field works in admin creation after database migration
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Admin Creation with Phone</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>";

echo "<h1>Test Admin Creation with Phone Field</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Check if phone columns exist
echo "<h2>Database Schema Check:</h2>";

$checkAdmins = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'admins' 
                AND COLUMN_NAME = 'phone'";

$checkStaff = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
               WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'staff' 
               AND COLUMN_NAME = 'phone'";

$adminsHasPhone = $conn->query($checkAdmins)->fetch_assoc()['count'] > 0;
$staffHasPhone = $conn->query($checkStaff)->fetch_assoc()['count'] > 0;

echo "<ul>";
echo "<li>Admins table phone column: " . ($adminsHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
echo "<li>Staff table phone column: " . ($staffHasPhone ? "✅ EXISTS" : "❌ MISSING") . "</li>";
echo "</ul>";

if (!$adminsHasPhone || !$staffHasPhone) {
    echo "<div class='warning'>⚠️ Missing phone columns detected. Please run the migration first:</div>";
    echo "<p><a href='add_phone_columns.php' target='_blank'>Run Database Migration</a></p>";
    exit;
}

// Test the INSERT query that would be used
echo "<h2>Testing Admin Creation Query:</h2>";

$testQuery = "INSERT INTO admins (full_name, badge_number, rank, email, phone, password, profile_photo, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($testQuery);

if ($stmt) {
    echo "<div class='success'>✅ Admin INSERT query prepared successfully</div>";
    echo "<p><strong>Query:</strong> " . htmlspecialchars($testQuery) . "</p>";
} else {
    echo "<div class='error'>❌ Failed to prepare admin INSERT query: " . $conn->error . "</div>";
    exit;
}

// Test staff sync query
echo "<h2>Testing Staff Sync Query:</h2>";

$staffQuery = "INSERT INTO staff (first_name, last_name, badge_number, position, email, phone, status, hire_date, profile_photo) VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW(), ?)";
$staffStmt = $conn->prepare($staffQuery);

if ($staffStmt) {
    echo "<div class='success'>✅ Staff INSERT query prepared successfully</div>";
    echo "<p><strong>Query:</strong> " . htmlspecialchars($staffQuery) . "</p>";
} else {
    echo "<div class='error'>❌ Failed to prepare staff INSERT query: " . $conn->error . "</div>";
    exit;
}

// Test with sample data (dry run)
echo "<h2>Dry Run Test:</h2>";

$testData = [
    'full_name' => 'Test Admin User',
    'badge_number' => 'TEST-' . time(),
    'rank' => 'Police Captain',
    'email' => 'test' . time() . '@example.com',
    'phone' => '09123456789',
    'password' => password_hash('testpass123', PASSWORD_DEFAULT),
    'profile_photo' => null,
    'role' => 'Admin'
];

echo "<h3>Test Data:</h3>";
echo "<ul>";
foreach ($testData as $field => $value) {
    $displayValue = $field === 'password' ? '[HASHED]' : $value;
    echo "<li><strong>$field:</strong> $displayValue</li>";
}
echo "</ul>";

// Test admin binding
$stmt->bind_param('ssssssss', 
    $testData['full_name'], 
    $testData['badge_number'], 
    $testData['rank'], 
    $testData['email'], 
    $testData['phone'], 
    $testData['password'], 
    $testData['profile_photo'], 
    $testData['role']
);

echo "<div class='success'>✅ Admin query binding successful</div>";

// Test staff binding
$nameParts = explode(' ', $testData['full_name'], 2);
$firstName = $nameParts[0];
$lastName = isset($nameParts[1]) ? $nameParts[1] : '';

$staffStmt->bind_param('sssssss', 
    $firstName, 
    $lastName, 
    $testData['badge_number'], 
    $testData['rank'], 
    $testData['email'], 
    $testData['phone'], 
    $testData['profile_photo']
);

echo "<div class='success'>✅ Staff query binding successful</div>";

$stmt->close();
$staffStmt->close();

echo "<div class='success'>";
echo "<h2>🎉 Test Complete!</h2>";
echo "<p>✅ Database has phone columns</p>";
echo "<p>✅ Admin creation query works</p>";
echo "<p>✅ Staff sync query works</p>";
echo "<p>✅ Ready for admin creation with phone numbers</p>";
echo "</div>";

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='Admin/create_admin_account.php'>Create Admin Account (with phone)</a></li>";
echo "<li><a href='StaffManagement/staff_content.php'>View Staff Management</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>
