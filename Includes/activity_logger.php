<?php
/**
 * Centralized Activity Logging System
 * This file provides functions to log activities across all modules
 */

require_once __DIR__ . '/db.php';

/**
 * Log an activity to the activity_logs table
 * 
 * @param string $actionType The type of action (e.g., 'Booking', 'Update', 'Delete')
 * @param string $description Description of the action
 * @param string $module The module where the action occurred
 * @param int $relatedId ID of the related record (optional)
 * @param array $additionalData Additional data to include (optional)
 * @return bool True if logged successfully, false otherwise
 */
function logActivity($actionType, $description, $module = 'System', $relatedId = 0, $additionalData = []) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    // Get admin information from session
    $adminId = $_SESSION['admin_id'] ?? 0;
    $adminFullName = $_SESSION['admin_name'] ?? 'System';
    $adminBadgeNumber = $_SESSION['admin_badge'] ?? 'SYS';
    $adminRank = $_SESSION['admin_rank'] ?? 'System';
    $adminPhoto = $_SESSION['admin_photo'] ?? null;
    
    // If no admin session, try to get from users table
    if ($adminId == 0 && isset($_SESSION['username'])) {
        $username = $_SESSION['username'];
        $query = $conn->prepare("SELECT user_id, fullname, role FROM users WHERE username = ?");
        $query->bind_param("s", $username);
        $query->execute();
        $result = $query->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $adminId = $row['user_id'];
            $adminFullName = $row['fullname'];
            $adminBadgeNumber = 'USR-' . $row['user_id'];
            $adminRank = ucfirst($row['role']);
        }
        $query->close();
    }
    
    // Get IP address and user agent
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Prepare additional data as JSON
    $additionalDataJson = !empty($additionalData) ? json_encode($additionalData) : null;
    
    try {
        // Check if activity_logs table has admin_rank column
        $checkColumn = $conn->query("SHOW COLUMNS FROM activity_logs LIKE 'admin_rank'");
        $hasAdminRank = $checkColumn->num_rows > 0;
        
        if ($hasAdminRank) {
            $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_rank, admin_photo, action_type, description, module, related_id, ip_address, user_agent, additional_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('isssssssiss', $adminId, $adminFullName, $adminBadgeNumber, $adminRank, $adminPhoto, $actionType, $description, $module, $relatedId, $ipAddress, $userAgent, $additionalDataJson);
        } else {
            $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_photo, action_type, description, module, related_id, ip_address, user_agent, additional_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('isssssssiss', $adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module, $relatedId, $ipAddress, $userAgent, $additionalDataJson);
        }
        
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log a booking activity
 */
function logBookingActivity($action, $inmateId, $inmateName, $additionalData = []) {
    $description = "{$action} booking for inmate: {$inmateName}";
    return logActivity('Booking', $description, 'Booking', $inmateId, $additionalData);
}

/**
 * Log an inmate management activity
 */
function logInmateActivity($action, $inmateId, $inmateName, $additionalData = []) {
    $description = "{$action} inmate: {$inmateName}";
    return logActivity('Inmate Management', $description, 'InmateManagement', $inmateId, $additionalData);
}

/**
 * Log a visitor management activity
 */
function logVisitorActivity($action, $visitorId, $visitorName, $additionalData = []) {
    $description = "{$action} visitor: {$visitorName}";
    return logActivity('Visitor Management', $description, 'VisitorManagement', $visitorId, $additionalData);
}

/**
 * Log a cell management activity
 */
function logCellActivity($action, $cellId, $cellNumber, $additionalData = []) {
    $description = "{$action} cell: {$cellNumber}";
    return logActivity('Cell Management', $description, 'CellManagement', $cellId, $additionalData);
}

/**
 * Log an event management activity
 */
function logEventActivity($action, $eventId, $eventTitle, $additionalData = []) {
    $description = "{$action} event: {$eventTitle}";
    return logActivity('Event Management', $description, 'EventManagement', $eventId, $additionalData);
}

/**
 * Log a staff management activity
 */
function logStaffActivity($action, $staffId, $staffName, $additionalData = []) {
    $description = "{$action} staff member: {$staffName}";
    return logActivity('Staff Management', $description, 'StaffManagement', $staffId, $additionalData);
}

/**
 * Log a sentence tracking activity
 */
function logSentenceActivity($action, $sentenceId, $inmateName, $additionalData = []) {
    $description = "{$action} sentence for inmate: {$inmateName}";
    return logActivity('Sentence Tracking', $description, 'SentenceTracking', $sentenceId, $additionalData);
}

/**
 * Log a system activity
 */
function logSystemActivity($action, $description, $module = 'System', $additionalData = []) {
    return logActivity($action, $description, $module, 0, $additionalData);
}

/**
 * Get recent activities for dashboard
 */
function getRecentActivities($limit = 5) {
    global $conn;
    
    if (!$conn) {
        return [];
    }
    
    try {
        $query = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_rank, al.admin_photo,
                         al.action_type, al.description, al.module, al.related_id, al.timestamp
                  FROM activity_logs al 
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
                'timestamp' => $row['timestamp'],
                'time_ago' => getTimeAgo($row['timestamp'])
            ];
        }
        $stmt->close();
        
        return $activities;
        
    } catch (Exception $e) {
        error_log("Error getting recent activities: " . $e->getMessage());
        return [];
    }
}

/**
 * Get time ago string
 */
function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}
?>
