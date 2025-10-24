<?php
/**
 * Test Staff Management Ordering
 * This script tests if staff records are ordered correctly (newest first)
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Staff Management Ordering</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

echo "<h1>Test Staff Management Ordering</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Test the new ordering query
echo "<h2>Testing New Ordering Query:</h2>";

$sql = "
    SELECT s.*, 
           ROW_NUMBER() OVER (ORDER BY s.created_at ASC) AS sequential_number
    FROM staff s
    ORDER BY s.created_at DESC
    LIMIT 10
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<div class='success'>✅ Query executed successfully</div>";
    
    echo "<h3>Staff Records (Newest First):</h3>";
    echo "<table>";
    echo "<tr><th>Seq #</th><th>Staff ID</th><th>Full Name</th><th>Badge Number</th><th>Position</th><th>Email</th><th>Phone</th><th>Created At</th></tr>";
    
    $dates = [];
    $numbers = [];
    
    while ($row = $result->fetch_assoc()) {
        $dates[] = $row['created_at'];
        $numbers[] = $row['sequential_number'];
        
        echo "<tr>";
        echo "<td>{$row['sequential_number']}</td>";
        echo "<td>{$row['staff_id']}</td>";
        echo "<td>{$row['full_name']}</td>";
        echo "<td>{$row['badge_number']}</td>";
        echo "<td>{$row['position']}</td>";
        echo "<td>{$row['email']}</td>";
        echo "<td>{$row['phone']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if records are ordered by date (newest first)
    $isDateOrdered = true;
    for ($i = 1; $i < count($dates); $i++) {
        if (strtotime($dates[$i-1]) < strtotime($dates[$i])) {
            $isDateOrdered = false;
            break;
        }
    }
    
    // Check if numbers are in ascending order (oldest = 1, newest = highest)
    $isNumberOrdered = true;
    for ($i = 1; $i < count($numbers); $i++) {
        if ($numbers[$i-1] <= $numbers[$i]) {
            $isNumberOrdered = false;
            break;
        }
    }
    
    if ($isDateOrdered) {
        echo "<div class='success'>✅ Records are properly ordered (newest first)</div>";
    } else {
        echo "<div class='error'>❌ Records are not properly ordered by date</div>";
    }
    
    if ($isNumberOrdered) {
        echo "<div class='success'>✅ Sequential numbers are correctly ordered (newest has highest number)</div>";
    } else {
        echo "<div class='error'>❌ Sequential numbers are not correctly ordered</div>";
    }
    
    // Show the numbering pattern
    echo "<h4>Numbering Pattern:</h4>";
    echo "<p>First record (newest): No. {$numbers[0]} - {$dates[0]}</p>";
    if (count($numbers) > 1) {
        echo "<p>Last record (oldest): No. {$numbers[count($numbers)-1]} - {$dates[count($dates)-1]}</p>";
    }
    echo "<p><strong>Total records shown:</strong> " . count($numbers) . "</p>";
    echo "<p><strong>Numbering logic:</strong> Oldest record = No. 1, Newest record = No. " . max($numbers) . "</p>";
    
} else {
    echo "<div class='warning'>⚠️ No staff records found</div>";
}

// Test the API endpoint
echo "<h2>Testing API Endpoint:</h2>";

// Simulate the API call
$_GET['action'] = 'staff';
ob_start();
include __DIR__ . '/StaffManagement/api.php';
$apiOutput = ob_get_clean();

$apiData = json_decode($apiOutput, true);

if ($apiData && $apiData['success']) {
    echo "<div class='success'>✅ API endpoint working correctly</div>";
    echo "<p>Found " . count($apiData['data']) . " staff records</p>";
    
    if (count($apiData['data']) > 0) {
        $firstRecord = $apiData['data'][0];
        echo "<p><strong>First record (should be newest):</strong> {$firstRecord['full_name']} - {$firstRecord['created_at']}</p>";
    }
} else {
    echo "<div class='error'>❌ API endpoint failed</div>";
    echo "<pre>" . htmlspecialchars($apiOutput) . "</pre>";
}

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='StaffManagement/staff_content.php'>Check Staff Management Page</a></li>";
echo "<li><a href='Admin/create_admin_account.php'>Create New Admin Account</a></li>";
echo "<li><a href='sync_admins_to_staff.php'>Sync Existing Admins</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>
