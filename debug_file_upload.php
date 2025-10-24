<?php
session_start();
$_SESSION['username'] = 'test'; // Mock session for testing

echo "<h2>File Upload Debug</h2>";

// Check if files are being uploaded
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES)) {
    echo "<h3>Files Received:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
    
    echo "<h3>POST Data:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Test file upload
    $upload_dir = 'uploads/test/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    foreach ($_FILES as $input_name => $file_array) {
        echo "<h4>Processing input: $input_name</h4>";
        
        if (is_array($file_array['name'])) {
            // Multiple files
            for ($i = 0; $i < count($file_array['name']); $i++) {
                if ($file_array['error'][$i] === UPLOAD_ERR_OK) {
                    $name = $file_array['name'][$i];
                    $tmp_name = $file_array['tmp_name'][$i];
                    $target_file = $upload_dir . time() . '_' . $name;
                    
                    if (move_uploaded_file($tmp_name, $target_file)) {
                        echo "<p style='color: green;'>✅ File uploaded: $name -> $target_file</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Failed to upload: $name</p>";
                    }
                } else {
                    echo "<p style='color: orange;'>⚠️ Upload error for $name: " . $file_array['error'][$i] . "</p>";
                }
            }
        } else {
            // Single file
            if ($file_array['error'] === UPLOAD_ERR_OK) {
                $name = $file_array['name'];
                $tmp_name = $file_array['tmp_name'];
                $target_file = $upload_dir . time() . '_' . $name;
                
                if (move_uploaded_file($tmp_name, $target_file)) {
                    echo "<p style='color: green;'>✅ File uploaded: $name -> $target_file</p>";
                } else {
                    echo "<p style='color: red;'>❌ Failed to upload: $name</p>";
                }
            } else {
                echo "<p style='color: orange;'>⚠️ Upload error for $name: " . $file_array['error'] . "</p>";
            }
        }
    }
} else {
    echo "<h3>No files received. Testing form:</h3>";
    ?>
    <form method="POST" enctype="multipart/form-data">
        <h4>Test File Upload:</h4>
        <p>
            <label>Mugshots:</label><br>
            <input type="file" name="mugshots[]" multiple accept="image/*">
        </p>
        <p>
            <label>Fingerprints:</label><br>
            <input type="file" name="fingerprints[]" multiple accept="image/*">
        </p>
        <p>
            <label>Medical Records:</label><br>
            <input type="file" name="medical_records[]" multiple accept="image/*">
        </p>
        <p>
            <label>Other Files:</label><br>
            <input type="file" name="other_files[]" multiple accept="*/*">
        </p>
        <p>
            <label>Evidence Files:</label><br>
            <input type="file" name="evidence_files[]" multiple accept="*/*">
        </p>
        <p>
            <input type="hidden" name="booking_id" value="999">
            <input type="submit" value="Test Upload">
        </p>
    </form>
    <?php
}

echo "<h3>Current Upload Directory Contents:</h3>";
$upload_dirs = ['uploads/mugshots', 'uploads/fingerprints', 'uploads/medical_records', 'uploads/other_files', 'uploads/evidence_files'];
foreach ($upload_dirs as $dir) {
    if (is_dir($dir)) {
        $files = scandir($dir);
        $file_count = count($files) - 2; // Subtract . and ..
        echo "<p>📁 $dir: $file_count files</p>";
        if ($file_count > 0) {
            echo "<ul>";
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    echo "<li>$file</li>";
                }
            }
            echo "</ul>";
        }
    } else {
        echo "<p>📁 $dir: Directory does not exist</p>";
    }
}
?>

