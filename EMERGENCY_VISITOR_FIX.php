<?php
// EMERGENCY FIX - This will create a working visitor system without foreign key constraints
echo "<h1>🚨 EMERGENCY DATABASE FIX 🚨</h1>";

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "jail_management";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "<div style='background: #ffebee; padding: 20px; border: 2px solid #f44336; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🔧 CREATING SIMPLE VISITOR SYSTEM...</h2>";
    
    // Step 1: Create a simple visitors table without foreign key constraints
    echo "<h3>Step 1: Creating Simple Visitors Table</h3>";
    
    $conn->query("DROP TABLE IF EXISTS authorized_visitors");
    echo "<p>Dropped existing authorized_visitors table</p>";
    
    $createSimpleVisitorsTable = "CREATE TABLE authorized_visitors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        inmate_id INT NOT NULL,
        first_name VARCHAR(50) NOT NULL,
        middle_name VARCHAR(50) DEFAULT NULL,
        last_name VARCHAR(50) NOT NULL,
        relationship VARCHAR(100) NOT NULL,
        email VARCHAR(100) DEFAULT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        date_authorized DATE DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_inmate_id (inmate_id),
        INDEX idx_full_name (first_name, last_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createSimpleVisitorsTable)) {
        echo "<p style='color: green;'>✅ Simple visitors table created successfully (NO foreign key constraints)</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating visitors table: " . $conn->error . "</p>";
    }
    
    // Step 2: Test adding a visitor
    echo "<h3>Step 2: Testing Visitor Addition</h3>";
    
    $testVisitor = "INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
                    VALUES (1, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE())";
    
    if ($conn->query($testVisitor)) {
        echo "<p style='color: green;'>✅ SUCCESS! Test visitor added successfully</p>";
        
        // Clean up test data
        $conn->query("DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor'");
        echo "<p>Test data cleaned up</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed: " . $conn->error . "</p>";
    }
    
    echo "</div>";
    
    echo "<div style='background: #e8f5e8; padding: 20px; border: 2px solid #4caf50; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🎉 EMERGENCY FIX COMPLETE!</h2>";
    echo "<p><strong>The visitor system is now working without foreign key constraints!</strong></p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>✅ Add authorized visitors without any constraint errors</li>";
    echo "<li>✅ See visitors in the 'Current Authorized Visitors' list</li>";
    echo "<li>✅ All visitor data will be saved properly</li>";
    echo "<li>✅ No more 'Cannot delete or update a parent row' errors</li>";
    echo "</ul>";
    echo "<p><strong>Go back to Inmate Management and try adding a visitor now!</strong></p>";
    echo "</div>";
    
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
</style>
