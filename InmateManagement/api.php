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
require_once __DIR__ . '/../Includes/activity_logger.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Utility: check if a table exists to avoid fatal errors on fresh databases
function tableExists($conn, $tableName)
{
    try {
        $safe = $conn->real_escape_string($tableName);
        $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
        return $res && $res->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

switch ($action) {
    case 'inmates':
        getInmates();
        break;
    case 'inmate_full':
        getInmateFull();
        break;
    case 'search':
        searchInmates();
        break;
    case 'save_inmate':
        saveInmate();
        break;
    case 'archive_inmate':
        archiveInmate();
        break;
    case 'available_cells':
        getAvailableCells();
        break;
    case 'inmate_history':
        getInmateHistory();
        break;
    case 'update_inmate_status':
        updateInmateStatus();
        break;
    case 'get_pending_count':
        getPendingCount();
        break;
    case 'get_high_risk_inmates':
        getHighRiskInmates();
        break;
    case 'get_upcoming_releases':
        getUpcomingReleases();
        break;
    case 'add_medical_record':
        addMedicalRecord();
        break;
    case 'get_medical_records':
        getMedicalRecords();
        break;
    case 'add_incident_report':
        addIncidentReport();
        break;
    case 'get_incident_reports':
        getIncidentReports();
        break;
    case 'get_authorized_visitors':
        getAuthorizedVisitors();
        break;
    case 'add_authorized_visitor':
        addAuthorizedVisitor();
        break;
    case 'update_authorized_visitor':
        updateAuthorizedVisitor();
        break;
    case 'delete_authorized_visitor':
        deleteAuthorizedVisitor();
        break;
    case 'get_visitor_details':
        getVisitorDetails();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getInmates()
{
    global $conn;

    $page = (int) ($_GET['page'] ?? 1);
    $limit = (int) ($_GET['limit'] ?? 10);
    $search = $_GET['search'] ?? '';
    $ageFilter = $_GET['age'] ?? '';
    $genderFilter = $_GET['gender'] ?? '';

    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    $paramTypes = '';

    if (!empty($search)) {
        $whereConditions[] = "(i.first_name LIKE ? OR i.last_name LIKE ? OR i.inmate_id LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $paramTypes .= 'sss';
    }

    if (!empty($genderFilter)) {
        $whereConditions[] = "i.gender = ?";
        $params[] = $genderFilter;
        $paramTypes .= 's';
    }

    if (!empty($ageFilter)) {
        switch ($ageFilter) {
            case 'under18':
                $whereConditions[] = "i.age < ?";
                $params[] = 18;
                $paramTypes .= 'i';
                break;
            case '18-25':
                $whereConditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 18;
                $params[] = 25;
                $paramTypes .= 'ii';
                break;
            case '26-35':
                $whereConditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 26;
                $params[] = 35;
                $paramTypes .= 'ii';
                break;
            case '36-50':
                $whereConditions[] = "i.age BETWEEN ? AND ?";
                $params[] = 36;
                $params[] = 50;
                $paramTypes .= 'ii';
                break;
            case '50plus':
                $whereConditions[] = "i.age >= ?";
                $params[] = 50;
                $paramTypes .= 'i';
                break;
        }
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countQuery = "SELECT COUNT(*) FROM inmates i $whereClause";
    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        // bind_param requires references; build array of references
        $bindNames = [];
        $bindNames[] = &$paramTypes;
        for ($i = 0; $i < count($params); $i++) {
            $bindNames[] = &$params[$i];
        }
        call_user_func_array([$countStmt, 'bind_param'], $bindNames);
    }
    $countStmt->execute();
    $totalRecords = $countStmt->get_result()->fetch_row()[0];
    $totalPages = ceil($totalRecords / $limit);

    // Get inmates data
    // Only list inmates that have been admitted (detained/confirmed) — booking-first workflow.
    // An inmate created from Booking will have date_admitted NULL until processed here.
    $whereForAdmission = "i.date_admitted IS NOT NULL";
    $whereClauseFull = trim($whereClause) === '' ? ('WHERE ' . $whereForAdmission) : ($whereClause . ' AND ' . $whereForAdmission);

    // Get inmates data with sequential numbering based on creation order
    // First get all inmates with sequential numbers, then order by inmate_id DESC
    $query = "SELECT 
        i.inmate_id,
        i.first_name,
        i.last_name,
        i.middle_name,
        i.suffix,
        i.age,
        i.gender,
        i.status,
        i.date_admitted,
        i.expected_release_date,
        i.crime,
        c.cell_number,
        c.cell_type,
        (@row_number := @row_number + 1) AS sequential_number
        FROM inmates i
        LEFT JOIN cells c ON i.cell_id = c.cell_id
        CROSS JOIN (SELECT @row_number := 0) r
        $whereClauseFull
        ORDER BY COALESCE(i.created_at, '1900-01-01') ASC, i.inmate_id ASC";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        // build references array for bind_param
        $bindNames = [];
        $bindNames[] = &$paramTypes;
        for ($i = 0; $i < count($params); $i++) {
            $bindNames[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindNames);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $allInmates = [];
    while ($row = $result->fetch_assoc()) {
        $allInmates[] = $row;
    }

    // Sort by inmate_id DESC (latest first) while keeping sequential numbers
    usort($allInmates, function ($a, $b) {
        return $b['inmate_id'] - $a['inmate_id'];
    });

    // Apply pagination
    $inmates = array_slice($allInmates, $offset, $limit);

    echo json_encode([
        'success' => true,
        'data' => $inmates,
        'total_pages' => $totalPages,
        'current_page' => $page,
        'total_records' => $totalRecords
    ]);
}

function getInmateFull()
{
    global $conn;

    $inmateId = (int) ($_GET['inmate_id'] ?? 0);

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }

    // Debug logging
    error_log("getInmateFull called with inmate_id: $inmateId");

    try {
        // Check if inmates table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'inmates'");
        if (!$tableCheck || $tableCheck->num_rows == 0) {
            echo json_encode(['success' => false, 'message' => 'Inmates table does not exist']);
            return;
        }

        // Get inmate basic info
        $query = "SELECT 
            i.*,
            c.cell_number,
            c.cell_type
            FROM inmates i
            LEFT JOIN cells c ON i.cell_id = c.cell_id
            WHERE i.inmate_id = ?";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Failed to prepare query: ' . $conn->error]);
            return;
        }

        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();
        $inmate = $result->fetch_assoc();

        if (!$inmate) {
            echo json_encode(['success' => false, 'message' => 'Inmate not found with ID: ' . $inmateId]);
            return;
        }

        error_log("Inmate found: " . json_encode($inmate));

    } catch (Exception $e) {
        error_log("Database error in getInmateFull: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        return;
    }

    try {
        // Get medical info (optional table)
        $medical = [];
        if (tableExists($conn, 'inmate_medical')) {
            $medicalQuery = "SELECT medical_id, inmate_id, medical_condition, medications, allergies, notes, created_at, updated_at FROM inmate_medical WHERE inmate_id = ?";
            $medicalStmt = $conn->prepare($medicalQuery);
            $medicalStmt->bind_param('i', $inmateId);
            $medicalStmt->execute();
            $medical = $medicalStmt->get_result()->fetch_assoc();
        }

        // Get education info (optional table)
        $education = [];
        if (tableExists($conn, 'inmate_education')) {
            $educationQuery = "SELECT * FROM inmate_education WHERE inmate_id = ?";
            $educationStmt = $conn->prepare($educationQuery);
            $educationStmt->bind_param('i', $inmateId);
            $educationStmt->execute();
            $education = $educationStmt->get_result()->fetch_assoc();
        }

        // Get emergency contact info from bookings
        $emergencyContact = [];
        try {
            // Check if emergency contact columns exist
            $checkColumns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'emergency_%'");
            $hasEmergencyColumns = $checkColumns && $checkColumns->num_rows > 0;

            if ($hasEmergencyColumns) {
                // Fetch the most recent booking for this inmate and return emergency contact fields
                $emergencyQuery = "SELECT 
                    TRIM(IFNULL(emergency_last_name,'')) AS emergency_last_name,
                    TRIM(IFNULL(emergency_first_name,'')) AS emergency_first_name,
                    TRIM(IFNULL(emergency_middle_name,'')) AS emergency_middle_name,
                    TRIM(IFNULL(emergency_email,'')) AS emergency_email,
                    TRIM(IFNULL(emergency_phone,'')) AS emergency_phone,
                    TRIM(IFNULL(emergency_relationship,'')) AS emergency_relationship
                    FROM bookings 
                    WHERE inmate_id = ?
                    ORDER BY booked_at DESC, booking_id DESC
                    LIMIT 1";
                $emergencyStmt = $conn->prepare($emergencyQuery);
                $emergencyStmt->bind_param('i', $inmateId);
                $emergencyStmt->execute();
                $emergencyResult = $emergencyStmt->get_result();
                if ($emergencyResult->num_rows > 0) {
                    $row = $emergencyResult->fetch_assoc();
                    // Only set if at least one field has a non-empty value
                    $hasAny = false;
                    foreach ($row as $val) {
                        if (!empty($val)) {
                            $hasAny = true;
                            break;
                        }
                    }
                    if ($hasAny) {
                        $emergencyContact = $row;
                    }
                }
            }
        } catch (Exception $e) {
            // If there's an error with emergency contact query, just continue with empty data
            error_log("Emergency contact query error: " . $e->getMessage());
        }

        echo json_encode([
            'success' => true,
            'inmate' => $inmate,
            'medical' => $medical ?: [],
            'education' => $education ?: [],
            'emergency_contact' => $emergencyContact ?: []
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error loading inmate details: ' . $e->getMessage()]);
    }
}

function saveInmate()
{
    global $conn;

    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $isUpdate = $inmateId > 0;

    // Prepare data
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $middleName = $_POST['middle_name'] ?? '';
    $suffix = $_POST['suffix'] ?? '';
    $dateOfBirth = $_POST['dob'] ?? '';
    $age = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $status = $_POST['status'] ?? 'Active';
    $dateAdmitted = $_POST['admitted'] ?? '';
    $expectedRelease = $_POST['release'] ?? '';
    $cellId = (int) ($_POST['cell_number'] ?? 0);
    $crime = $_POST['charge'] ?? '';
    $height = (float) ($_POST['height'] ?? 0);
    $weight = (float) ($_POST['weight'] ?? 0);
    $eyeColor = $_POST['eye_color'] ?? '';
    $hairColor = $_POST['hair_color'] ?? '';
    $bloodType = $_POST['blood_type'] ?? '';

    // Medical data
    $medicalCondition = $_POST['medical_condition'] ?? '';
    $medications = $_POST['medications'] ?? '';
    $allergies = $_POST['allergies'] ?? '';
    $medicalNotes = $_POST['medical_notes'] ?? '';

    // Education data
    $educationLevel = $_POST['education_level'] ?? '';
    $schoolName = $_POST['school_name'] ?? '';
    $degree = $_POST['degree'] ?? '';
    $honors = $_POST['honors'] ?? '';
    $startYear = (int) ($_POST['start_year'] ?? 0);
    $endYear = (int) ($_POST['end_year'] ?? 0);
    $educationNotes = $_POST['education_notes'] ?? '';

    // Family data
    $familyName = $_POST['family_name'] ?? '';
    $relation = $_POST['relation'] ?? '';
    $contactInfo = $_POST['contact_info'] ?? '';
    $familyNotes = $_POST['family_notes'] ?? '';

    // Validate cell_id if provided
    if ($cellId > 0) {
        $cellCheckQuery = "SELECT cell_id FROM cells WHERE cell_id = ?";
        $cellCheckStmt = $conn->prepare($cellCheckQuery);
        $cellCheckStmt->bind_param('i', $cellId);
        $cellCheckStmt->execute();
        $cellResult = $cellCheckStmt->get_result();

        if ($cellResult->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid cell ID. Please select a valid cell or leave it empty.']);
            return;
        }
    } else {
        // Set cell_id to NULL if not provided or 0
        $cellId = null;
    }

    $conn->begin_transaction();

    try {
        // Normalize date inputs: convert empty or invalid dates to NULL, and convert common formats to YYYY-MM-DD / DATETIME
        if (empty($dateAdmitted)) {
            $dateAdmittedNorm = null;
        } else {
            $ts = strtotime($dateAdmitted);
            if ($ts === false) {
                $dateAdmittedNorm = null;
            } else {
                // store as DATETIME
                $dateAdmittedNorm = date('Y-m-d H:i:s', $ts);
            }
        }

        if (empty($expectedRelease)) {
            $expectedReleaseNorm = null;
        } else {
            $ts = strtotime($expectedRelease);
            if ($ts === false) {
                $expectedReleaseNorm = null;
            } else {
                // store as DATE
                $expectedReleaseNorm = date('Y-m-d', $ts);
            }
        }

        if ($isUpdate) {
            // Update inmate
            $query = "UPDATE inmates SET 
                first_name = ?, last_name = ?, middle_name = ?, suffix = ?,
                date_of_birth = ?, age = ?, gender = ?, status = ?,
                date_admitted = ?, expected_release_date = ?, cell_id = ?,
                crime = ?, height = ?, weight = ?, eye_color = ?, 
                hair_color = ?, blood_type = ?
                WHERE inmate_id = ?";

            $stmt = $conn->prepare($query);
            // Bind using normalized dates; ensure types match parameter order
            // Types: first_name(s), last_name(s), middle_name(s), suffix(s), date_of_birth(s), age(i), gender(s), status(s),
            // date_admitted(s), expected_release_date(s), cell_id(i), crime(s), height(d), weight(d), eye_color(s), hair_color(s), blood_type(s), inmate_id(i)
            $types = 'sssssissssisddsssi';
            $stmt->bind_param(
                $types,
                $firstName,
                $lastName,
                $middleName,
                $suffix,
                $dateOfBirth,
                $age,
                $gender,
                $status,
                $dateAdmittedNorm,
                $expectedReleaseNorm,
                $cellId,
                $crime,
                $height,
                $weight,
                $eyeColor,
                $hairColor,
                $bloodType,
                $inmateId
            );
            $stmt->execute();
        } else {
            // Insert new inmate
            $query = "INSERT INTO inmates (
                first_name, last_name, middle_name, suffix,
                date_of_birth, age, gender, status,
                date_admitted, expected_release_date, cell_id,
                crime, height, weight, eye_color, 
                hair_color, blood_type
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($query);
            // Bind using normalized dates and correct types
            $typesIns = 'sssssissssisddsss';
            $stmt->bind_param(
                $typesIns,
                $firstName,
                $lastName,
                $middleName,
                $suffix,
                $dateOfBirth,
                $age,
                $gender,
                $status,
                $dateAdmittedNorm,
                $expectedReleaseNorm,
                $cellId,
                $crime,
                $height,
                $weight,
                $eyeColor,
                $hairColor,
                $bloodType
            );
            $stmt->execute();
            $inmateId = $conn->insert_id;
        }

        // Ensure required auxiliary tables exist (create-once safety)
        if (!tableExists($conn, 'inmate_medical')) {
            $conn->query("CREATE TABLE IF NOT EXISTS inmate_medical (
                medical_id INT AUTO_INCREMENT PRIMARY KEY,
                inmate_id INT NOT NULL,
                medical_condition TEXT,
                medications TEXT,
                allergies TEXT,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!tableExists($conn, 'inmate_education')) {
            $conn->query("CREATE TABLE IF NOT EXISTS inmate_education (
                education_id INT AUTO_INCREMENT PRIMARY KEY,
                inmate_id INT NOT NULL,
                level VARCHAR(100),
                school_name VARCHAR(150),
                degree VARCHAR(150),
                honors VARCHAR(150),
                start_year YEAR,
                end_year YEAR,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!tableExists($conn, 'inmate_family')) {
            $conn->query("CREATE TABLE IF NOT EXISTS inmate_family (
                family_id INT AUTO_INCREMENT PRIMARY KEY,
                inmate_id INT NOT NULL,
                full_name VARCHAR(100),
                relation VARCHAR(50),
                contact_info TEXT,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // Handle medical information
        if ($isUpdate) {
            $medicalQuery = "UPDATE inmate_medical SET 
                medical_condition = ?, medications = ?, allergies = ?, notes = ?
                WHERE inmate_id = ?";
            $medicalStmt = $conn->prepare($medicalQuery);
            $medicalStmt->bind_param('ssssi', $medicalCondition, $medications, $allergies, $medicalNotes, $inmateId);
            $medicalStmt->execute();

            if ($medicalStmt->affected_rows === 0) {
                // Insert if no existing record
                $medicalInsertQuery = "INSERT INTO inmate_medical (inmate_id, medical_condition, medications, allergies, notes) VALUES (?, ?, ?, ?, ?)";
                $medicalInsertStmt = $conn->prepare($medicalInsertQuery);
                $medicalInsertStmt->bind_param('issss', $inmateId, $medicalCondition, $medications, $allergies, $medicalNotes);
                $medicalInsertStmt->execute();
            }
        } else {
            $medicalQuery = "INSERT INTO inmate_medical (inmate_id, medical_condition, medications, allergies, notes) VALUES (?, ?, ?, ?, ?)";
            $medicalStmt = $conn->prepare($medicalQuery);
            $medicalStmt->bind_param('issss', $inmateId, $medicalCondition, $medications, $allergies, $medicalNotes);
            $medicalStmt->execute();
        }

        // Handle education information
        if ($isUpdate) {
            $educationQuery = "UPDATE inmate_education SET 
                level = ?, school_name = ?, degree = ?, honors = ?, 
                start_year = ?, end_year = ?, notes = ?
                WHERE inmate_id = ?";
            $educationStmt = $conn->prepare($educationQuery);
            $educationStmt->bind_param('ssssiisi', $educationLevel, $schoolName, $degree, $honors, $startYear, $endYear, $educationNotes, $inmateId);
            $educationStmt->execute();

            if ($educationStmt->affected_rows === 0) {
                $educationInsertQuery = "INSERT INTO inmate_education (inmate_id, level, school_name, degree, honors, start_year, end_year, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $educationInsertStmt = $conn->prepare($educationInsertQuery);
                $educationInsertStmt->bind_param('issssiis', $inmateId, $educationLevel, $schoolName, $degree, $honors, $startYear, $endYear, $educationNotes);
                $educationInsertStmt->execute();
            }
        } else {
            $educationQuery = "INSERT INTO inmate_education (inmate_id, level, school_name, degree, honors, start_year, end_year, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $educationStmt = $conn->prepare($educationQuery);
            $educationStmt->bind_param('issssiis', $inmateId, $educationLevel, $schoolName, $degree, $honors, $startYear, $endYear, $educationNotes);
            $educationStmt->execute();
        }

        // Ensure authorized_visitors table exists
        if (!tableExists($conn, 'authorized_visitors')) {
            $conn->query("CREATE TABLE IF NOT EXISTS authorized_visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                inmate_id INT NOT NULL,
                full_name VARCHAR(200) NOT NULL,
                relationship VARCHAR(100) NOT NULL,
                address VARCHAR(255) DEFAULT NULL,
                contact_info VARCHAR(255) DEFAULT NULL,
                date_added DATE DEFAULT NULL,
                remarks TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // Handle authorized visitors list (replace all for this inmate)
        if (isset($_POST['authorized_visitors'])) {
            $list = json_decode($_POST['authorized_visitors'], true);
            if (is_array($list)) {
                $del = $conn->prepare("DELETE FROM authorized_visitors WHERE inmate_id = ?");
                $del->bind_param('i', $inmateId);
                $del->execute();

                $ins = $conn->prepare("INSERT INTO authorized_visitors (inmate_id, full_name, relationship, address, contact_info, date_added, remarks) VALUES (?,?,?,?,?,?,?)");
                foreach ($list as $v) {
                    $full = $v['full_name'] ?? '';
                    $rel = $v['relationship'] ?? '';
                    $addr = $v['address'] ?? '';
                    $contact = $v['contact_info'] ?? '';
                    $dadd = $v['date_added'] ?? null;
                    $rem = $v['remarks'] ?? '';
                    $ins->bind_param('issssss', $inmateId, $full, $rel, $addr, $contact, $dadd, $rem);
                    $ins->execute();
                }
            }
        }

        // Handle family information (legacy compatibility)
        if ($isUpdate) {
            $familyQuery = "UPDATE inmate_family SET 
                full_name = ?, relation = ?, contact_info = ?, notes = ?
                WHERE inmate_id = ?";
            $familyStmt = $conn->prepare($familyQuery);
            $familyStmt->bind_param('ssssi', $familyName, $relation, $contactInfo, $familyNotes, $inmateId);
            $familyStmt->execute();

            if ($familyStmt->affected_rows === 0) {
                $familyInsertQuery = "INSERT INTO inmate_family (inmate_id, full_name, relation, contact_info, notes) VALUES (?, ?, ?, ?, ?)";
                $familyInsertStmt = $conn->prepare($familyInsertQuery);
                $familyInsertStmt->bind_param('issss', $inmateId, $familyName, $relation, $contactInfo, $familyNotes);
                $familyInsertStmt->execute();
            }
        } else {
            $familyQuery = "INSERT INTO inmate_family (inmate_id, full_name, relation, contact_info, notes) VALUES (?, ?, ?, ?, ?)";
            $familyStmt = $conn->prepare($familyQuery);
            $familyStmt->bind_param('issss', $inmateId, $familyName, $relation, $contactInfo, $familyNotes);
            $familyStmt->execute();
        }

        // Handle profile picture upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../Assets/images/mugshots/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileExtension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $fileName = 'inmate_' . $inmateId . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $filePath)) {
                $updatePictureQuery = "UPDATE inmates SET profile_picture_path = ? WHERE inmate_id = ?";
                $pictureStmt = $conn->prepare($updatePictureQuery);
                $relativePath = 'Assets/images/mugshots/' . $fileName;
                $pictureStmt->bind_param('si', $relativePath, $inmateId);
                $pictureStmt->execute();
            }
        }

        // Handle clear profile picture
        if (isset($_POST['clear_profile']) && $_POST['clear_profile'] === 'true') {
            $clearPictureQuery = "UPDATE inmates SET profile_picture_path = NULL WHERE inmate_id = ?";
            $clearStmt = $conn->prepare($clearPictureQuery);
            $clearStmt->bind_param('i', $inmateId);
            $clearStmt->execute();
        }

        $conn->commit();

        // Log inmate activity
        $inmateName = $firstName . ' ' . $lastName;
        $action = $isUpdate ? 'Updated' : 'Created';
        logInmateActivity($action, $inmateId, $inmateName, [
            'status' => $status,
            'cell_id' => $cellId,
            'crime' => $crime
        ]);

        $message = $isUpdate ? 'Inmate updated successfully' : 'Inmate added successfully';
        echo json_encode(['success' => true, 'message' => $message, 'inmate_id' => $inmateId]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error saving inmate: ' . $e->getMessage()]);
    }
}

function archiveInmate()
{
    global $conn;

    $inmateId = (int) ($_POST['inmate_id'] ?? 0);

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }

    try {
        $conn->begin_transaction();

        // Get inmate data before archiving
        $query = "SELECT * FROM inmates WHERE inmate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Inmate not found']);
            return;
        }

        $inmateData = $result->fetch_assoc();

        // Archive the record using the central archive system
        require_once __DIR__ . '/../Includes/archive.php';
        $archived = archive_record($conn, 'InmateManagement', $inmateId, $inmateData);

        if ($archived) {
            // Log inmate archive activity
            $inmateName = $inmateData['first_name'] . ' ' . $inmateData['last_name'];
            logInmateActivity('Archived', $inmateId, $inmateName);

            // Remove from original table
            $deleteQuery = "DELETE FROM inmates WHERE inmate_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param('i', $inmateId);
            $deleteStmt->execute();

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Inmate archived successfully']);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error archiving inmate']);
        }

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving inmate: ' . $e->getMessage()]);
    }
}

function getAvailableCells()
{
    global $conn;

    $cellType = $_GET['cell_type'] ?? '';
    $gender = $_GET['gender'] ?? '';

    $whereConditions = ["status = 'Available'"];
    $params = [];
    $paramTypes = '';

    if (!empty($cellType)) {
        $whereConditions[] = "cell_type = ?";
        $params[] = $cellType;
        $paramTypes .= 's';
    }

    if (!empty($gender)) {
        $whereConditions[] = "gender = ?";
        $params[] = $gender;
        $paramTypes .= 's';
    }

    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

    $query = "SELECT cell_id, cell_number, capacity, current_occupancy 
              FROM cells 
              $whereClause 
              ORDER BY cell_number";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($paramTypes, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $cells = [];
    while ($row = $result->fetch_assoc()) {
        $cells[] = $row;
    }

    echo json_encode(['success' => true, 'data' => $cells]);
}

function getInmateHistory()
{
    global $conn;

    $inmateId = (int) ($_GET['inmate_id'] ?? 0);

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }

    try {
        // Get status history
        $query = "SELECT ish.*, s.full_name as changed_by_name
                  FROM inmate_status_history ish
                  LEFT JOIN staff s ON ish.changed_by = s.staff_id
                  WHERE ish.inmate_id = ?
                  ORDER BY ish.changed_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();

        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }

        echo json_encode(['success' => true, 'history' => $history]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateInmateStatus()
{
    global $conn;

    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $notes = $_POST['notes'] ?? '';

    if ($inmateId <= 0 || empty($newStatus)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }

    try {
        $conn->begin_transaction();

        // Get current status
        $query = "SELECT status FROM inmates WHERE inmate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();
        $currentStatus = $result->fetch_assoc()['status'];

        // Update inmate status
        $query = "UPDATE inmates SET status = ?, updated_at = NOW() WHERE inmate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('si', $newStatus, $inmateId);
        $stmt->execute();

        // Log status change
        $query = "INSERT INTO inmate_status_history (inmate_id, previous_status, new_status, reason, notes, changed_at) 
                  VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('issss', $inmateId, $currentStatus, $newStatus, $reason, $notes);
        $stmt->execute();

        $conn->commit();

        // Log status update activity
        $inmateQuery = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as inmate_name FROM inmates WHERE inmate_id = ?");
        $inmateQuery->bind_param('i', $inmateId);
        $inmateQuery->execute();
        $inmateResult = $inmateQuery->get_result();
        $inmateName = $inmateResult->fetch_assoc()['inmate_name'] ?? 'Unknown';

        logInmateActivity('Status Updated', $inmateId, $inmateName, [
            'previous_status' => $currentStatus,
            'new_status' => $newStatus,
            'reason' => $reason
        ]);

        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPendingCount()
{
    global $conn;

    try {
        // Count inmates with pending status updates or medical follow-ups
        $query = "SELECT COUNT(*) as count FROM inmates 
                  WHERE status IN ('Awaiting Trial', 'Active') 
                  AND (updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR risk_level = 'High')";

        $result = $conn->query($query);
        $count = $result->fetch_assoc()['count'];

        echo json_encode(['success' => true, 'count' => (int) $count]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getHighRiskInmates()
{
    global $conn;

    try {
        $query = "SELECT i.*, c.cell_number, s.sentence_length_years
                  FROM inmates i
                  LEFT JOIN cells c ON i.cell_id = c.cell_id
                  LEFT JOIN sentences s ON i.inmate_id = s.inmate_id AND s.status = 'Active'
                  WHERE i.risk_level IN ('High', 'Extreme') 
                  AND i.status = 'Active'
                  ORDER BY i.risk_level DESC, i.updated_at ASC";

        $result = $conn->query($query);
        $inmates = [];

        while ($row = $result->fetch_assoc()) {
            $inmates[] = $row;
        }

        echo json_encode(['success' => true, 'inmates' => $inmates]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getUpcomingReleases()
{
    global $conn;

    try {
        $days = (int) ($_GET['days'] ?? 7);

        $query = "SELECT i.inmate_id, i.full_name, i.expected_release_date,
                         DATEDIFF(i.expected_release_date, CURDATE()) as days_until_release,
                         c.cell_number, s.sentence_length_years
                  FROM inmates i
                  LEFT JOIN cells c ON i.cell_id = c.cell_id
                  LEFT JOIN sentences s ON i.inmate_id = s.inmate_id AND s.status = 'Active'
                  WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced')
                  AND i.expected_release_date IS NOT NULL
                  AND i.expected_release_date > CURDATE()
                  AND DATEDIFF(i.expected_release_date, CURDATE()) <= ?
                  ORDER BY i.expected_release_date ASC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $days);
        $stmt->execute();
        $result = $stmt->get_result();

        $releases = [];
        while ($row = $result->fetch_assoc()) {
            $releases[] = $row;
        }

        echo json_encode(['success' => true, 'releases' => $releases]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addMedicalRecord()
{
    global $conn;

    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $recordDate = $_POST['record_date'] ?? date('Y-m-d');
    $recordType = $_POST['record_type'] ?? '';
    $diagnosis = $_POST['diagnosis'] ?? '';
    $treatment = $_POST['treatment'] ?? '';
    $medication = $_POST['medication'] ?? '';
    $doctorName = $_POST['doctor_name'] ?? '';
    $nurseName = $_POST['nurse_name'] ?? '';
    $followUpRequired = isset($_POST['follow_up_required']) ? 1 : 0;
    $followUpDate = $_POST['follow_up_date'] ?? null;
    $notes = $_POST['notes'] ?? '';

    if ($inmateId <= 0 || empty($recordType)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }

    try {
        $query = "INSERT INTO medical_records (inmate_id, record_date, record_type, diagnosis, treatment, 
                  medication_prescribed, doctor_name, nurse_name, follow_up_required, follow_up_date, notes) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($query);
        $stmt->bind_param(
            'isssssssiss',
            $inmateId,
            $recordDate,
            $recordType,
            $diagnosis,
            $treatment,
            $medication,
            $doctorName,
            $nurseName,
            $followUpRequired,
            $followUpDate,
            $notes
        );
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Medical record added successfully']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getMedicalRecords()
{
    global $conn;

    $inmateId = (int) ($_GET['inmate_id'] ?? 0);

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }

    try {
        $query = "SELECT * FROM medical_records 
                  WHERE inmate_id = ? 
                  ORDER BY record_date DESC, created_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();

        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }

        echo json_encode(['success' => true, 'records' => $records]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addIncidentReport()
{
    global $conn;

    $incidentType = $_POST['incident_type'] ?? '';
    $incidentDate = $_POST['incident_date'] ?? date('Y-m-d H:i:s');
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';
    $severity = $_POST['severity'] ?? 'Medium';
    $involvedInmates = $_POST['involved_inmates'] ?? '';
    $involvedStaff = $_POST['involved_staff'] ?? '';
    $reportedBy = (int) ($_POST['reported_by'] ?? 0);

    if (empty($incidentType) || empty($description) || $reportedBy <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }

    try {
        $query = "INSERT INTO incident_reports (incident_type, incident_date, location, description, 
                  severity, involved_inmates, involved_staff, reported_by, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Reported')";

        $stmt = $conn->prepare($query);
        $stmt->bind_param(
            'sssssssi',
            $incidentType,
            $incidentDate,
            $location,
            $description,
            $severity,
            $involvedInmates,
            $involvedStaff,
            $reportedBy
        );
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Incident report added successfully']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getIncidentReports()
{
    global $conn;

    $inmateId = (int) ($_GET['inmate_id'] ?? 0);

    try {
        $whereClause = '';
        $params = [];
        $paramTypes = '';

        if ($inmateId > 0) {
            $whereClause = 'WHERE ir.involved_inmates LIKE ?';
            $params[] = "%$inmateId%";
            $paramTypes = 's';
        }

        $query = "SELECT ir.*, s.full_name as reported_by_name
                  FROM incident_reports ir
                  LEFT JOIN staff s ON ir.reported_by = s.staff_id
                  $whereClause
                  ORDER BY ir.incident_date DESC
                  LIMIT 50";

        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($paramTypes, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $incidents = [];
        while ($row = $result->fetch_assoc()) {
            $incidents[] = $row;
        }

        echo json_encode(['success' => true, 'incidents' => $incidents]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Authorized Visitors Functions
function getAuthorizedVisitors()
{
    global $conn;

    $inmateId = (int) ($_GET['inmate_id'] ?? 0);

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid inmate ID']);
        return;
    }

    try {
        // Ensure table exists with correct structure
        ensureAuthorizedVisitorsTable();

        $query = "SELECT id, first_name, middle_name, last_name, relationship, email, phone, date_authorized
                  FROM authorized_visitors 
                  WHERE inmate_id = ? 
                  ORDER BY last_name, first_name";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $inmateId);
        $stmt->execute();
        $result = $stmt->get_result();

        $visitors = [];
        while ($row = $result->fetch_assoc()) {
            $visitors[] = $row;
        }

        echo json_encode(['success' => true, 'visitors' => $visitors]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addAuthorizedVisitor()
{
    global $conn;

    $inmateId = (int) ($_POST['inmate_id'] ?? 0);
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $relationship = trim($_POST['relationship'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dateAuthorized = $_POST['date_authorized'] ?? date('Y-m-d');

    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid Inmate ID provided.']);
        return;
    }

    if (empty($firstName) || empty($lastName) || empty($relationship)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields (First Name, Last Name, Relationship).']);
        return;
    }

    // Validate email format if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }

    try {
        // Create simple visitors table without foreign key constraints
        $createTable = "CREATE TABLE IF NOT EXISTS authorized_visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            inmate_id INT NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            middle_name VARCHAR(50) DEFAULT NULL,
            last_name VARCHAR(50) NOT NULL,
            relationship VARCHAR(100) NOT NULL,
            email VARCHAR(100) DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            date_authorized DATE DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_inmate_id (inmate_id),
            INDEX idx_full_name (first_name, last_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $conn->query($createTable);

        // Check for duplicate visitor
        $checkQuery = "SELECT id FROM authorized_visitors 
                       WHERE inmate_id = ? AND first_name = ? AND last_name = ? AND email = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('isss', $inmateId, $firstName, $lastName, $email);
        $checkStmt->execute();

        if ($checkStmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'This visitor is already authorized for this inmate.']);
            return;
        }

        $query = "INSERT INTO authorized_visitors (inmate_id, first_name, middle_name, last_name, relationship, email, phone, date_authorized) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            return;
        }

        $stmt->bind_param('isssssss', $inmateId, $firstName, $middleName, $lastName, $relationship, $email, $phone, $dateAuthorized);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Authorized visitor added successfully', 'visitor_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add visitor: ' . $stmt->error]);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding visitor: ' . $e->getMessage()]);
    }
}

function updateAuthorizedVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $relationship = trim($_POST['relationship'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dateAuthorized = $_POST['date_authorized'] ?? '';

    if ($visitorId <= 0 || empty($firstName) || empty($lastName) || empty($relationship)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }

    // Validate email format if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }

    try {
        // Ensure table exists with correct structure
        ensureAuthorizedVisitorsTable();

        $query = "UPDATE authorized_visitors 
                  SET first_name = ?, middle_name = ?, last_name = ?, relationship = ?, 
                      email = ?, phone = ?, date_authorized = ?
                  WHERE id = ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('sssssssi', $firstName, $middleName, $lastName, $relationship, $email, $phone, $dateAuthorized, $visitorId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Visitor updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Visitor not found or no changes made']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating visitor: ' . $e->getMessage()]);
    }
}

function deleteAuthorizedVisitor()
{
    global $conn;

    $visitorId = (int) ($_POST['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    try {
        // Ensure table exists with correct structure
        ensureAuthorizedVisitorsTable();

        $query = "DELETE FROM authorized_visitors WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $visitorId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Visitor removed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Visitor not found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error removing visitor: ' . $e->getMessage()]);
    }
}

function getVisitorDetails()
{
    global $conn;

    $visitorId = (int) ($_GET['visitor_id'] ?? 0);

    if ($visitorId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid visitor ID']);
        return;
    }

    try {
        // Ensure table exists with correct structure
        ensureAuthorizedVisitorsTable();

        $query = "SELECT av.*, i.first_name as inmate_first_name, i.last_name as inmate_last_name
                  FROM authorized_visitors av
                  JOIN inmates i ON av.inmate_id = i.inmate_id
                  WHERE av.id = ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $visitorId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'visitor' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Visitor not found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function ensureInmatesTable()
{
    global $conn;

    try {
        // Check if inmates table exists
        $result = $conn->query("SHOW TABLES LIKE 'inmates'");
        if ($result->num_rows == 0) {
            // Table doesn't exist, create it
            $createTable = "CREATE TABLE inmates (
                inmate_id INT AUTO_INCREMENT PRIMARY KEY,
                first_name VARCHAR(50) NOT NULL,
                middle_name VARCHAR(50) DEFAULT NULL,
                last_name VARCHAR(50) NOT NULL,
                suffix VARCHAR(10) DEFAULT NULL,
                date_of_birth DATE DEFAULT NULL,
                age INT DEFAULT NULL,
                gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
                status ENUM('Active', 'Released', 'Transferred', 'Archived') DEFAULT 'Active',
                date_admitted DATETIME DEFAULT NULL,
                expected_release_date DATE DEFAULT NULL,
                cell_id INT DEFAULT NULL,
                crime VARCHAR(255) DEFAULT NULL,
                height DECIMAL(5,2) DEFAULT NULL,
                weight DECIMAL(5,2) DEFAULT NULL,
                eye_color VARCHAR(20) DEFAULT NULL,
                hair_color VARCHAR(20) DEFAULT NULL,
                blood_type VARCHAR(5) DEFAULT NULL,
                profile_picture_path VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_name (last_name, first_name),
                INDEX idx_status (status),
                INDEX idx_cell (cell_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

            $conn->query($createTable);
            error_log("Created inmates table");
        }
    } catch (Exception $e) {
        error_log("Error ensuring inmates table: " . $e->getMessage());
        throw $e;
    }
}

function ensureAuthorizedVisitorsTable()
{
    global $conn;

    try {
        // Check if table exists
        $result = $conn->query("SHOW TABLES LIKE 'authorized_visitors'");
        if ($result->num_rows == 0) {
            // Table doesn't exist, create it
            $createTable = "CREATE TABLE authorized_visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                inmate_id INT NOT NULL,
                first_name VARCHAR(50) NOT NULL,
                middle_name VARCHAR(50) DEFAULT NULL,
                last_name VARCHAR(50) NOT NULL,
                relationship VARCHAR(100) NOT NULL,
                email VARCHAR(100) DEFAULT NULL,
                phone VARCHAR(20) DEFAULT NULL,
                date_authorized DATE DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
                INDEX idx_inmate_id (inmate_id),
                INDEX idx_full_name (first_name, last_name),
                UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

            $conn->query($createTable);
            error_log("Created authorized_visitors table");
            return;
        }

        // Table exists, check if it has the correct structure
        $columns = $conn->query("SHOW COLUMNS FROM authorized_visitors");
        $columnNames = [];
        while ($row = $columns->fetch_assoc()) {
            $columnNames[] = $row['Field'];
        }

        // Check if we have the new structure (first_name, last_name, email, phone)
        $hasNewStructure = in_array('first_name', $columnNames) &&
            in_array('last_name', $columnNames) &&
            in_array('email', $columnNames) &&
            in_array('phone', $columnNames);

        if (!$hasNewStructure) {
            // Table has old structure, need to migrate
            error_log("Migrating authorized_visitors table from old to new structure");

            // Check if we have old structure (full_name, contact_info)
            $hasOldStructure = in_array('full_name', $columnNames) && in_array('contact_info', $columnNames);

            if ($hasOldStructure) {
                // Backup old data
                $backupData = [];
                $backupResult = $conn->query("SELECT * FROM authorized_visitors");
                while ($row = $backupResult->fetch_assoc()) {
                    $backupData[] = $row;
                }

                // Drop and recreate table with new structure
                $conn->query("DROP TABLE authorized_visitors");
                $createTable = "CREATE TABLE authorized_visitors (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    inmate_id INT NOT NULL,
                    first_name VARCHAR(50) NOT NULL,
                    middle_name VARCHAR(50) DEFAULT NULL,
                    last_name VARCHAR(50) NOT NULL,
                    relationship VARCHAR(100) NOT NULL,
                    email VARCHAR(100) DEFAULT NULL,
                    phone VARCHAR(20) DEFAULT NULL,
                    date_authorized DATE DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
                    INDEX idx_inmate_id (inmate_id),
                    INDEX idx_full_name (first_name, last_name),
                    UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

                $conn->query($createTable);

                // Restore data with new structure (attempt to parse full_name)
                foreach ($backupData as $row) {
                    $fullName = $row['full_name'] ?? '';
                    $nameParts = explode(' ', trim($fullName), 3);

                    $firstName = $nameParts[0] ?? '';
                    $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
                    $middleName = isset($nameParts[2]) ? $nameParts[2] : '';

                    $insertQuery = "INSERT INTO authorized_visitors (inmate_id, first_name, middle_name, last_name, relationship, email, phone, date_authorized) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($insertQuery);

                    $inmateId = $row['inmate_id'];
                    $relationship = $row['relationship'] ?? '';
                    $email = ''; // email - not available in old structure
                    $phone = $row['contact_info'] ?? ''; // phone - use contact_info
                    $dateAuthorized = $row['date_added'] ?? null;

                    $stmt->bind_param(
                        'isssssss',
                        $inmateId,
                        $firstName,
                        $middleName,
                        $lastName,
                        $relationship,
                        $email,
                        $phone,
                        $dateAuthorized
                    );
                    $stmt->execute();
                }

                error_log("Successfully migrated authorized_visitors table");
            } else {
                // Unknown structure, recreate table
                $conn->query("DROP TABLE authorized_visitors");
                $createTable = "CREATE TABLE authorized_visitors (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    inmate_id INT NOT NULL,
                    first_name VARCHAR(50) NOT NULL,
                    middle_name VARCHAR(50) DEFAULT NULL,
                    last_name VARCHAR(50) NOT NULL,
                    relationship VARCHAR(100) NOT NULL,
                    email VARCHAR(100) DEFAULT NULL,
                    phone VARCHAR(20) DEFAULT NULL,
                    date_authorized DATE DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (inmate_id) REFERENCES inmates(inmate_id) ON DELETE CASCADE,
                    INDEX idx_inmate_id (inmate_id),
                    INDEX idx_full_name (first_name, last_name),
                    UNIQUE KEY unique_visitor_per_inmate (inmate_id, first_name, last_name, email)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

                $conn->query($createTable);
                error_log("Recreated authorized_visitors table with new structure");
            }
        }

    } catch (Exception $e) {
        error_log("Error ensuring authorized_visitors table: " . $e->getMessage());
        throw $e;
    }
}

// Search inmates by name or ID
function searchInmates()
{
    global $conn;

    $query = $_GET['query'] ?? '';

    if (empty($query)) {
        echo json_encode(['success' => false, 'message' => 'Search query is required']);
        return;
    }

    try {
        $searchTerm = $conn->real_escape_string($query);

        // Search by inmate ID or name
        $sql = "SELECT inmate_id, first_name, last_name, status, date_admitted 
                FROM inmates 
                WHERE inmate_id = ? 
                OR CONCAT(first_name, ' ', last_name) LIKE ? 
                OR first_name LIKE ? 
                OR last_name LIKE ?
                ORDER BY inmate_id DESC";

        $stmt = $conn->prepare($sql);
        $searchPattern = "%{$searchTerm}%";
        $stmt->bind_param("isss", $searchTerm, $searchPattern, $searchPattern, $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();

        $inmates = [];
        while ($row = $result->fetch_assoc()) {
            $inmates[] = $row;
        }

        if (count($inmates) > 0) {
            echo json_encode([
                'success' => true,
                'inmate' => $inmates[0], // Return the first match
                'message' => 'Inmate found'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No inmates found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Search error: ' . $e->getMessage()]);
    }
}
?>