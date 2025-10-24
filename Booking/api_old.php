<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// Use shared database connection
require_once __DIR__ . '/../Includes/db.php';

// File upload configuration
$upload_dir = 'uploads/';
$allowed_file_types = [
    'mugshots' => ['image/jpeg', 'image/png', 'image/gif'],
    'fingerprints' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
    'medical_records' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
    'other_files' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'evidence_files' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'video/mp4', 'video/quicktime', 'audio/mpeg'] // NEW: Added evidence files with more types
];
$max_file_size = 5 * 1024 * 1024; // 5 MB

function handleFileUploads($booking_id, $conn) {
    global $upload_dir, $allowed_file_types, $max_file_size;
    $uploaded_files_info = [];
    $errors = [];

    // Ensure upload directories exist
    foreach (array_keys($allowed_file_types) as $type_key) {
        $dir_name = str_replace('_files', '', $type_key); // 'mugshots' -> 'mugshot'
        if (substr($dir_name, -1) === 's') { // If it ends with 's', remove it for singular type
            $dir_name = rtrim($dir_name, 's');
        }
        $target_subdir = $upload_dir . $dir_name . 's/'; // e.g., uploads/mugshots/
        if (!is_dir($target_subdir)) {
            mkdir($target_subdir, 0777, true);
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
            foreach ($file_array['name'] as $index => $name) {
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
                    $new_file_name = uniqid($booking_id . '_') . '.' . $file_extension;
                    $target_file = $target_subdir . $new_file_name;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $uploaded_files_info[] = [
                            'booking_id' => $booking_id,
                            'file_type' => $file_type_category,
                            'file_path' => $target_file
                        ];
                    } else {
                        $errors[] = "Failed to move uploaded file '{$name}'.";
                    }
                } elseif ($file_array['error'][$index] !== UPLOAD_ERR_NO_FILE) {
                    $errors[] = "Error uploading file '{$name}': " . $file_array['error'][$index];
                }
            }
        }
    }

    // Insert file info into database
    if (!empty($uploaded_files_info)) {
        $stmt = $conn->prepare("INSERT INTO booking_files (booking_id, file_type, file_path) VALUES (:booking_id, :file_type, :file_path)");
        foreach ($uploaded_files_info as $file_data) {
            $stmt->execute($file_data);
        }
    }

    return ['success' => empty($errors), 'errors' => $errors];
}


$rows_per_page = 5;

// Determine the actual HTTP method, considering FormData POST with _method override
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

switch ($method) {
    case 'GET':
        // New action to get full booking details including files
        if (isset($_GET['action']) && $_GET['action'] === 'get_booking_details') {
            $booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
            if ($booking_id > 0) {
                $stmt = $conn->prepare("SELECT
                    b.booking_id,
                    i.full_name,
                    i.age,
                    i.gender,
                    b.charge,
                    b.status,
                    b.booked_at,
                    s.full_name AS arresting_officer,
                    b.bail_amount,
                    b.last_update,
                    i.inmate_id
                    FROM bookings b
                    JOIN inmates i ON b.inmate_id = i.inmate_id
                    JOIN staff s ON b.arresting_officer_id = s.staff_id
                    WHERE b.booking_id = :booking_id");
                $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
                $stmt->execute();
                $booking_details = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($booking_details) {
                    // Fetch associated files
                    $stmt_files = $conn->prepare("SELECT file_type, file_path FROM booking_files WHERE booking_id = :booking_id ORDER BY file_type, uploaded_at");
                    $stmt_files->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
                    $stmt_files->execute();
                    $booking_details['files'] = $stmt_files->fetchAll(PDO::FETCH_ASSOC);

                    echo json_encode(['success' => true, 'data' => $booking_details]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Booking not found.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid booking ID.']);
            }
            exit(); // Exit after handling this specific request
        }

        // Original GET logic for paginated bookings list
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $gender_filter = isset($_GET['gender']) ? $_GET['gender'] : 'all-gender';
        $age_filter = isset($_GET['age']) ? $_GET['age'] : 'all-age';

        $offset = ($page - 1) * $rows_per_page;

        // Build the WHERE clause for filtering and searching
        $where_clauses = [];
        $params = [];
        $query_str = '';

        if (!empty($search)) {
            $where_clauses[] = "(i.full_name LIKE :search OR i.age LIKE :search_age OR i.gender LIKE :search_gender OR b.charge LIKE :search_charge)";
            $params[':search'] = '%' . $search . '%';
            $params[':search_age'] = '%' . $search . '%';
            $params[':search_gender'] = '%' . $search . '%';
            $params[':search_charge'] = '%' . $search . '%';
        }

        if ($gender_filter !== 'all-gender') {
            $where_clauses[] = "i.gender = :gender";
            $params[':gender'] = $gender_filter;
        }

        // Corrected and explicit age filter logic
        if ($age_filter !== 'all-age') {
            switch ($age_filter) {
                case '18-25':
                    $where_clauses[] = "i.age BETWEEN :age_min AND :age_max";
                    $params[':age_min'] = 18;
                    $params[':age_max'] = 25;
                    break;
                case '26-35':
                    $where_clauses[] = "i.age BETWEEN :age_min AND :age_max";
                    $params[':age_min'] = 26;
                    $params[':age_max'] = 35;
                    break;
                case '36-50':
                    $where_clauses[] = "i.age BETWEEN :age_min AND :age_max";
                    $params[':age_min'] = 36;
                    $params[':age_max'] = 50;
                    break;
                case '50-plus':
                    $where_clauses[] = "i.age >= :age_min";
                    $params[':age_min'] = 50;
                    break;
            }
        }

        if (!empty($where_clauses)) {
            $query_str = "WHERE " . implode(' AND ', $where_clauses);
        }

        // Get total number of rows
        $total_rows_stmt = $conn->prepare("SELECT COUNT(*) FROM bookings b JOIN inmates i ON b.inmate_id = i.inmate_id " . $query_str);
        $total_rows_stmt->execute($params);
        $total_rows = $total_rows_stmt->fetchColumn();
        $total_pages = ceil($total_rows / $rows_per_page);

        // Fetch data for the current page
        $stmt = $conn->prepare("SELECT
            b.booking_id,
            i.full_name,
            i.age,
            i.gender,
            b.charge,
            b.status,
            b.booked_at,
            s.full_name AS arresting_officer,
            b.bail_amount,
            b.last_update,
            i.inmate_id
            FROM bookings b
            JOIN inmates i ON b.inmate_id = i.inmate_id
            JOIN staff s ON b.arresting_officer_id = s.staff_id " . $query_str . "
            ORDER BY b.booking_id ASC LIMIT :limit OFFSET :offset");

        $stmt->bindParam(':limit', $rows_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        foreach ($params as $key => &$val) {
            $stmt->bindParam($key, $val);
        }
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => $bookings,
            'total_pages' => $total_pages,
            'current_page' => $page
        ]);
        break;

    case 'POST':
        // Create operation (now handles FormData)
        $full_name = $_POST['full_name'];
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $charge = $_POST['charge'];
        $status = $_POST['status'];
        $booked_at = $_POST['booked_at'];
        $arresting_officer = $_POST['arresting_officer'];
        $bail_amount = $_POST['bail_amount'];

        try {
            // First, find or create the inmate
            $stmt = $conn->prepare("SELECT inmate_id FROM inmates WHERE full_name = :full_name");
            $stmt->bindParam(':full_name', $full_name);
            $stmt->execute();
            $inmate_id = $stmt->fetchColumn();

            if (!$inmate_id) {
                $stmt = $conn->prepare("INSERT INTO inmates (full_name, age, gender) VALUES (:full_name, :age, :gender)");
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':age', $age);
                $stmt->bindParam(':gender', $gender);
                $stmt->execute();
                $inmate_id = $conn->lastInsertId();
            }

            // Next, find or create the arresting officer
            $stmt = $conn->prepare("SELECT staff_id FROM staff WHERE full_name = :full_name");
            $stmt->bindParam(':full_name', $arresting_officer);
            $stmt->execute();
            $officer_id = $stmt->fetchColumn();

            if (!$officer_id) {
                $stmt = $conn->prepare("INSERT INTO staff (full_name) VALUES (:full_name)");
                $stmt->bindParam(':full_name', $arresting_officer);
                $stmt->execute();
                $officer_id = $conn->lastInsertId();
            }

            // Finally, insert the new booking
            $stmt = $conn->prepare("INSERT INTO bookings (inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount) VALUES (:inmate_id, :charge, :status, :booked_at, :officer_id, :bail_amount)");
            $stmt->bindParam(':inmate_id', $inmate_id);
            $stmt->bindParam(':charge', $charge);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':booked_at', $booked_at);
            $stmt->bindParam(':officer_id', $officer_id);
            $stmt->bindParam(':bail_amount', $bail_amount);
            $stmt->execute();
            $booking_id = $conn->lastInsertId(); // Get the ID of the newly created booking

            // Handle file uploads
            $file_upload_result = handleFileUploads($booking_id, $conn);
            $message = 'Booking added successfully.';
            if (!empty($file_upload_result['errors'])) {
                $message .= ' Some files failed to upload: ' . implode(', ', $file_upload_result['errors']);
            }

            echo json_encode(['success' => true, 'message' => $message, 'booking_id' => $booking_id]);

        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => "Error adding booking: " . $e->getMessage()]);
        }
        break;

    case 'PUT':
        // Update operation (now handles FormData)
        $booking_id = $_POST['booking_id'];
        $inmate_id = $_POST['inmate_id'];
        $full_name = $_POST['full_name'];
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $charge = $_POST['charge'];
        $status = $_POST['status'];
        $booked_at = $_POST['booked_at'];
        $arresting_officer = $_POST['arresting_officer'];
        $bail_amount = $_POST['bail_amount'];

        try {
            // Update inmate details
            $stmt = $conn->prepare("UPDATE inmates SET full_name = :full_name, age = :age, gender = :gender WHERE inmate_id = :inmate_id");
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':age', $age);
            $stmt->bindParam(':gender', $gender);
            $stmt->bindParam(':inmate_id', $inmate_id);
            $stmt->execute();

            // Find or create arresting officer
            $stmt = $conn->prepare("SELECT staff_id FROM staff WHERE full_name = :full_name");
            $stmt->bindParam(':full_name', $arresting_officer);
            $stmt->execute();
            $officer_id = $stmt->fetchColumn();

            if (!$officer_id) {
                $stmt = $conn->prepare("INSERT INTO staff (full_name) VALUES (:full_name)");
                $stmt->bindParam(':full_name', $arresting_officer);
                $stmt->execute();
                $officer_id = $conn->lastInsertId();
            }

            // Update booking details
            $stmt = $conn->prepare("UPDATE bookings SET charge = :charge, status = :status, booked_at = :booked_at, arresting_officer_id = :officer_id, bail_amount = :bail_amount WHERE booking_id = :booking_id");
            $stmt->bindParam(':charge', $charge);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':booked_at', $booked_at);
            $stmt->bindParam(':officer_id', $officer_id);
            $stmt->bindParam(':bail_amount', $bail_amount);
            $stmt->bindParam(':booking_id', $booking_id);
            $stmt->execute();

            // Handle file uploads for existing booking
            $file_upload_result = handleFileUploads($booking_id, $conn);
            $message = 'Booking updated successfully.';
            if (!empty($file_upload_result['errors'])) {
                $message .= ' Some files failed to upload: ' . implode(', ', $file_upload_result['errors']);
            }

            echo json_encode(['success' => true, 'message' => $message]);

        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => "Error updating booking: " . $e->getMessage()]);
        }
        break;

    case 'DELETE':
        // Delete operation
        $data = json_decode(file_get_contents('php://input'), true);
        $booking_id = $data['booking_id'];

        try {
            // First, retrieve file paths to delete physical files
            $stmt = $conn->prepare("SELECT file_path FROM booking_files WHERE booking_id = :booking_id");
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->execute();
            $files_to_delete = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Delete records from booking_files table (ON DELETE CASCADE on bookings table will handle this if set up)
            // If not using CASCADE, uncomment the following:
            // $stmt = $conn->prepare("DELETE FROM booking_files WHERE booking_id = :booking_id");
            // $stmt->bindParam(':booking_id', $booking_id);
            // $stmt->execute();

            // Delete the booking itself
            $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = :booking_id");
            $stmt->bindParam(':booking_id', $booking_id);
            $stmt->execute();

            // Delete physical files after successful database deletion
            foreach ($files_to_delete as $file_path) {
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }

            echo json_encode(['success' => true, 'message' => 'Booking and associated files deleted successfully.']);

        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error deleting booking: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        break;
}
