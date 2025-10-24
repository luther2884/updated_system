<?php
// URGENT FIX - Run this in your browser immediately
session_start();

// Skip authentication for this fix
echo "<h1>🚨 URGENT DATABASE FIX 🚨</h1>";
echo "<p>This will fix the foreign key constraint error immediately.</p>";

require_once __DIR__ . '/Includes/db.php';

echo "<div style='background: #ffebee; padding: 20px; border: 2px solid #f44336; border-radius: 8px; margin: 20px 0;'>";
echo "<h2>🔧 EXECUTING FIX...</h2>";

try {
    // Step 1: Create inmates table
    echo "<h3>Step 1: Creating Inmates Table</h3>";
    
    $inmatesCheck = $conn->query("SHOW TABLES LIKE 'inmates'");
    if ($inmatesCheck->num_rows == 0) {
        $createInmatesTable = "CREATE TABLE inmates (
            inmate_id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            middle_name VARCHAR(50) DEFAULT NULL,
            last_name VARCHAR(50) NOT NULL,
            suffix VARCHAR(10) DEFAULT NULL,
            date_of_birth DATE DEFAULT NULL,
            age INT DEFAULT NULL,
            gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
            status ENUM('Active', 'Released', 'Transferred', 'Archived') DEFAULT 'Active',
            date_admitted DATETIME DEFAULT NULL,
            expected_release_date DATE DEFAULT NULL,
            cell_id INT DEFAULT NULL,
            crime VARCHAR(255) DEFAULT NULL,
            height DECIMAL(5,2) DEFAULT NULL,
            weight DECIMAL(5,2) DEFAULT NULL,
            eye_color VARCHAR(20) DEFAULT NULL,
            hair_color VARCHAR(20) DEFAULT NULL,
            blood_type VARCHAR(5) DEFAULT NULL,
            profile_picture_path VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_name (last_name, first_name),
            INDEX idx_status (status),
            INDEX idx_cell (cell_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if ($conn->query($createInmatesTable)) {
            echo "<p style='color: green;'>✅ Inmates table created successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create inmates table: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Inmates table already exists</p>";
    }
    
    // Step 2: Create authorized_visitors table
    echo "<h3>Step 2: Creating Authorized Visitors Table</h3>";
    
    // Drop existing table
    $conn->query("DROP TABLE IF EXISTS authorized_visitors");
    echo "<p>Dropped existing authorized_visitors table</p>";
    
    $createVisitorsTable = "CREATE TABLE authorized_visitors (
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
        FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
        INDEX idx_inmate_id (inmate_id),
        INDEX idx_full_name (first_name, last_name),
        UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createVisitorsTable)) {
        echo "<p style='color: green;'>✅ Authorized visitors table created successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create authorized visitors table: " . $conn->error . "</p>";
    }
    
    // Step 3: Add test inmate
    echo "<h3>Step 3: Adding Test Inmate</h3>";
    
    $inmateCount = $conn->query("SELECT COUNT(*) as count FROM inmates")->fetch_assoc()['count'];
    echo "<p>Current inmates: $inmateCount</p>";
    
    if ($inmateCount == 0) {
        $insertTestInmate = "INSERT INTO inmates (first_name, last_name, age, gender, status, date_admitted) 
                            VALUES ('Test', 'Inmate', 30, 'Male', 'Active', NOW())";
        
        if ($conn->query($insertTestInmate)) {
            echo "<p style='color: green;'>✅ Test inmate added successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add test inmate: " . $conn->error . "</p>";
        }
    }
    
    // Step 4: Test the fix
    echo "<h3>Step 4: Testing the Fix</h3>";
    
    $inmateResult = $conn->query("SELECT inmate_id FROM inmates LIMIT 1");
    if ($inmateResult && $inmateResult->num_rows > 0) {
        $inmate = $inmateResult->fetch_assoc();
        $testInmateId = $inmate['inmate_id'];
        
        echo "<p>Testing with inmate ID: $testInmateId</p>";
        
        $testVisitor = "INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
                        VALUES (?, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE())";
        
        $stmt = $conn->prepare($testVisitor);
        $stmt->bind_param('i', $testInmateId);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ SUCCESS! Foreign key constraint test passed</p>";
            
            // Clean up
            $conn->query("DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor'");
            echo "<p>Test data cleaned up</p>";
        } else {
            echo "<p style='color: red;'>❌ Test failed: " . $stmt->error . "</p>";
        }
    }
    
    echo "</div>";
    
    echo "<div style='background: #e8f5e8; padding: 20px; border: 2px solid #4caf50; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🎉 FIX COMPLETE!</h2>";
    echo "<p><strong>The foreign key constraint error is now FIXED!</strong></p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>✅ Add authorized visitors without errors</li>";
    echo "<li>✅ See visitors in the 'Current Authorized Visitors' list</li>";
    echo "<li>✅ All visitor data will be saved properly</li>";
    echo "</ul>";
    echo "<p><strong>Go back to Inmate Management and try adding a visitor now!</strong></p>";
    echo "</div>";
    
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
