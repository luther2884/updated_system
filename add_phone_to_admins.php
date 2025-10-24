<?php
/**
 * Add phone column to admins table
 */

require_once __DIR__ . '/Includes/db.php';

echo "<h2>Adding Phone Column to Admins Table</h2>";

try {
    // Check if phone column already exists
    $checkQuery = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'admins' 
                   AND COLUMN_NAME = 'phone'";
    
    $result = $conn->query($checkQuery);
    $exists = $result->fetch_assoc()['count'] > 0;
    
    if (!$exists) {
        // Add phone column
        $addColumn = "ALTER TABLE admins ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email";
        
        if ($conn->query($addColumn)) {
            echo "<p style='color: green;'>✓ Phone column added successfully</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding phone column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>- Phone column already exists</p>";
    }
    
    // Show updated table structure
    echo "<h3>Updated Admins Table Structure:</h3>";
    $columns = $conn->query("DESCRIBE admins");
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($col = $columns->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "<td>{$col['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Migration Complete!</h3>";
    echo "<p style='color: green; font-weight: bold;'>✓ Admins table updated successfully.</p>";
    echo "<p><a href='Admin/create_admin_account.php'>Go to Create Admin Account</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>
