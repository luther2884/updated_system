<?php
// Test authentication system
echo "<h2>Authentication System Test</h2>";

// Test database connection
require_once 'Includes/db.php';

if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
}

// Test users table
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    echo "<p style='color: green;'>✅ Users table exists ($count users)</p>";
} else {
    echo "<p style='color: red;'>❌ Users table issue: " . $conn->error . "</p>";
}

// Test sample users
$result = $conn->query("SELECT username, role FROM users LIMIT 3");
if ($result && $result->num_rows > 0) {
    echo "<h3>Sample Users:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Username</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>" . $row['username'] . "</td><td>" . $row['role'] . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No users found</p>";
}

echo "<h3>Authentication Links:</h3>";
echo "<p><a href='Auth/admin_login.php' target='_blank'>Admin Login</a></p>";
echo "<p><a href='Auth/user_login.php' target='_blank'>User Login</a></p>";
echo "<p><a href='Homepage/index.php' target='_blank'>Homepage</a></p>";

$conn->close();
?>








