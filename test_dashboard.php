<?php
// Test dashboard content loading
echo "<h2>Dashboard Content Test</h2>";

try {
    // Include the dashboard content
    ob_start();
    include 'Dashboard/dashboard_content.php';
    $content = ob_get_clean();
    
    echo "<p style='color: green;'>✅ Dashboard content loaded successfully!</p>";
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
    echo "<h3>Dashboard Content Preview:</h3>";
    echo $content;
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error loading dashboard content: " . $e->getMessage() . "</p>";
}
?>








