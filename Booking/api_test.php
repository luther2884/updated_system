<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// TEMPORARY: Skip session check for testing
// session_start();
// if (!isset($_SESSION['username'])) {
//     http_response_code(403);
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
//     exit;
// }

require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/../Includes/activity_logger.php';

// File upload configuration
$upload_dir = 'uploads/';
$allowed_file_types = [
    'mugshots' => ['image/jpeg', 'image/png', 'image/gif'],
    'fingerprints' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
    'medical_records' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
    'other_files' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'evidence_files' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'video/mp4', 'video/quicktime', 'audio/mpeg']
];
$max_file_size = 5 * 1024 * 1024; // 5 MB

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Handle different actions
if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'get_today_count':
            getTodayBookingCount();
            break;
        case 'list':
        case '':
            listBookings();
            break;
        case 'get':
            getBooking();
            break;
        case 'get_single':
            getSingleBooking();
            break;
        case 'get_files':
            getBookingFiles();
            break;
        case 'download_files':
            downloadBookingFiles();
            break;
        case 'search':
            searchBookings();
            break;
        default:
            listBookings();
            break;
    }
} elseif ($method === 'POST') {
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            createBooking();
            break;
        case 'update':
            updateBooking();
            break;
        case 'delete':
            deleteBooking();
            break;
        case 'archive':
            archiveBooking();
            break;
        case 'save_evidence_descriptions':
            saveEvidenceDescriptions();
            break;
        default:
            createBooking();
            break;
    }
}

function listBookings() {
    global $conn;
    
    $page = (int)($_GET['page'] ?? 1);
    $search = $_GET['search'] ?? '';
    $gender = $_GET['gender'] ?? '';
    $age = $_GET['age'] ?? '';
    // Support client-provided limit, default 10, capped to prevent abuse
    $rows_per_page = (int)($_GET['limit'] ?? 10);
    if ($rows_per_page <= 0) { $rows_per_page = 10; }
    if ($rows_per_page > 1000) { $rows_per_page = 1000; }
    $offset = ($page - 1) * $rows_per_page;
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    $param_types = '';
    
    if (!empty($search)) {
        $where_conditions[] = "(i.first_name LIKE ? OR i.last_name LIKE ? OR b.charge LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $param_types .= 'sss';
    }
    
    if (!empty($gender) && $gender !== 'all-gender') {
        $where_conditions[] = "i.gender = ?";
        $params[] = $gender;
        $param_types .= 's';
    }
    
    if (!empty($age) && $age !== 'all-age') {
        switch ($age) {
            case '18-25':
                $where_conditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 18;
                $params[] = 25;
                $param_types .= 'ii';
                break;
            case '26-35':
                $where_conditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 26;
                $params[] = 35;
                $param_types .= 'ii';
                break;
            case '36-50':
                $where_conditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 36;
                $params[] = 50;
                $param_types .= 'ii';
                break;
            case '50-plus':
                $where_conditions[] = "i.age >= ?";
                $params[] = 50;
                $param_types .= 'i';
                break;
        }
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_query = "SELECT COUNT(*) FROM bookings b JOIN inmates i ON b.inmate_id = i.inmate_id $where_clause";
    $count_stmt = $conn->prepare($count_query);
    if (!empty($params)) {
        $count_stmt->bind_param($param_types, ...$params);
    }
    $count_stmt->execute();
    $total_rows = $count_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_rows / $rows_per_page);
    
    // Get bookings
    $query = "SELECT
        b.booking_id,
        CONCAT(i.first_name, ' ', i.last_name) as full_name,
        i.age,
        i.gender,
        b.charge,
        b.status,
        b.booked_at,
        CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
        b.bail_amount,
        b.last_update,
        i.inmate_id
        FROM bookings b
        JOIN inmates i ON b.inmate_id = i.inmate_id
        LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
        $where_clause
        ORDER BY b.booking_id DESC LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $all_params = array_merge($params, [$rows_per_page, $offset]);
        $stmt->bind_param($param_types . 'ii', ...$all_params);
    } else {
        $stmt->bind_param('ii', $rows_per_page, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $bookings = [];
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $bookings,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'total_rows' => $total_rows
    ]);
}

function createBooking() {
    global $conn;
    
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $posted_inmate_id = (int)($_POST['inmate_id'] ?? 0);
    $age = (int)($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $charge = $_POST['charge'] ?? '';
    $status = $_POST['status'] ?? 'Active';
    $arresting_officer = $_POST['arresting_officer'] ?? '';
    $bail_amount = (float)($_POST['bail_amount'] ?? 0);
    
    // Emergency contact information
    $emergency_last_name = trim($_POST['emergency_last_name'] ?? '');
    $emergency_first_name = trim($_POST['emergency_first_name'] ?? '');
    $emergency_middle_name = trim($_POST['emergency_middle_name'] ?? '');
    $emergency_email = trim($_POST['emergency_email'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $emergency_relationship = trim($_POST['emergency_relationship'] ?? '');
    
    if ((empty($first_name) || empty($last_name)) || empty($charge)) {
        echo json_encode(['success' => false, 'message' => 'First and Last name and charge are required']);
        return;
    }
    
    // Validate emergency contact information
    if (empty($emergency_first_name) || empty($emergency_last_name) || empty($emergency_email) || 
        empty($emergency_phone) || empty($emergency_relationship)) {
        echo json_encode(['success' => false, 'message' => 'All emergency contact fields are required']);
        return;
    }
    
    // Validate email format
    if (!filter_var($emergency_email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid emergency contact email address']);
        return;
    }
    
    // Validate age
    if ($age < 18) {
        echo json_encode(['success' => false, 'message' => 'Age not accepted — minors are not allowed. Please enter an age of 18 or above.']);
        return;
    }
    
    if ($age > 150) {
        echo json_encode(['success' => false, 'message' => 'Please input valid age']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Ensure unique booking ID by checking both active and archived records
        $booking_id = getNextUniqueBookingId($conn);
        error_log("createBooking: Generated booking ID: $booking_id");
        
        // Update AUTO_INCREMENT to prevent conflicts BEFORE creating records
        $next_auto_increment = $booking_id + 1;
        $conn->query("ALTER TABLE bookings AUTO_INCREMENT = $next_auto_increment");
        $conn->query("ALTER TABLE inmates AUTO_INCREMENT = $next_auto_increment");
        error_log("createBooking: Updated AUTO_INCREMENT to $next_auto_increment");
        
        // First, resolve or create the inmate record with matching ID
        $inmate_id = $booking_id; // Use the same ID for both inmate and booking
        
        // Resolve inmate: prefer provided ID, else find by name; if not found, CREATE inmate
        if ($posted_inmate_id > 0) {
            $check = $conn->prepare("SELECT inmate_id FROM inmates WHERE inmate_id = ? LIMIT 1");
            $check->bind_param('i', $posted_inmate_id);
            $check->execute();
            $res = $check->get_result();
            if ($res && $res->num_rows > 0) {
                $inmate_id = (int)$posted_inmate_id;
            } else {
                // Provided ID invalid; create inmate record with booking_id
                $create_inmate = "INSERT INTO inmates (inmate_id, first_name, middle_name, last_name, age, gender, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')";
                $create_stmt = $conn->prepare($create_inmate);
                $create_stmt->bind_param('isssis', $inmate_id, $first_name, $middle_name, $last_name, $age, $gender);
                $create_stmt->execute();
            }
        } else {
            $inmate_query = "SELECT inmate_id FROM inmates WHERE first_name = ? AND last_name = ? LIMIT 1";
            $inmate_stmt = $conn->prepare($inmate_query);
            $inmate_stmt->bind_param('ss', $first_name, $last_name);
            $inmate_stmt->execute();
            $inmate_result = $inmate_stmt->get_result();
            if ($inmate_result && $inmate_result->num_rows > 0) {
                $inmate_id = (int)$inmate_result->fetch_row()[0];
            } else {
                // Create inmate record with booking_id so they match
                $create_inmate = "INSERT INTO inmates (inmate_id, first_name, middle_name, last_name, age, gender, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')";
                $create_stmt = $conn->prepare($create_inmate);
                $create_stmt->bind_param('isssis', $inmate_id, $first_name, $middle_name, $last_name, $age, $gender);
                $create_stmt->execute();
            }
        }
        
        // Get or create arresting officer ID
        $officer_id = null;
        if (!empty($arresting_officer)) {
            $name = trim($arresting_officer);
            $officer_parts = explode(' ', $name, 2);
            $officer_first = $officer_parts[0];
            $officer_last = isset($officer_parts[1]) ? trim($officer_parts[1]) : '';

            // Try exact first/last match
            $officer_query = "SELECT staff_id FROM staff WHERE first_name = ? AND last_name = ? LIMIT 1";
            $officer_stmt = $conn->prepare($officer_query);
            $officer_stmt->bind_param('ss', $officer_first, $officer_last);
            $officer_stmt->execute();
            $officer_result = $officer_stmt->get_result();
            if ($officer_result && $officer_result->num_rows > 0) {
                $officer_id = (int)$officer_result->fetch_row()[0];
            } else {
                // Fallback: also try matching by generated full_name where supported
                $fallback = $conn->prepare("SELECT staff_id FROM staff WHERE CONCAT(first_name, ' ', last_name) = ? LIMIT 1");
                $fallback->bind_param('s', $name);
                $fallback->execute();
                $res2 = $fallback->get_result();
                if ($res2 && $res2->num_rows > 0) {
                    $officer_id = (int)$res2->fetch_row()[0];
                } else {
                    // Create a basic staff record so the link is preserved
                    $insert_staff = $conn->prepare("INSERT INTO staff (first_name, last_name, status) VALUES (?, ?, 'Active')");
                    $insert_staff->bind_param('ss', $officer_first, $officer_last);
                    if ($insert_staff->execute()) {
                        $officer_id = (int)$conn->insert_id;
                    }
                }
            }
        }
        
        // Ensure unique booking ID by checking both active and archived records
        $booking_id = getNextUniqueBookingId($conn);
        
        // Now create the booking with the correct inmate_id and booking_id
        // Check if emergency contact columns exist
        $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
        $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;
        
        if ($has_emergency_columns) {
            // Create booking with emergency contact fields
            $booking_query = "INSERT INTO bookings (booking_id, inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, emergency_last_name, emergency_first_name, emergency_middle_name, emergency_email, emergency_phone, emergency_relationship, last_update) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $booking_stmt = $conn->prepare($booking_query);
            $booking_stmt->bind_param('iississsssss', $booking_id, $inmate_id, $charge, $status, $officer_id, $bail_amount, $emergency_last_name, $emergency_first_name, $emergency_middle_name, $emergency_email, $emergency_phone, $emergency_relationship);
        } else {
            // Create booking without emergency contact fields
            $booking_query = "INSERT INTO bookings (booking_id, inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, last_update) VALUES (?, ?, ?, ?, NOW(), ?, ?, NOW())";
            $booking_stmt = $conn->prepare($booking_query);
            $booking_stmt->bind_param('iissid', $booking_id, $inmate_id, $charge, $status, $officer_id, $bail_amount);
        }
        // Try to execute the booking creation with retry mechanism
        $max_retries = 5;
        $retry_count = 0;
        $booking_created = false;
        
        while ($retry_count < $max_retries && !$booking_created) {
            try {
                $booking_stmt->execute();
                error_log("createBooking: Successfully created booking with ID: $booking_id");
                $booking_created = true;
            } catch (Exception $e) {
                $retry_count++;
                error_log("createBooking: Attempt $retry_count failed with ID $booking_id: " . $e->getMessage());
                
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    // ID conflict, get a new ID
                    $booking_id = getNextUniqueBookingId($conn);
                    error_log("createBooking: Got new ID $booking_id after conflict");
                    
                    // Update the prepared statement with new ID
                    if ($has_emergency_columns) {
                        $booking_query = "INSERT INTO bookings (booking_id, inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, emergency_last_name, emergency_first_name, emergency_middle_name, emergency_email, emergency_phone, emergency_relationship, last_update) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                        $booking_stmt = $conn->prepare($booking_query);
                        $booking_stmt->bind_param('iississsssss', $booking_id, $inmate_id, $charge, $status, $officer_id, $bail_amount, $emergency_last_name, $emergency_first_name, $emergency_middle_name, $emergency_email, $emergency_phone, $emergency_relationship);
                    } else {
                        $booking_query = "INSERT INTO bookings (booking_id, inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, last_update) VALUES (?, ?, ?, ?, NOW(), ?, ?, NOW())";
                        $booking_stmt = $conn->prepare($booking_query);
                        $booking_stmt->bind_param('iissid', $booking_id, $inmate_id, $charge, $status, $officer_id, $bail_amount);
                    }
                    
                    // Update AUTO_INCREMENT to be much higher
                    $next_auto_increment = $booking_id + 1;
                    $conn->query("ALTER TABLE bookings AUTO_INCREMENT = $next_auto_increment");
                    $conn->query("ALTER TABLE inmates AUTO_INCREMENT = $next_auto_increment");
                } else {
                    // Non-duplicate error, re-throw
                    throw $e;
                }
            }
        }
        
        if (!$booking_created) {
            throw new Exception("Failed to create booking after $max_retries attempts due to ID conflicts");
        }
        
        // Handle file uploads
        $file_upload_result = handleFileUploads($booking_id, $conn);
        error_log("File upload result: " . print_r($file_upload_result, true));
        $message = 'Booking created successfully.';
        if (!empty($file_upload_result['errors'])) {
            $message .= ' Some files failed to upload: ' . implode(', ', $file_upload_result['errors']);
        }
        
        error_log("About to commit transaction for booking_id: {$booking_id}");
        $conn->commit();
        error_log("Transaction committed successfully for booking_id: {$booking_id}");
        
        // Log booking activity
        $inmateName = $first_name . ' ' . $last_name;
        logBookingActivity('Created', $inmate_id, $inmateName, [
            'charge' => $charge,
            'bail_amount' => $bail_amount,
            'booking_id' => $booking_id
        ]);
        
        echo json_encode(['success' => true, 'message' => $message, 'booking_id' => $booking_id]);
        
    } catch (Exception $e) {
        error_log("Exception in createBooking: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error creating booking: ' . $e->getMessage()]);
    }
}

function handleFileUploads($booking_id, $conn) {
    global $upload_dir, $allowed_file_types, $max_file_size;
    $uploaded_files_info = [];
    $errors = [];

    // Ensure main upload directory exists
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            $errors[] = "Failed to create main upload directory: $upload_dir";
            return ['uploaded_files' => [], 'errors' => $errors];
        }
    }

    // Ensure upload directories exist for each file type
    foreach (array_keys($allowed_file_types) as $type_key) {
        $dir_name = str_replace('_files', '', $type_key); // e.g., 'mugshots' -> 'mugshot'
        if (substr($dir_name, -1) === 's') { // If it ends with 's', remove it for singular type
            $dir_name = rtrim($dir_name, 's');
        }
        $target_subdir = $upload_dir . $dir_name . 's/'; // e.g., uploads/mugshots/
        if (!is_dir($target_subdir)) {
            if (!mkdir($target_subdir, 0777, true)) {
                $errors[] = "Failed to create upload directory: $target_subdir";
                continue;
            }
        }
    }

    foreach ($_FILES as $input_name => $file_array) {
        if (!isset($allowed_file_types[$input_name])) {
            continue; // Skip if not a recognized file input
        }

        $file_type_category = str_replace('_files', '', $input_name); // e.g., 'mugshot'
        if (substr($file_type_category, -1) === 's') { // If it ends with 's', remove it for singular type
            $file_type_category = rtrim($file_type_category, 's');
        }
        $target_subdir = $upload_dir . $file_type_category . 's/';

        // Handle multiple files for the same input name
        if (is_array($file_array['name'])) {
            for ($index = 0; $index < count($file_array['name']); $index++) {
                $name = $file_array['name'][$index];
                
                if ($file_array['error'][$index] === UPLOAD_ERR_OK) {
                    $tmp_name = $file_array['tmp_name'][$index];
                    $file_size = $file_array['size'][$index];
                    $file_mime_type = mime_content_type($tmp_name);

                    if ($file_size > $max_file_size) {
                        $errors[] = "File '{$name}' exceeds maximum size of " . ($max_file_size / (1024 * 1024)) . "MB.";
                        continue;
                    }
                    if (!in_array($file_mime_type, $allowed_file_types[$input_name])) {
                        $errors[] = "File '{$name}' has an unsupported type: {$file_mime_type}.";
                        continue;
                    }

                    $file_extension = pathinfo($name, PATHINFO_EXTENSION);
                    // Create unique filename with booking ID prefix and timestamp
                    $timestamp = time();
                    $random_string = substr(md5(uniqid(rand(), true)), 0, 8);
                    $new_file_name = $booking_id . '_' . $timestamp . '_' . $random_string . '.' . $file_extension;
                    $target_file = $target_subdir . $new_file_name;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $uploaded_files_info[] = [
                            'booking_id' => $booking_id,
                            'file_type' => $file_type_category,
                            'file_path' => $target_file,
                            'original_name' => $name
                        ];
                        error_log("File uploaded successfully: $target_file for booking $booking_id");
                    } else {
                        $errors[] = "Failed to move uploaded file '{$name}' to {$target_file}.";
                        error_log("Failed to move uploaded file: $name to $target_file");
                    }
                } elseif ($file_array['error'][$index] !== UPLOAD_ERR_NO_FILE) {
                    $errors[] = "Error uploading file '{$name}': " . $file_array['error'][$index];
                }
            }
        }
    }

    // Ensure table booking_files exists (safety for local setups)
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS booking_files (
            file_id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            file_type ENUM('mugshot', 'fingerprint', 'medical_record', 'other', 'evidence') NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_booking_id (booking_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {
        $errors[] = "Database error ensuring booking_files table: " . $e->getMessage();
    }

    // Insert file info into database
    if (!empty($uploaded_files_info)) {
        try {
            $stmt = $conn->prepare("INSERT INTO booking_files (booking_id, file_type, file_path, original_name) VALUES (?, ?, ?, ?)");
            foreach ($uploaded_files_info as $file_info) {
                $stmt->bind_param('isss', 
                    $file_info['booking_id'], 
                    $file_info['file_type'], 
                    $file_info['file_path'],
                    $file_info['original_name']
                );
                if ($stmt->execute()) {
                    error_log("File record inserted successfully for booking {$file_info['booking_id']}: {$file_info['original_name']}");
                } else {
                    $errors[] = "Failed to insert file record for '{$file_info['original_name']}': " . $stmt->error;
                    error_log("Failed to insert file record: " . $stmt->error);
                }
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    return ['uploaded_files' => $uploaded_files_info, 'errors' => $errors];
}

// Function to get the next unique booking ID by checking both active and archived records
function getNextUniqueBookingId($conn) {
    try {
        // Get the highest booking_id from active bookings
        $active_result = $conn->query("SELECT MAX(booking_id) as max_active FROM bookings");
        $max_active = 0;
        if ($active_result && $active_result->num_rows > 0) {
            $row = $active_result->fetch_assoc();
            $max_active = (int)($row['max_active'] ?? 0);
        }
        
        // Get the highest booking_id from archived records
        $archived_result = $conn->query("SELECT MAX(CAST(record_id AS UNSIGNED)) as max_archived FROM archive_records WHERE module_name = 'Booking'");
        $max_archived = 0;
        if ($archived_result && $archived_result->num_rows > 0) {
            $row = $archived_result->fetch_assoc();
            $max_archived = (int)($row['max_archived'] ?? 0);
        }
        
        // Also check file uploads to see if there are higher IDs
        $file_max = 0;
        $file_result = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(file_path, '_', 1) AS UNSIGNED)) as max_file FROM booking_files");
        if ($file_result && $file_result->num_rows > 0) {
            $row = $file_result->fetch_assoc();
            $file_max = (int)($row['max_file'] ?? 0);
        }
        
        // Start with the highest ID + 1, ensuring we're well above any existing ID
        $next_id = max($max_active, $max_archived, $file_max) + 1;
        
        error_log("getNextUniqueBookingId: max_active=$max_active, max_archived=$max_archived, file_max=$file_max, starting with $next_id");
        
        // Double-check that the ID doesn't exist and find next available if it does
        $check_stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE booking_id = ?");
        $check_stmt->bind_param('i', $next_id);
        $check_stmt->execute();
        $count = $check_stmt->get_result()->fetch_row()[0];
        
        error_log("getNextUniqueBookingId: ID $next_id count = $count");
        
        // If ID exists, keep incrementing until we find an available one
        while ($count > 0) {
            $next_id++;
            $check_stmt->bind_param('i', $next_id);
            $check_stmt->execute();
            $count = $check_stmt->get_result()->fetch_row()[0];
            error_log("getNextUniqueBookingId: Trying ID $next_id, count = $count");
        }
        
        error_log("getNextUniqueBookingId: Final ID = $next_id");
        return $next_id;
        
    } catch (Exception $e) {
        error_log("Error getting next unique booking ID: " . $e->getMessage());
        // Fallback: use current AUTO_INCREMENT value
        $result = $conn->query("SHOW TABLE STATUS LIKE 'bookings'");
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $fallback_id = (int)$row['Auto_increment'];
            error_log("getNextUniqueBookingId: Using fallback AUTO_INCREMENT = $fallback_id");
            return $fallback_id;
        }
        error_log("getNextUniqueBookingId: Using ultimate fallback = 1");
        return 1; // Ultimate fallback
    }
}

function getTodayBookingCount() {
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM bookings WHERE DATE(booked_at) = CURDATE()";
        $result = $conn->query($query);
        $count = $result ? (int)$result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}

// logBookingActivity function is already defined in activity_logger.php
?>
