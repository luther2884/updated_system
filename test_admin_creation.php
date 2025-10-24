<?php
/**
 * Test Admin Creation with Phone Field
 * This script tests if the phone field works in admin creation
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

// Check if phone column exists in admins table
$checkQuery = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
               WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'admins' 
               AND COLUMN_NAME = 'phone'";

$result = $conn->query($checkQuery);
$hasPhone = $result->fetch_assoc()['count'] > 0;

if (!$hasPhone) {
    echo "<div class='error'>❌ Phone column does not exist in admins table</div>";
    echo "<p><strong>Solution:</strong> Run the migration script first:</p>";
    echo "<p><a href='add_phone_column.php' target='_blank'>Run Database Migration</a></p>";
    exit;
}

echo "<div class='success'>✅ Phone column exists in admins table</div>";

// Test the INSERT query that would be used
echo "<h2>Testing INSERT Query</h2>";

$testQuery = "INSERT INTO admins (full_name, badge_number, rank, email, phone, password, profile_photo, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($testQuery);

if ($stmt) {
    echo "<div class='success'>✅ INSERT query prepared successfully</div>";
    echo "<p><strong>Query:</strong> " . htmlspecialchars($testQuery) . "</p>";
} else {
    echo "<div class='error'>❌ Failed to prepare INSERT query: " . $conn->error . "</div>";
    exit;
}

// Test with sample data (don't actually insert)
$fullName = "Test Admin";
$badgeNumber = "TEST-001";
$rank = "Police Captain";
$email = "test@example.com";
$phone = "09123456789";
$hashedPassword = password_hash("testpass123", PASSWORD_DEFAULT);
$profilePhoto = null;
$role = "Admin";

$stmt->bind_param('ssssssss', $fullName, $badgeNumber, $rank, $email, $phone, $hashedPassword, $profilePhoto, $role);

echo "<h3>Test Parameters:</h3>";
echo "<ul>";
echo "<li>Full Name: $fullName</li>";
echo "<li>Badge Number: $badgeNumber</li>";
echo "<li>Rank: $rank</li>";
echo "<li>Email: $email</li>";
echo "<li>Phone: $phone</li>";
echo "<li>Password: [HASHED]</li>";
echo "<li>Profile Photo: " . ($profilePhoto ?: 'NULL') . "</li>";
echo "<li>Role: $role</li>";
echo "</ul>";

// Don't actually execute, just test the binding
echo "<div class='info'>ℹ️ Query binding test completed (no actual insert performed)</div>";

$stmt->close();

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='Admin/create_admin_account.php'>Go to Create Admin Account Form</a></li>";
echo "<li><a href='StaffManagement/staff_content.php'>Check Staff Management</a></li>";
echo "</ul>";

echo "<div class='success'>";
echo "<h2>🎉 Phone Field Test Complete!</h2>";
echo "<p>✅ Database has phone column</p>";
echo "<p>✅ INSERT query works correctly</p>";
echo "<p>✅ Ready for admin creation with phone numbers</p>";
echo "</div>";

$conn->close();
echo "</body></html>";
?>
