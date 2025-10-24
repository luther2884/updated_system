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
    case 'cells':
        getCells();
        break;
    case 'archive_cell':
        archiveCell();
        break;
    case 'assign_inmate':
        assignInmateToCell();
        break;
    case 'get_maintenance_needed':
        getMaintenanceNeededBadge();
        break;
    case 'save_cell':
        saveCell();
        break;
    case 'delete_cell':
        deleteCell();
        break;
    case 'get_cell':
        getCell();
        break;
    case 'get_cell_detainees':
        getCellDetainees();
        break;
    case 'search_detainees':
        searchDetainees();
        break;
    case 'unassign_inmate':
        unassignInmate();
        break;
    case 'get_available_cells':
        getAvailableCells();
        break;
    case 'transfer_inmate':
        transferInmate();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getCells() {
    global $conn;
    
    $result = $conn->query("SELECT 
        c.cell_id,
        c.cell_number,
        c.cell_type,
        c.capacity,
        c.current_occupancy,
        c.gender,
        c.status,
        c.cell_condition,
        COUNT(i.inmate_id) as actual_occupancy
        FROM cells c
        LEFT JOIN inmates i ON c.cell_id = i.cell_id AND i.status = 'Active'
        GROUP BY c.cell_id
        ORDER BY c.cell_number");
    
    $cells = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $cells[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'data' => $cells]);
}

function saveCell() {
    global $conn;
    
    $cellId = (int)($_POST['cell_id'] ?? 0);
    $cellNumber = trim($_POST['cell_number'] ?? '');
    $cellType = $_POST['cell_type'] ?? '';
    $capacity = (int)($_POST['capacity'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $status = $_POST['status'] ?? 'Available';
    $cellCondition = $_POST['cell_condition'] ?? 'Good';
    
    // Validate capacity range
    if ($capacity < 1 || $capacity > 100) {
        echo json_encode(['success' => false, 'message' => 'Capacity must be between 1 and 100.']);
        return;
    }
    
    // Validate gender - only allow Male or Female
    if (!in_array($gender, ['Male', 'Female'])) {
        echo json_encode(['success' => false, 'message' => 'Gender must be either Male or Female.']);
        return;
    }
    
    // Validation for new cell creation
    if ($cellId == 0) {
        if (empty($cellNumber)) {
            echo json_encode(['success' => false, 'message' => 'Cell number is required']);
            return;
        }
        
        // Check if cell number already exists
        $checkQuery = "SELECT COUNT(*) as count FROM cells WHERE cell_number = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('s', $cellNumber);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $checkStmt->close();
        
        if ($count > 0) {
            echo json_encode(['success' => false, 'message' => 'Cell number already exists']);
            return;
        }
    }
    
    try {
        if ($cellId > 0) {
            // Update existing cell
            $query = "UPDATE cells SET 
                cell_number = ?, cell_type = ?, capacity = ?, 
                gender = ?, status = ?, cell_condition = ?
                WHERE cell_id = ?";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param('ssisssi', 
                $cellNumber, $cellType, $capacity, 
                $gender, $status, $cellCondition, $cellId
            );
        } else {
            // Insert new cell
            $query = "INSERT INTO cells (
                cell_number, cell_type, capacity, 
                gender, status, cell_condition
            ) VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param('ssisss', 
                $cellNumber, $cellType, $capacity, 
                $gender, $status, $cellCondition
            );
        }
        
        if ($stmt->execute()) {
            $message = $cellId > 0 ? 'Cell updated successfully' : 'Cell added successfully';
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving cell: ' . $stmt->error]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteCell() {
    global $conn;
    
    $cellId = (int)($_POST['cell_id'] ?? 0);
    
    if ($cellId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cell ID']);
        return;
    }
    
    // Check if cell has inmates
    $checkQuery = "SELECT COUNT(*) as count FROM inmates WHERE cell_id = ? AND status = 'Active'";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('i', $cellId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $checkStmt->close();
    
    if ($count > 0) {
        echo json_encode(['success' => false, 'message' => 'All inmates should be transferred first before removing this cell.']);
        return;
    }
    
    // Archive cell row
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM cells WHERE cell_id = $cellId LIMIT 1");
    if ($rowRes && $rowRes->num_rows) { $row = $rowRes->fetch_assoc(); archive_record($conn, 'CellManagement', $cellId, $row); }

    $query = "DELETE FROM cells WHERE cell_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $cellId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Cell deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting cell']);
    }
    
    $stmt->close();
}

function getCell() {
    global $conn;
    
    $cellId = (int)($_GET['cell_id'] ?? 0);
    
    if ($cellId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cell ID']);
        return;
    }
    
    $query = "SELECT * FROM cells WHERE cell_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $cellId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Cell not found']);
    }
    
    $stmt->close();
}

function archiveCell() {
    global $conn;
    $cellId = (int)($_POST['cell_id'] ?? 0);
    if ($cellId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cell ID']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Get cell data before archiving
        $query = "SELECT * FROM cells WHERE cell_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $cellId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Cell not found']);
            return;
        }
        
        $cellData = $result->fetch_assoc();
        
        // Archive the record using the central archive system
        require_once __DIR__ . '/../Includes/archive.php';
        $archived = archive_record($conn, 'CellManagement', $cellId, $cellData);
        
        if ($archived) {
            // Remove from original table
            $deleteQuery = "DELETE FROM cells WHERE cell_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param('i', $cellId);
            $deleteStmt->execute();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Cell archived successfully']);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error archiving cell']);
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving cell: ' . $e->getMessage()]);
    }
}

function assignInmateToCell() {
    global $conn;
    $cellId = (int)($_POST['cell_id'] ?? 0);
    $inmateId = (int)($_POST['inmate_id'] ?? 0);
    if ($cellId <= 0 || $inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    try {
        // Validate cell exists and has capacity
        $cellQ = $conn->prepare("SELECT capacity FROM cells WHERE cell_id = ? LIMIT 1");
        $cellQ->bind_param('i', $cellId);
        $cellQ->execute();
        $cellRes = $cellQ->get_result();
        if (!$cellRes || !$cellRes->num_rows) {
            echo json_encode(['success' => false, 'message' => 'Cell not found']);
            return;
        }
        $capacity = (int)$cellRes->fetch_assoc()['capacity'];

        // Current occupancy
        $occQ = $conn->prepare("SELECT COUNT(*) AS cnt FROM inmates WHERE cell_id = ? AND status = 'Active'");
        $occQ->bind_param('i', $cellId);
        $occQ->execute();
        $occCnt = (int)$occQ->get_result()->fetch_assoc()['cnt'];
        if ($occCnt >= $capacity) {
            echo json_encode(['success' => false, 'message' => 'Cell is already full']);
            return;
        }

        // Validate inmate exists, active, and unassigned
        $invQ = $conn->prepare("SELECT inmate_id FROM inmates WHERE inmate_id = ? AND status = 'Active' AND (cell_id IS NULL OR cell_id = 0) LIMIT 1");
        $invQ->bind_param('i', $inmateId);
        $invQ->execute();
        $invRes = $invQ->get_result();
        if (!$invRes || !$invRes->num_rows) {
            echo json_encode(['success' => false, 'message' => 'Invalid detainee ID or already assigned']);
            return;
        }

        // Assign
        $stmt = $conn->prepare("UPDATE inmates SET cell_id = ? WHERE inmate_id = ?");
        $stmt->bind_param('ii', $cellId, $inmateId);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            // Recompute occupancy and detainee list for UI update
            $occQ->execute();
            $newOcc = (int)$occQ->get_result()->fetch_assoc()['cnt'];

            $listQ = $conn->prepare("SELECT inmate_id, full_name FROM inmates WHERE cell_id = ? AND status = 'Active' ORDER BY full_name ASC");
            $listQ->bind_param('i', $cellId);
            $listQ->execute();
            $lr = $listQ->get_result();
            $detainees = [];
            while ($row = $lr->fetch_assoc()) { $detainees[] = $row; }

            echo json_encode(['success' => true, 'message' => 'Detainee assigned to cell', 'occupancy' => $newOcc, 'capacity' => $capacity, 'detainees' => $detainees]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Assignment failed or no changes made']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error assigning inmate: ' . $e->getMessage()]);
    }
}

function getMaintenanceNeededBadge() {
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM cells WHERE cell_condition IN ('Needs Maintenance','Critical')";
        $result = $conn->query($query);
        $count = $result ? (int)$result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}

function getCellDetainees() {
    global $conn;
    
    $cellId = (int)($_GET['cell_id'] ?? 0);
    
    if ($cellId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid cell ID']);
        return;
    }
    
    try {
        $query = "SELECT inmate_id, full_name, status, gender FROM inmates WHERE cell_id = ? AND status = 'Active'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $cellId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $detainees = [];
        while ($row = $result->fetch_assoc()) {
            $detainees[] = $row;
        }
        
        echo json_encode(['success' => true, 'detainees' => $detainees]);
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error loading detainees: ' . $e->getMessage()]);
    }
}

function searchDetainees() {
    global $conn;
    
    $search = trim($_GET['search'] ?? '');
    
    // Allow single-digit numeric searches (e.g., inmate ID "5")
    $isNumeric = preg_match('/^\d+$/', $search);
    if (strlen($search) < 2 && !$isNumeric) {
        echo json_encode(['success' => true, 'detainees' => []]);
        return;
    }
    
    try {
        // First check if there are any inmates in the database
        $countQuery = $conn->query("SELECT COUNT(*) as total FROM inmates");
        $totalInmates = $countQuery ? $countQuery->fetch_assoc()['total'] : 0;
        error_log("Total inmates in database: $totalInmates");
        
        $searchTerm = '%' . $search . '%';
        // Unified search: exact inmate_id hit comes first; also supports name/ID LIKE
        // Use string comparisons to avoid driver/type quirks and ensure exact ID works
        $idStr = $search;
        
        // Debug logging
        error_log("Search query - search: '$search', searchTerm: '$searchTerm', idStr: '$idStr'");
        
        $stmt = $conn->prepare("SELECT inmate_id, full_name, status, cell_id FROM inmates 
                  WHERE CAST(inmate_id AS CHAR) = ? OR full_name LIKE ? OR CAST(inmate_id AS CHAR) LIKE ?
                  ORDER BY (CAST(inmate_id AS CHAR) = ?) DESC, full_name ASC
                  LIMIT 25");
        $stmt->bind_param('ssss', $idStr, $searchTerm, $searchTerm, $idStr);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $detainees = [];
        while ($row = $result->fetch_assoc()) {
            $detainees[] = $row;
        }
        
        // Debug logging
        error_log("Search results count: " . count($detainees));
        
        echo json_encode(['success' => true, 'detainees' => $detainees]);
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Search detainees error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error searching detainees: ' . $e->getMessage()]);
    }
}

function unassignInmate() {
    global $conn;
    
    $inmateId = (int)($_POST['inmate_id'] ?? 0);
    
    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }
    
    try {
        $query = "UPDATE inmates SET cell_id = NULL WHERE inmate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Inmate unassigned successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error unassigning inmate']);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error unassigning inmate: ' . $e->getMessage()]);
    }
}

function getAvailableCells() {
    global $conn;
    
    $inmateGender = $_GET['gender'] ?? '';
    $currentCellId = (int)($_GET['current_cell_id'] ?? 0);
    
    if (empty($inmateGender)) {
        echo json_encode(['success' => false, 'message' => 'Gender is required']);
        return;
    }
    
    try {
        // Get cells that match the inmate's gender and have available capacity
        $query = "SELECT c.cell_id, c.cell_number, c.cell_type, c.capacity, 
                         COUNT(i.inmate_id) as current_occupancy
                  FROM cells c
                  LEFT JOIN inmates i ON c.cell_id = i.cell_id AND i.status = 'Active'
                  WHERE c.gender = ? AND c.status = 'Available' AND c.cell_id != ?
                  GROUP BY c.cell_id
                  HAVING current_occupancy < c.capacity
                  ORDER BY c.cell_number";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('si', $inmateGender, $currentCellId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $cells = [];
        while ($row = $result->fetch_assoc()) {
            $cells[] = $row;
        }
        
        echo json_encode(['success' => true, 'cells' => $cells]);
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error loading available cells: ' . $e->getMessage()]);
    }
}

function transferInmate() {
    global $conn;
    
    $inmateId = (int)($_POST['inmate_id'] ?? 0);
    $newCellId = (int)($_POST['new_cell_id'] ?? 0);
    $currentCellId = (int)($_POST['current_cell_id'] ?? 0);
    
    if ($inmateId <= 0 || $newCellId <= 0 || $currentCellId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Verify inmate exists and is in the current cell
        $checkQuery = "SELECT inmate_id, full_name, gender FROM inmates WHERE inmate_id = ? AND cell_id = ? AND status = 'Active'";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ii', $inmateId, $currentCellId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows === 0) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Inmate not found in current cell']);
            return;
        }
        
        $inmate = $result->fetch_assoc();
        $checkStmt->close();
        
        // Verify new cell exists and has capacity
        $cellQuery = "SELECT c.cell_id, c.cell_number, c.capacity, c.gender,
                             COUNT(i.inmate_id) as current_occupancy
                      FROM cells c
                      LEFT JOIN inmates i ON c.cell_id = i.cell_id AND i.status = 'Active'
                      WHERE c.cell_id = ? AND c.gender = ?
                      GROUP BY c.cell_id";
        
        $cellStmt = $conn->prepare($cellQuery);
        $cellStmt->bind_param('is', $newCellId, $inmate['gender']);
        $cellStmt->execute();
        $cellResult = $cellStmt->get_result();
        
        if ($cellResult->num_rows === 0) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Target cell not found or gender mismatch']);
            return;
        }
        
        $cell = $cellResult->fetch_assoc();
        if ($cell['current_occupancy'] >= $cell['capacity']) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Target cell is full']);
            return;
        }
        
        $cellStmt->close();
        
        // Transfer the inmate
        $transferQuery = "UPDATE inmates SET cell_id = ? WHERE inmate_id = ?";
        $transferStmt = $conn->prepare($transferQuery);
        $transferStmt->bind_param('ii', $newCellId, $inmateId);
        
        if ($transferStmt->execute()) {
            $conn->commit();
            
            // Get updated counts for both cells
            $countQuery = "SELECT 
                (SELECT COUNT(*) FROM inmates WHERE cell_id = ? AND status = 'Active') as current_count,
                (SELECT COUNT(*) FROM inmates WHERE cell_id = ? AND status = 'Active') as new_count";
            $countStmt = $conn->prepare($countQuery);
            $countStmt->bind_param('ii', $currentCellId, $newCellId);
            $countStmt->execute();
            $countResult = $countStmt->get_result();
            $counts = $countResult->fetch_assoc();
            $countStmt->close();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Inmate transferred successfully',
                'current_cell_count' => $counts['current_count'],
                'new_cell_count' => $counts['new_count']
            ]);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error transferring inmate']);
        }
        
        $transferStmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error transferring inmate: ' . $e->getMessage()]);
    }
}
?>


