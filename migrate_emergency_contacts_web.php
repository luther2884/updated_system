<?php
// Web-based migration script to add emergency contact fields
session_start();

// Simple authentication check
if (!isset($_SESSION['username'])) {
    echo "<h2>Access Denied</h2>";
    echo "<p>Please <a href='../Auth/login.php'>login</a> first to run this migration.</p>";
    exit;
}

require_once 'Includes/db.php';

echo "<h2>Emergency Contact Fields Migration</h2>";

try {
    // Check if columns already exist
    $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
    $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;
    
    if ($has_emergency_columns) {
        echo "<p style='color: green;'>✅ Emergency contact columns already exist in the bookings table.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Adding emergency contact columns to bookings table...</p>";
        
        // Add emergency contact fields
        $sql = "ALTER TABLE bookings 
                ADD COLUMN emergency_last_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_first_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_middle_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_email VARCHAR(100) NOT NULL DEFAULT '',
                ADD COLUMN emergency_phone VARCHAR(20) NOT NULL DEFAULT '',
                ADD COLUMN emergency_relationship VARCHAR(50) NOT NULL DEFAULT ''";
        
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>✅ Emergency contact fields added successfully!</p>";
            echo "<p>You can now use the emergency contact functionality in the booking form.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding emergency contact fields: " . $conn->error . "</p>";
        }
    }
    
    // Show current table structure
    echo "<h3>Current Bookings Table Structure:</h3>";
    $result = $conn->query("DESCRIBE bookings");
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
