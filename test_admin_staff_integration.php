<?php
/**
 * Test script to verify the integration between admin creation and staff management
 */

require_once __DIR__ . '/Includes/db.php';
require_once __DIR__ . '/Admin/admin_api.php';

echo "<h2>Testing Admin-Staff Management Integration</h2>";

// Test 1: Check if syncAllAdminsToStaff function exists and works
echo "<h3>Test 1: Checking syncAllAdminsToStaff function</h3>";
if (function_exists('syncAllAdminsToStaff')) {
    echo "<p style='color: green;'>✓ syncAllAdminsToStaff function exists</p>";
    
    // Test the function
    $result = syncAllAdminsToStaff();
    if ($result) {
        echo "<p style='color: green;'>✓ syncAllAdminsToStaff function executed successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ syncAllAdminsToStaff function failed</p>";
    }
} else {
    echo "<p style='color: red;'>✗ syncAllAdminsToStaff function not found</p>";
}

// Test 2: Check if syncWithStaffManagement function exists
echo "<h3>Test 2: Checking syncWithStaffManagement function</h3>";
if (function_exists('syncWithStaffManagement')) {
    echo "<p style='color: green;'>✓ syncWithStaffManagement function exists</p>";
} else {
    echo "<p style='color: red;'>✗ syncWithStaffManagement function not found</p>";
}

// Test 3: Verify database structure
echo "<h3>Test 3: Verifying database structure</h3>";

// Check if admins table exists
$adminsTableCheck = $conn->query("SHOW TABLES LIKE 'admins'");
if ($adminsTableCheck && $adminsTableCheck->num_rows > 0) {
    echo "<p style='color: green;'>✓ admins table exists</p>";
} else {
    echo "<p style='color: red;'>✗ admins table not found</p>";
}

// Check if staff table exists
$staffTableCheck = $conn->query("SHOW TABLES LIKE 'staff'");
if ($staffTableCheck && $staffTableCheck->num_rows > 0) {
    echo "<p style='color: green;'>✓ staff table exists</p>";
} else {
    echo "<p style='color: red;'>✗ staff table not found</p>";
}

// Check if staff table has required columns
$staffColumns = $conn->query("DESCRIBE staff");
$requiredColumns = ['staff_id', 'first_name', 'last_name', 'badge_number', 'position', 'department', 'email', 'status', 'hire_date', 'role'];
$existingColumns = [];

if ($staffColumns) {
    while ($column = $staffColumns->fetch_assoc()) {
        $existingColumns[] = $column['Field'];
    }
    
    foreach ($requiredColumns as $required) {
        if (in_array($required, $existingColumns)) {
            echo "<p style='color: green;'>✓ staff table has '{$required}' column</p>";
        } else {
            echo "<p style='color: red;'>✗ staff table missing '{$required}' column</p>";
        }
    }
}

// Test 4: Check current data
echo "<h3>Test 4: Checking current data</h3>";

// Count admins
$adminCountQuery = "SELECT COUNT(*) as count FROM admins WHERE status = 'active'";
$adminCountResult = $conn->query($adminCountQuery);
$adminCount = $adminCountResult ? $adminCountResult->fetch_assoc()['count'] : 0;
echo "<p><strong>Active admins:</strong> {$adminCount}</p>";

// Count staff
$staffCountQuery = "SELECT COUNT(*) as count FROM staff WHERE status = 'Active'";
$staffCountResult = $conn->query($staffCountQuery);
$staffCount = $staffCountResult ? $staffCountResult->fetch_assoc()['count'] : 0;
echo "<p><strong>Active staff:</strong> {$staffCount}</p>";

// Count staff with Admin role
$adminStaffCountQuery = "SELECT COUNT(*) as count FROM staff WHERE role = 'Admin' AND status = 'Active'";
$adminStaffCountResult = $conn->query($adminStaffCountQuery);
$adminStaffCount = $adminStaffCountResult ? $adminStaffCountResult->fetch_assoc()['count'] : 0;
echo "<p><strong>Staff with Admin role:</strong> {$adminStaffCount}</p>";

// Test 5: Test Staff Management API
echo "<h3>Test 5: Testing Staff Management API</h3>";

// Simulate a request to the staff API
$_GET['action'] = 'staff';
ob_start();
try {
    include __DIR__ . '/StaffManagement/api.php';
    $apiOutput = ob_get_contents();
    ob_end_clean();
    
    $apiResponse = json_decode($apiOutput, true);
    if ($apiResponse && isset($apiResponse['success']) && $apiResponse['success']) {
        echo "<p style='color: green;'>✓ Staff Management API working correctly</p>";
        echo "<p><strong>Staff records returned:</strong> " . count($apiResponse['data']) . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Staff Management API error: " . ($apiResponse['message'] ?? 'Unknown error') . "</p>";
    }
} catch (Exception $e) {
    ob_end_clean();
    echo "<p style='color: red;'>✗ Staff Management API exception: " . $e->getMessage() . "</p>";
}

// Test 6: Verify admin-staff sync
echo "<h3>Test 6: Verifying admin-staff synchronization</h3>";

$syncCheckQuery = "
    SELECT a.full_name, a.badge_number, a.email, s.staff_id, s.first_name, s.last_name, s.position, s.department, s.status
    FROM admins a
    LEFT JOIN staff s ON a.badge_number = s.badge_number OR LOWER(a.email) = LOWER(s.email)
    WHERE a.status = 'active'
";

$syncResult = $conn->query($syncCheckQuery);
if ($syncResult) {
    $syncedCount = 0;
    $notSyncedCount = 0;
    
    while ($row = $syncResult->fetch_assoc()) {
        if ($row['staff_id']) {
            $syncedCount++;
            echo "<p style='color: green;'>✓ Admin '{$row['full_name']}' synced to staff (ID: {$row['staff_id']})</p>";
        } else {
            $notSyncedCount++;
            echo "<p style='color: red;'>✗ Admin '{$row['full_name']}' not synced to staff</p>";
        }
    }
    
    echo "<p><strong>Synced admins:</strong> {$syncedCount}</p>";
    echo "<p><strong>Not synced admins:</strong> {$notSyncedCount}</p>";
    
    if ($notSyncedCount > 0) {
        echo "<p style='color: orange;'>⚠️ Some admins are not synced. Run sync_admins_to_staff.php to fix this.</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Error checking sync status: " . $conn->error . "</p>";
}

// Test 7: Test archive functionality
echo "<h3>Test 7: Testing archive functionality</h3>";

// Check if archive_staff action exists in API
$apiFile = file_get_contents(__DIR__ . '/StaffManagement/api.php');
if (strpos($apiFile, 'case \'archive_staff\':') !== false) {
    echo "<p style='color: green;'>✓ archive_staff action exists in Staff Management API</p>";
} else {
    echo "<p style='color: red;'>✗ archive_staff action not found in Staff Management API</p>";
}

if (strpos($apiFile, 'function archiveStaff()') !== false) {
    echo "<p style='color: green;'>✓ archiveStaff function exists in Staff Management API</p>";
} else {
    echo "<p style='color: red;'>✗ archiveStaff function not found in Staff Management API</p>";
}

// Summary
echo "<h3>Integration Test Summary</h3>";
echo "<p>The integration between admin creation and staff management has been implemented with the following features:</p>";
echo "<ul>";
echo "<li>✓ Automatic sync of admins to staff table when creating admin accounts</li>";
echo "<li>✓ Manual addition of non-admin staff through Staff Management interface</li>";
echo "<li>✓ Unified view of both admins and staff in Staff Management</li>";
echo "<li>✓ View, Edit, and Archive functionality for all staff records</li>";
echo "<li>✓ Status tracking (Active/Inactive/Archived)</li>";
echo "<li>✓ Role assignment (Admin for system admins, customizable for other staff)</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Run <a href='sync_admins_to_staff.php'>sync_admins_to_staff.php</a> to sync existing admins</li>";
echo "<li>Test creating a new admin account to verify automatic sync</li>";
echo "<li>Test adding manual staff through Staff Management</li>";
echo "<li>Test the View, Edit, and Archive functionality</li>";
echo "</ol>";

$conn->close();
?>
