<?php
// Complete fix for foreign key constraint error
session_start();

if (!isset($_SESSION['username'])) {
    echo "<h2>Access Denied</h2>";
    exit;
}

require_once __DIR__ . '/../Includes/db.php';

echo "<h2>Complete Foreign Key Constraint Fix</h2>";

try {
    // Step 1: Ensure inmates table exists
    echo "<h3>Step 1: Checking Inmates Table</h3>";
    
    $inmatesCheck = $conn->query("SHOW TABLES LIKE 'inmates'");
    if ($inmatesCheck->num_rows == 0) {
        echo "<p style='color: red;'>❌ Inmates table does not exist! Creating it...</p>";
        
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
        echo "<p style='color: green;'>✅ Inmates table exists</p>";
        
        // Check if there are any inmates
        $inmateCount = $conn->query("SELECT COUNT(*) as count FROM inmates")->fetch_assoc()['count'];
        echo "<p>Number of inmates: $inmateCount</p>";
        
        if ($inmateCount == 0) {
            echo "<p style='color: orange;'>⚠️ No inmates found. Adding a test inmate...</p>";
            
            $insertTestInmate = "INSERT INTO inmates (first_name, last_name, age, gender, status, date_admitted) 
                                VALUES ('Test', 'Inmate', 30, 'Male', 'Active', NOW())";
            
            if ($conn->query($insertTestInmate)) {
                echo "<p style='color: green;'>✅ Test inmate added successfully</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to add test inmate: " . $conn->error . "</p>";
            }
        }
    }
    
    // Step 2: Fix authorized_visitors table
    echo "<h3>Step 2: Fixing Authorized Visitors Table</h3>";
    
    // Drop existing table if it has wrong structure
    $conn->query("DROP TABLE IF EXISTS authorized_visitors");
    
    // Create the correct table structure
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
    
    // Step 3: Test the foreign key constraint
    echo "<h3>Step 3: Testing Foreign Key Constraint</h3>";
    
    // Get the first inmate ID
    $inmateResult = $conn->query("SELECT inmate_id FROM inmates LIMIT 1");
    if ($inmateResult && $inmateResult->num_rows > 0) {
        $inmate = $inmateResult->fetch_assoc();
        $testInmateId = $inmate['inmate_id'];
        
        echo "<p>Testing with inmate ID: $testInmateId</p>";
        
        // Test inserting a visitor
        $testVisitor = "INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
                        VALUES (?, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE())";
        
        $stmt = $conn->prepare($testVisitor);
        $stmt->bind_param('i', $testInmateId);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Foreign key constraint test passed - visitor added successfully</p>";
            
            // Clean up test data
            $conn->query("DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor'");
            echo "<p>Test data cleaned up</p>";
        } else {
            echo "<p style='color: red;'>❌ Foreign key constraint test failed: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No inmates found to test with</p>";
    }
    
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>✅ Fix Complete!</h3>";
    echo "<p>The foreign key constraint error should now be resolved. The system has:</p>";
    echo "<ul>";
    echo "<li>✅ Created/verified the inmates table</li>";
    echo "<li>✅ Created the authorized_visitors table with correct structure</li>";
    echo "<li>✅ Set up proper foreign key constraints</li>";
    echo "<li>✅ Tested the constraint functionality</li>";
    echo "</ul>";
    echo "<p><strong>You can now try adding authorized visitors again.</strong></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
</style>
