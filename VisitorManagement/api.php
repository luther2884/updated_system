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
    case 'visitors':
        getVisitors();
        break;
    case 'authorized_for_inmate':
        getAuthorizedVisitorsForInmate();
        break;
    case 'book_visit':
        bookVisit();
        break;
    case 'get_pending_approvals':
        getPendingApprovalsBadge();
        break;
    case 'save_visitor':
        saveVisitor();
        break;
    case 'delete_visitor':
        deleteVisitor();
        break;
    case 'archive_visitor':
        archiveVisitor();
        break;
    case 'get_visitor':
        getVisitor();
        break;
    case 'checkin_visitor':
        checkinVisitor();
        break;
    case 'checkout_visitor':
        checkoutVisitor();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getVisitors()
{
    global $conn;

    // Get all visitors ordered by visitor_id ASC to calculate sequential numbers correctly
    // Then re-sort in PHP to show latest first while preserving sequential numbers
    $sql = "
        SELECT v.*, 
               (@row_number := @row_number + 1) AS sequential_number
        FROM visitors v
        CROSS JOIN (SELECT @row_number := 0) r
        ORDER BY v.visitor_id ASC
    ";

    $result = $conn->query($sql);

    $visitors = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $visitors[] = $row;
        }
    }

    // Re-sort to show latest visitors first (highest visitor_id at top)
    // but keep the sequential_number as calculated (1 = first visitor ever)
    usort($visitors, function($a, $b) {
        return $b['visitor_id'] <=> $a['visitor_id'];
    });

    echo json_encode(['success' => true, 'data' => $visitors]);
}

function getAuthorizedVisitorsForInmate()
{
    global $conn;
    try {
        $inmateId = (int) ($_GET['inmate_id'] ?? 0);
        $inmateName = trim($_GET['inmate_name'] ?? '');
        $inmateFullName = '';

        if ($inmateId <= 0 && $inmateName === '') {
            echo json_encode(['success' => false, 'message' => 'Provide inmate_id or inmate_name']);
            return;
        }

        if ($inmateId <= 0) {
            // Resolve by name (partial match). Support both stored full_name format and common formats
            $nameLike = '%' . $inmateName . '%';
            $sql = "SELECT inmate_id,
                           full_name,
                           CONCAT(first_name, ' ', last_name) AS fn_ln,
                           CONCAT(last_name, ', ', first_name, IF(middle_name IS NOT NULL AND middle_name<>'', CONCAT(' ', middle_name), '')) AS ln_fn
                    FROM inmates
                    WHERE full_name LIKE ?
                       OR CONCAT(first_name, ' ', last_name) LIKE ?
                       OR CONCAT(last_name, ' ', first_name) LIKE ?
                       OR CONCAT(last_name, ', ', first_name) LIKE ?
                    LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssss', $nameLike, $nameLike, $nameLike, $nameLike);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $inmateId = (int) $row['inmate_id'];
                $inmateFullName = $row['full_name'] ?: ($row['fn_ln'] ?? '');
            }
            $stmt->close();
        }

        if ($inmateId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Inmate not found']);
            return;
        }

        // Resolve inmate full name when looked up by ID
        if ($inmateFullName === '') {
            $stmt = $conn->prepare("SELECT full_name FROM inmates WHERE inmate_id = ? LIMIT 1");
            $stmt->bind_param('i', $inmateId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $inmateFullName = $row ? ($row['full_name'] ?? '') : '';
            $stmt->close();
        }

        // Ensure table exists (best-effort; structure may vary between deployments)
        @$conn->query("CREATE TABLE IF NOT EXISTS authorized_visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            inmate_id INT NOT NULL,
            full_name VARCHAR(200) NULL,
            relationship VARCHAR(100) NULL,
            address VARCHAR(255) NULL,
            contact_info VARCHAR(255) NULL,
            date_added DATE NULL,
            remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Detect schema: old (full_name/contact_info) vs new (first_name/last_name/email/phone)
        $colsRes = $conn->query("SHOW COLUMNS FROM authorized_visitors");
        $haveCols = [];
        if ($colsRes) {
            while ($c = $colsRes->fetch_assoc()) {
                $haveCols[$c['Field']] = true;
            }
        }
        $hasFirstLast = isset($haveCols['first_name']) && isset($haveCols['last_name']);
        $hasMiddle = isset($haveCols['middle_name']);
        $hasAddress = isset($haveCols['address']);
        $hasPhone = isset($haveCols['phone']);
        $hasEmail = isset($haveCols['email']);
        $hasDateAuthorized = isset($haveCols['date_authorized']);
        $hasFullNameCol = isset($haveCols['full_name']);
        $hasRelationship = isset($haveCols['relationship']);
        $hasContactInfo = isset($haveCols['contact_info']);
        $hasDateAdded = isset($haveCols['date_added']);
        $hasRemarks = isset($haveCols['remarks']);

        if ($hasFirstLast) {
            // Newer structure; select only existing columns and alias consistently
            $nameExpr = $hasMiddle
                ? "CONCAT(first_name, IF(middle_name IS NOT NULL AND middle_name<>'', CONCAT(' ', middle_name), ''), ' ', last_name)"
                : "CONCAT(first_name, ' ', last_name)";
            $addrExpr = $hasAddress ? 'address' : 'NULL';
            $contactExpr = $hasPhone ? 'phone' : ($hasEmail ? 'email' : 'NULL');
            $dateExpr = $hasDateAuthorized ? 'date_authorized' : 'NULL';
            $relExpr = $hasRelationship ? 'relationship' : 'NULL';
            $remarksExpr = $hasRemarks ? 'remarks' : 'NULL';
            $sql = "SELECT id,
                           {$nameExpr} AS full_name,
                           {$relExpr} AS relationship,
                           {$addrExpr} AS address,
                           {$contactExpr} AS contact_info,
                           {$dateExpr} AS date_added,
                           {$remarksExpr} AS remarks
                    FROM authorized_visitors
                    WHERE inmate_id = ?
                    ORDER BY last_name, first_name";
        } else {
            // Older structure; guard each column
            $fullExpr = $hasFullNameCol ? 'full_name' : 'NULL';
            $relExpr = $hasRelationship ? 'relationship' : 'NULL';
            $addrExpr = $hasAddress ? 'address' : 'NULL';
            $contactExpr = $hasContactInfo ? 'contact_info' : 'NULL';
            $dateExpr = $hasDateAdded ? 'date_added' : 'NULL';
            $remarksExpr = $hasRemarks ? 'remarks' : 'NULL';
            $sql = "SELECT id, {$fullExpr} AS full_name, {$relExpr} AS relationship, {$addrExpr} AS address, {$contactExpr} AS contact_info, {$dateExpr} AS date_added, {$remarksExpr} AS remarks
                    FROM authorized_visitors
                    WHERE inmate_id = ?
                    ORDER BY full_name";
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            echo json_encode(['success' => true, 'inmate_id' => $inmateId, 'inmate_name' => $inmateFullName, 'authorized_visitors' => []]);
            return;
        }
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $res = $stmt->get_result();
        $list = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $list[] = $row;
            }
        }
        $stmt->close();
        echo json_encode(['success' => true, 'inmate_id' => $inmateId, 'inmate_name' => $inmateFullName, 'authorized_visitors' => $list]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
}

function bookVisit()
{
    global $conn;
    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $visitorId = (int) ($_POST['authorized_visitor_id'] ?? 0);
    $visitDate = $_POST['visit_date'] ?? '';
    $visitTime = $_POST['visit_time'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    $idType = $_POST['id_type'] ?? '';
    $idNumber = $_POST['id_number'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $address = $_POST['address'] ?? '';
    // Optional fields when creating a new authorized visitor on-the-fly
    $av_name = trim($_POST['name'] ?? '');
    $av_relationship = trim($_POST['relationship'] ?? '');

    // Debug: Log what we received
    error_log("Visitor booking request - inmateId: $inmateId, visitorId: $visitorId, visitDate: $visitDate");
    error_log("POST data: " . print_r($_POST, true));

    if ($inmateId <= 0 || $visitorId <= 0 || !$visitDate) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields',
            'debug' => [
                'inmateId' => $inmateId,
                'visitorId' => $visitorId,
                'visitDate' => $visitDate,
                'received_fields' => array_keys($_POST)
            ]
        ]);
        return;
    }

    // Determine which authorized_visitors table to reference (some deployments renamed it)
    $avTable = 'authorized_visitors';
    $tblRes = $conn->query("SHOW TABLES LIKE 'authorized_visitors'");
    if (!$tblRes || $tblRes->num_rows === 0) {
        $oldRes = $conn->query("SHOW TABLES LIKE 'authorized_visitors_old'");
        if ($oldRes && $oldRes->num_rows > 0) {
            $avTable = 'authorized_visitors_old';
        }
    }

    // Ensure visits table exists (simple schedule) and reference detected authorized_visitors table
    $createSql = "CREATE TABLE IF NOT EXISTS visiting_schedules (
        schedule_id INT AUTO_INCREMENT PRIMARY KEY,
        inmate_id INT NOT NULL,
        authorized_visitor_id INT NOT NULL,
        visit_date DATE NOT NULL,
        visit_time TIME NULL,
        purpose VARCHAR(255) NULL,
        remarks TEXT,
        id_type VARCHAR(100) NULL,
        id_number VARCHAR(100) NULL,
        contact VARCHAR(100) NULL,
        address VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
        FOREIGN KEY (authorized_visitor_id) REFERENCES `" . $avTable . "`(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);
    // Transactionally insert schedule and ensure visitor row exists/updated in visitors table
    $conn->begin_transaction();
    try {
        // Ensure the referenced authorized visitor exists. If missing, try to create it when name is provided.
        $existsStmt = $conn->prepare("SELECT id FROM `" . $avTable . "` WHERE id = ? LIMIT 1");
        $existsStmt->bind_param('i', $visitorId);
        $existsStmt->execute();
        $existsRes = $existsStmt->get_result();
        $visitorExists = $existsRes && $existsRes->num_rows > 0;
        $existsStmt->close();

        if (!$visitorExists) {
            // If client provided name information, create an authorized visitor record on-the-fly
            if ($av_name !== '') {
                // Inspect the authorized_visitors table to determine which columns are available
                $colsRes2 = $conn->query("SHOW COLUMNS FROM `" . $avTable . "`");
                $haveCols2 = [];
                if ($colsRes2) {
                    while ($c = $colsRes2->fetch_assoc()) {
                        $haveCols2[$c['Field']] = true;
                    }
                }

                if (isset($haveCols2['full_name'])) {
                    $insStmt = $conn->prepare("INSERT INTO `" . $avTable . "` (inmate_id, full_name, relationship, address, contact_info, date_added) VALUES (?,?,?,?,?,CURDATE())");
                    $insStmt->bind_param('issss', $inmateId, $av_name, $av_relationship, $address, $contact);
                } else if (isset($haveCols2['first_name']) && isset($haveCols2['last_name'])) {
                    // Split name into first/last heuristically
                    $parts = preg_split('/\s+/', trim($av_name));
                    $first = $parts[0] ?? '';
                    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
                    // choose a contact field for phone/email if present
                    $contactField = isset($haveCols2['phone']) ? 'phone' : (isset($haveCols2['email']) ? 'email' : (isset($haveCols2['contact_info']) ? 'contact_info' : null));
                    if ($contactField === 'phone') {
                        $insStmt = $conn->prepare("INSERT INTO `" . $avTable . "` (inmate_id, first_name, last_name, relationship, phone, date_authorized) VALUES (?,?,?,?,?,CURDATE())");
                        $insStmt->bind_param('issss', $inmateId, $first, $last, $av_relationship, $contact);
                    } else if ($contactField === 'email') {
                        $insStmt = $conn->prepare("INSERT INTO `" . $avTable . "` (inmate_id, first_name, last_name, relationship, email, date_authorized) VALUES (?,?,?,?,?,CURDATE())");
                        $insStmt->bind_param('issss', $inmateId, $first, $last, $av_relationship, $contact);
                    } else if ($contactField === 'contact_info') {
                        $insStmt = $conn->prepare("INSERT INTO `" . $avTable . "` (inmate_id, first_name, last_name, relationship, contact_info, date_authorized) VALUES (?,?,?,?,?,CURDATE())");
                        $insStmt->bind_param('issss', $inmateId, $first, $last, $av_relationship, $contact);
                    } else {
                        // Minimal insert with first/last if contact fields missing
                        $insStmt = $conn->prepare("INSERT INTO `" . $avTable . "` (inmate_id, first_name, last_name, relationship, date_authorized) VALUES (?,?,?,?,CURDATE())");
                        $insStmt->bind_param('isss', $inmateId, $first, $last, $av_relationship);
                    }
                } else {
                    // Unsupported schema; attempt best-effort insert into full_name if possible
                    throw new Exception('Authorized visitors table schema unsupported for on-the-fly creation. Please add the visitor via Inmate Management first.');
                }

                if (!isset($insStmt) || !$insStmt) {
                    throw new Exception('Failed to prepare insert for authorized visitor (schema mismatch)');
                }
                if (!$insStmt->execute()) {
                    $err = $insStmt->error ?? 'unknown error';
                    $insStmt->close();
                    throw new Exception('Failed to create authorized visitor record: ' . $err);
                }
                $visitorId = $conn->insert_id;
                $insStmt->close();
                $visitorExists = true;
            } else {
                throw new Exception('Authorized visitor not found. Please add the authorized visitor first or provide the visitor name/relationship.');
            }
        }

        // Now insert schedule using the validated or newly-created $visitorId
        $stmt = $conn->prepare("INSERT INTO visiting_schedules (inmate_id, authorized_visitor_id, visit_date, visit_time, purpose, remarks, id_type, id_number, contact, address) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('iissssssss', $inmateId, $visitorId, $visitDate, $visitTime, $purpose, $remarks, $idType, $idNumber, $contact, $address);
        if (!$stmt->execute()) {
            throw new Exception('Failed to save schedule: ' . $stmt->error);
        }
        $stmt->close();

        // Fetch authorized visitor details for name and relationship
        // Handle both old and new schema formats
        $colsRes = $conn->query("SHOW COLUMNS FROM authorized_visitors");
        $haveCols = [];
        if ($colsRes) {
            while ($c = $colsRes->fetch_assoc()) {
                $haveCols[$c['Field']] = true;
            }
        }
        
        if (isset($haveCols['full_name'])) {
            $vstmt = $conn->prepare("SELECT full_name, relationship FROM authorized_visitors WHERE id = ? LIMIT 1");
        } else {
            $vstmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name, relationship FROM authorized_visitors WHERE id = ? LIMIT 1");
        }
        $vstmt->bind_param('i', $visitorId);
        $vstmt->execute();
        $vres = $vstmt->get_result();
        $vrow = $vres->fetch_assoc();
        $vstmt->close();

        $fullName = $vrow ? ($vrow['full_name'] ?? '') : '';
        $relationship = $vrow ? ($vrow['relationship'] ?? '') : '';
        $firstName = '';
        $lastName = '';
        if ($fullName !== '') {
            $parts = preg_split('/\s+/', trim($fullName));
            $firstName = $parts[0] ?? '';
            $lastName = $parts[count($parts) - 1] ?? '';
        }

        // Resolve inmate name to store in person_to_visit
        $iname = '';
        // Handle both old and new schema formats for inmates table
        $inmateColsRes = $conn->query("SHOW COLUMNS FROM inmates");
        $inmateHaveCols = [];
        if ($inmateColsRes) {
            while ($c = $inmateColsRes->fetch_assoc()) {
                $inmateHaveCols[$c['Field']] = true;
            }
        }
        
        if (isset($inmateHaveCols['full_name'])) {
            $istmt = $conn->prepare("SELECT full_name FROM inmates WHERE inmate_id = ? LIMIT 1");
        } else {
            $istmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM inmates WHERE inmate_id = ? LIMIT 1");
        }
        $istmt->bind_param('i', $inmateId);
        $istmt->execute();
        $ires = $istmt->get_result();
        if ($irow = $ires->fetch_assoc()) {
            $iname = $irow['full_name'];
        }
        $istmt->close();

        // Ensure visitors table exists per schema (idempotent)
        $conn->query("CREATE TABLE IF NOT EXISTS visitors (
            visitor_id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            full_name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
            contact_number VARCHAR(20),
            company VARCHAR(100),
            purpose VARCHAR(255),
            person_to_visit VARCHAR(100),
            status ENUM('inside', 'out', 'scheduled') DEFAULT 'scheduled',
            check_in_time DATETIME,
            check_out_time DATETIME,
            queue_number INT,
            qr_code VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Insert a new visitor record for this booking
        $status = 'scheduled';
        $company = NULL; // not captured here
        $stmt2 = $conn->prepare("INSERT INTO visitors (first_name, last_name, contact_number, company, purpose, person_to_visit, status) VALUES (?,?,?,?,?,?,?)");
        $stmt2->bind_param('sssssss', $firstName, $lastName, $contact, $company, $purpose, $iname, $status);
        if (!$stmt2->execute()) {
            throw new Exception('Failed to create visitor record');
        }
        $stmt2->close();

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Visit booked successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function saveVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $contactNumber = $_POST['contact_number'] ?? '';
    $company = $_POST['company'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    $personToVisit = $_POST['person_to_visit'] ?? '';
    $status = $_POST['status'] ?? 'scheduled';

    try {
        if ($visitorId > 0) {
            // Update existing visitor
            $query = "UPDATE visitors SET 
                first_name = ?, last_name = ?, contact_number = ?, 
                company = ?, purpose = ?, person_to_visit = ?, status = ?
                WHERE visitor_id = ?";

            $stmt = $conn->prepare($query);
            $stmt->bind_param(
                'sssssssi',
                $firstName,
                $lastName,
                $contactNumber,
                $company,
                $purpose,
                $personToVisit,
                $status,
                $visitorId
            );
        } else {
            // Insert new visitor
            $query = "INSERT INTO visitors (
                first_name, last_name, contact_number, 
                company, purpose, person_to_visit, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($query);
            $stmt->bind_param(
                'sssssss',
                $firstName,
                $lastName,
                $contactNumber,
                $company,
                $purpose,
                $personToVisit,
                $status
            );
        }

        if ($stmt->execute()) {
            $message = $visitorId > 0 ? 'Visitor updated successfully' : 'Visitor added successfully';
            $response = ['success' => true, 'message' => $message];
            if ($visitorId <= 0) {
                // newly inserted, return the new id so client can show QR
                $response['visitor_id'] = $conn->insert_id;
            }
            echo json_encode($response);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving visitor: ' . $stmt->error]);
        }

        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    // Archive visitor
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM visitors WHERE visitor_id = $visitorId LIMIT 1");
    if ($rowRes && $rowRes->num_rows) {
        $row = $rowRes->fetch_assoc();
        archive_record($conn, 'VisitorManagement', $visitorId, $row);
    }

    $query = "DELETE FROM visitors WHERE visitor_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $visitorId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Visitor deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting visitor']);
    }

    $stmt->close();
}

function getVisitor()
{
    global $conn;

    $visitorId = (int) ($_GET['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    $query = "SELECT visitor_id, first_name, last_name, contact_number, company, purpose, person_to_visit, status, check_in_time, check_out_time, queue_number, created_at FROM visitors WHERE visitor_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $visitorId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $row['full_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Visitor not found']);
    }

    $stmt->close();
}

function archiveVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    try {
        $conn->begin_transaction();

        // Get visitor data before archiving
        $query = "SELECT * FROM visitors WHERE visitor_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $visitorId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Visitor not found']);
            return;
        }

        $visitorData = $result->fetch_assoc();

        // Archive the record using the central archive system
        require_once __DIR__ . '/../Includes/archive.php';
        $archived = archive_record($conn, 'VisitorManagement', $visitorId, $visitorData);

        if ($archived) {
            // Remove from original table
            $deleteQuery = "DELETE FROM visitors WHERE visitor_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param('i', $visitorId);
            $deleteStmt->execute();

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Visitor archived successfully']);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error archiving visitor']);
        }

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving visitor: ' . $e->getMessage()]);
    }
}

function checkinVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    // Get next queue number
    $queueQuery = "SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue FROM visitors WHERE DATE(check_in_time) = CURDATE()";
    $queueResult = $conn->query($queueQuery);
    $nextQueue = $queueResult->fetch_assoc()['next_queue'];

    $query = "UPDATE visitors SET 
        status = 'inside', 
        check_in_time = NOW(), 
        queue_number = ?
        WHERE visitor_id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $nextQueue, $visitorId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Visitor checked in successfully', 'queue_number' => $nextQueue]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error checking in visitor']);
    }

    $stmt->close();
}

function checkoutVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    $query = "UPDATE visitors SET 
        status = 'out', 
        check_out_time = NOW()
        WHERE visitor_id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $visitorId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Visitor checked out successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error checking out visitor']);
    }

    $stmt->close();
}

function getPendingApprovalsBadge()
{
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM visitors WHERE status = 'scheduled'";
        $result = $conn->query($query);
        $count = $result ? (int) $result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}
?>