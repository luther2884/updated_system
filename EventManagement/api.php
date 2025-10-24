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
    case 'events':
        getEvents();
        break;
    case 'event_full':
        getEventFull();
        break;
    case 'get_today_events':
        getTodayEventsBadge();
        break;
    case 'save_event':
        saveEvent();
        break;
    case 'assign_staff':
        assignStaffToEvent();
        break;
    case 'assign_participants':
        assignParticipantsToEvent();
        break;
    case 'list_event_staff':
        listEventStaff();
        break;
    case 'list_event_participants':
        listEventParticipants();
        break;
    case 'delete_event':
        deleteEvent();
        break;
    case 'get_event':
        getEvent();
        break;
    case 'search_staff':
        searchStaff();
        break;
    case 'search_inmates':
        searchInmates();
        break;
    case 'run_notifications':
        runEventNotifications();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getEvents() {
    global $conn;
    
    // Get all events ordered by event_id ASC to calculate sequential numbers correctly
    // Then re-sort in PHP to show latest first while preserving sequential numbers
    $sql = "
        SELECT e.*, 
               (@row_number := @row_number + 1) AS sequential_number
        FROM events e
        CROSS JOIN (SELECT @row_number := 0) r
        ORDER BY e.event_id ASC
    ";

    $result = $conn->query($sql);

    $events = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
    }

    // Re-sort to show latest events first (highest event_id at top)
    // but keep the sequential_number as calculated (1 = first event ever)
    usort($events, function($a, $b) {
        return $b['event_id'] <=> $a['event_id'];
    });

    echo json_encode(['success' => true, 'data' => $events]);
}

function saveEvent() {
    global $conn;
    
    $eventId = (int)($_POST['event_id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $eventDate = $_POST['event_date'] ?? '';
    $eventTime = $_POST['event_time'] ?? '';
    $location = $_POST['location'] ?? '';
    $eventType = $_POST['event_type'] ?? '';
    $status = $_POST['status'] ?? 'Scheduled';
    $participantsCount = (int)($_POST['participants_count'] ?? 0);
    $resourcesRequired = $_POST['resources_required'] ?? '';
    $securityNotes = $_POST['security_notes'] ?? '';
    
    // Get assigned staff and participants
    $assignedStaff = $_POST['assigned_staff'] ?? [];
    $assignedParticipants = $_POST['assigned_participants'] ?? [];
    
    // Fix: Get staff_id for created_by
    $createdBy = $_POST['created_by'] ?? null;
    if (!$createdBy) {
        // Try to get staff_id from session username
        $username = $_SESSION['username'] ?? null;
        if ($username) {
            $staffRes = $conn->query("SELECT staff_id FROM staff WHERE email = '" . $conn->real_escape_string($username) . "' OR badge_number = '" . $conn->real_escape_string($username) . "' LIMIT 1");
            if ($staffRes && $staffRes->num_rows > 0) {
                $staffRow = $staffRes->fetch_assoc();
                $createdBy = $staffRow['staff_id'];
            } else {
                $createdBy = null;
            }
        }
    }
    
    try {
        // Normalize assigned payloads
        if (is_string($assignedStaff)) { $tmp = json_decode($assignedStaff, true); if (json_last_error() === JSON_ERROR_NONE) { $assignedStaff = $tmp; } }
        if (!is_array($assignedStaff)) { $assignedStaff = []; }
        $assignedStaff = array_values(array_unique(array_map('intval', $assignedStaff)));
        if (is_string($assignedParticipants)) { $tmp = json_decode($assignedParticipants, true); if (json_last_error() === JSON_ERROR_NONE) { $assignedParticipants = $tmp; } }
        if (!is_array($assignedParticipants)) { $assignedParticipants = []; }
        $assignedParticipants = array_values(array_unique(array_map('intval', $assignedParticipants)));

        // Begin transaction so we can enforce validation atomically
        $conn->begin_transaction();

        if ($eventId > 0) {
            // Update existing event
            $query = "UPDATE events SET 
                title = ?, description = ?, event_date = ?, event_time = ?, 
                location = ?, event_type = ?, status = ?, participants_count = ?, 
                resources_required = ?, security_notes = ?, created_by = ?
                WHERE event_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('sssssssissii', 
                $title, $description, $eventDate, $eventTime, 
                $location, $eventType, $status, $participantsCount, 
                $resourcesRequired, $securityNotes, $createdBy, $eventId
            );
        } else {
            // Insert new event
            $query = "INSERT INTO events (
                title, description, event_date, event_time, 
                location, event_type, status, participants_count, 
                resources_required, security_notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('sssssssissi', 
                $title, $description, $eventDate, $eventTime, 
                $location, $eventType, $status, $participantsCount, 
                $resourcesRequired, $securityNotes, $createdBy
            );
        }
        
        if ($stmt->execute()) {
            $newEventId = $eventId > 0 ? $eventId : $conn->insert_id;

            // Validate staff and inmates strictly against master tables
            if (!empty($assignedStaff)) {
                $ids = implode(',', array_map('intval', $assignedStaff));
                $res = $conn->query("SELECT staff_id FROM staff WHERE staff_id IN ($ids)");
                $found = [];
                if ($res) { while ($r = $res->fetch_assoc()) { $found[] = (int)$r['staff_id']; } }
                $missing = array_values(array_diff($assignedStaff, $found));
                if (!empty($missing)) {
                    $conn->rollback();
                    echo json_encode(['success'=>false,'message'=>'Invalid staff IDs: '.implode(',', $missing)]);
                    return;
                }
            }
            if (!empty($assignedParticipants)) {
                $ids2 = implode(',', array_map('intval', $assignedParticipants));
                $res2 = $conn->query("SELECT inmate_id FROM inmates WHERE inmate_id IN ($ids2)");
                $found2 = [];
                if ($res2) { while ($r2 = $res2->fetch_assoc()) { $found2[] = (int)$r2['inmate_id']; } }
                $missing2 = array_values(array_diff($assignedParticipants, $found2));
                if (!empty($missing2)) {
                    $conn->rollback();
                    echo json_encode(['success'=>false,'message'=>'Invalid inmate IDs: '.implode(',', $missing2)]);
                    return;
                }
            }

            // Handle staff and participant assignments (after validation)
            if (!empty($assignedStaff) || !empty($assignedParticipants)) {
                ensureEventAuxTables($conn);
                if (!empty($assignedStaff)) {
                    $staffStmt = $conn->prepare("INSERT INTO event_staff_assignments (event_id, staff_id, role) VALUES (?, ?, 'Staff') ON DUPLICATE KEY UPDATE role = VALUES(role)");
                    foreach ($assignedStaff as $staffId) {
                        $sid = (int)$staffId;
                        $staffStmt->bind_param('ii', $newEventId, $sid);
                        $staffStmt->execute();
                    }
                    $staffStmt->close();
                }
                if (!empty($assignedParticipants)) {
                    $participantStmt = $conn->prepare("INSERT INTO event_participants (event_id, participant_type, inmate_id, full_name, contact_info) VALUES (?, 'inmate', ?, NULL, NULL) ON DUPLICATE KEY UPDATE inmate_id = VALUES(inmate_id)");
                    foreach ($assignedParticipants as $inmateId) {
                        $iid = (int)$inmateId;
                        $participantStmt->bind_param('ii', $newEventId, $iid);
                        $participantStmt->execute();
                    }
                    $participantStmt->close();
                }
            }

            $conn->commit();
            
            // Send notifications for event creation/update
            if ($eventId > 0) {
                // Event updated - notify assigned staff
                if (!empty($assignedStaff)) {
                    notifyStaff($assignedStaff, 'Event Updated', "Event '{$title}' has been updated.", $newEventId);
                }
                $message = 'Event updated successfully';
            } else {
                // Event created - notify assigned staff
                if (!empty($assignedStaff)) {
                    notifyStaff($assignedStaff, 'New Event Assignment', "You have been assigned to a new event: '{$title}' on {$eventDate} at {$eventTime}.", $newEventId);
                }
                $message = 'Event added successfully';
            }
            
            echo json_encode(['success' => true, 'message' => $message, 'event_id' => $newEventId]);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error saving event: ' . $stmt->error]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteEvent() {
    global $conn;
    
    $eventId = (int)($_POST['event_id'] ?? 0);
    
    if ($eventId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid event ID']);
        return;
    }
    
    // Archive event
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM events WHERE event_id = $eventId LIMIT 1");
    if ($rowRes && $rowRes->num_rows) { $row = $rowRes->fetch_assoc(); archive_record($conn, 'EventManagement', $eventId, $row); }

    // Get event details and assigned staff before deletion
    $eventQuery = "SELECT title, event_date, event_time FROM events WHERE event_id = ?";
    $eventStmt = $conn->prepare($eventQuery);
    $eventStmt->bind_param('i', $eventId);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();
    $eventData = $eventResult->fetch_assoc();
    $eventStmt->close();
    
    // Get assigned staff for notification
    $staffQuery = "SELECT staff_id FROM event_staff_assignments WHERE event_id = ?";
    $staffStmt = $conn->prepare($staffQuery);
    $staffStmt->bind_param('i', $eventId);
    $staffStmt->execute();
    $staffResult = $staffStmt->get_result();
    $assignedStaff = [];
    while ($row = $staffResult->fetch_assoc()) {
        $assignedStaff[] = $row['staff_id'];
    }
    $staffStmt->close();
    
    $query = "DELETE FROM events WHERE event_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $eventId);
    
    if ($stmt->execute()) {
        // Notify assigned staff about event deletion
        if (!empty($assignedStaff) && $eventData) {
            notifyStaff($assignedStaff, 'Event Cancelled', "Event '{$eventData['title']}' scheduled for {$eventData['event_date']} at {$eventData['event_time']} has been cancelled.", $eventId);
        }
        echo json_encode(['success' => true, 'message' => 'Event deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting event']);
    }
    
    $stmt->close();
}

function getEvent() {
    global $conn;
    
    $eventId = (int)($_GET['event_id'] ?? 0);
    
    if ($eventId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid event ID']);
        return;
    }
    
    // Ensure auxiliary tables exist
    ensureEventAuxTables($conn);
    
    // Get basic event data
    $query = "SELECT * FROM events WHERE event_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Get assigned staff
        $staffQuery = "SELECT esa.staff_id, s.first_name, s.last_name, s.full_name, esa.role 
                       FROM event_staff_assignments esa 
                       LEFT JOIN staff s ON esa.staff_id = s.staff_id 
                       WHERE esa.event_id = ?";
        $staffStmt = $conn->prepare($staffQuery);
        $staffStmt->bind_param('i', $eventId);
        $staffStmt->execute();
        $staffResult = $staffStmt->get_result();
        
        $assignedStaff = [];
        while ($staffRow = $staffResult->fetch_assoc()) {
            $assignedStaff[] = [
                'staff_id' => $staffRow['staff_id'],
                'name' => $staffRow['full_name'] ?: ($staffRow['first_name'] . ' ' . $staffRow['last_name']),
                'role' => $staffRow['role']
            ];
        }
        $staffStmt->close();
        
        // Get assigned participants
        $participantsQuery = "SELECT ep.participant_type, ep.inmate_id, ep.full_name, ep.contact_info,
                              i.first_name as inmate_first_name, i.last_name as inmate_last_name, i.full_name as inmate_full_name
                              FROM event_participants ep 
                              LEFT JOIN inmates i ON ep.inmate_id = i.inmate_id 
                              WHERE ep.event_id = ?";
        $participantsStmt = $conn->prepare($participantsQuery);
        $participantsStmt->bind_param('i', $eventId);
        $participantsStmt->execute();
        $participantsResult = $participantsStmt->get_result();
        
        $assignedParticipants = [];
        while ($participantRow = $participantsResult->fetch_assoc()) {
            $assignedParticipants[] = [
                'participant_type' => $participantRow['participant_type'],
                'inmate_id' => $participantRow['inmate_id'],
                'name' => $participantRow['full_name'] ?: 
                         ($participantRow['inmate_full_name'] ?: 
                          ($participantRow['inmate_first_name'] . ' ' . $participantRow['inmate_last_name'])),
                'contact_info' => $participantRow['contact_info']
            ];
        }
        $participantsStmt->close();
        
        // Add assigned staff and participants to the event data
        $row['assigned_staff'] = $assignedStaff;
        $row['assigned_participants'] = $assignedParticipants;
        
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
    
    $stmt->close();
}

function ensureEventAuxTables($conn) {
    // Staff assignments table
    $conn->query("CREATE TABLE IF NOT EXISTS event_staff_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        staff_id INT NOT NULL,
        role VARCHAR(100) DEFAULT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE CASCADE,
        UNIQUE KEY uniq_event_staff (event_id, staff_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Participants table
    $conn->query("CREATE TABLE IF NOT EXISTS event_participants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        participant_type ENUM('inmate','external') NOT NULL,
        inmate_id INT NULL,
        full_name VARCHAR(200) NULL,
        contact_info VARCHAR(200) NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
        FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Minimal notifications table if missing
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        notification_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'event_reminder',
        priority VARCHAR(20) DEFAULT 'medium',
        status VARCHAR(20) DEFAULT 'unread',
        related_module VARCHAR(50),
        related_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function resolveUserIdForStaff($staffId) {
    global $conn;
    $stmt = $conn->prepare("SELECT u.user_id FROM staff s JOIN users u ON (u.email = s.email) WHERE s.staff_id = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('i', $staffId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ? (int)$row['user_id'] : null;
}

function notifyStaff($staffIds, $title, $message, $eventId) {
    global $conn;
    if (!is_array($staffIds)) $staffIds = [$staffIds];
    foreach ($staffIds as $sid) {
        $uid = resolveUserIdForStaff((int)$sid);
        if ($uid) {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, priority, related_module, related_id) VALUES (?,?,?,?,?,?,?)");
            $type = 'event_reminder'; $priority = 'medium'; $module = 'EventManagement';
            $stmt->bind_param('isssssi', $uid, $title, $message, $type, $priority, $module, $eventId);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function assignStaffToEvent() {
    global $conn;
    ensureEventAuxTables($conn);
    $eventId = (int)($_POST['event_id'] ?? 0);
    $staffIds = $_POST['staff_ids'] ?? '';
    $role = $_POST['role'] ?? null;
    if ($eventId <= 0 || empty($staffIds)) { echo json_encode(['success'=>false,'message'=>'Missing event_id or staff_ids']); return; }
    // staff_ids can be CSV or JSON array
    if (is_string($staffIds)) {
        $decoded = json_decode($staffIds, true);
        $staffIds = is_array($decoded) ? $decoded : array_filter(array_map('intval', explode(',', $staffIds)));
    }
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO event_staff_assignments (event_id, staff_id, role) VALUES (?,?,?) ON DUPLICATE KEY UPDATE role = VALUES(role)");
        foreach ($staffIds as $sid) {
            $sid = (int)$sid; if ($sid<=0) continue;
            $stmt->bind_param('iis', $eventId, $sid, $role);
            $stmt->execute();
        }
        $stmt->close();
        $conn->commit();
        notifyStaff($staffIds, 'Assigned to Event', 'You have been assigned to an event.', $eventId);
        echo json_encode(['success'=>true,'message'=>'Staff assigned']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
}

function assignParticipantsToEvent() {
    global $conn;
    ensureEventAuxTables($conn);
    $eventId = (int)($_POST['event_id'] ?? 0);
    $participants = $_POST['participants'] ?? '';
    if ($eventId <= 0 || empty($participants)) { echo json_encode(['success'=>false,'message'=>'Missing event_id or participants']); return; }
    // participants JSON: [{type:'inmate', inmate_id:1},{type:'external', full_name:'John', contact:'...'}]
    if (is_string($participants)) { $participants = json_decode($participants, true); }
    if (!is_array($participants)) { echo json_encode(['success'=>false,'message'=>'Invalid participants']); return; }
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO event_participants (event_id, participant_type, inmate_id, full_name, contact_info) VALUES (?,?,?,?,?)");
        foreach ($participants as $p) {
            $type = ($p['type'] ?? 'external') === 'inmate' ? 'inmate' : 'external';
            $inmateId = isset($p['inmate_id']) ? (int)$p['inmate_id'] : null;
            $fullName = $p['full_name'] ?? null;
            $contact = $p['contact'] ?? null;
            $stmt->bind_param('ssiss', $eventId, $type, $inmateId, $fullName, $contact);
            $stmt->execute();
        }
        $stmt->close();
        $conn->commit();
        echo json_encode(['success'=>true,'message'=>'Participants added']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
}

function listEventStaff() {
    global $conn;
    ensureEventAuxTables($conn);
    $eventId = (int)($_GET['event_id'] ?? 0);
    if ($eventId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid event ID']); return; }
    $q = "SELECT esa.staff_id, s.first_name, s.last_name, s.position, esa.role FROM event_staff_assignments esa JOIN staff s ON s.staff_id = esa.staff_id WHERE esa.event_id = ? ORDER BY s.last_name";
    $stmt = $conn->prepare($q); $stmt->bind_param('i',$eventId); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()){$rows[]=$r;} $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}

function listEventParticipants() {
    global $conn;
    ensureEventAuxTables($conn);
    $eventId = (int)($_GET['event_id'] ?? 0);
    if ($eventId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid event ID']); return; }
    
    // Join with inmates table to get actual inmate names
    $q = "SELECT ep.id, ep.participant_type, ep.inmate_id, 
           CASE 
               WHEN ep.participant_type = 'inmate' AND ep.inmate_id IS NOT NULL THEN 
                   CONCAT(COALESCE(i.first_name, ''), ' ', COALESCE(i.middle_name, ''), ' ', COALESCE(i.last_name, ''))
               ELSE ep.full_name 
           END as full_name,
           ep.contact_info
           FROM event_participants ep
           LEFT JOIN inmates i ON ep.inmate_id = i.inmate_id
           WHERE ep.event_id = ? 
           ORDER BY ep.id";
    $stmt = $conn->prepare($q); 
    $stmt->bind_param('i',$eventId); 
    $stmt->execute(); 
    $res=$stmt->get_result(); 
    $rows=[]; 
    while($r=$res->fetch_assoc()){
        // Clean up the full_name (remove extra spaces)
        if ($r['full_name']) {
            $r['full_name'] = preg_replace('/\s+/', ' ', trim($r['full_name']));
        }
        $rows[]=$r;
    } 
    $stmt->close();
    echo json_encode(['success'=>true,'data'=>$rows]);
}

function getEventFull() {
    global $conn;
    ensureEventAuxTables($conn);
    $eventId = (int)($_GET['event_id'] ?? 0);
    if ($eventId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid event ID']); return; }
    // Base
    $base = $conn->query("SELECT * FROM events WHERE event_id = $eventId LIMIT 1");
    $event = $base && $base->num_rows ? $base->fetch_assoc() : null;
    // Staff
    $staff = [];$res = $conn->prepare("SELECT esa.staff_id, s.first_name, s.last_name, s.position, esa.role FROM event_staff_assignments esa JOIN staff s ON s.staff_id = esa.staff_id WHERE esa.event_id = ?"); $res->bind_param('i',$eventId); $res->execute(); $r=$res->get_result(); while($row=$r->fetch_assoc()){ $staff[]=$row; } $res->close();
    // Participants
    $parts = [];$res2 = $conn->prepare("SELECT * FROM event_participants WHERE event_id = ?"); $res2->bind_param('i',$eventId); $res2->execute(); $r2=$res2->get_result(); while($row=$r2->fetch_assoc()){ $parts[]=$row; } $res2->close();
    echo json_encode(['success'=>true,'data'=>['event'=>$event,'staff'=>$staff,'participants'=>$parts]]);
}

function getTodayEventsBadge() {
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM events WHERE event_date = CURDATE() AND status IN ('Scheduled','Ongoing')";
        $result = $conn->query($query);
        $count = $result ? (int)$result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}

function searchStaff() {
    global $conn;
    
    $search = $_GET['search'] ?? '';
    
    if (empty($search)) {
        echo json_encode(['success' => true, 'data' => []]);
        return;
    }
    // If numeric, try exact staff_id first
    $data = [];
    if (ctype_digit($search)) {
        $id = (int)$search;
        $stmt = $conn->prepare("SELECT staff_id, first_name, last_name, position, badge_number, email FROM staff WHERE staff_id = ? AND status = 'Active' LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $data[] = [
                'staff_id' => $row['staff_id'],
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'position' => $row['position'],
                'badge_number' => $row['badge_number'],
                'email' => $row['email']
            ];
        }
        $stmt->close();
        if (!empty($data)) { echo json_encode(['success'=>true,'data'=>$data]); return; }
    }
    
    $searchTerm = '%' . $conn->real_escape_string($search) . '%';
    $query = "SELECT staff_id, first_name, last_name, position, badge_number, email 
              FROM staff 
              WHERE (first_name LIKE ? OR last_name LIKE ? OR badge_number LIKE ? OR email LIKE ?)
              AND status = 'Active'
              ORDER BY last_name, first_name
              LIMIT 10";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $staff = [];
    while ($row = $result->fetch_assoc()) {
        $staff[] = [
            'staff_id' => $row['staff_id'],
            'name' => $row['first_name'] . ' ' . $row['last_name'],
            'position' => $row['position'],
            'badge_number' => $row['badge_number'],
            'email' => $row['email']
        ];
    }
    
    $stmt->close();
    echo json_encode(['success' => true, 'data' => $staff]);
}

function searchInmates() {
    global $conn;
    
    $search = $_GET['search'] ?? '';
    
    if (empty($search)) {
        echo json_encode(['success' => true, 'data' => []]);
        return;
    }
    
    // If numeric, try exact ID match first (more intuitive for users typing IDs)
    $data = [];
    if (ctype_digit($search)) {
        $id = (int)$search;
        $stmt = $conn->prepare("SELECT inmate_id, first_name, last_name, middle_name, age, gender, status FROM inmates WHERE inmate_id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $fullName = $row['first_name'] . ' ' . ($row['middle_name'] ? ($row['middle_name'] . ' ') : '') . $row['last_name'];
            $data[] = [
                'inmate_id' => $row['inmate_id'],
                'name' => $fullName,
                'age' => $row['age'],
                'gender' => $row['gender'],
                'status' => $row['status']
            ];
        }
        $stmt->close();
        if (!empty($data)) { echo json_encode(['success'=>true,'data'=>$data]); return; }
    }
    
    $searchTerm = '%' . $conn->real_escape_string($search) . '%';
    $query = "SELECT inmate_id, first_name, last_name, middle_name, age, gender, status
              FROM inmates 
              WHERE (first_name LIKE ? OR last_name LIKE ? OR middle_name LIKE ?)
              AND status IN ('Active', 'Awaiting Trial', 'Sentenced')
              ORDER BY last_name, first_name
              LIMIT 10";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('sss', $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $inmates = [];
    while ($row = $result->fetch_assoc()) {
        $fullName = $row['first_name'] . ' ' . $row['last_name'];
        if (!empty($row['middle_name'])) {
            $fullName = $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'];
        }
        
        $inmates[] = [
            'inmate_id' => $row['inmate_id'],
            'name' => $fullName,
            'age' => $row['age'],
            'gender' => $row['gender'],
            'status' => $row['status']
        ];
    }
    
    $stmt->close();
    echo json_encode(['success' => true, 'data' => $inmates]);
}

function runEventNotifications() {
    global $conn;
    
    try {
        require_once __DIR__ . '/EventNotificationScheduler.php';
        $scheduler = new EventNotificationScheduler($conn);
        $scheduler->runScheduledNotifications();
        
        echo json_encode(['success' => true, 'message' => 'Event notifications sent successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error running notifications: ' . $e->getMessage()]);
    }
}
?>


