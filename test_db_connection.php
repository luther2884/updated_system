<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; background-color: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔌 Database Connection Test</h1>
        
        <?php
        echo "<h2>Testing Database Connection</h2>";
        
        try {
            require_once 'Includes/db.php';
            
            if ($conn) {
                echo "<div class='success'>✅ Database connection successful!</div>";
                
                // Get database name
                $result = $conn->query("SELECT DATABASE() as db_name");
                $dbName = $result->fetch_assoc()['db_name'];
                echo "<p><strong>Connected to database:</strong> " . htmlspecialchars($dbName) . "</p>";
                
                // Check if users table exists
                $result = $conn->query("SHOW TABLES LIKE 'users'");
                if ($result->num_rows > 0) {
                    echo "<div class='success'>✅ Users table exists</div>";
                    
                    // Show users
                    $result = $conn->query("SELECT user_id, username, email, role FROM users LIMIT 10");
                    if ($result && $result->num_rows > 0) {
                        echo "<h3>👥 Users in database:</h3>";
                        echo "<table>";
                        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['email'] ?: 'NULL') . "</td>";
                            echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        
                        // Test the specific email
                        echo "<h3>🧪 Testing specific email: rtulfo56@gmail.com</h3>";
                        $testEmail = "rtulfo56@gmail.com";
                        $sql = "SELECT * FROM users WHERE LOWER(username) = ? OR LOWER(email) = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("ss", $testEmail, $testEmail);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            echo "<div class='success'>✅ Found user with email/username: $testEmail</div>";
                        } else {
                            echo "<div class='error'>❌ No user found with email/username: $testEmail</div>";
                            echo "<p>This explains why the forgot password is showing 'No account found with this email.'</p>";
                        }
                        
                    } else {
                        echo "<div class='error'>❌ No users found in database</div>";
                    }
                } else {
                    echo "<div class='error'>❌ Users table does not exist</div>";
                }
                
            } else {
                echo "<div class='error'>❌ Database connection failed</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <div class="info">
            <h3>🎯 Next Steps</h3>
            <p>If the email <code>rtulfo56@gmail.com</code> is not found in the database above, you have two options:</p>
            <ol>
                <li><strong>Create a new user account</strong> with that email</li>
                <li><strong>Use an existing email/username</strong> from the list above</li>
            </ol>
            <p><a href="Auth/signup.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Create New Account</a></p>
        </div>
    </div>
</body>
</html>