<?php
/**
 * Simple script to add reset_token column to existing users table
 * Run this once to update your existing database
 */

require_once __DIR__ . '/Includes/db.php';

echo "<h2>Adding reset_token column to users table</h2>\n";

try {
    // Check if reset_token column already exists
    $checkColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
    
    if ($checkColumn->num_rows > 0) {
        echo "<p style='color: blue;'>reset_token column already exists. No changes needed.</p>\n";
    } else {
        echo "<p>Adding reset_token column...</p>\n";
        $sql = "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL";
        
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✓ reset_token column added successfully!</p>\n";
        } else {
            echo "<p style='color: red;'>✗ Error adding column: " . $conn->error . "</p>\n";
        }
    }
    
    // Show current table structure
    echo "<h3>Current users table structure:</h3>\n";
    $result = $conn->query("DESCRIBE users");
    if ($result) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    echo "<h3 style='color: green;'>Database update completed!</h3>\n";
    echo "<p>The password reset functionality is now ready to use.</p>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>\n";
}

$conn->close();
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f5f5f5;
}
h2, h3 {
    color: #333;
}
table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}
th {
    background-color: #f0f0f0;
    font-weight: bold;
}
</style>






