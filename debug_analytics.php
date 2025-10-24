<?php
// Debug Analytics - Check what's happening
session_start();
if (!isset($_SESSION['username'])) {
    echo "Please login first.";
    exit;
}

echo "<h2>Analytics Debug Page</h2>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .debug-section{border:1px solid #ddd;padding:15px;margin:10px 0;border-radius:5px;} .success{background:#d4edda;border-color:#c3e6cb;} .error{background:#f8d7da;border-color:#f5c6cb;} pre{background:#f8f9fa;padding:10px;border-radius:3px;overflow-x:auto;}</style>";

// Check 1: Database Connection
echo "<div class='debug-section'>";
echo "<h3>1. Database Connection Test</h3>";
try {
    require_once 'Includes/db.php';
    echo "<div class='success'>✅ Database connection successful</div>";
    
    // Test basic query
    $result = $conn->query("SELECT COUNT(*) as count FROM inmates");
    $count = $result->fetch_assoc()['count'];
    echo "<p>Total inmates in database: $count</p>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Database error: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Check 2: API Endpoints
echo "<div class='debug-section'>";
echo "<h3>2. API Endpoints Test</h3>";
$endpoints = [
    'get_kpi_summary' => 'KPI Summary',
    'get_inmate_trends' => 'Inmate Trends',
    'get_crime_booking_analytics' => 'Crime Analytics',
    'get_health_analytics' => 'Health Analytics'
];

foreach ($endpoints as $action => $name) {
    echo "<h4>Testing $name</h4>";
    try {
        $url = "http://localhost/updated-system-main/Analytics/api.php?action=$action";
        $response = file_get_contents($url);
        
        if ($response === false) {
            echo "<div class='error'>❌ Failed to fetch from API</div>";
        } else {
            $data = json_decode($response, true);
            if ($data && isset($data['success'])) {
                if ($data['success']) {
                    echo "<div class='success'>✅ $name API working</div>";
                    echo "<p>Response preview: " . substr($response, 0, 200) . "...</p>";
                } else {
                    echo "<div class='error'>❌ $name API error: " . ($data['message'] ?? 'Unknown error') . "</div>";
                }
            } else {
                echo "<div class='error'>❌ $name API returned invalid JSON</div>";
                echo "<pre>$response</pre>";
            }
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ $name API exception: " . $e->getMessage() . "</div>";
    }
}
echo "</div>";

// Check 3: File Permissions
echo "<div class='debug-section'>";
echo "<h3>3. File Access Test</h3>";
$files = [
    'Analytics/analytics_content.php',
    'Analytics/api.php',
    'Assets/css/Analytics.css',
    'Assets/js/ComprehensiveAnalytics.js'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ $file exists</div>";
    } else {
        echo "<div class='error'>❌ $file missing</div>";
    }
}
echo "</div>";

// Check 4: JavaScript Console Test
echo "<div class='debug-section'>";
echo "<h3>4. JavaScript Test</h3>";
echo "<p>Open browser console (F12) and check for errors when loading the analytics page.</p>";
echo "<p>Look for messages like:</p>";
echo "<ul>";
echo "<li>'Analytics page loaded'</li>";
echo "<li>'Chart.js available: true'</li>";
echo "<li>'DOM loaded, initializing analytics...'</li>";
echo "<li>Any error messages in red</li>";
echo "</ul>";
echo "</div>";

// Check 5: Direct Analytics Test
echo "<div class='debug-section'>";
echo "<h3>5. Direct Analytics Test</h3>";
echo "<p><a href='Analytics/analytics_content.php' target='_blank'>Open Analytics Page in New Tab</a></p>";
echo "<p>If the page loads but shows no data, check the browser console for JavaScript errors.</p>";
echo "</div>";

// Check 6: Simple Data Test
echo "<div class='debug-section'>";
echo "<h3>6. Simple Data Test</h3>";
try {
    // Test basic inmate data
    $result = $conn->query("SELECT COUNT(*) as total FROM inmates");
    $totalInmates = $result->fetch_assoc()['total'];
    
    $result = $conn->query("SELECT COUNT(*) as total FROM bookings");
    $totalBookings = $result->fetch_assoc()['total'];
    
    $result = $conn->query("SELECT COUNT(*) as total FROM medical_records");
    $totalMedical = $result->fetch_assoc()['total'];
    
    echo "<p>Database has:</p>";
    echo "<ul>";
    echo "<li>Inmates: $totalInmates</li>";
    echo "<li>Bookings: $totalBookings</li>";
    echo "<li>Medical Records: $totalMedical</li>";
    echo "</ul>";
    
    if ($totalInmates == 0) {
        echo "<div class='error'>⚠️ No inmate data found. Add some test data to see analytics.</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Data test error: " . $e->getMessage() . "</div>";
}
echo "</div>";

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Check the browser console for JavaScript errors</li>";
echo "<li>Make sure you have data in your database</li>";
echo "<li>Try the direct analytics link above</li>";
echo "<li>Let me know what errors you see</li>";
echo "</ol>";
?>
