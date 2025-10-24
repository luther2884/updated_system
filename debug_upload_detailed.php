<?php
session_start();
$_SESSION['username'] = 'test'; // Mock session for testing

echo "<h2>🔍 Detailed File Upload Debug</h2>";

// Check if files are being uploaded
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>📋 Request Information</h3>";
    echo "<p><strong>Method:</strong> " . $_SERVER['REQUEST_METHOD'] . "</p>";
    echo "<p><strong>Content Type:</strong> " . ($_SERVER['CONTENT_TYPE'] ?? 'Not set') . "</p>";
    echo "<p><strong>Content Length:</strong> " . ($_SERVER['CONTENT_LENGTH'] ?? 'Not set') . "</p>";
    
    echo "<h3>📁 Files Received:</h3>";
    if (!empty($_FILES)) {
        echo "<pre>";
        print_r($_FILES);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No files received in \$_FILES</p>";
    }
    
    echo "<h3>📝 POST Data:</h3>";
    if (!empty($_POST)) {
        echo "<pre>";
        print_r($_POST);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No POST data received</p>";
    }
    
    echo "<h3>🔧 PHP Upload Settings:</h3>";
    echo "<p><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "</p>";
    echo "<p><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</p>";
    echo "<p><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</p>";
    echo "<p><strong>max_file_uploads:</strong> " . ini_get('max_file_uploads') . "</p>";
    echo "<p><strong>upload_tmp_dir:</strong> " . (ini_get('upload_tmp_dir') ?: 'System default') . "</p>";
    
    // Test file upload
    $upload_dir = 'uploads/debug/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $uploaded_count = 0;
    $error_count = 0;
    
    foreach ($_FILES as $input_name => $file_array) {
        echo "<h4>📤 Processing input: $input_name</h4>";
        
        if (is_array($file_array['name'])) {
            // Multiple files
            echo "<p>Multiple files detected: " . count($file_array['name']) . " files</p>";
            for ($i = 0; $i < count($file_array['name']); $i++) {
                $name = $file_array['name'][$i];
                $error = $file_array['error'][$i];
                $size = $file_array['size'][$i];
                $tmp_name = $file_array['tmp_name'][$i];
                
                echo "<p><strong>File $i:</strong> $name (Size: $size bytes, Error: $error)</p>";
                
                if ($error === UPLOAD_ERR_OK) {
                    $target_file = $upload_dir . time() . '_' . $i . '_' . $name;
                    
                    if (move_uploaded_file($tmp_name, $target_file)) {
                        echo "<p style='color: green;'>✅ File uploaded: $name -> $target_file</p>";
                        $uploaded_count++;
                    } else {
                        echo "<p style='color: red;'>❌ Failed to move file: $name</p>";
                        $error_count++;
                    }
                } else {
                    $error_messages = [
                        UPLOAD_ERR_INI_SIZE => 'File too large (exceeds upload_max_filesize)',
                        UPLOAD_ERR_FORM_SIZE => 'File too large (exceeds MAX_FILE_SIZE)',
                        UPLOAD_ERR_PARTIAL => 'File only partially uploaded',
                        UPLOAD_ERR_NO_FILE => 'No file uploaded',
                        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                        UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
                    ];
                    $error_msg = $error_messages[$error] ?? "Unknown error ($error)";
                    echo "<p style='color: orange;'>⚠️ Upload error for $name: $error_msg</p>";
                    $error_count++;
                }
            }
        } else {
            // Single file
            $name = $file_array['name'];
            $error = $file_array['error'];
            $size = $file_array['size'];
            $tmp_name = $file_array['tmp_name'];
            
            echo "<p><strong>Single file:</strong> $name (Size: $size bytes, Error: $error)</p>";
            
            if ($error === UPLOAD_ERR_OK) {
                $target_file = $upload_dir . time() . '_' . $name;
                
                if (move_uploaded_file($tmp_name, $target_file)) {
                    echo "<p style='color: green;'>✅ File uploaded: $name -> $target_file</p>";
                    $uploaded_count++;
                } else {
                    echo "<p style='color: red;'>❌ Failed to move file: $name</p>";
                    $error_count++;
                }
            } else {
                $error_messages = [
                    UPLOAD_ERR_INI_SIZE => 'File too large (exceeds upload_max_filesize)',
                    UPLOAD_ERR_FORM_SIZE => 'File too large (exceeds MAX_FILE_SIZE)',
                    UPLOAD_ERR_PARTIAL => 'File only partially uploaded',
                    UPLOAD_ERR_NO_FILE => 'No file uploaded',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                    UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
                ];
                $error_msg = $error_messages[$error] ?? "Unknown error ($error)";
                echo "<p style='color: orange;'>⚠️ Upload error for $name: $error_msg</p>";
                $error_count++;
            }
        }
    }
    
    echo "<h3>📊 Summary:</h3>";
    echo "<p style='color: green;'>✅ Files uploaded successfully: $uploaded_count</p>";
    echo "<p style='color: red;'>❌ Files with errors: $error_count</p>";
    
    if ($uploaded_count > 0) {
        echo "<h3>📁 Uploaded Files Location:</h3>";
        echo "<p>Files are saved in: <code>$upload_dir</code></p>";
        
        $files = scandir($upload_dir);
        $file_count = count($files) - 2; // Subtract . and ..
        echo "<p>Total files in debug directory: $file_count</p>";
        
        if ($file_count > 0) {
            echo "<ul>";
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    $file_path = $upload_dir . $file;
                    $file_size = filesize($file_path);
                    echo "<li>$file (" . number_format($file_size) . " bytes)</li>";
                }
            }
            echo "</ul>";
        }
    }
    
} else {
    echo "<h3>📝 No POST request received</h3>";
    echo "<p>This script expects a POST request with file uploads.</p>";
    echo "<p>Make sure the form is configured correctly with:</p>";
    echo "<ul>";
    echo "<li><code>method=\"POST\"</code></li>";
    echo "<li><code>enctype=\"multipart/form-data\"</code></li>";
    echo "<li>File input fields with proper <code>name</code> attributes</li>";
    echo "</ul>";
}

echo "<h3>🔧 Troubleshooting:</h3>";
echo "<ul>";
echo "<li>Check PHP error logs for any errors</li>";
echo "<li>Verify file permissions on upload directory</li>";
echo "<li>Ensure PHP file upload settings are correct</li>";
echo "<li>Check if files are being sent from the form</li>";
echo "</ul>";
?>

