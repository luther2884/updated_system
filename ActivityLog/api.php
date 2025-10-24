<?php
// Prevent error output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

try {
    session_start();
    require_once __DIR__ . '/../Includes/db.php';

    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    // Check for session
    if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["username"])) {
        throw new Exception('Unauthorized access');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'get_recent_activities':
            getRecentActivities();
            break;
        case 'get_activity_logs':
            getActivityLogs();
            break;
        case 'get_activity_filters':
            getActivityFilters();
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function getRecentActivities()
{
    global $conn;

    $limit = (int) ($_GET['limit'] ?? 5);

    try {
        // Add index hint to force using timestamp index
        $query = "SELECT SQL_NO_CACHE al.id, al.admin_id, al.admin_full_name, 
                         al.admin_badge_number, al.admin_rank, al.admin_photo,
                         al.action_type, al.description, al.module, 
                         al.related_id, al.timestamp
                  FROM activity_logs al FORCE INDEX (idx_timestamp)
                  ORDER BY al.timestamp DESC 
                  LIMIT ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $activities[] = [
                'id' => $row['id'],
                'admin_id' => $row['admin_id'],
                'admin_full_name' => $row['admin_full_name'],
                'admin_badge_number' => $row['admin_badge_number'],
                'admin_rank' => $row['admin_rank'] ?? 'Staff',
                'admin_photo' => $row['admin_photo'] ?? '../Assets/images/admin-colored.png',
                'action_type' => $row['action_type'],
                'description' => $row['description'],
                'module' => $row['module'],
                'related_id' => $row['related_id'],
                'date' => date('M d, Y', strtotime($row['timestamp'])),
                'time' => date('H:i A', strtotime($row['timestamp'])),
                'timestamp' => $row['timestamp'],
                'time_ago' => getTimeAgo($row['timestamp'])
            ];
        }
        $stmt->close();

        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityLogs()
{
    global $conn;

    header('Content-Type: application/json');

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        return;
    }

    try {
        // Accept a few parameter name variants (frontend may send different keys)
        $startDate = $_GET['dateFrom'] ?? $_GET['start_date'] ?? '';
        $endDate = $_GET['dateTo'] ?? $_GET['end_date'] ?? '';
        $adminId = $_GET['admin'] ?? $_GET['admin_id'] ?? '';
        $actionType = $_GET['action'] ?? $_GET['action_type'] ?? '';
        $search = $_GET['search'] ?? '';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;

        // Build WHERE clause and params
        $where = [];
        $params = [];
        $types = '';

        if (!empty($startDate)) {
            $where[] = "DATE(al.timestamp) >= ?";
            $params[] = $startDate;
            $types .= 's';
        }

        if (!empty($endDate)) {
            $where[] = "DATE(al.timestamp) <= ?";
            $params[] = $endDate;
            $types .= 's';
        }

        if (!empty($adminId)) {
            $where[] = "al.admin_id = ?";
            $params[] = (int) $adminId;
            $types .= 'i';
        }

        if (!empty($actionType)) {
            $where[] = "al.action_type = ?";
            $params[] = $actionType;
            $types .= 's';
        }

        if (!empty($search)) {
            $where[] = "(al.description LIKE ? OR al.admin_full_name LIKE ? OR al.admin_badge_number LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Total count for pagination
        $countSql = "SELECT COUNT(*) as total FROM activity_logs al $whereClause";
        $countStmt = $conn->prepare($countSql);
        if ($countStmt === false) {
            throw new Exception('Count query prepare failed: ' . $conn->error);
        }
        if (!empty($params)) {
            $countStmt->bind_param($types, ...$params);
        }
        $countStmt->execute();
        $total = (int) $countStmt->get_result()->fetch_assoc()['total'] ?? 0;
        $countStmt->close();

        // Fetch paginated logs
        $sql = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_rank, al.admin_photo,
                       al.action_type, al.description, al.module, al.related_id, al.timestamp
                FROM activity_logs al
                $whereClause
                ORDER BY al.timestamp DESC
                LIMIT ? OFFSET ?";

        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Select query prepare failed: ' . $conn->error);
        }

        // Bind params plus limit/offset
        $bindTypes = $types . 'ii';
        $bindParams = array_merge($params, [$limit, $offset]);
        if (!empty($bindParams)) {
            $stmt->bind_param($bindTypes, ...$bindParams);
        }

        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }

        $result = $stmt->get_result();
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = [
                'id' => $row['id'],
                'admin_id' => $row['admin_id'],
                'admin_full_name' => htmlspecialchars($row['admin_full_name']),
                'admin_badge_number' => htmlspecialchars($row['admin_badge_number']),
                'admin_rank' => htmlspecialchars($row['admin_rank'] ?? 'Staff'),
                'admin_photo' => $row['admin_photo'] ?? '../Assets/images/admin-colored.png',
                'action_type' => htmlspecialchars($row['action_type']),
                'description' => htmlspecialchars($row['description']),
                'module' => htmlspecialchars($row['module']),
                'related_id' => $row['related_id'],
                'date' => date('M d, Y', strtotime($row['timestamp'])),
                'time' => date('H:i A', strtotime($row['timestamp'])),
                'timestamp' => $row['timestamp'],
                'time_ago' => getTimeAgo($row['timestamp'])
            ];
        }
        $stmt->close();

        $totalPages = $limit > 0 ? ceil($total / $limit) : 0;

        echo json_encode([
            'success' => true,
            'data' => $logs,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $total,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityFilters()
{
    global $conn;

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection not available']);
        return;
    }

    try {
        // Get unique action types
        $actionTypes = [];
        $result = $conn->query("SELECT DISTINCT action_type FROM activity_logs ORDER BY action_type");
        while ($row = $result->fetch_assoc()) {
            $actionTypes[] = $row['action_type'];
        }

        // Get unique admins
        $admins = [];
        $result = $conn->query("SELECT DISTINCT admin_id, admin_full_name, admin_badge_number FROM activity_logs ORDER BY admin_full_name");
        while ($row = $result->fetch_assoc()) {
            $admins[] = [
                'id' => $row['admin_id'],
                'name' => $row['admin_full_name'],
                'badge' => $row['admin_badge_number']
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'action_types' => $actionTypes,
                'admins' => $admins
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getTimeAgo($datetime)
{
    $time = time() - strtotime($datetime);

    if ($time < 60)
        return 'just now';
    if ($time < 3600)
        return floor($time / 60) . ' minutes ago';
    if ($time < 86400)
        return floor($time / 3600) . ' hours ago';
    if ($time < 2592000)
        return floor($time / 86400) . ' days ago';
    if ($time < 31536000)
        return floor($time / 2592000) . ' months ago';
    return floor($time / 31536000) . ' years ago';
}
?>