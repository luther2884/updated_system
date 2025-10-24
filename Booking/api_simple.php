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

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Handle different actions
if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            listBookings();
            break;
        case 'get':
            getBooking();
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
    $rows_per_page = 10;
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
        $stmt->bind_param($param_types . 'ii', ...$params, $rows_per_page, $offset);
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

function getBooking() {
    global $conn;
    
    $booking_id = (int)($_GET['booking_id'] ?? 0);
    
    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }
    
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
        WHERE b.booking_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
}

function createBooking() {
    global $conn;
    
    $full_name = $_POST['full_name'] ?? '';
    $age = (int)($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $charge = $_POST['charge'] ?? '';
    $status = $_POST['status'] ?? 'Active';
    $arresting_officer = $_POST['arresting_officer'] ?? '';
    $bail_amount = (float)($_POST['bail_amount'] ?? 0);
    
    if (empty($full_name) || empty($charge)) {
        echo json_encode(['success' => false, 'message' => 'Full name and charge are required']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Check if inmate exists
        $name_parts = explode(' ', trim($full_name), 2);
        $first_name = $name_parts[0];
        $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        
        $inmate_query = "SELECT inmate_id FROM inmates WHERE first_name = ? AND last_name = ?";
        $inmate_stmt = $conn->prepare($inmate_query);
        $inmate_stmt->bind_param('ss', $first_name, $last_name);
        $inmate_stmt->execute();
        $inmate_result = $inmate_stmt->get_result();
        
        if ($inmate_result->num_rows > 0) {
            $inmate_id = $inmate_result->fetch_row()[0];
        } else {
            // Create new inmate
            $create_inmate = "INSERT INTO inmates (first_name, last_name, age, gender, status) VALUES (?, ?, ?, ?, 'Active')";
            $create_stmt = $conn->prepare($create_inmate);
            $create_stmt->bind_param('ssis', $first_name, $last_name, $age, $gender);
            $create_stmt->execute();
            $inmate_id = $conn->insert_id;
        }
        
        // Get arresting officer ID
        $officer_id = null;
        if (!empty($arresting_officer)) {
            $officer_parts = explode(' ', trim($arresting_officer), 2);
            $officer_first = $officer_parts[0];
            $officer_last = isset($officer_parts[1]) ? $officer_parts[1] : '';
            
            $officer_query = "SELECT staff_id FROM staff WHERE first_name = ? AND last_name = ?";
            $officer_stmt = $conn->prepare($officer_query);
            $officer_stmt->bind_param('ss', $officer_first, $officer_last);
            $officer_stmt->execute();
            $officer_result = $officer_stmt->get_result();
            
            if ($officer_result->num_rows > 0) {
                $officer_id = $officer_result->fetch_row()[0];
            }
        }
        
        // Create booking
        $booking_query = "INSERT INTO bookings (inmate_id, charge, status, booked_at, arresting_officer_id, bail_amount, last_update) VALUES (?, ?, ?, NOW(), ?, ?, NOW())";
        $booking_stmt = $conn->prepare($booking_query);
        $booking_stmt->bind_param('issid', $inmate_id, $charge, $status, $officer_id, $bail_amount);
        $booking_stmt->execute();
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Booking created successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error creating booking: ' . $e->getMessage()]);
    }
}

function updateBooking() {
    global $conn;
    
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $charge = $_POST['charge'] ?? '';
    $status = $_POST['status'] ?? '';
    $bail_amount = (float)($_POST['bail_amount'] ?? 0);
    
    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }
    
    try {
        $query = "UPDATE bookings SET charge = ?, status = ?, bail_amount = ?, last_update = NOW() WHERE booking_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ssdi', $charge, $status, $bail_amount, $booking_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Booking updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating booking: ' . $e->getMessage()]);
    }
}

function deleteBooking() {
    global $conn;
    
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    
    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }
    
    try {
        // Archive booking record
        require_once __DIR__ . '/../Includes/archive.php';
        $rowRes = $conn->query("SELECT * FROM bookings WHERE booking_id = $booking_id LIMIT 1");
        if ($rowRes && $rowRes->num_rows) { $row = $rowRes->fetch_assoc(); archive_record($conn, 'Booking', $booking_id, $row); }

        $query = "DELETE FROM bookings WHERE booking_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Booking deleted and archived']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting booking: ' . $e->getMessage()]);
    }
}
?>



