<?php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'list':
        listArchives($conn);
        break;
    case 'restore':
        restoreArchive($conn);
        break;
    case 'delete_permanent':
        deletePermanent($conn);
        break;
    case 'export_csv':
        exportCsv($conn);
        break;
    default:
        echo json_encode(['success'=>false,'message'=>'Invalid action']);
}

function listArchives($conn) {
    $q = $conn->real_escape_string($_GET['q'] ?? '');
    $module = $conn->real_escape_string($_GET['module'] ?? '');
    $archivedBy = $conn->real_escape_string($_GET['archived_by'] ?? '');
    $dateFrom = $conn->real_escape_string($_GET['date_from'] ?? '');
    $dateTo = $conn->real_escape_string($_GET['date_to'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = max(10, min(100, (int)($_GET['page_size'] ?? 25)));

    $where = [];
    if ($q !== '') {
        $where[] = "(module_name LIKE '%$q%' OR data LIKE '%$q%' OR deleted_by LIKE '%$q%')";
    }
    if ($module !== '') {
        $where[] = "module_name = '$module'";
    }
    if ($archivedBy !== '') {
        $where[] = "deleted_by = '$archivedBy'";
    }
    if ($dateFrom !== '') {
        $where[] = "DATE(deleted_at) >= '$dateFrom'";
    }
    if ($dateTo !== '') {
        $where[] = "DATE(deleted_at) <= '$dateTo'";
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countRes = $conn->query("SELECT COUNT(*) as total FROM archive_records $whereSql");
    $total = $countRes ? (int)$countRes->fetch_assoc()['total'] : 0;

    $offset = ($page - 1) * $pageSize;
    $res = $conn->query("SELECT * FROM archive_records $whereSql ORDER BY deleted_at DESC LIMIT $offset, $pageSize");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            // Parse JSON data for better display
            $data = json_decode($r['data'], true);
            $r['parsed_data'] = $data;
            $rows[] = $r;
        }
    }

    echo json_encode(['success'=>true,'rows'=>$rows,'total'=>$total,'page'=>$page,'page_size'=>$pageSize]);
}

function restoreArchive($conn) {
    $id = (int)($_POST['archive_id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'Missing archive_id']); return; }

    $username = $_SESSION['username'];

    // Fetch archive row
    $res = $conn->query("SELECT * FROM archive_records WHERE archive_id = $id LIMIT 1");
    if (!$res || $res->num_rows === 0) { echo json_encode(['success'=>false,'message'=>'Archive record not found']); return; }
    $row = $res->fetch_assoc();

    // Attempt per-module restore for known modules, with FK handling
    $data = json_decode($row['data'], true);
    $module = $row['module_name'];
    $restoreMsg = '';
    $restoredOk = false;

    $conn->begin_transaction();
    try {
        // Helper to safely check existence
        $exists = function($table, $col, $val) use ($conn) {
            $v = $conn->real_escape_string((string)$val);
            $r = $conn->query("SELECT 1 FROM `$table` WHERE `$col` = '$v' LIMIT 1");
            return ($r && $r->num_rows > 0);
        };

        // Restore inmate helper (returns new inmate_id or false)
        $restoreInmate = function($inmateData) use ($conn, &$restoreMsg, &$restoredOk, $exists) {
            // required fields
            $required = ['first_name','last_name','gender'];
            foreach ($required as $rf) {
                if (empty($inmateData[$rf])) {
                    $restoreMsg = 'Missing required inmate field: ' . $rf;
                    return false;
                }
            }

            // sanitize cell_id: if provided but does not exist, set null
            $cellId = isset($inmateData['cell_id']) ? (int)$inmateData['cell_id'] : null;
            if ($cellId && !$exists('cells', 'cell_id', $cellId)) {
                $cellId = null;
            }

            // Allowed and ordering for insertion
            $allowed = ['first_name','last_name','middle_name','suffix','date_of_birth','age','gender','status','date_admitted','expected_release_date','crime','height','weight','eye_color','hair_color','blood_type','profile_picture_path'];
            $cols = array_intersect_key($inmateData, array_flip($allowed));
            // force cell_id into cols if set
            if ($cellId !== null) $cols['cell_id'] = $cellId;

            if (empty($cols)) { $restoreMsg = 'No valid inmate columns to insert'; return false; }

            $keys = array_keys($cols);
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            // build types: integers for age and cell_id, otherwise strings
            $types = '';
            $vals = [];
            foreach ($keys as $k) {
                $v = $cols[$k];
                if (in_array($k, ['age','cell_id'])) { $types .= 'i'; $vals[] = (int)$v; }
                else { $types .= 's'; $vals[] = (string)$v; }
            }

            $sql = "INSERT INTO inmates (".implode(',', $keys).") VALUES ($placeholders)";
            $stmt = $conn->prepare($sql);
            if (!$stmt) { $restoreMsg = 'Prepare failed for inmates insert'; return false; }
            $stmt->bind_param($types, ...$vals);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                $newId = $conn->insert_id;
                $restoreMsg = 'Inserted inmate id '.$newId;
                $restoredOk = true;
                return $newId;
            }
            $restoreMsg = 'Insert into inmates failed';
            return false;
        };

        // Restore booking helper (returns new booking_id or false)
        $restoreBooking = function($bookingData) use ($conn, $exists, &$restoreMsg, &$restoredOk, &$row) {
            // required: inmate_id, charge, booked_at
            if (empty($bookingData['inmate_id']) || empty($bookingData['charge']) || empty($bookingData['booked_at'])) {
                $restoreMsg = 'Missing required booking fields (inmate_id, charge, booked_at)';
                return false;
            }

            $inmateId = (int)$bookingData['inmate_id'];
            // ensure inmate exists
            if (!$exists('inmates','inmate_id',$inmateId)) {
                // try to find archived inmate with same original id
                $aid = $conn->real_escape_string((string)$inmateId);
                $ar = $conn->query("SELECT * FROM archive_records WHERE module_name = 'InmateManagement' AND record_id = '$aid' ORDER BY deleted_at DESC LIMIT 1");
                if ($ar && $ar->num_rows) {
                    $arow = $ar->fetch_assoc();
                    $ad = json_decode($arow['data'], true);
                    // attempt to restore inmate now
                    $ins = null;
                    // call parent scope restoreInmate via global function is not available here; we'll do a simple insert inline
                    // required fields check
                    $required = ['first_name','last_name','gender'];
                    foreach ($required as $rf) { if (empty($ad[$rf])) { $restoreMsg = 'Archived inmate missing required field: '.$rf; return false; } }
                    // sanitize cell
                    $cellId = isset($ad['cell_id']) ? (int)$ad['cell_id'] : null;
                    if ($cellId && !$exists('cells','cell_id',$cellId)) $cellId = null;
                    $allowed = ['first_name','last_name','middle_name','suffix','date_of_birth','age','gender','status','date_admitted','expected_release_date','crime','height','weight','eye_color','hair_color','blood_type','profile_picture_path'];
                    $cols = array_intersect_key($ad, array_flip($allowed));
                    if ($cellId !== null) $cols['cell_id'] = $cellId;
                    $keys = array_keys($cols);
                    $placeholders = implode(',', array_fill(0, count($keys), '?'));
                    $types = '';$vals = [];
                    foreach ($keys as $k) { $v = $cols[$k]; if (in_array($k, ['age','cell_id'])) { $types .= 'i'; $vals[] = (int)$v; } else { $types .= 's'; $vals[] = (string)$v; } }
                    $sql = "INSERT INTO inmates (".implode(',', $keys).") VALUES ($placeholders)";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) { $restoreMsg = 'Prepare failed for nested inmate insert'; return false; }
                    $stmt->bind_param($types, ...$vals);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) {
                        $newInmateId = $conn->insert_id;
                        // update the bookingData inmate_id to new id
                        $inmateId = $newInmateId;
                        $restoreMsg = 'Restored referenced inmate id '.$newInmateId;
                    } else {
                        $restoreMsg = 'Failed to restore referenced inmate'; return false;
                    }
                } else {
                    $restoreMsg = 'Referenced inmate (id '.$inmateId.') not found and not archived'; return false;
                }
            }

            // Allowed booking columns
            $allowed = ['inmate_id','charge','status','booked_at','arresting_officer_id','court_number','court_date','facility_id','bail_amount','last_update','created_at'];
            $cols = array_intersect_key($bookingData, array_flip($allowed));
            // ensure inmate_id in cols is the (possibly new) integer
            $cols['inmate_id'] = $inmateId;

            $keys = array_keys($cols);
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $types = '';$vals = [];
            foreach ($keys as $k) {
                $v = $cols[$k];
                if (in_array($k, ['inmate_id','arresting_officer_id','facility_id'])) { $types .= 'i'; $vals[] = (int)$v; }
                elseif (in_array($k, ['bail_amount'])) { $types .= 'd'; $vals[] = (float)$v; }
                else { $types .= 's'; $vals[] = (string)$v; }
            }

            $sql = "INSERT INTO bookings (".implode(',', $keys).") VALUES ($placeholders)";
            $stmt = $conn->prepare($sql);
            if (!$stmt) { $restoreMsg = 'Prepare failed for bookings insert'; return false; }
            $stmt->bind_param($types, ...$vals);
            $stmt->execute();
            if ($stmt->affected_rows > 0) { $restoredOk = true; $rv = $conn->insert_id; $restoreMsg = 'Inserted booking id '.$rv; return $rv; }
            $restoreMsg = 'Insert into bookings failed'; return false;
        };

        if ($module === 'InmateManagement' && is_array($data)) {
            $newId = $restoreInmate($data);
            if ($newId !== false) { $restoredOk = true; }
        } elseif ($module === 'VisitorManagement' && is_array($data)) {
            // keep original conservative visitor restore
            $allowed = ['first_name','last_name','contact_number','company','purpose','person_to_visit','status','check_in_time','check_out_time','queue_number','qr_code'];
            $cols = array_intersect_key($data, array_flip($allowed));
            if ($cols) {
                $keys = array_keys($cols);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $types = str_repeat('s', count($keys));
                $stmt = $conn->prepare("INSERT INTO visitors (".implode(',', $keys).") VALUES ($placeholders)");
                $stmt->bind_param($types, ...array_values($cols));
                $stmt->execute();
                $restoredOk = $stmt->affected_rows > 0;
                $restoreMsg = $restoredOk ? 'Inserted into visitors' : 'Insert into visitors failed';
            }
        } elseif ($module === 'Booking' && is_array($data)) {
            $newBooking = $restoreBooking($data);
            if ($newBooking !== false) { $restoredOk = true; }
        } elseif ($module === 'EventManagement' && is_array($data)) {
            // Restore event helper
            $allowed = ['event_title','description','event_date','event_time','location','event_type','status','participants_count','resources_required','security_notes'];
            $cols = array_intersect_key($data, array_flip($allowed));
            if ($cols) {
                $keys = array_keys($cols);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $types = str_repeat('s', count($keys));
                $stmt = $conn->prepare("INSERT INTO events (".implode(',', $keys).") VALUES ($placeholders)");
                $stmt->bind_param($types, ...array_values($cols));
                $stmt->execute();
                $restoredOk = $stmt->affected_rows > 0;
                $restoreMsg = $restoredOk ? 'Inserted into events' : 'Insert into events failed';
            }
        } elseif ($module === 'StaffManagement' && is_array($data)) {
            // Restore staff helper
            $allowed = ['first_name','last_name','middle_name','position','department','contact_number','email','hire_date','status','salary','address'];
            $cols = array_intersect_key($data, array_flip($allowed));
            if ($cols) {
                $keys = array_keys($cols);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $types = str_repeat('s', count($keys));
                $stmt = $conn->prepare("INSERT INTO staff (".implode(',', $keys).") VALUES ($placeholders)");
                $stmt->bind_param($types, ...array_values($cols));
                $stmt->execute();
                $restoredOk = $stmt->affected_rows > 0;
                $restoreMsg = $restoredOk ? 'Inserted into staff' : 'Insert into staff failed';
            }
        } elseif ($module === 'SentenceTracking' && is_array($data)) {
            // Restore sentence helper
            $allowed = ['inmate_id','sentence_type','start_date','end_date','status','notes','court_name','judge_name'];
            $cols = array_intersect_key($data, array_flip($allowed));
            if ($cols) {
                $keys = array_keys($cols);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $types = str_repeat('s', count($keys));
                $stmt = $conn->prepare("INSERT INTO sentences (".implode(',', $keys).") VALUES ($placeholders)");
                $stmt->bind_param($types, ...array_values($cols));
                $stmt->execute();
                $restoredOk = $stmt->affected_rows > 0;
                $restoreMsg = $restoredOk ? 'Inserted into sentences' : 'Insert into sentences failed';
            }
        } elseif ($module === 'CellManagement' && is_array($data)) {
            // Restore cell helper
            $allowed = ['cell_number','cell_type','capacity','current_occupancy','status','block_name','notes'];
            $cols = array_intersect_key($data, array_flip($allowed));
            if ($cols) {
                $keys = array_keys($cols);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $types = str_repeat('s', count($keys));
                $stmt = $conn->prepare("INSERT INTO cells (".implode(',', $keys).") VALUES ($placeholders)");
                $stmt->bind_param($types, ...array_values($cols));
                $stmt->execute();
                $restoredOk = $stmt->affected_rows > 0;
                $restoreMsg = $restoredOk ? 'Inserted into cells' : 'Insert into cells failed';
            }
        }

        // Mark archive as restored regardless to avoid double attempts, but note if insert failed
        $stmt2 = $conn->prepare("UPDATE archive_records SET restored_at = NOW(), restored_by = ? WHERE archive_id = ?");
        $stmt2->bind_param('si', $username, $id);
        $stmt2->execute();

        $conn->commit();
        echo json_encode(['success'=>true,'message'=>'Record marked as restored','restored'=>$restoredOk,'note'=>$restoreMsg]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success'=>false,'message'=>'Restore failed: '.$e->getMessage()]);
    }
}

function deletePermanent($conn) {
    $id = (int)($_POST['archive_id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'Missing archive_id']); return; }

    // Only allow admins to permanently delete
    $role = $_SESSION['role'] ?? 'user';
    if ($role !== 'admin') { echo json_encode(['success'=>false,'message'=>'Permission denied: admin only']); return; }

    $stmt = $conn->prepare("DELETE FROM archive_records WHERE archive_id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Record permanently deleted']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Delete failed']);
    }
}

function exportCsv($conn) {
    // Apply same filters as list
    $q = $conn->real_escape_string($_GET['q'] ?? '');
    $module = $conn->real_escape_string($_GET['module'] ?? '');
    $archivedBy = $conn->real_escape_string($_GET['archived_by'] ?? '');
    $dateFrom = $conn->real_escape_string($_GET['date_from'] ?? '');
    $dateTo = $conn->real_escape_string($_GET['date_to'] ?? '');

    $where = [];
    if ($q !== '') $where[] = "(module_name LIKE '%$q%' OR data LIKE '%$q%' OR deleted_by LIKE '%$q%')";
    if ($module !== '') $where[] = "module_name = '$module'";
    if ($archivedBy !== '') $where[] = "deleted_by = '$archivedBy'";
    if ($dateFrom !== '') $where[] = "DATE(deleted_at) >= '$dateFrom'";
    if ($dateTo !== '') $where[] = "DATE(deleted_at) <= '$dateTo'";
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $res = $conn->query("SELECT * FROM archive_records $whereSql ORDER BY deleted_at DESC");

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="archive_export_'.date('Ymd').'.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['archive_id','module_name','record_id','deleted_by','deleted_at','restored_by','restored_at','data']);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            fputcsv($out, [$r['archive_id'],$r['module_name'],$r['record_id'],$r['deleted_by'],$r['deleted_at'],$r['restored_by'],$r['restored_at'],$r['data']]);
        }
    }
    fclose($out);
}

?>
