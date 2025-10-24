<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Structure Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; background-color: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; background-color: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .btn { background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 5px; }
        .btn:hover { background-color: #0056b3; }
        .btn-success { background-color: #28a745; }
        .btn-success:hover { background-color: #1e7e34; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Structure Check</h1>
        
        <?php
        require_once 'Includes/db.php';

        try {
            // Check if users table exists
            $result = $conn->query("SHOW TABLES LIKE 'users'");
            if ($result->num_rows > 0) {
                echo "<div class='success'>✅ Users table exists</div>";
                
                // Check users table structure
                echo "<h3>📋 Current users table structure:</h3>";
                $result = $conn->query("DESCRIBE users");
                if ($result) {
                    echo "<table>";
                    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
                    $hasResetToken = false;
                    while ($row = $result->fetch_assoc()) {
                        if ($row['Field'] === 'reset_token') {
                            $hasResetToken = true;
                        }
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    if ($hasResetToken) {
                        echo "<div class='success'>✅ reset_token column exists - Password reset functionality should work</div>";
                        echo "<p><strong>Status:</strong> Your database is properly configured for password reset functionality.</p>";
                    } else {
                        echo "<div class='error'>❌ reset_token column is MISSING - This is why forgot password doesn't work!</div>";
                        echo "<div class='warning'>🔧 <strong>Solution:</strong> You need to add the reset_token column to your users table.</div>";
                        echo "<p><a href='add_reset_token_column.php' class='btn btn-success'>🔧 Add reset_token Column Now</a></p>";
                    }
                }
                
                // Check for any password reset related tables
                echo "<h3>🔍 Checking for password reset related tables:</h3>";
                $result = $conn->query("SHOW TABLES");
                $passwordResetTables = [];
                while ($row = $result->fetch_array()) {
                    $tableName = $row[0];
                    if (stripos($tableName, 'password') !== false || 
                        stripos($tableName, 'reset') !== false || 
                        stripos($tableName, 'forgot') !== false) {
                        $passwordResetTables[] = $tableName;
                    }
                }
                
                if (empty($passwordResetTables)) {
                    echo "<div class='info'>ℹ️ No dedicated password reset tables found (this is normal - the system uses the users table)</div>";
                } else {
                    echo "<div class='success'>Found password reset related tables:</div>";
                    foreach ($passwordResetTables as $table) {
                        echo "<p>- " . htmlspecialchars($table) . "</p>";
                    }
                }
                
                // Show sample users data
                echo "<h3>👥 Sample Users Data:</h3>";
                $result = $conn->query("SELECT user_id, username, email, role FROM users LIMIT 5");
                if ($result && $result->num_rows > 0) {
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
                } else {
                    echo "<div class='warning'>⚠️ No users found in the database</div>";
                }
                
            } else {
                echo "<div class='error'>❌ Users table does not exist!</div>";
                echo "<p>You need to create the database schema first.</p>";
                echo "<p><a href='database_schema.sql' class='btn'>📄 View Database Schema</a></p>";
            }
            
            // Show current database name
            $result = $conn->query("SELECT DATABASE() as db_name");
            $dbName = $result->fetch_assoc()['db_name'];
            echo "<h3>📊 Current Database:</h3>";
            echo "<p><strong>Database Name:</strong> " . htmlspecialchars($dbName) . "</p>";
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <hr>
        <h3>🔧 Quick Actions:</h3>
        <p>
            <a href="add_reset_token_column.php" class="btn btn-success">Add reset_token Column</a>
            <a href="Auth/forgot_password.php" class="btn">Test Forgot Password</a>
            <a href="test_forgot_password_fix.html" class="btn">View Test Guide</a>
        </p>
    </div>
</body>
</html>
