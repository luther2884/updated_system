<?php
// Disable error display to prevent HTML output
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

session_start();
require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'create_admin':
            createAdmin();
            break;
        case 'login_admin':
            loginAdmin();
            break;
        case 'get_admin_profile':
            getAdminProfile();
            break;
        case 'get_activity_logs':
            getActivityLogs();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
} catch (Error $e) {
    echo json_encode(['success' => false, 'message' => 'Fatal error: ' . $e->getMessage()]);
}

function createAdmin()
{
    global $conn;

    $fullName = trim($_POST['full_name'] ?? '');
    $badgeNumber = trim($_POST['badge_number'] ?? '');
    $rank = trim($_POST['rank'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $adminKey = $_POST['admin_key'] ?? '';

    // Validate required fields
    if (
        empty($fullName) || empty($badgeNumber) || empty($rank) ||
        empty($email) || empty($phone) || empty($password) || empty($adminKey)
    ) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }

    // Validate admin key (you can change this key)
    if ($adminKey !== 'JMS_123456789') {
        echo json_encode(['success' => false, 'message' => 'Invalid admin key']);
        return;
    }

    // Validate passwords match
    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        return;
    }

    // Validate password strength
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
        return;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }

    try {
        // Check if email or badge number already exists
        $checkQuery = "SELECT id FROM admins WHERE LOWER(email) = ? OR badge_number = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ss', $email, $badgeNumber);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email or badge number already exists']);
            return;
        }

        // Handle profile photo upload
        $profilePhoto = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/admins/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileExtension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $fileName = strtolower(str_replace(' ', '_', $fullName)) . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $filePath)) {
                $profilePhoto = '/uploads/admins/' . $fileName;
            }
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert admin record with default role
        $insertQuery = "INSERT INTO admins (full_name, badge_number, rank, email, phone, password, profile_photo, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $role = 'Admin';
        $insertStmt->bind_param('ssssssss', $fullName, $badgeNumber, $rank, $email, $phone, $hashedPassword, $profilePhoto, $role);

        if ($insertStmt->execute()) {
            $adminId = $conn->insert_id;

            try {
                // Sync with Staff Management FIRST - this is critical
                syncWithStaffManagement($adminId, $fullName, $badgeNumber, $rank, $email, $phone, $profilePhoto);

                // Create corresponding user record for authentication compatibility
                createUserRecord($fullName, $email, $hashedPassword, $adminId, $profilePhoto);

                // Log the admin creation activity
                logActivity($adminId, $fullName, $badgeNumber, $profilePhoto, 'Admin Creation', "Created new admin account: {$fullName}", 'Admin', $adminId);

                echo json_encode(['success' => true, 'message' => 'Admin account created successfully']);
            } catch (Exception $e) {
                // If sync fails, rollback admin creation
                $deleteAdminQuery = "DELETE FROM admins WHERE id = ?";
                $deleteStmt = $conn->prepare($deleteAdminQuery);
                $deleteStmt->bind_param('i', $adminId);
                $deleteStmt->execute();
                $deleteStmt->close();
                
                echo json_encode(['success' => false, 'message' => 'Error syncing with staff management: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating admin account: ' . $insertStmt->error]);
        }

        $insertStmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function loginAdmin()
{
    global $conn;

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $adminKey = trim($_POST['admin_key'] ?? '');

    if (empty($email) || empty($password) || empty($adminKey)) {
        echo json_encode(['success' => false, 'message' => 'Email, password, and admin key are required']);
        return;
    }

    // Validate admin key first
    if ($adminKey !== 'JMS_123456789') {
        echo json_encode(['success' => false, 'message' => 'Invalid admin key']);
        return;
    }

    try {
        $query = "SELECT id, full_name, badge_number, rank, email, password, profile_photo, status FROM admins WHERE LOWER(email) = ? AND status = 'active'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {
                // Store admin info in session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_badge'] = $admin['badge_number'];
                $_SESSION['admin_rank'] = $admin['rank'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_photo'] = $admin['profile_photo'] ?: null;
                $_SESSION['admin_role'] = 'admin';
                $_SESSION['username'] = $admin['email']; // For compatibility
                
                // Set session variables for dashboard compatibility
                $_SESSION['fullname'] = $admin['full_name'];
                $_SESSION['profile_picture'] = $admin['profile_photo'] ? '../' . $admin['profile_photo'] : '../Assets/images/admin-colored.png';
                $_SESSION['role'] = 'admin';

                // Log login activity
                logActivity($admin['id'], $admin['full_name'], $admin['badge_number'], $admin['profile_photo'], 'Login', "Logged into the system", 'Auth', 0);

                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'admin' => [
                        'id' => $admin['id'],
                        'name' => $admin['full_name'],
                        'badge' => $admin['badge_number'],
                        'rank' => $admin['rank'],
                        'email' => $admin['email'],
                        'photo' => $admin['profile_photo']
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid password']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or account not found']);
        }

        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getAdminProfile()
{
    global $conn;

    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }

    $adminId = $_SESSION['admin_id'];

    try {
        $query = "SELECT id, full_name, badge_number, rank, email, profile_photo, created_at FROM admins WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            echo json_encode(['success' => true, 'data' => $admin]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
        }

        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityLogs()
{
    global $conn;

    // Get filter parameters
    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $adminId = $_GET['admin_id'] ?? '';
    $actionType = $_GET['action_type'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = (int) ($_GET['page'] ?? 1);
    $limit = (int) ($_GET['limit'] ?? 50);
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    $paramTypes = '';

    if (!empty($startDate)) {
        $whereConditions[] = "DATE(al.timestamp) >= ?";
        $params[] = $startDate;
        $paramTypes .= 's';
    }

    if (!empty($endDate)) {
        $whereConditions[] = "DATE(al.timestamp) <= ?";
        $params[] = $endDate;
        $paramTypes .= 's';
    }

    if (!empty($adminId)) {
        $whereConditions[] = "al.admin_id = ?";
        $params[] = (int) $adminId;
        $paramTypes .= 'i';
    }

    if (!empty($actionType)) {
        $whereConditions[] = "al.action_type = ?";
        $params[] = $actionType;
        $paramTypes .= 's';
    }

    if (!empty($search)) {
        $whereConditions[] = "(al.description LIKE ? OR al.admin_full_name LIKE ? OR al.admin_badge_number LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $paramTypes .= 'sss';
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM activity_logs al $whereClause";

    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        $countStmt->bind_param($paramTypes, ...$params);
    }
    $countStmt->execute();
    $totalCount = $countStmt->get_result()->fetch_assoc()['total'];
    $countStmt->close();

    // Get activity logs
    $query = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_photo,
                     al.action_type, al.description, al.module, al.related_id, al.timestamp
              FROM activity_logs al 
              $whereClause
              ORDER BY al.timestamp DESC 
              LIMIT ? OFFSET ?";

    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= 'ii';

    $stmt = $conn->prepare($query);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = [
            'id' => $row['id'],
            'admin_id' => $row['admin_id'],
            'admin_full_name' => $row['admin_full_name'],
            'admin_badge_number' => $row['admin_badge_number'],
            'admin_photo' => $row['admin_photo'],
            'action_type' => $row['action_type'],
            'description' => $row['description'],
            'module' => $row['module'],
            'related_id' => $row['related_id'],
            'date' => date('M d, Y', strtotime($row['timestamp'])),
            'time' => date('H:i A', strtotime($row['timestamp'])),
            'timestamp' => $row['timestamp']
        ];
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $logs,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($totalCount / $limit),
            'total_records' => $totalCount,
            'per_page' => $limit
        ]
    ]);
}

function logActivity($adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module = '', $relatedId = 0)
{
    global $conn;

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_photo, action_type, description, module, related_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('isssssssss', $adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module, $relatedId, $ipAddress, $userAgent);
    $stmt->execute();
    $stmt->close();
}

function createUserRecord($fullName, $email, $hashedPassword, $adminId, $profilePhoto = null)
{
    global $conn;

    try {
        $username = explode('@', $email)[0]; // Use email prefix as username
        
        // Check if user already exists
        $checkQuery = "SELECT user_id FROM users WHERE LOWER(email) = ? OR LOWER(username) = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ss', $email, $username);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows === 0) {
            // Check if username already exists and make it unique if needed
            $checkUsernameQuery = "SELECT user_id FROM users WHERE LOWER(username) = ?";
            $checkUsernameStmt = $conn->prepare($checkUsernameQuery);
            $checkUsernameStmt->bind_param('s', $username);
            $checkUsernameStmt->execute();
            $usernameResult = $checkUsernameStmt->get_result();
            
            if ($usernameResult->num_rows > 0) {
                $username = $username . '_' . $adminId;
            }
            $checkUsernameStmt->close();
            
            // Create user record for authentication compatibility
            $insertQuery = "INSERT INTO users (fullname, username, email, password, role, is_active, profile_photo, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $insertStmt = $conn->prepare($insertQuery);
            $role = 'admin';
            $isActive = 1;
            $insertStmt->bind_param('sssssss', $fullName, $username, $email, $hashedPassword, $role, $isActive, $profilePhoto);
            
            if ($insertStmt->execute()) {
                error_log("User record created successfully for admin ID: " . $adminId);
            } else {
                error_log("Failed to create user record: " . $insertStmt->error);
                throw new Exception("Failed to create user record: " . $insertStmt->error);
            }
            $insertStmt->close();
        } else {
            // Update existing user record with profile photo
            $updateQuery = "UPDATE users SET fullname = ?, profile_photo = ?, updated_at = NOW() WHERE LOWER(email) = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param('sss', $fullName, $profilePhoto, $email);
            
            if ($updateStmt->execute()) {
                error_log("User record updated successfully for admin ID: " . $adminId);
            } else {
                error_log("Failed to update user record: " . $updateStmt->error);
                throw new Exception("Failed to update user record: " . $updateStmt->error);
            }
            $updateStmt->close();
        }

        $checkStmt->close();

    } catch (Exception $e) {
        // Log error and re-throw to fail admin creation
        error_log("Error creating user record: " . $e->getMessage());
        throw $e;
    }
}

function syncWithStaffManagement($adminId, $fullName, $badgeNumber, $rank, $email, $phone, $profilePhoto)
{
    global $conn;

    try {
        // Check if staff already exists
        // normalize email for comparison
        $normEmail = strtolower(trim($email));
        $checkQuery = "SELECT staff_id FROM staff WHERE badge_number = ? OR LOWER(email) = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ss', $badgeNumber, $normEmail);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows === 0) {
            // Create staff record
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

            $insertQuery = "INSERT INTO staff (first_name, last_name, badge_number, position, email, phone, status, hire_date, profile_photo) VALUES (?, ?, ?, ?, ?, ?, 'Active', NOW(), ?)";
            $insertStmt = $conn->prepare($insertQuery);
            $status = 'Active';
            $insertStmt->bind_param('sssssss', $firstName, $lastName, $badgeNumber, $rank, $normEmail, $phone, $profilePhoto);
            
            if (!$insertStmt->execute()) {
                error_log("Failed to insert staff record: " . $insertStmt->error);
                throw new Exception("Failed to insert staff record: " . $insertStmt->error);
            }
            
            error_log("Successfully synced admin {$fullName} with staff management");
            $insertStmt->close();
        } else {
            // Update existing staff record with admin information
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
            
            $updateQuery = "UPDATE staff SET first_name = ?, last_name = ?, position = ?, email = ?, phone = ?, profile_photo = ?, status = 'Active' WHERE badge_number = ? OR LOWER(email) = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param('ssssssss', $firstName, $lastName, $rank, $normEmail, $phone, $profilePhoto, $badgeNumber, $normEmail);
            
            if (!$updateStmt->execute()) {
                error_log("Failed to update staff record: " . $updateStmt->error);
                throw new Exception("Failed to update staff record: " . $updateStmt->error);
            }
            
            error_log("Updated existing staff record for admin {$fullName}");
            $updateStmt->close();
        }

        $checkStmt->close();

    } catch (Exception $e) {
        // Log error and re-throw to fail admin creation
        error_log("Error syncing admin with staff management: " . $e->getMessage());
        throw $e;
    }
}

// Function to sync all existing admins to staff management
function syncAllAdminsToStaff()
{
    global $conn;

    try {
        // Get all admins
        $adminQuery = "SELECT id, full_name, badge_number, rank, email, phone, profile_photo FROM admins WHERE status = 'active'";
        $adminResult = $conn->query($adminQuery);

        if ($adminResult && $adminResult->num_rows > 0) {
            while ($admin = $adminResult->fetch_assoc()) {
                syncWithStaffManagement($admin['id'], $admin['full_name'], $admin['badge_number'], $admin['rank'], $admin['email'], $admin['phone'], $admin['profile_photo']);
            }
        }

        error_log("Completed syncing all admins to staff management");
        return true;

    } catch (Exception $e) {
        error_log("Error syncing all admins to staff: " . $e->getMessage());
        return false;
    }
}

// Helper function to log activity from other modules
function logActivityFromModule($adminId, $actionType, $description, $module = '', $relatedId = 0)
{
    global $conn;

    if (!isset($_SESSION['admin_id'])) {
        return; // No admin logged in
    }

    $adminFullName = $_SESSION['admin_name'] ?? 'Unknown Admin';
    $adminBadgeNumber = $_SESSION['admin_badge'] ?? 'Unknown';
    $adminPhoto = $_SESSION['admin_photo'] ?? null;

    logActivity($adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module, $relatedId);
}?>
