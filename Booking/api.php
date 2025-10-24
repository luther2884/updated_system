<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// Start session and check authentication
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Start output buffering to ensure the API always returns JSON.
// This catches accidental PHP warnings/notices or HTML output and converts them to a JSON error response,
// while logging the raw HTML to the server error log for debugging.
ob_start();
register_shutdown_function(function () {
    $buf = ob_get_clean();
    if ($buf === null || $buf === '')
        return;
    $trim = trim($buf);
    $isJson = false;
    if ($trim !== '' && (isset($trim[0]) && ($trim[0] === '{' || $trim[0] === '['))) {
        json_decode($trim);
        $isJson = (json_last_error() === JSON_ERROR_NONE);
    }
    if ($isJson) {
        // Buffer already contains valid JSON output from the script; send it as-is
        echo $trim;
        return;
    }

    // Non-JSON output detected. Log the raw output and return a JSON error to the client.
    $snippet = substr($buf, 0, 2000);
    error_log("Booking API emitted non-JSON output: " . $snippet);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error: server produced unexpected output. See server logs for details.',
        'debug_html' => substr($buf, 0, 1000)
    ]);
});

require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/../Includes/activity_logger.php';

// Detect optional booking_code column presence so older DBs won't break
$has_booking_code = false;
try {
    $resColumns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'booking_code'");
    if ($resColumns && $resColumns->num_rows > 0) {
        $has_booking_code = true;
    }
} catch (Exception $e) {
    // ignore and assume column missing
}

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
        case 'generate_pdf':
            generateBookingPDF();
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
        case 'delete_file':
            deleteFile();
            break;
        default:
            createBooking();
            break;
    }
}

function listBookings()
{
    global $conn, $has_booking_code;

    $page = (int) ($_GET['page'] ?? 1);
    $search = $_GET['search'] ?? '';
    $gender = $_GET['gender'] ?? '';
    $age = $_GET['age'] ?? '';
    // Support client-provided limit, default 10, capped to prevent abuse
    $rows_per_page = (int) ($_GET['limit'] ?? 10);
    if ($rows_per_page <= 0) {
        $rows_per_page = 10;
    }
    if ($rows_per_page > 1000) {
        $rows_per_page = 1000;
    }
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
    $booking_code_select = $has_booking_code ? 'b.booking_code,' : '';
    $query = "SELECT
        b.booking_id,
        " . $booking_code_select . "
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

function getBooking()
{
    global $conn, $has_booking_code;

    $booking_id = (int) ($_GET['booking_id'] ?? 0);

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    // Check if emergency contact columns exist
    $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
    $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;

    if ($has_emergency_columns) {
        $query = "SELECT
            b.booking_id,
            i.first_name,
            i.middle_name,
            i.last_name,
            CONCAT(i.first_name, ' ', i.last_name) as full_name,
            i.age,
            i.gender,
            b.charge,
            b.status,
            b.booked_at,
            CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
            b.bail_amount,
            b.last_update,
            i.inmate_id,
            b.emergency_last_name,
            b.emergency_first_name,
            b.emergency_middle_name,
            b.emergency_email,
            b.emergency_phone,
            b.emergency_relationship
            FROM bookings b
            JOIN inmates i ON b.inmate_id = i.inmate_id
            LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
            WHERE b.booking_id = ?";
    } else {
        $query = "SELECT
            b.booking_id,
            i.first_name,
            i.middle_name,
            i.last_name,
            CONCAT(i.first_name, ' ', i.last_name) as full_name,
            i.age,
            i.gender,
            b.charge,
            b.status,
            b.booked_at,
            CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
            b.bail_amount,
            b.last_update,
            i.inmate_id,
            '' as emergency_last_name,
            '' as emergency_first_name,
            '' as emergency_middle_name,
            '' as emergency_email,
            '' as emergency_phone,
            '' as emergency_relationship
            FROM bookings b
            JOIN inmates i ON b.inmate_id = i.inmate_id
            LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
            WHERE b.booking_id = ?";
    }

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Ensure booking_code key exists for clients
        if (!isset($row['booking_code'])) {
            $row['booking_code'] = null;
        }
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
}

function createBooking()
{
    global $conn;

    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $posted_inmate_id = (int) ($_POST['inmate_id'] ?? 0);
    $age = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $charge = $_POST['charge'] ?? '';
    $status = $_POST['status'] ?? 'Active';
    $arresting_officer = $_POST['arresting_officer'] ?? '';
    $bail_amount = (float) ($_POST['bail_amount'] ?? 0);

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
    if (
        empty($emergency_first_name) || empty($emergency_last_name) || empty($emergency_email) ||
        empty($emergency_phone) || empty($emergency_relationship)
    ) {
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
                $inmate_id = (int) $posted_inmate_id;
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
                $inmate_id = (int) $inmate_result->fetch_row()[0];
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
                $officer_id = (int) $officer_result->fetch_row()[0];
            } else {
                // Fallback: also try matching by generated full_name where supported
                $fallback = $conn->prepare("SELECT staff_id FROM staff WHERE CONCAT(first_name, ' ', last_name) = ? LIMIT 1");
                $fallback->bind_param('s', $name);
                $fallback->execute();
                $res2 = $fallback->get_result();
                if ($res2 && $res2->num_rows > 0) {
                    $officer_id = (int) $res2->fetch_row()[0];
                } else {
                    // Create a basic staff record so the link is preserved
                    $insert_staff = $conn->prepare("INSERT INTO staff (first_name, last_name, status) VALUES (?, ?, 'Active')");
                    $insert_staff->bind_param('ss', $officer_first, $officer_last);
                    if ($insert_staff->execute()) {
                        $officer_id = (int) $conn->insert_id;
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
        // Generate booking_code in the format BK-YYYYMMDD-HHMMSS-XXXXXXX where XXXXXXX is zero-padded booking_id
        try {
            $booking_code = 'BK-' . date('Ymd-His') . '-' . str_pad((string) $booking_id, 7, '0', STR_PAD_LEFT);
            $upd = $conn->prepare("UPDATE bookings SET booking_code = ? WHERE booking_id = ?");
            if ($upd) {
                $upd->bind_param('si', $booking_code, $booking_id);
                $upd->execute();
                $upd->close();
            } else {
                error_log('createBooking: Failed to prepare booking_code update statement: ' . $conn->error);
            }
        } catch (Exception $e) {
            error_log('createBooking: Failed to set booking_code: ' . $e->getMessage());
            // proceed; booking exists even if booking_code update failed
        }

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

function updateBooking()
{
    global $conn;

    $booking_id = (int) ($_POST['booking_id'] ?? 0);
    $charge = $_POST['charge'] ?? '';
    $status = $_POST['status'] ?? '';
    $bail_amount = (float) ($_POST['bail_amount'] ?? 0);
    $arresting_officer = $_POST['arresting_officer'] ?? '';

    // Emergency contact information
    $emergency_last_name = trim($_POST['emergency_last_name'] ?? '');
    $emergency_first_name = trim($_POST['emergency_first_name'] ?? '');
    $emergency_middle_name = trim($_POST['emergency_middle_name'] ?? '');
    $emergency_email = trim($_POST['emergency_email'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $emergency_relationship = trim($_POST['emergency_relationship'] ?? '');

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    // Validate emergency contact information
    if (
        empty($emergency_first_name) || empty($emergency_last_name) || empty($emergency_email) ||
        empty($emergency_phone) || empty($emergency_relationship)
    ) {
        echo json_encode(['success' => false, 'message' => 'All emergency contact fields are required']);
        return;
    }

    // Validate email format
    if (!filter_var($emergency_email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid emergency contact email address']);
        return;
    }

    try {
        // Check if emergency contact columns exist
        $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
        $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;

        // Resolve arresting officer to staff_id (create if missing)
        $officer_id = null;
        if (!empty($arresting_officer)) {
            $name = trim($arresting_officer);
            $parts = explode(' ', $name, 2);
            $first = $parts[0];
            $last = isset($parts[1]) ? trim($parts[1]) : '';

            $q = $conn->prepare("SELECT staff_id FROM staff WHERE first_name = ? AND last_name = ? LIMIT 1");
            $q->bind_param('ss', $first, $last);
            $q->execute();
            $r = $q->get_result();
            if ($r && $r->num_rows > 0) {
                $officer_id = (int) $r->fetch_row()[0];
            } else {
                $q2 = $conn->prepare("SELECT staff_id FROM staff WHERE CONCAT(first_name, ' ', last_name) = ? LIMIT 1");
                $q2->bind_param('s', $name);
                $q2->execute();
                $r2 = $q2->get_result();
                if ($r2 && $r2->num_rows > 0) {
                    $officer_id = (int) $r2->fetch_row()[0];
                } else {
                    $ins = $conn->prepare("INSERT INTO staff (first_name, last_name, status) VALUES (?, ?, 'Active')");
                    $ins->bind_param('ss', $first, $last);
                    if ($ins->execute()) {
                        $officer_id = (int) $conn->insert_id;
                    }
                }
            }
        }

        if ($has_emergency_columns) {
            // Update booking with emergency contact fields
            $query = "UPDATE bookings SET charge = ?, status = ?, bail_amount = ?, arresting_officer_id = ?, emergency_last_name = ?, emergency_first_name = ?, emergency_middle_name = ?, emergency_email = ?, emergency_phone = ?, emergency_relationship = ?, last_update = NOW() WHERE booking_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('ssdissssssi', $charge, $status, $bail_amount, $officer_id, $emergency_last_name, $emergency_first_name, $emergency_middle_name, $emergency_email, $emergency_phone, $emergency_relationship, $booking_id);
        } else {
            // Update booking without emergency contact fields (fallback)
            $query = "UPDATE bookings SET charge = ?, status = ?, bail_amount = ?, arresting_officer_id = ?, last_update = NOW() WHERE booking_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('ssdis', $charge, $status, $bail_amount, $officer_id, $booking_id);
        }

        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Handle file uploads for existing booking
            $file_upload_result = handleFileUploads($booking_id, $conn);
            error_log("File upload result for update: " . print_r($file_upload_result, true));

            // Log booking update activity
            $inmateQuery = $conn->prepare("SELECT CONCAT(i.first_name, ' ', i.last_name) as inmate_name FROM inmates i JOIN bookings b ON i.inmate_id = b.inmate_id WHERE b.booking_id = ?");
            $inmateQuery->bind_param('i', $booking_id);
            $inmateQuery->execute();
            $inmateResult = $inmateQuery->get_result();
            $inmateName = $inmateResult->fetch_assoc()['inmate_name'] ?? 'Unknown';

            logBookingActivity('Updated', $booking_id, $inmateName, [
                'charge' => $charge,
                'status' => $status,
                'bail_amount' => $bail_amount
            ]);

            $message = 'Booking updated successfully.';
            if (!empty($file_upload_result['errors'])) {
                $message .= ' Some files failed to upload: ' . implode(', ', $file_upload_result['errors']);
            }
            if (!empty($file_upload_result['uploaded_files'])) {
                $message .= ' ' . count($file_upload_result['uploaded_files']) . ' file(s) uploaded successfully.';
            }

            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating booking: ' . $e->getMessage()]);
    }
}

function deleteBooking()
{
    global $conn;

    $booking_id = (int) ($_POST['booking_id'] ?? 0);

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        // Archive booking record
        require_once __DIR__ . '/../Includes/archive.php';
        $rowRes = $conn->query("SELECT * FROM bookings WHERE booking_id = $booking_id LIMIT 1");
        if ($rowRes && $rowRes->num_rows) {
            $row = $rowRes->fetch_assoc();
            archive_record($conn, 'Booking', $booking_id, $row);
        }

        // Get inmate name before deletion for logging
        $inmateQuery = $conn->prepare("SELECT CONCAT(i.first_name, ' ', i.last_name) as inmate_name FROM inmates i JOIN bookings b ON i.inmate_id = b.inmate_id WHERE b.booking_id = ?");
        $inmateQuery->bind_param('i', $booking_id);
        $inmateQuery->execute();
        $inmateResult = $inmateQuery->get_result();
        $inmateName = $inmateResult->fetch_assoc()['inmate_name'] ?? 'Unknown';

        $query = "DELETE FROM bookings WHERE booking_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Log booking deletion activity
            logBookingActivity('Deleted', $booking_id, $inmateName);
            echo json_encode(['success' => true, 'message' => 'Booking deleted and archived']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting booking: ' . $e->getMessage()]);
    }
}

function archiveBooking()
{
    global $conn;

    $booking_id = (int) ($_POST['booking_id'] ?? 0);

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        // Get inmate name before archiving for logging
        $inmateQuery = $conn->prepare("SELECT CONCAT(i.first_name, ' ', i.last_name) as inmate_name FROM inmates i JOIN bookings b ON i.inmate_id = b.inmate_id WHERE b.booking_id = ?");
        $inmateQuery->bind_param('i', $booking_id);
        $inmateQuery->execute();
        $inmateResult = $inmateQuery->get_result();
        $inmateName = $inmateResult->fetch_assoc()['inmate_name'] ?? 'Unknown';

        $query = "UPDATE bookings SET status = 'Archived', last_update = NOW() WHERE booking_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Log booking archive activity
            logBookingActivity('Archived', $booking_id, $inmateName);
            echo json_encode(['success' => true, 'message' => 'Booking archived successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found or already archived']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error archiving booking: ' . $e->getMessage()]);
    }
}

function getSingleBooking()
{
    global $conn, $has_booking_code;

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        // Check if emergency contact columns exist
        $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
        $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;

        $booking_code_select = $has_booking_code ? 'b.booking_code,' : '';
        if ($has_emergency_columns) {
            $query = "SELECT
                b.booking_id,
                " . $booking_code_select . "
                b.inmate_id,
                i.first_name,
                i.middle_name,
                i.last_name,
                CONCAT(i.first_name, ' ', i.last_name) as full_name,
                i.age,
                i.gender,
                b.charge,
                b.status,
                b.booked_at,
                CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
                b.bail_amount,
                b.last_update,
                b.court_number,
                b.court_date,
                b.facility_id,
                b.emergency_last_name,
                b.emergency_first_name,
                b.emergency_middle_name,
                b.emergency_email,
                b.emergency_phone,
                b.emergency_relationship
                FROM bookings b
                JOIN inmates i ON b.inmate_id = i.inmate_id
                LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
                WHERE b.booking_id = ?";
        } else {
            $query = "SELECT
                b.booking_id,
                " . $booking_code_select . "
                b.inmate_id,
                i.first_name,
                i.middle_name,
                i.last_name,
                CONCAT(i.first_name, ' ', i.last_name) as full_name,
                i.age,
                i.gender,
                b.charge,
                b.status,
                b.booked_at,
                CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
                b.bail_amount,
                b.last_update,
                b.court_number,
                b.court_date,
                b.facility_id,
                '' as emergency_last_name,
                '' as emergency_first_name,
                '' as emergency_middle_name,
                '' as emergency_email,
                '' as emergency_phone,
                '' as emergency_relationship
                FROM bookings b
                JOIN inmates i ON b.inmate_id = i.inmate_id
                LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
                WHERE b.booking_id = ?";
        }

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (!isset($row['booking_code'])) {
                $row['booking_code'] = null;
            }
            echo json_encode(['success' => true, 'data' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching booking: ' . $e->getMessage()]);
    }
}

function getBookingFiles()
{
    global $conn;

    $booking_id = (int) ($_GET['booking_id'] ?? 0);

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        $query = "SELECT file_id, file_type, file_path, original_name, uploaded_at 
                  FROM booking_files 
                  WHERE booking_id = ? 
                  ORDER BY uploaded_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $files = [];
        while ($row = $result->fetch_assoc()) {
            // Verify file still exists
            if (file_exists($row['file_path'])) {
                $files[] = $row;
            } else {
                error_log("File not found on disk: " . $row['file_path'] . " for booking $booking_id");
            }
        }

        error_log("Found " . count($files) . " files for booking $booking_id");
        echo json_encode(['success' => true, 'files' => $files]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching files: ' . $e->getMessage()]);
    }
}

function getTodayBookingCount()
{
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM bookings WHERE DATE(booked_at) = CURDATE()";
        $result = $conn->query($query);
        $count = $result ? (int) $result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}

function handleFileUploads($booking_id, $conn)
{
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

        // Use consistent directory names
        $dir_mapping = [
            'mugshot' => 'mugshots',
            'fingerprint' => 'fingerprints',
            'medical_record' => 'medical_records',
            'evidence' => 'evidence_files',  // Use consistent name
            'other' => 'other_files'        // Use consistent name
        ];

        $dir_name = $dir_mapping[$file_type_category] ?? $file_type_category . 's';
        $target_subdir = $upload_dir . $dir_name . '/';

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

                    // For webcam captures, preserve the original filename
                    if (strpos($name, 'mugshot_') === 0 || strpos($name, 'medicalRecord_') === 0 || strpos($name, 'evidence_') === 0) {
                        // This is a webcam capture - keep original name but add booking ID prefix
                        $new_file_name = $booking_id . '_' . $name;
                    } else {
                        // Regular file upload - create unique filename with booking ID prefix and timestamp
                        $timestamp = time();
                        $random_string = substr(md5(uniqid(rand(), true)), 0, 8);
                        $new_file_name = $booking_id . '_' . $timestamp . '_' . $random_string . '.' . $file_extension;
                    }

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
                $stmt->bind_param(
                    'isss',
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

function saveEvidenceDescriptions()
{
    global $conn;

    try {
        // Clear any previous output
        if (ob_get_level()) {
            ob_clean();
        }

        // Check database connection
        if ($conn->connect_error) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
            return;
        }

        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $evidence_descriptions = $_POST['evidence_descriptions'] ?? [];

        if ($booking_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
            return;
        }

        // Check if the table exists, create it if it doesn't
        $table_check = $conn->query("SHOW TABLES LIKE 'booking_evidence_descriptions'");
        if ($table_check->num_rows == 0) {
            // Create the table if it doesn't exist
            $create_table_sql = "CREATE TABLE booking_evidence_descriptions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id INT NOT NULL,
                evidence_description TEXT,
                descriptions TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_booking_id (booking_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

            if (!$conn->query($create_table_sql)) {
                throw new Exception("Failed to create booking_evidence_descriptions table: " . $conn->error);
            }
        }

        $conn->begin_transaction();

        $saved_count = 0;
        $errors = [];

        foreach ($evidence_descriptions as $evidence_id => $descriptions) {
            if (!empty(trim($descriptions))) {
                // Insert evidence description directly into the table
                $desc_stmt = $conn->prepare("INSERT INTO booking_evidence_descriptions (booking_id, evidence_description, descriptions) VALUES (?, ?, ?)");
                $desc_stmt->bind_param('iss', $booking_id, $evidence_id, $descriptions);

                if ($desc_stmt->execute()) {
                    $saved_count++;
                } else {
                    $error_msg = "Failed to save evidence description: " . $desc_stmt->error;
                    $errors[] = $error_msg;
                    error_log($error_msg);
                }
            }
        }

        $conn->commit();

        $message = "Saved {$saved_count} evidence descriptions";
        if (!empty($errors)) {
            $message .= ". Errors: " . implode(', ', $errors);
        }

        // Clear any output before sending JSON
        if (ob_get_level()) {
            ob_clean();
        }

        echo json_encode(['success' => true, 'message' => $message, 'saved_count' => $saved_count]);

    } catch (Exception $e) {
        if (isset($conn) && $conn->ping()) {
            $conn->rollback();
        }

        // Clear any output before sending error JSON
        if (ob_get_level()) {
            ob_clean();
        }

        error_log('saveEvidenceDescriptions error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        echo json_encode(['success' => false, 'message' => 'Error saving evidence descriptions: ' . $e->getMessage()]);
    } catch (Error $e) {
        if (isset($conn) && $conn->ping()) {
            $conn->rollback();
        }

        // Clear any output before sending error JSON
        if (ob_get_level()) {
            ob_clean();
        }

        error_log('saveEvidenceDescriptions fatal error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        echo json_encode(['success' => false, 'message' => 'Fatal error saving evidence descriptions: ' . $e->getMessage()]);
    }
}

// Search bookings by name or ID
function searchBookings()
{
    global $conn;

    $query = $_GET['query'] ?? '';

    if (empty($query)) {
        echo json_encode(['success' => false, 'message' => 'Search query is required']);
        return;
    }

    try {
        $searchTerm = $conn->real_escape_string($query);

        // Search by booking ID or inmate name using proper JOIN structure
        $sql = "SELECT 
                    b.booking_id,
                    i.inmate_id,
                    i.first_name,
                    i.last_name,
                    i.middle_name,
                    CONCAT(i.first_name, ' ', i.last_name) as full_name,
                    i.age,
                    i.gender,
                    b.charge,
                    b.status,
                    b.booked_at,
                    b.bail_amount,
                    CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer
                FROM bookings b
                JOIN inmates i ON b.inmate_id = i.inmate_id
                LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
                WHERE b.booking_id = ? 
                OR CONCAT(i.first_name, ' ', i.last_name) LIKE ? 
                OR i.first_name LIKE ? 
                OR i.last_name LIKE ?
                ORDER BY b.booking_id DESC";

        $stmt = $conn->prepare($sql);
        $searchPattern = "%{$searchTerm}%";
        $stmt->bind_param("isss", $searchTerm, $searchPattern, $searchPattern, $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();

        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }

        if (count($bookings) > 0) {
            echo json_encode([
                'success' => true,
                'data' => $bookings[0], // Return the first match
                'message' => 'Booking found'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No bookings found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Search error: ' . $e->getMessage()]);
    }
}

// Function to get the next unique booking ID by checking both active and archived records
function getNextUniqueBookingId($conn)
{
    try {
        // Get the highest booking_id from active bookings
        $active_result = $conn->query("SELECT MAX(booking_id) as max_active FROM bookings");
        $max_active = 0;
        if ($active_result && $active_result->num_rows > 0) {
            $row = $active_result->fetch_assoc();
            $max_active = (int) ($row['max_active'] ?? 0);
        }

        // Get the highest booking_id from archived records
        $archived_result = $conn->query("SELECT MAX(CAST(record_id AS UNSIGNED)) as max_archived FROM archive_records WHERE module_name = 'Booking'");
        $max_archived = 0;
        if ($archived_result && $archived_result->num_rows > 0) {
            $row = $archived_result->fetch_assoc();
            $max_archived = (int) ($row['max_archived'] ?? 0);
        }

        // Also check file uploads to see if there are higher IDs
        $file_max = 0;
        $file_result = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(file_path, '_', 1) AS UNSIGNED)) as max_file FROM booking_files");
        if ($file_result && $file_result->num_rows > 0) {
            $row = $file_result->fetch_assoc();
            $file_max = (int) ($row['max_file'] ?? 0);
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
            $fallback_id = (int) $row['Auto_increment'];
            error_log("getNextUniqueBookingId: Using fallback AUTO_INCREMENT = $fallback_id");
            return $fallback_id;
        }
        error_log("getNextUniqueBookingId: Using ultimate fallback = 1");
        return 1; // Ultimate fallback
    }
}

function downloadBookingFiles()
{
    global $conn;

    $booking_id = (int) ($_GET['booking_id'] ?? 0);
    if ($booking_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        // Get all files for this booking
        $query = "SELECT file_id, file_type, file_path, original_name, uploaded_at 
                  FROM booking_files 
                  WHERE booking_id = ? 
                  ORDER BY file_type, uploaded_at";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $files = [];
        while ($row = $result->fetch_assoc()) {
            if (file_exists($row['file_path'])) {
                $files[] = $row;
            }
        }
        $stmt->close();

        if (empty($files)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No files found for this booking']);
            return;
        }

        // Create a temporary zip file
        $zip_filename = "booking_{$booking_id}_files_" . date('Y-m-d_H-i-s') . ".zip";
        $zip_path = sys_get_temp_dir() . '/' . $zip_filename;

        $zip = new ZipArchive();
        if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Cannot create zip file']);
            return;
        }

        // Add files to zip, organized by type
        $type_folders = [
            'mugshot' => 'Mugshots',
            'fingerprint' => 'Fingerprints',
            'medical_record' => 'Medical_Records',
            'other' => 'Other_Files',
            'evidence' => 'Evidence_Files'
        ];

        foreach ($files as $file) {
            $folder = $type_folders[$file['file_type']] ?? 'Other_Files';
            $zip_path_internal = $folder . '/' . $file['original_name'];

            // Handle duplicate names by adding a number
            $counter = 1;
            $original_name = pathinfo($file['original_name'], PATHINFO_FILENAME);
            $extension = pathinfo($file['original_name'], PATHINFO_EXTENSION);

            while ($zip->locateName($zip_path_internal) !== false) {
                $zip_path_internal = $folder . '/' . $original_name . '_' . $counter . '.' . $extension;
                $counter++;
            }

            $zip->addFile($file['file_path'], $zip_path_internal);
        }

        $zip->close();

        // Set headers for file download
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
        header('Content-Length: ' . filesize($zip_path));
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

        // Output the file
        readfile($zip_path);

        // Clean up the temporary file
        unlink($zip_path);

    } catch (Exception $e) {
        error_log("Error downloading booking files: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error downloading files: ' . $e->getMessage()]);
    }
}

function generateBookingPDF()
{
    global $conn;

    $booking_id = (int) ($_GET['booking_id'] ?? 0);
    if ($booking_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    try {
        // Get booking and inmate information
        $check_columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
        $has_emergency_columns = $check_columns && $check_columns->num_rows > 0;

        if ($has_emergency_columns) {
            $query = "SELECT
                b.booking_id,
                i.first_name,
                i.middle_name,
                i.last_name,
                CONCAT(i.first_name, ' ', i.last_name) as full_name,
                i.age,
                i.gender,
                b.charge,
                b.status,
                b.booked_at,
                CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
                b.bail_amount,
                b.last_update,
                i.inmate_id,
                b.emergency_last_name,
                b.emergency_first_name,
                b.emergency_middle_name,
                b.emergency_email,
                b.emergency_phone,
                b.emergency_relationship
                FROM bookings b
                JOIN inmates i ON b.inmate_id = i.inmate_id
                LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
                WHERE b.booking_id = ?";
        } else {
            $query = "SELECT
                b.booking_id,
                i.first_name,
                i.middle_name,
                i.last_name,
                CONCAT(i.first_name, ' ', i.last_name) as full_name,
                i.age,
                i.gender,
                b.charge,
                b.status,
                b.booked_at,
                CONCAT(s.first_name, ' ', s.last_name) AS arresting_officer,
                b.bail_amount,
                b.last_update,
                i.inmate_id,
                '' as emergency_last_name,
                '' as emergency_first_name,
                '' as emergency_middle_name,
                '' as emergency_email,
                '' as emergency_phone,
                '' as emergency_relationship
                FROM bookings b
                JOIN inmates i ON b.inmate_id = i.inmate_id
                LEFT JOIN staff s ON b.arresting_officer_id = s.staff_id
                WHERE b.booking_id = ?";
        }

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
            return;
        }

        $booking = $result->fetch_assoc();
        $stmt->close();

        // Get all files for this booking
        $files_query = "SELECT file_id, file_type, file_path, original_name, uploaded_at 
                       FROM booking_files 
                       WHERE booking_id = ? 
                       ORDER BY file_type, uploaded_at";
        $files_stmt = $conn->prepare($files_query);
        $files_stmt->bind_param('i', $booking_id);
        $files_stmt->execute();
        $files_result = $files_stmt->get_result();

        $files = [];
        while ($row = $files_result->fetch_assoc()) {
            if (file_exists($row['file_path'])) {
                $files[] = $row;
            }
        }
        $files_stmt->close();

        // Generate HTML content for PDF printing
        $html_content = generatePDFContent($booking, $files);

        // Set headers for HTML content that can be printed as PDF
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

        // Add JavaScript to automatically trigger print dialog
        $html_content = str_replace('</body>', '
    <script>
        // Auto-trigger print dialog when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>', $html_content);

        // Output HTML content with print styles
        echo $html_content;

    } catch (Exception $e) {
        error_log("Error generating booking PDF: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error generating PDF: ' . $e->getMessage()]);
    }
}

function generatePDFContent($booking, $files)
{
    // Generate HTML content optimized for PDF printing
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inmate Documentation Report</title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
        
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            line-height: 1.4;
            color: #333;
        }
        
        .header { 
            text-align: center; 
            border-bottom: 2px solid #333; 
            padding-bottom: 20px; 
            margin-bottom: 30px; 
        }
        
        .header h1 { 
            color: #333; 
            margin: 0; 
            font-size: 24px;
        }
        
        .header h2 { 
            color: #666; 
            margin: 5px 0; 
            font-size: 16px;
        }
        
        .inmate-info { 
            background: #f8f9fa; 
            padding: 20px; 
            border: 1px solid #dee2e6; 
            margin-bottom: 30px; 
        }
        
        .info-row { 
            display: flex; 
            margin-bottom: 8px; 
            page-break-inside: avoid;
        }
        
        .info-label { 
            font-weight: bold; 
            width: 200px; 
            min-width: 200px;
        }
        
        .info-value { 
            flex: 1; 
            word-wrap: break-word;
        }
        
        .section { 
            margin-bottom: 30px; 
            page-break-inside: avoid;
        }
        
        .section h3 { 
            color: #333; 
            border-bottom: 1px solid #ccc; 
            padding-bottom: 5px; 
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .image-container { 
            margin: 15px 0; 
            text-align: center; 
            page-break-inside: avoid;
        }
        
        .image-container img { 
            max-width: 100%; 
            max-height: 300px; 
            border: 1px solid #ddd; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .image-label { 
            font-weight: bold; 
            margin-top: 8px; 
            color: #666; 
            font-size: 12px;
        }
        
        .no-files { 
            text-align: center; 
            color: #999; 
            font-style: italic; 
            padding: 20px; 
        }
        
        .footer { 
            margin-top: 50px; 
            text-align: center; 
            color: #666; 
            font-size: 12px; 
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
    </style>
    <script>
        function printPDF() {
            window.print();
        }
    </script>
</head>
<body>
    <button class="print-button no-print" onclick="printPDF()">🖨️ Print PDF</button>
    
    <div class="header">
        <h1>INMATE DOCUMENTATION REPORT</h1>
        <h2>Correctional Facility Management System</h2>
    </div>
    
    <div class="inmate-info">
        <h3>Inmate Information</h3>
        <div class="info-row">
            <div class="info-label">Full Name:</div>
            <div class="info-value">' . htmlspecialchars($booking['full_name']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Booking ID:</div>
            <div class="info-value">' . htmlspecialchars($booking['booking_id']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Inmate ID:</div>
            <div class="info-value">' . htmlspecialchars($booking['inmate_id']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Date Booked:</div>
            <div class="info-value">' . date('F j, Y \a\t g:i A', strtotime($booking['booked_at'])) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Age:</div>
            <div class="info-value">' . htmlspecialchars($booking['age']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Gender:</div>
            <div class="info-value">' . htmlspecialchars($booking['gender']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Charge:</div>
            <div class="info-value">' . htmlspecialchars($booking['charge']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Status:</div>
            <div class="info-value">' . htmlspecialchars($booking['status']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Arresting Officer:</div>
            <div class="info-value">' . htmlspecialchars($booking['arresting_officer'] ?? 'N/A') . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Bail Amount:</div>
            <div class="info-value">$' . number_format($booking['bail_amount'], 2) . '</div>
        </div>';

    // Add emergency contact info if available
    if (!empty($booking['emergency_first_name']) || !empty($booking['emergency_last_name'])) {
        $html .= '
        <div class="info-row">
            <div class="info-label">Emergency Contact:</div>
            <div class="info-value">' . htmlspecialchars(trim($booking['emergency_first_name'] . ' ' . $booking['emergency_last_name'])) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Emergency Phone:</div>
            <div class="info-value">' . htmlspecialchars($booking['emergency_phone']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Emergency Relationship:</div>
            <div class="info-value">' . htmlspecialchars($booking['emergency_relationship']) . '</div>
        </div>';
    }

    $html .= '
    </div>';

    // Organize files by type
    $files_by_type = [
        'mugshot' => [],
        'fingerprint' => [],
        'medical_record' => [],
        'evidence' => [],
        'other' => []
    ];

    foreach ($files as $file) {
        $files_by_type[$file['file_type']][] = $file;
    }

    // Add sections for each file type
    $section_titles = [
        'mugshot' => 'Mugshot Photos',
        'fingerprint' => 'Fingerprint Records',
        'medical_record' => 'Medical Records',
        'evidence' => 'Evidence Photos',
        'other' => 'Other Documents'
    ];

    foreach ($files_by_type as $type => $type_files) {
        if (!empty($type_files)) {
            $html .= '
    <div class="section">
        <h3>' . $section_titles[$type] . '</h3>';

            foreach ($type_files as $file) {
                $file_extension = strtolower(pathinfo($file['file_path'], PATHINFO_EXTENSION));
                $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif']);

                if ($is_image) {
                    // Convert image to base64 for embedding
                    $image_data = base64_encode(file_get_contents($file['file_path']));
                    $mime_type = mime_content_type($file['file_path']);

                    $html .= '
        <div class="image-container">
            <img src="data:' . $mime_type . ';base64,' . $image_data . '" alt="' . htmlspecialchars($file['original_name']) . '">
            <div class="image-label">' . htmlspecialchars($file['original_name']) . '</div>
        </div>';
                } else {
                    $html .= '
        <div class="image-container">
            <div class="image-label">' . htmlspecialchars($file['original_name']) . ' (File: ' . $file_extension . ')</div>
        </div>';
                }
            }

            $html .= '
    </div>';
        }
    }

    // If no files, show message
    if (empty($files)) {
        $html .= '
    <div class="section">
        <div class="no-files">No files uploaded for this booking.</div>
    </div>';
    }

    $html .= '
    <div class="footer">
        <p>Generated on ' . date('F j, Y \a\t g:i A') . '</p>
        <p>Correctional Facility Management System</p>
    </div>
</body>
</html>';

    return $html;
}

function deleteFile()
{
    global $conn;

    $file_id = (int) ($_POST['file_id'] ?? 0);

    if ($file_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid file ID']);
        return;
    }

    try {
        // Get file information before deletion
        $query = "SELECT file_id, booking_id, file_type, file_path, original_name FROM booking_files WHERE file_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $file_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'File not found']);
            return;
        }

        $file = $result->fetch_assoc();

        // Delete the database record
        $delete_query = "DELETE FROM booking_files WHERE file_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param('i', $file_id);

        if ($delete_stmt->execute()) {
            // Try to delete the physical file
            if (file_exists($file['file_path'])) {
                if (unlink($file['file_path'])) {
                    error_log("File deleted successfully: {$file['file_path']}");
                } else {
                    error_log("Failed to delete physical file: {$file['file_path']}");
                }
            } else {
                error_log("Physical file not found: {$file['file_path']}");
            }

            // Log the deletion activity
            logBookingActivity('File Deleted', $file['booking_id'], "Deleted file: {$file['original_name']}");

            echo json_encode([
                'success' => true,
                'message' => 'File deleted successfully',
                'deleted_file' => $file
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete file record']);
        }

    } catch (Exception $e) {
        error_log("Error deleting file: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error deleting file: ' . $e->getMessage()]);
    }
}
?>