<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin Rank Column</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #3498db; background: #d6eaf8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Add Admin Rank Column to Activity Logs</h1>
        
        <?php
        // Try to connect to database
        $configs = [
            ['host' => 'localhost:3307', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
            ['host' => 'localhost:3308', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
            ['host' => 'localhost:3306', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
            ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
            ['host' => '127.0.0.1:3306', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
            ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
        ];

        $conn = null;
        $lastError = '';

        foreach ($configs as $config) {
            try {
                $conn = new mysqli($config['host'], $config['user'], $config['pass'], $config['db']);
                
                if ($conn->connect_error) {
                    $lastError = "Host: {$config['host']}, User: {$config['user']} - " . $conn->connect_error;
                    $conn = null;
                    continue;
                } else {
                    echo "<div class='success'>✅ Connected to database: {$config['host']}</div>";
                    break;
                }
            } catch (Exception $e) {
                $lastError = "Host: {$config['host']}, User: {$config['user']} - " . $e->getMessage();
                $conn = null;
                continue;
            }
        }

        if (!$conn) {
            echo "<div class='error'>❌ Database connection failed. Last error: " . htmlspecialchars($lastError) . "</div>";
            echo "<div class='info'>Please ensure MySQL is running and accessible.</div>";
            exit;
        }

        // Check if activity_logs table exists
        $result = $conn->query("SHOW TABLES LIKE 'activity_logs'");
        if ($result->num_rows == 0) {
            echo "<div class='error'>❌ activity_logs table does not exist. Please run the database setup first.</div>";
            $conn->close();
            exit;
        }

        // Check if admin_rank column exists
        $result = $conn->query("SHOW COLUMNS FROM activity_logs LIKE 'admin_rank'");

        if ($result->num_rows == 0) {
            // Add admin_rank column
            $alterQuery = "ALTER TABLE activity_logs ADD COLUMN admin_rank VARCHAR(100) DEFAULT NULL AFTER admin_badge_number";
            
            if ($conn->query($alterQuery)) {
                echo "<div class='success'>✅ Successfully added 'admin_rank' column to activity_logs table.</div>";
                
                // Add index for better performance
                $indexQuery = "ALTER TABLE activity_logs ADD INDEX idx_admin_rank (admin_rank)";
                if ($conn->query($indexQuery)) {
                    echo "<div class='success'>✅ Successfully added index for admin_rank column.</div>";
                } else {
                    echo "<div class='error'>⚠️ Warning: Could not add index for admin_rank column: " . $conn->error . "</div>";
                }
            } else {
                echo "<div class='error'>❌ Error adding admin_rank column: " . $conn->error . "</div>";
            }
        } else {
            echo "<div class='success'>✅ Column 'admin_rank' already exists in activity_logs table.</div>";
        }

        // Show current table structure
        echo "<h3>Current activity_logs table structure:</h3>";
        $result = $conn->query("DESCRIBE activity_logs");
        echo "<pre>";
        while ($row = $result->fetch_assoc()) {
            echo sprintf("%-20s %-30s %-10s %-10s %-10s %-10s\n", 
                $row['Field'], 
                $row['Type'], 
                $row['Null'], 
                $row['Key'], 
                $row['Default'], 
                $row['Extra']
            );
        }
        echo "</pre>";

        // Check if there are any existing records
        $result = $conn->query("SELECT COUNT(*) as count FROM activity_logs");
        $count = $result->fetch_assoc()['count'];
        echo "<div class='info'>📊 Total activity log records: " . $count . "</div>";

        $conn->close();
        ?>

        <div class="info">
            <h3>Next Steps:</h3>
            <ol>
                <li>Test the activity logging system by performing some actions in the system</li>
                <li>Check the dashboard for the "Recent Activities" section</li>
                <li>Visit the Activity Log page to see the full activity history</li>
                <li>Verify that admin photos, names, and ranks are displayed correctly</li>
            </ol>
        </div>
    </div>
</body>
</html>
