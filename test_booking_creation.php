<?php
session_start();
$_SESSION['username'] = 'test'; // Mock session for testing

echo "<h2>Booking Creation Test</h2>";

// Test the booking creation API directly
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Testing Booking Creation API</h3>";
    
    // Simulate the booking creation process
    $booking_data = [
        'action' => 'create',
        'first_name' => 'Test',
        'last_name' => 'User',
        'age' => '25',
        'gender' => 'Male',
        'charge' => 'Test Charge',
        'status' => 'Active',
        'booked_at' => date('Y-m-d H:i:s'),
        'arresting_officer' => 'Test Officer',
        'bail_amount' => '1000'
    ];
    
    echo "<h4>Booking Data:</h4>";
    echo "<pre>";
    print_r($booking_data);
    echo "</pre>";
    
    // Test file upload directories
    $upload_dir = 'uploads/';
    $subdirs = ['mugshots', 'fingerprints', 'medical_records', 'other_files', 'evidence_files'];
    
    echo "<h4>Upload Directories:</h4>";
    foreach ($subdirs as $subdir) {
        $full_path = $upload_dir . $subdir . '/';
        if (is_dir($full_path)) {
            echo "<p style='color: green;'>✅ $subdir exists</p>";
        } else {
            echo "<p style='color: red;'>❌ $subdir missing</p>";
            if (mkdir($full_path, 0777, true)) {
                echo "<p style='color: green;'>✅ Created $subdir</p>";
            }
        }
    }
    
    // Test file naming system
    $test_booking_id = 999;
    $timestamp = time();
    $random_string = substr(md5(uniqid(rand(), true)), 0, 8);
    $test_filename = $test_booking_id . '_' . $timestamp . '_' . $random_string . '.jpg';
    
    echo "<h4>File Naming Test:</h4>";
    echo "<p>Test filename: $test_filename</p>";
    
    // Test file creation
    $test_file_path = $upload_dir . 'mugshots/' . $test_filename;
    $test_content = "Test file content for booking $test_booking_id";
    
    if (file_put_contents($test_file_path, $test_content)) {
        echo "<p style='color: green;'>✅ Test file created: $test_file_path</p>";
        
        // Test database insertion (if possible)
        try {
            require_once 'Includes/db.php';
            if ($conn) {
                echo "<p style='color: green;'>✅ Database connection successful</p>";
                
                // Insert test file record
                $stmt = $conn->prepare("INSERT INTO booking_files (booking_id, file_type, file_path, original_name) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('isss', $test_booking_id, 'mugshot', $test_file_path, 'test_mugshot.jpg');
                
                if ($stmt->execute()) {
                    echo "<p style='color: green;'>✅ Test file record inserted into database</p>";
                    
                    // Test retrieval
                    $stmt2 = $conn->prepare("SELECT * FROM booking_files WHERE booking_id = ?");
                    $stmt2->bind_param('i', $test_booking_id);
                    $stmt2->execute();
                    $result = $stmt2->get_result();
                    $files = [];
                    while ($row = $result->fetch_assoc()) {
                        $files[] = $row;
                    }
                    
                    echo "<h4>Retrieved Files:</h4>";
                    echo "<pre>";
                    print_r($files);
                    echo "</pre>";
                    
                    // Clean up
                    $stmt3 = $conn->prepare("DELETE FROM booking_files WHERE booking_id = ? AND file_path = ?");
                    $stmt3->bind_param('is', $test_booking_id, $test_file_path);
                    $stmt3->execute();
                    echo "<p style='color: blue;'>🧹 Cleaned up test database record</p>";
                } else {
                    echo "<p style='color: red;'>❌ Failed to insert test file record: " . $stmt->error . "</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ Database connection failed</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
        }
        
        // Clean up test file
        unlink($test_file_path);
        echo "<p style='color: blue;'>🧹 Cleaned up test file</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create test file</p>";
    }
    
} else {
    echo "<h3>No POST data received. Testing form submission:</h3>";
    ?>
    <form method="POST">
        <p>
            <label>First Name:</label><br>
            <input type="text" name="first_name" value="Test" required>
        </p>
        <p>
            <label>Last Name:</label><br>
            <input type="text" name="last_name" value="User" required>
        </p>
        <p>
            <label>Age:</label><br>
            <input type="number" name="age" value="25" required>
        </p>
        <p>
            <label>Gender:</label><br>
            <select name="gender" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </p>
        <p>
            <label>Charge:</label><br>
            <input type="text" name="charge" value="Test Charge" required>
        </p>
        <p>
            <input type="submit" value="Test Booking Creation">
        </p>
    </form>
    <?php
}

echo "<h3>Current System Status:</h3>";
echo "<ul>";
echo "<li>Upload directories: " . (is_dir('uploads') ? '✅ Exists' : '❌ Missing') . "</li>";
echo "<li>Booking API: " . (file_exists('Booking/api.php') ? '✅ Exists' : '❌ Missing') . "</li>";
echo "<li>Booking JS: " . (file_exists('Assets/js/Booking.js') ? '✅ Exists' : '❌ Missing') . "</li>";
echo "</ul>";
?>

