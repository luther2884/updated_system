<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Sample Activities</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #3498db; background: #d6eaf8; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .btn { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Add Sample Activity Data</h1>
        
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
            exit;
        }

        // Check if activity_logs table exists
        $result = $conn->query("SHOW TABLES LIKE 'activity_logs'");
        if ($result->num_rows == 0) {
            echo "<div class='error'>❌ activity_logs table does not exist. Please run the database setup first.</div>";
            $conn->close();
            exit;
        }

        // Check if table has admin_rank column
        $result = $conn->query("SHOW COLUMNS FROM activity_logs LIKE 'admin_rank'");
        $hasAdminRank = $result->num_rows > 0;

        // Sample activity data
        $sampleActivities = [
            [
                'admin_id' => 1,
                'admin_full_name' => 'SPO1 John Reyes',
                'admin_badge_number' => 'PNP-2025-0911',
                'admin_rank' => 'Senior Police Officer 1',
                'admin_photo' => '/uploads/admins/john_reyes.jpg',
                'action_type' => 'Booking',
                'description' => 'Created new booking for inmate: Juan Dela Cruz',
                'module' => 'Booking',
                'related_id' => 1,
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ],
            [
                'admin_id' => 2,
                'admin_full_name' => 'PO3 Maria Santos',
                'admin_badge_number' => 'PNP-2025-0912',
                'admin_rank' => 'Police Officer 3',
                'admin_photo' => '/uploads/admins/maria_santos.jpg',
                'action_type' => 'Inmate Management',
                'description' => 'Updated inmate details for: Pedro Reyes',
                'module' => 'InmateManagement',
                'related_id' => 2,
                'ip_address' => '192.168.1.101',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ],
            [
                'admin_id' => 1,
                'admin_full_name' => 'SPO1 John Reyes',
                'admin_badge_number' => 'PNP-2025-0911',
                'admin_rank' => 'Senior Police Officer 1',
                'admin_photo' => '/uploads/admins/john_reyes.jpg',
                'action_type' => 'Status Updated',
                'description' => 'Changed status of inmate: Maria Santos from Active to Released',
                'module' => 'InmateManagement',
                'related_id' => 3,
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ],
            [
                'admin_id' => 3,
                'admin_full_name' => 'PO2 Carlos Mendoza',
                'admin_badge_number' => 'PNP-2025-0913',
                'admin_rank' => 'Police Officer 2',
                'admin_photo' => '/uploads/admins/carlos_mendoza.jpg',
                'action_type' => 'Booking',
                'description' => 'Archived booking record for: Ana Cruz',
                'module' => 'Booking',
                'related_id' => 4,
                'ip_address' => '192.168.1.102',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ],
            [
                'admin_id' => 2,
                'admin_full_name' => 'PO3 Maria Santos',
                'admin_badge_number' => 'PNP-2025-0912',
                'admin_rank' => 'Police Officer 3',
                'admin_photo' => '/uploads/admins/maria_santos.jpg',
                'action_type' => 'Login',
                'description' => 'Logged into the system',
                'module' => 'Auth',
                'related_id' => 0,
                'ip_address' => '192.168.1.101',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]
        ];

        // Insert sample activities
        $inserted = 0;
        $errors = 0;

        foreach ($sampleActivities as $activity) {
            try {
                if ($hasAdminRank) {
                    $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_rank, admin_photo, action_type, description, module, related_id, ip_address, user_agent, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? MINUTE)";
                    $stmt = $conn->prepare($query);
                    $minutesAgo = rand(5, 120); // Random time between 5 minutes and 2 hours ago
                    $stmt->bind_param('isssssssissi', 
                        $activity['admin_id'], 
                        $activity['admin_full_name'], 
                        $activity['admin_badge_number'], 
                        $activity['admin_rank'], 
                        $activity['admin_photo'], 
                        $activity['action_type'], 
                        $activity['description'], 
                        $activity['module'], 
                        $activity['related_id'], 
                        $activity['ip_address'], 
                        $activity['user_agent'],
                        $minutesAgo
                    );
                } else {
                    $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_photo, action_type, description, module, related_id, ip_address, user_agent, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? MINUTE)";
                    $stmt = $conn->prepare($query);
                    $minutesAgo = rand(5, 120); // Random time between 5 minutes and 2 hours ago
                    $stmt->bind_param('isssssssisi', 
                        $activity['admin_id'], 
                        $activity['admin_full_name'], 
                        $activity['admin_badge_number'], 
                        $activity['admin_photo'], 
                        $activity['action_type'], 
                        $activity['description'], 
                        $activity['module'], 
                        $activity['related_id'], 
                        $activity['ip_address'], 
                        $activity['user_agent'],
                        $minutesAgo
                    );
                }
                
                if ($stmt->execute()) {
                    $inserted++;
                } else {
                    $errors++;
                    echo "<div class='error'>❌ Error inserting activity: " . $stmt->error . "</div>";
                }
                $stmt->close();
            } catch (Exception $e) {
                $errors++;
                echo "<div class='error'>❌ Exception inserting activity: " . $e->getMessage() . "</div>";
            }
        }

        echo "<div class='success'>✅ Successfully inserted {$inserted} sample activities</div>";
        if ($errors > 0) {
            echo "<div class='error'>❌ Failed to insert {$errors} activities</div>";
        }

        // Show current activity count
        $result = $conn->query("SELECT COUNT(*) as count FROM activity_logs");
        $count = $result->fetch_assoc()['count'];
        echo "<div class='info'>📊 Total activity log records: " . $count . "</div>";

        $conn->close();
        ?>

        <div class="info">
            <h3>Next Steps:</h3>
            <ol>
                <li>Go to the Dashboard to see the "Recent Activities" section</li>
                <li>Click "View All Activities" to see the full activity log</li>
                <li>Test the filtering and search functionality</li>
                <li>Verify that admin photos, names, and ranks are displayed correctly</li>
            </ol>
        </div>

        <div style="margin-top: 20px;">
            <a href="Dashboard/dashboard.php" class="btn">Go to Dashboard</a>
            <a href="ActivityLog/activity_log.php" class="btn">View Activity Log</a>
            <a href="Analytics/analytics_content.php" class="btn">Go to Analytics</a>
        </div>
    </div>
</body>
</html>
