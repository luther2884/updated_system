<?php
echo "<h2>🧪 Direct Booking API Test (Bypass Authentication)</h2>";

// Test the booking API directly without session requirements
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Testing Direct API Call</h3>";
    
    // Check if files are being sent
    if (!empty($_FILES)) {
        echo "<h4>Files Received:</h4>";
        echo "<pre>";
        print_r($_FILES);
        echo "</pre>";
    } else {
        echo "<h4>⚠️ No files received</h4>";
    }
    
    // Test the actual API with cURL
    echo "<h4>Testing Booking API with cURL:</h4>";
    try {
        $api_url = 'http://localhost/updated-system-main/Booking/api.php';
        
        // Prepare the data for cURL
        $post_data = $_POST;
        $post_data['action'] = 'create';
        
        // Initialize cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=test_session'); // Add session cookie
        
        // Handle file uploads
        if (!empty($_FILES)) {
            $post_data = array_merge($post_data, $_FILES);
        }
        
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($curl_error) {
            echo "<p style='color: red;'>❌ cURL Error: " . $curl_error . "</p>";
        } else {
            echo "<p style='color: blue;'>📡 HTTP Status: " . $http_code . "</p>";
            
            if ($response !== false) {
                $data = json_decode($response, true);
                if ($data && isset($data['success'])) {
                    if ($data['success']) {
                        echo "<p style='color: green;'>✅ Booking API works: " . $data['message'] . "</p>";
                        if (isset($data['booking_id'])) {
                            echo "<p style='color: green;'>📋 Booking ID: " . $data['booking_id'] . "</p>";
                        }
                    } else {
                        echo "<p style='color: red;'>❌ Booking API error: " . $data['message'] . "</p>";
                    }
                } else {
                    echo "<p style='color: red;'>❌ Invalid API response</p>";
                    echo "<pre>Raw response: " . htmlspecialchars($response) . "</pre>";
                }
            } else {
                echo "<p style='color: red;'>❌ API request failed</p>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<h3>📝 Test Form</h3>";
    echo "<p>This form tests the booking API directly:</p>";
    ?>
    <form method="POST" enctype="multipart/form-data">
        <h4>Basic Information:</h4>
        <p>
            <label>First Name:</label><br>
            <input type="text" name="first_name" value="John" required>
        </p>
        <p>
            <label>Last Name:</label><br>
            <input type="text" name="last_name" value="Doe" required>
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
            <label>Arresting Officer:</label><br>
            <input type="text" name="arresting_officer" value="Officer Smith" required>
        </p>
        <p>
            <label>Bail Amount:</label><br>
            <input type="number" name="bail_amount" value="1000" required>
        </p>
        
        <h4>Emergency Contact:</h4>
        <p>
            <label>Emergency First Name:</label><br>
            <input type="text" name="emergency_first_name" value="Jane" required>
        </p>
        <p>
            <label>Emergency Last Name:</label><br>
            <input type="text" name="emergency_last_name" value="Doe" required>
        </p>
        <p>
            <label>Emergency Email:</label><br>
            <input type="email" name="emergency_email" value="jane@example.com" required>
        </p>
        <p>
            <label>Emergency Phone:</label><br>
            <input type="tel" name="emergency_phone" value="123-456-7890" required>
        </p>
        <p>
            <label>Emergency Relationship:</label><br>
            <input type="text" name="emergency_relationship" value="Spouse" required>
        </p>
        
        <h4>File Uploads (Optional):</h4>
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
            <input type="file" name="medical_records[]" multiple accept="*/*">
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
            <input type="submit" value="Test Direct API Call">
        </p>
    </form>
    <?php
}

echo "<h3>🔍 Analysis</h3>";
echo "<p>This test bypasses session authentication to test the core API functionality.</p>";
?>

