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
    case 'sentences':
        getSentences();
        break;
    case 'archive_sentence':
        archiveSentence();
        break;
    case 'get_upcoming_releases':
        getUpcomingReleasesBadge();
        break;
    case 'save_sentence':
        saveSentence();
        break;
    case 'delete_sentence':
        deleteSentence();
        break;
    case 'get_sentence':
        getSentence();
        break;
    case 'available_inmates':
        getAvailableInmates();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getSentences() {
    global $conn;
    
    // Get sentences with sequential numbering based on creation order, then sort by sentence_id DESC
    $result = $conn->query("SELECT 
        s.sentence_id,
        s.inmate_id,
        i.first_name,
        i.last_name,
        s.date_arrested,
        s.date_convicted,
        s.sentence_length_years,
        s.sentence_length_months,
        s.sentence_length_days,
        s.credits_months,
        s.expected_release_date,
        s.status,
        (@row_number := @row_number + 1) AS sequential_number
        FROM sentences s
        JOIN inmates i ON s.inmate_id = i.inmate_id
        CROSS JOIN (SELECT @row_number := 0) r
        ORDER BY s.sentence_id ASC");
    
    $allSentences = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $allSentences[] = $row;
        }
    }
    
    // Sort by sentence_id DESC (latest first) while keeping sequential numbers
    usort($allSentences, function($a, $b) {
        return $b['sentence_id'] - $a['sentence_id'];
    });
    
    echo json_encode(['success' => true, 'data' => $allSentences]);
}

function saveSentence() {
    global $conn;
    
    $sentenceId = (int)($_POST['sentence_id'] ?? 0);
    $inmateId = (int)($_POST['inmate_id'] ?? 0);
    $inmateName = $_POST['inmate_name'] ?? '';
    $dateArrested = $_POST['date_arrested'] ?? '';
    $dateConvicted = $_POST['date_convicted'] ?? '';
    
    // Get individual sentence length components
    $sentenceYears = (int)($_POST['sentence_years'] ?? 0);
    $sentenceMonths = (int)($_POST['sentence_months'] ?? 0);
    $sentenceDays = (int)($_POST['sentence_days'] ?? 0);
    
    // Calculate total years for backward compatibility
    $sentenceLength = $sentenceYears + ($sentenceMonths / 12) + ($sentenceDays / 365);
    
    $credits = (int)($_POST['credits'] ?? 0);
    $status = $_POST['status'] ?? 'Active';
    
    // Validate inmate_id exists
    if ($inmateId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please select a valid inmate']);
        return;
    }
    
    // Check if inmate exists
    $checkInmate = $conn->prepare("SELECT inmate_id, first_name, last_name FROM inmates WHERE inmate_id = ?");
    $checkInmate->bind_param('i', $inmateId);
    $checkInmate->execute();
    $inmateResult = $checkInmate->get_result();
    
    if ($inmateResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Selected inmate does not exist. Please select a valid inmate from the list.']);
        return;
    }
    
    $inmateData = $inmateResult->fetch_assoc();
    $checkInmate->close();
    
    // Calculate expected release date using individual components
    $expectedRelease = '';
    if ($dateConvicted && ($sentenceYears > 0 || $sentenceMonths > 0 || $sentenceDays > 0)) {
        $convictedDate = new DateTime($dateConvicted);
        
        // Add years
        if ($sentenceYears > 0) {
            $convictedDate->add(new DateInterval('P' . $sentenceYears . 'Y'));
        }
        
        // Add months (subtract credits)
        $monthsToAdd = max(0, $sentenceMonths - (int)$credits);
        if ($monthsToAdd > 0) {
            $convictedDate->add(new DateInterval('P' . $monthsToAdd . 'M'));
        }
        
        // Add days
        if ($sentenceDays > 0) {
            $convictedDate->add(new DateInterval('P' . $sentenceDays . 'D'));
        }
        
        $expectedRelease = $convictedDate->format('Y-m-d');
    }
    
    try {
        if ($sentenceId > 0) {
            // Update existing sentence
            $query = "UPDATE sentences SET 
                inmate_id = ?, date_arrested = ?, date_convicted = ?, 
                sentence_length_years = ?, sentence_length_months = ?, sentence_length_days = ?, 
                credits_months = ?, expected_release_date = ?, status = ?
                WHERE sentence_id = ?";
            
            $stmt = $conn->prepare($query);
            // types: i (inmateId), s (dateArrested), s (dateConvicted), i (sentenceYears), i (sentenceMonths), i (sentenceDays), i (credits), s (expectedRelease), s (status), i (sentenceId)
            $stmt->bind_param('issiiidssi', 
                $inmateId, $dateArrested, $dateConvicted, 
                $sentenceYears, $sentenceMonths, $sentenceDays, $credits, $expectedRelease, $status, $sentenceId
            );
        } else {
            // Insert new sentence
            $query = "INSERT INTO sentences (
                inmate_id, date_arrested, date_convicted, 
                sentence_length_years, sentence_length_months, sentence_length_days, 
                credits_months, expected_release_date, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($query);
            // types: i, s, s, i, i, i, i, s, s
            $stmt->bind_param('issiiidss', 
                $inmateId, $dateArrested, $dateConvicted, 
                $sentenceYears, $sentenceMonths, $sentenceDays, $credits, $expectedRelease, $status
            );
        }
        
        if ($stmt->execute()) {
            // Update inmate expected_release_date to keep inmate-level data in sync
            if (!empty($expectedRelease) && $inmateId > 0) {
                try {
                    $upd = $conn->prepare("UPDATE inmates SET expected_release_date = ? WHERE inmate_id = ?");
                    $upd->bind_param('si', $expectedRelease, $inmateId);
                    $upd->execute();
                    $upd->close();
                } catch (Exception $e) {
                    // non-fatal; continue
                }
            }

            $message = $sentenceId > 0 ? 'Sentence updated successfully' : 'Sentence added successfully';
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving sentence: ' . $stmt->error]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function deleteSentence() {
    global $conn;
    
    $sentenceId = (int)($_POST['sentence_id'] ?? 0);
    
    if ($sentenceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid sentence ID']);
        return;
    }
    
    // Archive sentence
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM sentences WHERE sentence_id = $sentenceId LIMIT 1");
    if ($rowRes && $rowRes->num_rows) {
        $row = $rowRes->fetch_assoc();
        archive_record($conn, 'SentenceTracking', $sentenceId, $row);
    }

    $query = "DELETE FROM sentences WHERE sentence_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $sentenceId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Sentence deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting sentence']);
    }
    
    $stmt->close();
}

function getSentence() {
    global $conn;
    
    $sentenceId = (int)($_GET['sentence_id'] ?? 0);
    
    if ($sentenceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid sentence ID']);
        return;
    }
    
    $query = "SELECT 
        s.sentence_id,
        s.inmate_id,
        i.first_name,
        i.last_name,
        s.date_arrested,
        s.date_convicted,
        s.sentence_length_years,
        s.sentence_length_months,
        s.sentence_length_days,
        s.credits_months,
        s.expected_release_date,
        s.status
        FROM sentences s
        JOIN inmates i ON s.inmate_id = i.inmate_id
        WHERE s.sentence_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $sentenceId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Sentence not found']);
    }
    
    $stmt->close();
}

function getAvailableInmates() {
    global $conn;
    
    $result = $conn->query("SELECT 
        inmate_id, 
        first_name, 
        last_name, 
        middle_name,
        CONCAT(last_name, ', ', first_name, IF(middle_name IS NOT NULL, CONCAT(' ', middle_name), '')) as full_name,
        status
        FROM inmates 
        WHERE status IN ('Active', 'Awaiting Trial', 'Sentenced')
        ORDER BY last_name, first_name");
    
    $inmates = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $inmates[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'data' => $inmates]);
}

function archiveSentence() {
    global $conn;
    $sentenceId = (int)($_POST['sentence_id'] ?? 0);
    if ($sentenceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid sentence ID']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Get sentence data before archiving
        $query = "SELECT * FROM sentences WHERE sentence_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $sentenceId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Sentence not found']);
            return;
        }
        
        $sentenceData = $result->fetch_assoc();
        
        // Archive the record using the central archive system
        require_once __DIR__ . '/../Includes/archive.php';
        $archived = archive_record($conn, 'SentenceTracking', $sentenceId, $sentenceData);
        
        if ($archived) {
            // Remove from original table
            $deleteQuery = "DELETE FROM sentences WHERE sentence_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param('i', $sentenceId);
            $deleteStmt->execute();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Sentence archived successfully']);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error archiving sentence']);
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving sentence: ' . $e->getMessage()]);
    }
}

function getUpcomingReleasesBadge() {
    global $conn;
    try {
        $query = "SELECT COUNT(*) AS count FROM inmates WHERE expected_release_date IS NOT NULL AND expected_release_date > CURDATE() AND DATEDIFF(expected_release_date, CURDATE()) <= 7";
        $result = $conn->query($query);
        $count = $result ? (int)$result->fetch_assoc()['count'] : 0;
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
}
?>


