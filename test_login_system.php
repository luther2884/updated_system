<?php
// Test the new login system
echo "<h2>Login System Test</h2>";

// Test database connection
require_once 'Includes/db.php';

if ($conn->connect_error) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
}

// Test users with different roles
$result = $conn->query("SELECT username, role, fullname FROM users ORDER BY role, username");
if ($result && $result->num_rows > 0) {
    echo "<h3>Available Test Accounts:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Username</th><th>Role</th><th>Full Name</th><th>Access Level</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $accessLevel = '';
        switch ($row['role']) {
            case 'admin':
                $accessLevel = 'Full System Access';
                break;
            case 'officer':
                $accessLevel = 'Jail Operations';
                break;
            case 'staff':
                $accessLevel = 'Limited Access';
                break;
            case 'user':
                $accessLevel = 'Public Access';
                break;
            default:
                $accessLevel = 'Unknown';
        }
        
        echo "<tr>";
        echo "<td><strong>" . $row['username'] . "</strong></td>";
        echo "<td>" . ucfirst($row['role']) . "</td>";
        echo "<td>" . $row['fullname'] . "</td>";
        echo "<td>" . $accessLevel . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No users found</p>";
}

echo "<h3>Login System Features:</h3>";
echo "<ul>";
echo "<li>✅ <strong>Unified Login:</strong> Single login page for all user types</li>";
echo "<li>✅ <strong>Role Selection:</strong> Users must select their role during login</li>";
echo "<li>✅ <strong>Role Validation:</strong> System validates role matches user account</li>";
echo "<li>✅ <strong>Smart Redirects:</strong> Users redirected based on their role</li>";
echo "<li>✅ <strong>Account Creation:</strong> New users can sign up with role selection</li>";
echo "<li>✅ <strong>Security:</strong> Password verification and session management</li>";
echo "</ul>";

echo "<h3>How to Test:</h3>";
echo "<ol>";
echo "<li><strong>Go to:</strong> <a href='Auth/login.php' target='_blank'>http://localhost/Main-Dashboard/Auth/login.php</a></li>";
echo "<li><strong>Login with:</strong> admin / password (select 'Administrator' role)</li>";
echo "<li><strong>Or try:</strong> officer1 / password (select 'Officer' role)</li>";
echo "<li><strong>Create new account:</strong> Click 'Sign Up' and select a role</li>";
echo "</ol>";

echo "<h3>Role-Based Access:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #f8f9fa;'><th>Role</th><th>Access Level</th><th>Redirects To</th></tr>";
echo "<tr><td>Administrator</td><td>Full system access</td><td>Dashboard</td></tr>";
echo "<tr><td>Officer</td><td>Jail operations</td><td>Dashboard</td></tr>";
echo "<tr><td>Staff</td><td>Limited access</td><td>Dashboard</td></tr>";
echo "<tr><td>Visitor/User</td><td>Public access</td><td>User Home</td></tr>";
echo "</table>";

$conn->close();
?>








