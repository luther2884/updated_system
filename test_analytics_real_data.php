<?php
// Test Analytics with Real Database Data
session_start();
if (!isset($_SESSION['username'])) {
    echo "Please login first to test the analytics.";
    exit;
}

echo "<h2>Analytics Real Data Test</h2>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .test-section{border:1px solid #ddd;padding:15px;margin:10px 0;border-radius:5px;} .success{background:#d4edda;border-color:#c3e6cb;} .error{background:#f8d7da;border-color:#f5c6cb;} pre{background:#f8f9fa;padding:10px;border-radius:3px;overflow-x:auto;}</style>";

require_once 'Includes/db.php';

// Test 1: Inmate Population Analytics
echo "<div class='test-section'>";
echo "<h3>1. Inmate Population Analytics (FROM INMATES TABLE)</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
    $totalInmates = $result->fetch_assoc()['total'];
    echo "<p><strong>Total Inmates:</strong> $totalInmates</p>";
    
    $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
    echo "<p><strong>Gender Distribution:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['gender']}: {$row['count']}</li>";
    }
    echo "</ul>";
    
    $result = $conn->query("SELECT crime, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND crime IS NOT NULL AND crime != '' GROUP BY crime ORDER BY count DESC LIMIT 5");
    echo "<p><strong>Top Crimes:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['crime']}: {$row['count']}</li>";
    }
    echo "</ul>";
    
    echo "<div class='success'>✅ Inmate Population Analytics working</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 2: Prison Crime Analytics
echo "<div class='test-section'>";
echo "<h3>2. Prison Crime Analytics (FROM BOOKINGS TABLE)</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE status != 'Archived'");
    $totalBookings = $result->fetch_assoc()['total'];
    echo "<p><strong>Total Bookings:</strong> $totalBookings</p>";
    
    $result = $conn->query("SELECT charge as crime, COUNT(*) as count FROM bookings WHERE status != 'Archived' AND charge IS NOT NULL AND charge != '' GROUP BY charge ORDER BY count DESC LIMIT 5");
    echo "<p><strong>Top Charges:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['crime']}: {$row['count']}</li>";
    }
    echo "</ul>";
    
    $result = $conn->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
    echo "<p><strong>Booking Status:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['status']}: {$row['count']}</li>";
    }
    echo "</ul>";
    
    echo "<div class='success'>✅ Prison Crime Analytics working</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 3: Health Condition Trends Analytics
echo "<div class='test-section'>";
echo "<h3>3. Health Condition Trends Analytics (FROM MEDICAL_RECORDS TABLE)</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as total FROM medical_records");
    $totalRecords = $result->fetch_assoc()['total'];
    echo "<p><strong>Total Medical Records:</strong> $totalRecords</p>";
    
    $result = $conn->query("SELECT record_type, COUNT(*) as count FROM medical_records GROUP BY record_type ORDER BY count DESC");
    echo "<p><strong>Record Types:</strong></p><ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['record_type']}: {$row['count']}</li>";
    }
    echo "</ul>";
    
    $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as active_cases FROM medical_records WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $activeCases = $result->fetch_assoc()['active_cases'];
    echo "<p><strong>Active Medical Cases (30 days):</strong> $activeCases</p>";
    
    echo "<div class='success'>✅ Health Condition Trends Analytics working</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 4: API Endpoints
echo "<div class='test-section'>";
echo "<h3>4. API Endpoints Test</h3>";
try {
    $url = "http://localhost/updated-system-main/Analytics/api.php?action=get_kpi_summary";
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    if ($data && $data['success']) {
        echo "<p><strong>KPI Summary API:</strong> Working</p>";
        echo "<pre>" . json_encode($data['kpis'], JSON_PRETTY_PRINT) . "</pre>";
    } else {
        echo "<p><strong>KPI Summary API:</strong> Failed</p>";
        echo "<pre>$response</pre>";
    }
    
    $url = "http://localhost/updated-system-main/Analytics/api.php?action=get_inmate_trends";
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    if ($data && $data['success']) {
        echo "<p><strong>Inmate Trends API:</strong> Working</p>";
    } else {
        echo "<p><strong>Inmate Trends API:</strong> Failed</p>";
        echo "<pre>$response</pre>";
    }
    
    echo "<div class='success'>✅ API Endpoints tested</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ API Error: " . $e->getMessage() . "</div>";
}
echo "</div>";

echo "<h3>Summary</h3>";
echo "<p>If all tests show ✅, your analytics should be working with real data from your database!</p>";
echo "<p><a href='../Analytics/analytics_content.php'>Go to Analytics Dashboard</a></p>";
?>
