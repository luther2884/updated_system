<?php
// Simple test to check if Analytics API is working
session_start();
if (!isset($_SESSION['username'])) {
    echo "Please login first to test the API.";
    exit;
}

echo "<h2>Analytics API Test</h2>";

// Test KPI Summary
echo "<h3>Testing KPI Summary API:</h3>";
$url = "http://localhost/updated-system-main/Analytics/api.php?action=get_kpi_summary";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test Inmate Trends
echo "<h3>Testing Inmate Trends API:</h3>";
$url = "http://localhost/updated-system-main/Analytics/api.php?action=get_inmate_trends";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test database connection
echo "<h3>Testing Database Connection:</h3>";
require_once 'Includes/db.php';

$result = $conn->query("SELECT COUNT(*) as total FROM inmates");
$count = $result->fetch_assoc()['total'];
echo "Total inmates in database: " . $count . "<br>";

$result = $conn->query("SELECT COUNT(*) as total FROM cells");
$count = $result->fetch_assoc()['total'];
echo "Total cells in database: " . $count . "<br>";

$result = $conn->query("SELECT COUNT(*) as total FROM staff");
$count = $result->fetch_assoc()['total'];
echo "Total staff in database: " . $count . "<br>";
?>
