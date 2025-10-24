<?php
// Emergency Contact Migration Script
session_start();

// Simple authentication check
if (!isset($_SESSION['username'])) {
    echo "<h2>Access Denied</h2>";
    echo "<p>Please <a href='../Auth/login.php'>login</a> first to run this migration.</p>";
    exit;
}

require_once 'Includes/db.php';

echo "<h2>Emergency Contact Migration</h2>";

try {
    // Check if columns already exist
    $checkColumns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
    $hasEmergencyColumns = $checkColumns && $checkColumns->num_rows > 0;
    
    if ($hasEmergencyColumns) {
        echo "<p style='color: green;'>✅ Emergency contact columns already exist in the bookings table.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Adding emergency contact columns to bookings table...</p>";
        
        $sql = "ALTER TABLE bookings 
                ADD COLUMN emergency_last_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_first_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_middle_name VARCHAR(50) NOT NULL DEFAULT '',
                ADD COLUMN emergency_email VARCHAR(100) NOT NULL DEFAULT '',
                ADD COLUMN emergency_phone VARCHAR(20) NOT NULL DEFAULT '',
                ADD COLUMN emergency_relationship VARCHAR(50) NOT NULL DEFAULT ''";
        
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>✅ Emergency contact fields added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding emergency contact fields: " . $conn->error . "</p>";
        }
    }
    
    // Test the inmate API
    echo "<h3>Testing Inmate API</h3>";
    $testInmateId = 1;
    
    // Test API endpoint
    $apiUrl = "api.php?action=inmate_full&inmate_id=$testInmateId";
    echo "<p>API URL: <a href='$apiUrl' target='_blank'>$apiUrl</a></p>";
    
    // Test JavaScript
    echo "<h3>Testing JavaScript API Call</h3>";
    echo "<button onclick='testInmateAPI()'>Test Inmate Details API</button>";
    echo "<div id='apiResult'></div>";
    
    echo "<p><a href='../Dashboard/dashboard.php'>← Back to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>

<script>
async function testInmateAPI() {
    const resultDiv = document.getElementById('apiResult');
    resultDiv.innerHTML = 'Testing API call...';
    
    try {
        const response = await fetch('api.php?action=inmate_full&inmate_id=1');
        const data = await response.json();
        
        if (data.success) {
            resultDiv.innerHTML = `
                <div style="color: green; margin-top: 10px;">
                    ✅ API call successful!<br>
                    <strong>Inmate:</strong> ${data.inmate.first_name} ${data.inmate.last_name}<br>
                    <strong>Emergency Contact:</strong> ${Object.keys(data.emergency_contact).length > 0 ? 'Available' : 'Not available'}
                </div>
            `;
        } else {
            resultDiv.innerHTML = `<div style="color: red; margin-top: 10px;">❌ API call failed: ${data.message}</div>`;
        }
    } catch (error) {
        resultDiv.innerHTML = `<div style="color: red; margin-top: 10px;">❌ Network error: ${error.message}</div>`;
    }
}
</script>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
button { padding: 10px 20px; background-color: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
button:hover { background-color: #2980b9; }
</style>
