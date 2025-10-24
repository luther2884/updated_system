<?php
// TEST EMERGENCY CONTACT COLUMNS - Check if emergency contact columns exist
echo "<h1>🔍 TESTING EMERGENCY CONTACT COLUMNS</h1>";

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "jailmanagement_system";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "<div style='background: #ffebee; padding: 20px; border: 2px solid #f44336; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🔧 CHECKING DATABASE STRUCTURE...</h2>";
    
    // Step 1: Check if bookings table exists
    echo "<h3>Step 1: Checking Bookings Table</h3>";
    
    $tableCheck = $conn->query("SHOW TABLES LIKE 'bookings'");
    if (!$tableCheck || $tableCheck->num_rows == 0) {
        echo "<p style='color: red;'>❌ Bookings table does not exist!</p>";
        exit;
    } else {
        echo "<p style='color: green;'>✅ Bookings table exists</p>";
    }
    
    // Step 2: Check emergency contact columns
    echo "<h3>Step 2: Checking Emergency Contact Columns</h3>";
    
    $columnsQuery = "SHOW COLUMNS FROM bookings LIKE 'emergency_%'";
    $columnsResult = $conn->query($columnsQuery);
    
    if ($columnsResult && $columnsResult->num_rows > 0) {
        echo "<p style='color: green;'>✅ Emergency contact columns exist:</p>";
        echo "<ul>";
        while ($column = $columnsResult->fetch_assoc()) {
            echo "<li><strong>" . $column['Field'] . "</strong> - " . $column['Type'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>❌ Emergency contact columns do NOT exist!</p>";
        echo "<p>This is the problem! The emergency contact columns are missing from the bookings table.</p>";
    }
    
    // Step 3: Check all columns in bookings table
    echo "<h3>Step 3: All Columns in Bookings Table</h3>";
    
    $allColumnsQuery = "SHOW COLUMNS FROM bookings";
    $allColumnsResult = $conn->query($allColumnsQuery);
    
    if ($allColumnsResult && $allColumnsResult->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($column = $allColumnsResult->fetch_assoc()) {
            $isEmergency = strpos($column['Field'], 'emergency_') === 0;
            $rowStyle = $isEmergency ? "background-color: #e8f5e8;" : "";
            echo "<tr style='$rowStyle'>";
            echo "<td><strong>" . $column['Field'] . "</strong></td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "<td>" . $column['Default'] . "</td>";
            echo "<td>" . $column['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Step 4: Test data retrieval
    echo "<h3>Step 4: Testing Data Retrieval</h3>";
    
    $testQuery = "SELECT booking_id, emergency_last_name, emergency_first_name, emergency_middle_name, emergency_email, emergency_phone, emergency_relationship FROM bookings LIMIT 5";
    $testResult = $conn->query($testQuery);
    
    if ($testResult && $testResult->num_rows > 0) {
        echo "<p style='color: green;'>✅ Sample emergency contact data:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Booking ID</th><th>Last Name</th><th>First Name</th><th>Middle Name</th><th>Email</th><th>Phone</th><th>Relationship</th></tr>";
        
        while ($row = $testResult->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['booking_id'] . "</td>";
            echo "<td>" . ($row['emergency_last_name'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['emergency_first_name'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['emergency_middle_name'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['emergency_email'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['emergency_phone'] ?: 'NULL') . "</td>";
            echo "<td>" . ($row['emergency_relationship'] ?: 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No emergency contact data found in bookings table</p>";
    }
    
    echo "</div>";
    
    if ($columnsResult && $columnsResult->num_rows == 0) {
        echo "<div style='background: #fff3cd; padding: 20px; border: 2px solid #ffc107; border-radius: 8px; margin: 20px 0;'>";
        echo "<h2>🚨 PROBLEM IDENTIFIED!</h2>";
        echo "<p><strong>The emergency contact columns are missing from the bookings table!</strong></p>";
        echo "<p>This is why the emergency contact data is not being displayed when editing/viewing bookings.</p>";
        echo "<p><strong>Solution:</strong> Run the emergency contact migration script to add the missing columns.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #e8f5e8; padding: 20px; border: 2px solid #4caf50; border-radius: 8px; margin: 20px 0;'>";
        echo "<h2>✅ EMERGENCY CONTACT COLUMNS EXIST</h2>";
        echo "<p>The emergency contact columns are present in the database.</p>";
        echo "<p>If the data is still not showing, the issue might be in the JavaScript or API response handling.</p>";
        echo "</div>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
h1 { color: #d32f2f; text-align: center; }
h2 { color: #1976d2; }
h3 { color: #388e3c; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
