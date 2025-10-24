<?php
// Migration script to create authorized_visitors table
session_start();

// Simple authentication check
if (!isset($_SESSION['username'])) {
    echo "<h2>Access Denied</h2>";
    echo "<p>Please <a href='../Auth/login.php'>login</a> first to run this migration.</p>";
    exit;
}

require_once 'Includes/db.php';

echo "<h2>Authorized Visitors Table Migration</h2>";

try {
    // Check if table already exists
    $checkTable = $conn->query("SHOW TABLES LIKE 'authorized_visitors'");
    $tableExists = $checkTable && $checkTable->num_rows > 0;
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ Authorized visitors table already exists.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Creating authorized_visitors table...</p>";
        
        $sql = "CREATE TABLE IF NOT EXISTS authorized_visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            inmate_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            middle_name VARCHAR(50) DEFAULT NULL,
            last_name VARCHAR(50) NOT NULL,
            relationship VARCHAR(100) NOT NULL,
            email VARCHAR(100) DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            date_authorized DATE DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
            INDEX idx_inmate_id (inmate_id),
            INDEX idx_full_name (first_name, last_name),
            UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>✅ Authorized visitors table created successfully!</p>";
            echo "<p>You can now use the authorized visitors functionality in the inmate management system.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating table: " . $conn->error . "</p>";
        }
    }
    
    // Show current table structure
    echo "<h3>Authorized Visitors Table Structure:</h3>";
    $result = $conn->query("DESCRIBE authorized_visitors");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch_assoc()) {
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
    }
    
    echo "<p><a href='../Dashboard/dashboard.php'>← Back to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin-top: 10px; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
