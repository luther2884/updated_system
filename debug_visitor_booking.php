<?php
// Debug script to test visitor booking
// This will help us see exactly what data is being sent

echo "<h2>Debug Visitor Booking</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    echo "<h3>Required Fields Check:</h3>";
    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $visitorId = (int) ($_POST['authorized_visitor_id'] ?? 0);
    $visitDate = $_POST['visit_date'] ?? '';
    
    echo "<ul>";
    echo "<li>inmate_id: '$inmateId' " . ($inmateId > 0 ? "✅" : "❌") . "</li>";
    echo "<li>authorized_visitor_id: '$visitorId' " . ($visitorId > 0 ? "✅" : "❌") . "</li>";
    echo "<li>visit_date: '$visitDate' " . (!empty($visitDate) ? "✅" : "❌") . "</li>";
    echo "</ul>";
    
    if ($inmateId <= 0 || $visitorId <= 0 || !$visitDate) {
        echo "<p style='color: red;'>❌ Missing required fields!</p>";
    } else {
        echo "<p style='color: green;'>✅ All required fields present!</p>";
    }
} else {
    echo "<h3>Test Form:</h3>";
    echo "<form method='POST'>";
    echo "<p><label>Inmate ID: <input type='number' name='inmate_id' value='1'></label></p>";
    echo "<p><label>Authorized Visitor ID: <input type='number' name='authorized_visitor_id' value='1'></label></p>";
    echo "<p><label>Visit Date: <input type='date' name='visit_date' value='" . date('Y-m-d') . "'></label></p>";
    echo "<p><label>Visit Time: <input type='time' name='visit_time' value='10:00'></label></p>";
    echo "<p><label>Purpose: <input type='text' name='purpose' value='Family Visit'></label></p>";
    echo "<p><label>Remarks: <textarea name='remarks'>Test visit</textarea></label></p>";
    echo "<p><label>ID Type: <input type='text' name='id_type' value='Government ID'></label></p>";
    echo "<p><label>ID Number: <input type='text' name='id_number' value='123456789'></label></p>";
    echo "<p><label>Contact: <input type='text' name='contact' value='1234567890'></label></p>";
    echo "<p><label>Address: <input type='text' name='address' value='Test Address'></label></p>";
    echo "<p><button type='submit'>Test Booking</button></p>";
    echo "</form>";
}
?>
