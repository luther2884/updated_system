<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Existing Admin Accounts</title>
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
        .btn { background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 5px; }
        .btn:hover { background-color: #0056b3; }
        .btn-success { background-color: #28a745; }
        .btn-success:hover { background-color: #1e7e34; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Existing Admin Accounts</h1>
        
        <?php
        require_once 'Includes/db.php';

        echo "<h2>📊 Current Status</h2>";
        
        try {
            // Check admins without corresponding user records
            $query = "SELECT a.id, a.full_name, a.email, a.badge_number, a.rank 
                      FROM admins a 
                      LEFT JOIN users u ON LOWER(a.email) = LOWER(u.email) 
                      WHERE u.user_id IS NULL";
            
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                echo "<div class='warning'>⚠️ Found " . $result->num_rows . " admin accounts without corresponding user records:</div>";
                
                echo "<table>";
                echo "<tr><th>Admin ID</th><th>Full Name</th><th>Email</th><th>Badge Number</th><th>Rank</th><th>Action</th></tr>";
                
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['badge_number']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['rank']) . "</td>";
                    echo "<td><a href='?fix=" . $row['id'] . "' class='btn btn-success'>Fix This Account</a></td>";
                    echo "</tr>";
                }
                echo "</table>";
                
                echo "<div class='info'>";
                echo "<h3>🔧 What This Fix Does:</h3>";
                echo "<ul>";
                echo "<li>Creates a corresponding user record in the <code>users</code> table</li>";
                echo "<li>Uses the same email and password as the admin account</li>";
                echo "<li>Sets the role to 'admin' for authentication compatibility</li>";
                echo "<li>Enables forgot password functionality for these accounts</li>";
                echo "</ul>";
                echo "</div>";
                
            } else {
                echo "<div class='success'>✅ All admin accounts have corresponding user records!</div>";
            }
            
            // Handle fix request
            if (isset($_GET['fix'])) {
                $adminId = (int)$_GET['fix'];
                
                // Get admin details
                $adminQuery = "SELECT id, full_name, email, password FROM admins WHERE id = ?";
                $adminStmt = $conn->prepare($adminQuery);
                $adminStmt->bind_param('i', $adminId);
                $adminStmt->execute();
                $adminResult = $adminStmt->get_result();
                
                if ($adminResult->num_rows > 0) {
                    $admin = $adminResult->fetch_assoc();
                    
                    // Check if user already exists
                    $checkQuery = "SELECT user_id FROM users WHERE LOWER(email) = ?";
                    $checkStmt = $conn->prepare($checkQuery);
                    $checkStmt->bind_param('s', $admin['email']);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    
                    if ($checkResult->num_rows === 0) {
                        // Create user record
                        $username = explode('@', $admin['email'])[0];
                        $insertQuery = "INSERT INTO users (fullname, username, email, password, role, is_active) VALUES (?, ?, ?, ?, 'admin', 1)";
                        $insertStmt = $conn->prepare($insertQuery);
                        $insertStmt->bind_param('ssss', $admin['full_name'], $username, $admin['email'], $admin['password']);
                        
                        if ($insertStmt->execute()) {
                            echo "<div class='success'>✅ Successfully created user record for " . htmlspecialchars($admin['full_name']) . " (" . htmlspecialchars($admin['email']) . ")</div>";
                        } else {
                            echo "<div class='error'>❌ Error creating user record: " . $insertStmt->error . "</div>";
                        }
                        
                        $insertStmt->close();
                    } else {
                        echo "<div class='warning'>⚠️ User record already exists for " . htmlspecialchars($admin['email']) . "</div>";
                    }
                    
                    $checkStmt->close();
                } else {
                    echo "<div class='error'>❌ Admin account not found</div>";
                }
                
                $adminStmt->close();
                
                // Redirect to avoid resubmission
                echo "<script>setTimeout(function(){ window.location.href = 'fix_existing_admin_accounts.php'; }, 2000);</script>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <div class="info">
            <h3>🎯 Next Steps</h3>
            <ol>
                <li>Click "Fix This Account" for any admin accounts that need user records</li>
                <li>Test the forgot password functionality with the fixed email addresses</li>
                <li>All future admin account creations will automatically create user records</li>
            </ol>
        </div>
        
        <p>
            <a href="test_db_connection.php" class="btn">Test Database Connection</a>
            <a href="Auth/forgot_password.php" class="btn">Test Forgot Password</a>
        </p>
    </div>
</body>
</html>
