<?php
// Web-accessible script to add admin_rank column to activity_logs table
require_once __DIR__ . '/../Includes/db.php';

echo "<h2>Adding admin_rank column to activity_logs table...</h2>";

try {
    // Check if column already exists
    $checkQuery = "SHOW COLUMNS FROM activity_logs LIKE 'admin_rank'";
    $checkResult = $conn->query($checkQuery);
    
    if ($checkResult->num_rows > 0) {
        echo "<p style='color: green;'>✅ Column 'admin_rank' already exists in activity_logs table.</p>";
    } else {
        // Add the admin_rank column
        $alterQuery = "ALTER TABLE activity_logs ADD COLUMN admin_rank VARCHAR(100) DEFAULT NULL AFTER admin_badge_number";
        
        if ($conn->query($alterQuery)) {
            echo "<p style='color: green;'>✅ Successfully added 'admin_rank' column to activity_logs table.</p>";
            
            // Add index for better performance
            $indexQuery = "ALTER TABLE activity_logs ADD INDEX idx_admin_rank (admin_rank)";
            if ($conn->query($indexQuery)) {
                echo "<p style='color: green;'>✅ Successfully added index for 'admin_rank' column.</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Column added but failed to create index: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Error adding column: " . $conn->error . "</p>";
        }
    }
    
    // Show current table structure
    echo "<h3>Current activity_logs table structure:</h3>";
    $structureQuery = "DESCRIBE activity_logs";
    $structureResult = $conn->query($structureQuery);
    
    if ($structureResult) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($row = $structureResult->fetch_assoc()) {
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
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='../Dashboard/edit-profile.php'>← Back to Edit Profile</a></p>";
?>

















