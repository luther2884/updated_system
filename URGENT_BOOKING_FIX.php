<?php
/**
 * URGENT FIX for Booking Files System
 * This script addresses the critical issues with file sharing between bookings
 */

echo "<h2>🚨 URGENT BOOKING FILES FIX</h2>";

// 1. Ensure upload directories exist
$upload_dir = 'uploads/';
$subdirs = ['mugshots', 'fingerprints', 'medical_records', 'other_files', 'evidence_files'];

echo "<h3>1. Creating Upload Directories</h3>";
foreach ($subdirs as $subdir) {
    $full_path = $upload_dir . $subdir . '/';
    if (!is_dir($full_path)) {
        if (mkdir($full_path, 0777, true)) {
            echo "<p style='color: green;'>✅ Created $subdir directory</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create $subdir directory</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ $subdir directory exists</p>";
    }
}

// 2. Check current files and identify issues
echo "<h3>2. Analyzing Current Files</h3>";
$all_files = [];
foreach ($subdirs as $subdir) {
    $full_path = $upload_dir . $subdir . '/';
    if (is_dir($full_path)) {
        $files = scandir($full_path);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $all_files[] = [
                    'file' => $file,
                    'path' => $full_path . $file,
                    'type' => $subdir
                ];
            }
        }
    }
}

echo "<p>Total files found: " . count($all_files) . "</p>";

if (count($all_files) > 0) {
    echo "<h4>Files by Type:</h4>";
    $files_by_type = [];
    foreach ($all_files as $file_info) {
        $type = $file_info['type'];
        if (!isset($files_by_type[$type])) {
            $files_by_type[$type] = [];
        }
        $files_by_type[$type][] = $file_info['file'];
    }
    
    foreach ($files_by_type as $type => $files) {
        echo "<p><strong>$type:</strong> " . count($files) . " files</p>";
        echo "<ul>";
        foreach ($files as $file) {
            echo "<li>$file</li>";
        }
        echo "</ul>";
    }
}

// 3. Check for file naming issues
echo "<h3>3. Checking File Naming Issues</h3>";
$booking_id_pattern = [];
$duplicate_files = [];

foreach ($all_files as $file_info) {
    $file = $file_info['file'];
    
    // Check if file follows booking ID pattern
    if (preg_match('/^(\d+)_/', $file, $matches)) {
        $booking_id = $matches[1];
        if (!isset($booking_id_pattern[$booking_id])) {
            $booking_id_pattern[$booking_id] = [];
        }
        $booking_id_pattern[$booking_id][] = $file;
    } else {
        echo "<p style='color: orange;'>⚠️ File doesn't follow booking ID pattern: $file</p>";
    }
    
    // Check for duplicates
    if (in_array($file, $duplicate_files)) {
        echo "<p style='color: red;'>❌ Duplicate file found: $file</p>";
    } else {
        $duplicate_files[] = $file;
    }
}

if (empty($booking_id_pattern)) {
    echo "<p style='color: red;'>❌ No files found with booking ID pattern!</p>";
    echo "<p>This means files are not being properly linked to bookings.</p>";
} else {
    echo "<h4>Files by Booking ID:</h4>";
    foreach ($booking_id_pattern as $booking_id => $files) {
        echo "<p><strong>Booking $booking_id:</strong> " . count($files) . " files</p>";
    }
}

// 4. Create a test booking with proper files
echo "<h3>4. Creating Test Booking with Files</h3>";
$test_booking_id = 999;
$test_files_created = [];

foreach ($subdirs as $subdir) {
    $timestamp = time();
    $random_string = substr(md5(uniqid(rand(), true)), 0, 8);
    $test_filename = $test_booking_id . '_' . $timestamp . '_' . $random_string . '.txt';
    $test_file_path = $upload_dir . $subdir . '/' . $test_filename;
    $test_content = "Test file for booking $test_booking_id, type: $subdir";
    
    if (file_put_contents($test_file_path, $test_content)) {
        $test_files_created[] = [
            'file' => $test_filename,
            'path' => $test_file_path,
            'type' => $subdir,
            'booking_id' => $test_booking_id
        ];
        echo "<p style='color: green;'>✅ Created test file: $test_filename</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create test file for $subdir</p>";
    }
}

// 5. Test database operations (if possible)
echo "<h3>5. Testing Database Operations</h3>";
try {
    require_once 'Includes/db.php';
    if ($conn) {
        echo "<p style='color: green;'>✅ Database connection successful</p>";
        
        // Insert test file records
        $stmt = $conn->prepare("INSERT INTO booking_files (booking_id, file_type, file_path, original_name) VALUES (?, ?, ?, ?)");
        foreach ($test_files_created as $file_info) {
            $stmt->bind_param('isss', 
                $file_info['booking_id'], 
                $file_info['type'], 
                $file_info['path'],
                'test_' . $file_info['type'] . '.txt'
            );
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'>✅ Inserted database record for: " . $file_info['file'] . "</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to insert database record: " . $stmt->error . "</p>";
            }
        }
        
        // Test retrieval
        $stmt2 = $conn->prepare("SELECT * FROM booking_files WHERE booking_id = ?");
        $stmt2->bind_param('i', $test_booking_id);
        $stmt2->execute();
        $result = $stmt2->get_result();
        $retrieved_files = [];
        while ($row = $result->fetch_assoc()) {
            $retrieved_files[] = $row;
        }
        
        echo "<h4>Retrieved Files from Database:</h4>";
        echo "<pre>";
        print_r($retrieved_files);
        echo "</pre>";
        
        // Clean up test records
        $stmt3 = $conn->prepare("DELETE FROM booking_files WHERE booking_id = ?");
        $stmt3->bind_param('i', $test_booking_id);
        $stmt3->execute();
        echo "<p style='color: blue;'>🧹 Cleaned up test database records</p>";
        
    } else {
        echo "<p style='color: red;'>❌ Database connection failed</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// 6. Clean up test files
echo "<h3>6. Cleaning Up Test Files</h3>";
foreach ($test_files_created as $file_info) {
    if (file_exists($file_info['path'])) {
        unlink($file_info['path']);
        echo "<p style='color: blue;'>🧹 Cleaned up: " . $file_info['file'] . "</p>";
    }
}

// 7. Recommendations
echo "<h3>7. Recommendations</h3>";
echo "<ol>";
echo "<li><strong>File Upload Issue:</strong> The booking form may not be properly submitting files</li>";
echo "<li><strong>File Linking Issue:</strong> Files may not be properly linked to specific bookings</li>";
echo "<li><strong>Display Issue:</strong> The file display system may not be clearing previous data</li>";
echo "<li><strong>Database Issue:</strong> File records may not be properly stored in the database</li>";
echo "</ol>";

echo "<h3>8. Next Steps</h3>";
echo "<ol>";
echo "<li>Test the actual booking form with file uploads</li>";
echo "<li>Check browser console for JavaScript errors</li>";
echo "<li>Verify that files are being submitted with the form</li>";
echo "<li>Check that the API is receiving and processing files correctly</li>";
echo "<li>Test the file display system with actual booking data</li>";
echo "</ol>";

echo "<h3>9. Quick Fix Commands</h3>";
echo "<p>Run these commands to test the system:</p>";
echo "<pre>";
echo "1. Open: test_booking_files.html (to test file loading)";
echo "2. Open: debug_file_upload.php (to test file upload)";
echo "3. Check browser console for errors";
echo "4. Test actual booking form with file uploads";
echo "</pre>";
?>

