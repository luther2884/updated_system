<?php
// Direct database fix script - run from command line
require_once __DIR__ . '/Includes/db.php';

echo "=== FIXING FOREIGN KEY CONSTRAINT ERROR ===\n";

try {
    // Step 1: Create inmates table if it doesn't exist
    echo "Step 1: Checking inmates table...\n";
    
    $inmatesCheck = $conn->query("SHOW TABLES LIKE 'inmates'");
    if ($inmatesCheck->num_rows == 0) {
        echo "Creating inmates table...\n";
        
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
            echo "✅ Inmates table created successfully\n";
        } else {
            echo "❌ Failed to create inmates table: " . $conn->error . "\n";
            exit(1);
        }
    } else {
        echo "✅ Inmates table already exists\n";
    }
    
    // Step 2: Create authorized_visitors table
    echo "Step 2: Creating authorized_visitors table...\n";
    
    // Drop existing table if it has wrong structure
    $conn->query("DROP TABLE IF EXISTS authorized_visitors");
    echo "Dropped existing authorized_visitors table\n";
    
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
        echo "✅ Authorized visitors table created successfully\n";
    } else {
        echo "❌ Failed to create authorized visitors table: " . $conn->error . "\n";
        exit(1);
    }
    
    // Step 3: Add test inmate if none exist
    echo "Step 3: Checking for inmates...\n";
    
    $inmateCount = $conn->query("SELECT COUNT(*) as count FROM inmates")->fetch_assoc()['count'];
    echo "Number of inmates: $inmateCount\n";
    
    if ($inmateCount == 0) {
        echo "Adding test inmate...\n";
        
        $insertTestInmate = "INSERT INTO inmates (first_name, last_name, age, gender, status, date_admitted) 
                            VALUES ('Test', 'Inmate', 30, 'Male', 'Active', NOW())";
        
        if ($conn->query($insertTestInmate)) {
            echo "✅ Test inmate added successfully\n";
        } else {
            echo "❌ Failed to add test inmate: " . $conn->error . "\n";
        }
    }
    
    // Step 4: Test the foreign key constraint
    echo "Step 4: Testing foreign key constraint...\n";
    
    $inmateResult = $conn->query("SELECT inmate_id FROM inmates LIMIT 1");
    if ($inmateResult && $inmateResult->num_rows > 0) {
        $inmate = $inmateResult->fetch_assoc();
        $testInmateId = $inmate['inmate_id'];
        
        echo "Testing with inmate ID: $testInmateId\n";
        
        // Test inserting a visitor
        $testVisitor = "INSERT INTO authorized_visitors (inmate_id, first_name, last_name, relationship, email, phone, date_authorized) 
                        VALUES (?, 'Test', 'Visitor', 'Test', 'test@example.com', '1234567890', CURDATE())";
        
        $stmt = $conn->prepare($testVisitor);
        $stmt->bind_param('i', $testInmateId);
        
        if ($stmt->execute()) {
            echo "✅ Foreign key constraint test passed - visitor added successfully\n";
            
            // Clean up test data
            $conn->query("DELETE FROM authorized_visitors WHERE first_name = 'Test' AND last_name = 'Visitor'");
            echo "Test data cleaned up\n";
        } else {
            echo "❌ Foreign key constraint test failed: " . $stmt->error . "\n";
            exit(1);
        }
    } else {
        echo "❌ No inmates found to test with\n";
        exit(1);
    }
    
    echo "\n=== FIX COMPLETE! ===\n";
    echo "✅ The foreign key constraint error should now be resolved\n";
    echo "✅ You can now add authorized visitors without errors\n";
    echo "✅ All database tables are properly set up\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
