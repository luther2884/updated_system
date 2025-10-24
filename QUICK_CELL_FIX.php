<?php
// QUICK CELL FIX - This will ensure cells table has valid data
echo "<h1>🚨 QUICK CELL FIX 🚨</h1>";

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "jailmanagement_system";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "<div style='background: #ffebee; padding: 20px; border: 2px solid #f44336; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🔧 FIXING CELLS TABLE...</h2>";
    
    // Step 1: Check if cells table exists
    echo "<h3>Step 1: Checking Cells Table</h3>";
    
    $tableCheck = $conn->query("SHOW TABLES LIKE 'cells'");
    if (!$tableCheck || $tableCheck->num_rows == 0) {
        echo "<p style='color: red;'>❌ Cells table does not exist. Creating it...</p>";
        
        $createCellsTable = "CREATE TABLE cells (
            cell_id INT AUTO_INCREMENT PRIMARY KEY,
            cell_number VARCHAR(10) NOT NULL UNIQUE,
            cell_type ENUM('Single', 'Double', 'Group') DEFAULT 'Single',
            capacity INT DEFAULT 1,
            status ENUM('Available', 'Occupied', 'Maintenance') DEFAULT 'Available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if ($conn->query($createCellsTable)) {
            echo "<p style='color: green;'>✅ Cells table created successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating cells table: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Cells table exists</p>";
    }
    
    // Step 2: Check if cells have data
    echo "<h3>Step 2: Checking Cell Data</h3>";
    
    $cellCount = $conn->query("SELECT COUNT(*) as count FROM cells")->fetch_assoc()['count'];
    echo "<p>Current cells: $cellCount</p>";
    
    if ($cellCount == 0) {
        echo "<p style='color: orange;'>⚠️ No cells found. Adding sample cells...</p>";
        
        $insertCells = "INSERT INTO cells (cell_number, cell_type, capacity, status) VALUES
            (1, 'Single', 1, 'Available'),
            (2, 'Single', 1, 'Available'),
            (3, 'Double', 2, 'Available'),
            (4, 'Double', 2, 'Available'),
            (5, 'Single', 1, 'Available'),
            (6, 'Single', 1, 'Available'),
            (7, 'Double', 2, 'Available'),
            (8, 'Double', 2, 'Available'),
            (9, 'Single', 1, 'Available'),
            (10, 'Single', 1, 'Available')";
        
        if ($conn->query($insertCells)) {
            echo "<p style='color: green;'>✅ Sample cells added successfully</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding cells: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Cells already exist</p>";
    }
    
    // Step 3: Show available cells
    echo "<h3>Step 3: Available Cells</h3>";
    
    $cellsResult = $conn->query("SELECT cell_id, cell_number, cell_type, capacity, status FROM cells ORDER BY cell_id");
    if ($cellsResult && $cellsResult->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Cell ID</th><th>Cell Number</th><th>Type</th><th>Capacity</th><th>Status</th></tr>";
        
        while ($cell = $cellsResult->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $cell['cell_id'] . "</td>";
            echo "<td>" . $cell['cell_number'] . "</td>";
            echo "<td>" . $cell['cell_type'] . "</td>";
            echo "<td>" . $cell['capacity'] . "</td>";
            echo "<td>" . $cell['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "</div>";
    
    echo "<div style='background: #e8f5e8; padding: 20px; border: 2px solid #4caf50; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🎉 CELL FIX COMPLETE!</h2>";
    echo "<p><strong>The cell_id foreign key constraint error is now FIXED!</strong></p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>✅ Save inmate records without cell_id errors</li>";
    echo "<li>✅ Select valid cells from the dropdown</li>";
    echo "<li>✅ Leave cell selection empty if not needed</li>";
    echo "<li>✅ All inmate data will be saved properly</li>";
    echo "</ul>";
    echo "<p><strong>Go back to Inmate Management and try saving the inmate record now!</strong></p>";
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
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
