<?php
session_start();
$_SESSION['username'] = 'test'; // Mock session for testing

echo "<h2>🧪 Test Real Booking Creation</h2>";

// Test the actual booking creation API
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Testing Real Booking API</h3>";
    
    
    // Check if files are being sent
    if (!empty($_FILES)) {
        echo "<h4>Files Received:</h4>";
        echo "<pre>";
        print_r($_FILES);
        echo "</pre>";
    } else {
        echo "<h4>⚠️ No files received</h4>";
        echo "<p>This means the form is not sending files with the booking data.</p>";
    }
    
    // Test the actual API with cURL (supports file uploads)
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
    
    // Also test direct API call without files
    echo "<h4>Testing Direct API Call (No Files):</h4>";
    try {
        $direct_data = [
            'action' => 'create',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'age' => '25',
            'gender' => 'Male',
            'charge' => 'Test Charge',
            'status' => 'Active',
            'arresting_officer' => 'Officer Smith',
            'bail_amount' => '1000',
            'emergency_first_name' => 'Jane',
            'emergency_last_name' => 'Doe',
            'emergency_email' => 'jane@example.com',
            'emergency_phone' => '123-456-7890',
            'emergency_relationship' => 'Spouse'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $direct_data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $direct_response = curl_exec($ch);
        $direct_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p style='color: blue;'>📡 Direct API HTTP Status: " . $direct_http_code . "</p>";
        
        if ($direct_response !== false) {
            $direct_data = json_decode($direct_response, true);
            if ($direct_data && isset($direct_data['success'])) {
                if ($direct_data['success']) {
                    echo "<p style='color: green;'>✅ Direct API works: " . $direct_data['message'] . "</p>";
                } else {
                    echo "<p style='color: red;'>❌ Direct API error: " . $direct_data['message'] . "</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ Invalid direct API response</p>";
                echo "<pre>Raw response: " . htmlspecialchars($direct_response) . "</pre>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Direct API Error: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<h3>📝 Test Form</h3>";
    echo "<p>This form tests the actual booking creation process:</p>";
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
            <input type="submit" value="Test Real Booking Creation">
        </p>
    </form>
    <?php
}

echo "<h3>🔍 Analysis</h3>";
echo "<p>This test will show us:</p>";
echo "<ul>";
echo "<li>Whether the booking API is working</li>";
echo "<li>Whether files are being sent with the form</li>";
echo "<li>Whether the file upload system is integrated</li>";
echo "</ul>";

echo "<h3>📋 Expected Results</h3>";
echo "<p>If everything is working correctly:</p>";
echo "<ul>";
echo "<li>✅ Booking should be created successfully</li>";
echo "<li>✅ Files should be uploaded and linked to the booking</li>";
echo "<li>✅ Files should appear in the upload directories</li>";
echo "</ul>";
?>
