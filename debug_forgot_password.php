<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Forgot Password</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; background-color: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; background-color: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; background-color: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; background-color: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .code { background-color: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; margin: 10px 0; }
        .test-form { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
        input[type="text"] { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; }
        button { background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Forgot Password Issue</h1>
        
        <?php
        require_once 'Includes/db.php';
        
        echo "<h2>📊 Database Connection Status</h2>";
        if ($conn) {
            echo "<div class='success'>✅ Database connected successfully</div>";
            
            // Get database name
            $result = $conn->query("SELECT DATABASE() as db_name");
            $dbName = $result->fetch_assoc()['db_name'];
            echo "<p><strong>Database:</strong> " . htmlspecialchars($dbName) . "</p>";
        } else {
            echo "<div class='error'>❌ Database connection failed</div>";
            exit;
        }
        
        echo "<h2>👥 All Users in Database</h2>";
        $result = $conn->query("SELECT user_id, username, email, role FROM users");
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
            echo "<div class='error'>❌ No users found in database!</div>";
        }
        
        echo "<h2>🔧 Test Forgot Password Query</h2>";
        ?>
        
        <div class="test-form">
            <h3>Test the exact query used by forgot_password.php</h3>
            <form method="POST">
                <label>Enter email or username to test:</label>
                <input type="text" name="test_input" placeholder="Enter email or username" value="rtulfo56@gmail.com">
                <button type="submit" name="test_query">Test Query</button>
            </form>
        </div>
        
        <?php
        if (isset($_POST['test_query'])) {
            $testInput = strtolower(trim($_POST['test_input']));
            echo "<div class='info'>";
            echo "<h3>🧪 Testing with input: '" . htmlspecialchars($testInput) . "'</h3>";
            
            // Test the exact query from forgot_password.php
            $sql = "SELECT * FROM users WHERE LOWER(username) = ? OR LOWER(email) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $testInput, $testInput);
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "<p><strong>Query:</strong> <code>SELECT * FROM users WHERE LOWER(username) = '$testInput' OR LOWER(email) = '$testInput'</code></p>";
            echo "<p><strong>Results found:</strong> " . $result->num_rows . "</p>";
            
            if ($result->num_rows > 0) {
                echo "<div class='success'>✅ Query found matching user(s):</div>";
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
                echo "<div class='error'>❌ No matching users found</div>";
                
                // Let's check what's actually in the database
                echo "<h4>🔍 Let's check what's similar in the database:</h4>";
                
                // Check for similar usernames
                $similarSql = "SELECT username, email FROM users WHERE username LIKE ? OR email LIKE ?";
                $likePattern = "%" . $testInput . "%";
                $stmt = $conn->prepare($similarSql);
                $stmt->bind_param("ss", $likePattern, $likePattern);
                $stmt->execute();
                $similarResult = $stmt->get_result();
                
                if ($similarResult->num_rows > 0) {
                    echo "<p><strong>Similar entries found:</strong></p>";
                    echo "<table>";
                    echo "<tr><th>Username</th><th>Email</th></tr>";
                    while ($row = $similarResult->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['email'] ?: 'NULL') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No similar entries found either.</p>";
                }
            }
            echo "</div>";
        }
        
        echo "<h2>🔍 Database Table Structure</h2>";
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
            
            if (!$hasResetToken) {
                echo "<div class='warning'>⚠️ reset_token column is missing! <a href='add_reset_token_column.php'>Add it now</a></div>";
            }
        }
        ?>
        
        <div class="info">
            <h3>🎯 Next Steps</h3>
            <ol>
                <li>Check if the email/username you're testing actually exists in the database above</li>
                <li>If it doesn't exist, you need to create a user account first</li>
                <li>If it exists but the query fails, there might be a data format issue</li>
                <li>Make sure the reset_token column exists</li>
            </ol>
        </div>
    </div>
</body>
</html>
