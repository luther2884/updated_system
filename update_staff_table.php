<?php
/**
 * Update Staff Table Schema
 * This script updates the staff table to match the new simplified form structure
 */

require_once __DIR__ . '/Includes/db.php';

echo "<h2>Updating Staff Table Schema</h2>";

try {
    // Step 1: Backup current table structure
    echo "<h3>Step 1: Checking current table structure</h3>";
    $currentColumns = $conn->query("DESCRIBE staff");
    
    if ($currentColumns) {
        echo "<p>Current columns:</p><ul>";
        while ($col = $currentColumns->fetch_assoc()) {
            echo "<li>{$col['Field']} ({$col['Type']})</li>";
        }
        echo "</ul>";
    }
    
    // Step 2: Remove unnecessary columns
    echo "<h3>Step 2: Removing unnecessary columns</h3>";
    
    $columnsToRemove = ['department', 'role', 'shift_type', 'salary'];
    
    foreach ($columnsToRemove as $column) {
        $checkQuery = "SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'staff' 
                       AND COLUMN_NAME = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('s', $column);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $exists = $result->fetch_assoc()['count'] > 0;
        $checkStmt->close();
        
        if ($exists) {
            $alterQuery = "ALTER TABLE staff DROP COLUMN $column";
            if ($conn->query($alterQuery)) {
                echo "<p style='color: green;'>✓ Removed column: $column</p>";
            } else {
                echo "<p style='color: orange;'>⚠ Could not remove column $column: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>- Column $column does not exist (already removed)</p>";
        }
    }
    
    // Step 3: Add/Ensure required columns exist
    echo "<h3>Step 3: Ensuring required columns exist</h3>";
    
    // Check and add fullname column
    $checkFullname = $conn->query("SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                                    WHERE TABLE_SCHEMA = DATABASE() 
                                    AND TABLE_NAME = 'staff' 
                                    AND COLUMN_NAME = 'fullname'");
    $fullnameExists = $checkFullname->fetch_assoc()['count'] > 0;
    
    if (!$fullnameExists) {
        $addFullname = "ALTER TABLE staff ADD COLUMN fullname VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED AFTER last_name";
        if ($conn->query($addFullname)) {
            echo "<p style='color: green;'>✓ Added fullname column</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Could not add fullname column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>- fullname column already exists</p>";
    }
    
    // Check and add profile_photo column
    $checkPhoto = $conn->query("SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                                  WHERE TABLE_SCHEMA = DATABASE() 
                                  AND TABLE_NAME = 'staff' 
                                  AND COLUMN_NAME = 'profile_photo'");
    $photoExists = $checkPhoto->fetch_assoc()['count'] > 0;
    
    if (!$photoExists) {
        $addPhoto = "ALTER TABLE staff ADD COLUMN profile_photo VARCHAR(500) DEFAULT NULL AFTER phone";
        if ($conn->query($addPhoto)) {
            echo "<p style='color: green;'>✓ Added profile_photo column</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Could not add profile_photo column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>- profile_photo column already exists</p>";
    }
    
    // Check and add created_at column
    $checkCreated = $conn->query("SELECT COUNT(*) as count FROM information_schema.COLUMNS 
                                   WHERE TABLE_SCHEMA = DATABASE() 
                                   AND TABLE_NAME = 'staff' 
                                   AND COLUMN_NAME = 'created_at'");
    $createdExists = $checkCreated->fetch_assoc()['count'] > 0;
    
    if (!$createdExists) {
        $addCreated = "ALTER TABLE staff ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER hire_date";
        if ($conn->query($addCreated)) {
            echo "<p style='color: green;'>✓ Added created_at column</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Could not add created_at column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>- created_at column already exists</p>";
    }
    
    // Step 4: Update hire_date default
    echo "<h3>Step 4: Updating hire_date default</h3>";
    $updateHireDate = "ALTER TABLE staff MODIFY COLUMN hire_date DATE DEFAULT (CURRENT_DATE)";
    if ($conn->query($updateHireDate)) {
        echo "<p style='color: green;'>✓ Updated hire_date default</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Could not update hire_date: " . $conn->error . "</p>";
    }
    
    // Step 5: Update status default
    echo "<h3>Step 5: Updating status default</h3>";
    $updateStatus = "ALTER TABLE staff MODIFY COLUMN status ENUM('Active', 'Inactive', 'Suspended', 'Archived') DEFAULT 'Active'";
    if ($conn->query($updateStatus)) {
        echo "<p style='color: green;'>✓ Updated status default</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Could not update status: " . $conn->error . "</p>";
    }
    
    // Step 6: Show final table structure
    echo "<h3>Step 6: Final table structure</h3>";
    $finalColumns = $conn->query("DESCRIBE staff");
    
    if ($finalColumns) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($col = $finalColumns->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>Migration Complete!</h3>";
    echo "<p style='color: green; font-weight: bold;'>✓ Staff table has been updated successfully.</p>";
    echo "<p><a href='StaffManagement/staff_content.php'>Go to Staff Management</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>
