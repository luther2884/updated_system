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

require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'staff':
        listStaff();
        break;
    case 'get_attendance_issues':
        getAttendanceIssuesBadge();
        break;
    case 'save_staff':
        saveStaff();
        break;
    case 'save_role':
        echo json_encode(['success' => false, 'message' => 'Role assignment is disabled. All users are automatically assigned Admin role.']);
        break;
    case 'list_roles':
        listRoles();
        break;
    case 'save_schedule':
        saveSchedule();
        break;
    case 'list_schedules':
        listSchedules();
        break;
    case 'log_incident':
        logIncident();
        break;
    case 'list_incidents':
        listIncidents();
        break;
    case 'send_message':
        sendMessage();
        break;
    case 'list_messages':
        listMessages();
        break;
    case 'delete_staff':
        deleteStaff();
        break;
    case 'archive_staff':
        archiveStaff();
        break;
    case 'get_staff':
        getStaff();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function listStaff() {
    global $conn;
    
    // First, ensure all admins are synced to staff table
    require_once __DIR__ . '/../Admin/admin_api.php';
    syncAllAdminsToStaff();
    
    // Get all staff (including admins) ordered by created_at DESC to show newest first
    // But sequential numbers should be based on creation order (oldest = 1, newest = highest)
    $sql = "
        SELECT s.*, 
               ROW_NUMBER() OVER (ORDER BY s.created_at ASC) AS sequential_number
        FROM staff s
        ORDER BY s.created_at DESC
    ";

    $result = $conn->query($sql);

    $staff = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $staff[] = $row;
        }
    }

    echo json_encode(['success' => true, 'data' => $staff]);
}

function getAttendanceIssuesBadge() {
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM staff_attendance WHERE status IN ('Absent','Late') AND DATE(attendance_date) = CURDATE()";
        $result = $conn->query($query);
        $count = $result ? (int)$result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}

function saveStaff() {
    global $conn;
    
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $badgeNumber = $_POST['badge_number'] ?? '';
    $position = $_POST['position'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $status = $_POST['status'] ?? 'Active';
    
    try {
        if ($staffId > 0) {
            // Update existing staff
            $query = "UPDATE staff SET 
                first_name = ?, last_name = ?, badge_number = ?, position = ?, 
                email = ?, phone = ?, status = ?
                WHERE staff_id = ?";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param('sssssssi', 
                $firstName, $lastName, $badgeNumber, $position, 
                $email, $phone, $status, $staffId
            );
        } else {
            // Insert new staff
            $query = "INSERT INTO staff (
                first_name, last_name, badge_number, position, 
                email, phone, status, hire_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param('sssssss', 
                $firstName, $lastName, $badgeNumber, $position, 
                $email, $phone, $status
            );
        }
        
        if ($stmt->execute()) {
            $message = $staffId > 0 ? 'Staff updated successfully' : 'Staff added successfully';
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving staff: ' . $stmt->error]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteStaff() {
    global $conn;
    
    $staffId = (int)($_POST['staff_id'] ?? 0);
    
    if ($staffId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid staff ID']);
        return;
    }
    
    // Check if staff has associated records
    $checkQuery = "SELECT COUNT(*) as count FROM bookings WHERE arresting_officer_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('i', $staffId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $checkStmt->close();
    
    if ($count > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete staff with associated records']);
        return;
    }

    // Archive staff
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM staff WHERE staff_id = $staffId LIMIT 1");
    if ($rowRes && $rowRes->num_rows) {
        $row = $rowRes->fetch_assoc();
        archive_record($conn, 'StaffManagement', $staffId, $row);
    }

    $query = "DELETE FROM staff WHERE staff_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $staffId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Staff deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting staff']);
    }
    
    $stmt->close();
}

function archiveStaff() {
    global $conn;
    
    $staffId = (int)($_POST['staff_id'] ?? 0);
    
    if ($staffId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid staff ID']);
        return;
    }
    
    try {
        // Check if staff has associated records
        $checkQuery = "SELECT COUNT(*) as count FROM bookings WHERE arresting_officer_id = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('i', $staffId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $checkStmt->close();
        
        if ($count > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot archive staff with associated records']);
            return;
        }

        // Archive staff by setting status to 'Archived'
        $query = "UPDATE staff SET status = 'Archived' WHERE staff_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $staffId);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Staff archived successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error archiving staff']);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getStaff() {
    global $conn;
    
    $staffId = (int)($_GET['staff_id'] ?? 0);
    
    if ($staffId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid staff ID']);
        return;
    }
    
    $query = "SELECT * FROM staff WHERE staff_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $staffId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Staff not found']);
    }
    
    $stmt->close();
}

function ensureStaffAuxTables($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS staff_roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        role VARCHAR(50) NOT NULL,
        permissions JSON NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS staff_schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        shift_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        location VARCHAR(100) NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS staff_incidents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        incident_date DATETIME NOT NULL,
        type ENUM('Performance','Incident','Commendation') DEFAULT 'Incident',
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS staff_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        title VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        level ENUM('info','warning','urgent') DEFAULT 'info',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function saveRole() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    $permissions = $_POST['permissions'] ?? null; // JSON string
    if ($staffId<=0 || $role==='') { echo json_encode(['success'=>false,'message'=>'Missing staff_id or role']); return; }
    $stmt = $conn->prepare("INSERT INTO staff_roles (staff_id, role, permissions) VALUES (?,?,?)");
    $stmt->bind_param('iss', $staffId, $role, $permissions);
    if ($stmt->execute()) echo json_encode(['success'=>true,'message'=>'Role assigned']); else echo json_encode(['success'=>false,'message'=>'Failed to assign role']);
    $stmt->close();
}

function listRoles() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_GET['staff_id'] ?? 0);
    if ($staffId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid staff ID']); return; }
    $stmt = $conn->prepare("SELECT id, role, permissions, assigned_at FROM staff_roles WHERE staff_id = ? ORDER BY assigned_at DESC");
    $stmt->bind_param('i', $staffId); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()){$rows[]=$r;} $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}

function saveSchedule() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $date = $_POST['shift_date'] ?? '';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';
    $location = $_POST['location'] ?? null;
    $notes = $_POST['notes'] ?? null;
    if ($staffId<=0 || $date==='' || $start==='' || $end==='') { echo json_encode(['success'=>false,'message'=>'Missing schedule fields']); return; }
    $stmt = $conn->prepare("INSERT INTO staff_schedules (staff_id, shift_date, start_time, end_time, location, notes) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param('isssss', $staffId, $date, $start, $end, $location, $notes);
    if ($stmt->execute()) echo json_encode(['success'=>true,'message'=>'Schedule saved']); else echo json_encode(['success'=>false,'message'=>'Failed to save schedule']);
    $stmt->close();
}

function listSchedules() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_GET['staff_id'] ?? 0);
    if ($staffId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid staff ID']); return; }
    $stmt = $conn->prepare("SELECT id, shift_date, start_time, end_time, location, notes FROM staff_schedules WHERE staff_id = ? ORDER BY shift_date DESC, start_time DESC");
    $stmt->bind_param('i',$staffId); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()){$rows[]=$r;} $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}

function logIncident() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $type = $_POST['type'] ?? 'Incident';
    $details = $_POST['details'] ?? '';
    $when = $_POST['incident_date'] ?? date('Y-m-d H:i:s');
    if ($staffId<=0 || $details==='') { echo json_encode(['success'=>false,'message'=>'Missing incident fields']); return; }
    $stmt = $conn->prepare("INSERT INTO staff_incidents (staff_id, incident_date, type, details) VALUES (?,?,?,?)");
    $stmt->bind_param('isss', $staffId, $when, $type, $details);
    if ($stmt->execute()) echo json_encode(['success'=>true,'message'=>'Incident logged']); else echo json_encode(['success'=>false,'message'=>'Failed to log incident']);
    $stmt->close();
}

function listIncidents() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_GET['staff_id'] ?? 0);
    if ($staffId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid staff ID']); return; }
    $stmt = $conn->prepare("SELECT id, incident_date, type, details FROM staff_incidents WHERE staff_id = ? ORDER BY incident_date DESC");
    $stmt->bind_param('i',$staffId); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()){$rows[]=$r;} $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}

function sendMessage() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $message = $_POST['message'] ?? '';
    $level = $_POST['level'] ?? 'info';
    if ($staffId<=0 || $title==='' || $message==='') { echo json_encode(['success'=>false,'message'=>'Missing message fields']); return; }
    $stmt = $conn->prepare("INSERT INTO staff_messages (staff_id, title, message, level) VALUES (?,?,?,?)");
    $stmt->bind_param('isss', $staffId, $title, $message, $level);
    if ($stmt->execute()) echo json_encode(['success'=>true,'message'=>'Message sent']); else echo json_encode(['success'=>false,'message'=>'Failed to send message']);
    $stmt->close();
}

function listMessages() {
    global $conn; ensureStaffAuxTables($conn);
    $staffId = (int)($_GET['staff_id'] ?? 0);
    if ($staffId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid staff ID']); return; }
    $stmt = $conn->prepare("SELECT id, title, message, level, created_at FROM staff_messages WHERE staff_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $staffId); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()){$rows[]=$r;} $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}
?>
