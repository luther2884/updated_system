<?php
// MySQL Password Reset Script
echo "<h2>MySQL Password Reset</h2>";

// Try to connect without specifying database first
try {
    echo "<p>Attempting to connect to MySQL without specifying database...</p>";
    $conn = new mysqli("localhost:3306", "root", "");
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>❌ Cannot connect: " . $conn->connect_error . "</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Connected to MySQL successfully!</p>";
    
    // Check for existing databases
    $result = $conn->query("SHOW DATABASES");
    if ($result) {
        echo "<p>📋 Existing databases:</p><ul>";
        while ($row = $result->fetch_array()) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";
    }
    
    // Create database if it doesn't exist
    $dbExists = false;
    $result = $conn->query("SHOW DATABASES LIKE 'jailmanagement_system'");
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Database 'jailmanagement_system' already exists</p>";
        $dbExists = true;
    } else {
        echo "<p>Creating database 'jailmanagement_system'...</p>";
        if ($conn->query("CREATE DATABASE jailmanagement_system")) {
            echo "<p style='color: green;'>✅ Database created successfully!</p>";
            $dbExists = true;
        } else {
            echo "<p style='color: red;'>❌ Error creating database: " . $conn->error . "</p>";
        }
    }
    
    if ($dbExists) {
        echo "<p>🎉 Your MySQL setup is working! The system should now connect properly.</p>";
        echo "<p><strong>Next steps:</strong></p>";
        echo "<ol>";
        echo "<li>Import the database schema: <code>database_schema.sql</code></li>";
        echo "<li>Test your login page</li>";
        echo "</ol>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<h3>Alternative Solutions:</h3>";
    echo "<ol>";
    echo "<li><strong>Check XAMPP Control Panel:</strong> Make sure MySQL service is running</li>";
    echo "<li><strong>Reset XAMPP MySQL:</strong> In XAMPP Control Panel, click 'Admin' next to MySQL to open phpMyAdmin</li>";
    echo "<li><strong>Change MySQL Password:</strong> Use phpMyAdmin to set/change the root password</li>";
    echo "<li><strong>Reinstall XAMPP:</strong> If all else fails, backup your project and reinstall XAMPP</li>";
    echo "</ol>";
}
?>



