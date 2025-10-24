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

// Ensure user_id is available in session even if legacy auth only set username
if ((!isset($_SESSION['user_id']) || !$_SESSION['user_id']) && isset($_SESSION['username'])) {
    try {
        $u = $_SESSION['username'];
        if ($u) {
            $stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $u);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $_SESSION['user_id'] = (int)$row['user_id'];
                }
            }
        }
    } catch (Exception $e) {
        // silently ignore; API will behave as before if user_id cannot be resolved
    }
}

switch ($action) {
    case 'get_notifications':
        getNotifications();
        break;
    case 'get_unread_count':
        getUnreadCount();
        break;
    case 'mark_as_read':
        markAsRead();
        break;
    case 'mark_all_read':
        markAllAsRead();
        break;
    case 'delete_notification':
        deleteNotification();
        break;
    case 'get_preferences':
        getPreferences();
        break;
    case 'update_preferences':
        updatePreferences();
        break;
    case 'create_notification':
        createNotification();
        break;
    case 'generate_auto_notifications':
        generateAutoNotifications();
        break;
    case 'get_auto_notification_stats':
        getAutoNotificationStats();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getNotifications() {
    global $conn;
    
    $userId = $_SESSION['user_id'] ?? 0;
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    $type = $_GET['type'] ?? '';
    $status = $_GET['status'] ?? '';
    $todayOnly = isset($_GET['today']) && $_GET['today'] == '1';
    
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $whereConditions = ["n.user_id = ?"];
    $params = [$userId];
    $paramTypes = 'i';
    
    if (!empty($type)) {
        $whereConditions[] = "n.type = ?";
        $params[] = $type;
        $paramTypes .= 's';
    }
    
    if (!empty($status)) {
        $whereConditions[] = "n.status = ?";
        $params[] = $status;
        $paramTypes .= 's';
    }

    if ($todayOnly) {
        $whereConditions[] = "DATE(n.created_at) = CURDATE()";
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) FROM notifications n $whereClause";
    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        // bind_param requires references
        $bindParams = array_merge([$paramTypes], $params);
        $refs = [];
        foreach ($bindParams as $key => $value) {
            $refs[$key] = &$bindParams[$key];
        }
        call_user_func_array([$countStmt, 'bind_param'], $refs);
    }
    $countStmt->execute();
    $totalRows = $countStmt->get_result()->fetch_row()[0];
    $totalPages = ceil($totalRows / $limit);
    
    // Get notifications
    $query = "SELECT 
        n.notification_id,
        n.title,
        n.message,
        n.type,
        n.status,
        n.priority,
        n.related_module,
        n.related_id,
        n.created_at,
        n.read_at,
        n.expires_at
    FROM notifications n 
    $whereClause 
    ORDER BY n.created_at DESC 
    LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($query);
    // Prepare all params including limit and offset
    $allParams = array_merge([$paramTypes . 'ii'], $params, [$limit, $offset]);
    $refs = [];
    foreach ($allParams as $k => $v) {
        $refs[$k] = &$allParams[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = [
            'id' => $row['notification_id'],
            'title' => $row['title'],
            'message' => $row['message'],
            'type' => $row['type'],
            'status' => $row['status'],
            'priority' => $row['priority'],
            'related_module' => $row['related_module'],
            'related_id' => $row['related_id'],
            'created_at' => $row['created_at'],
            'read_at' => $row['read_at'],
            'expires_at' => $row['expires_at'],
            'time_ago' => getTimeAgo($row['created_at'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_rows' => $totalRows,
            'limit' => $limit
        ]
    ]);
}

function getUnreadCount() {
    global $conn;
    
    $userId = $_SESSION['user_id'] ?? 0;
    
    $query = "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND status = 'unread'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_row()[0];
    
    echo json_encode(['success' => true, 'count' => (int)$count]);
}

function markAsRead() {
    global $conn;
    
    $notificationId = (int)($_POST['notification_id'] ?? 0);
    $userId = $_SESSION['user_id'] ?? 0;
    
    if ($notificationId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
        return;
    }
    
    $query = "UPDATE notifications SET status = 'read', read_at = NOW() WHERE notification_id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found or already read']);
    }
}

function markAllAsRead() {
    global $conn;
    
    $userId = $_SESSION['user_id'] ?? 0;
    $todayOnly = isset($_POST['today']) && $_POST['today'] == '1';

    if ($todayOnly) {
        $query = "UPDATE notifications SET status = 'read', read_at = NOW() WHERE user_id = ? AND status = 'unread' AND DATE(created_at) = CURDATE()";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
    } else {
        $query = "UPDATE notifications SET status = 'read', read_at = NOW() WHERE user_id = ? AND status = 'unread'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
    }

    $affectedRows = $stmt->affected_rows;
    echo json_encode(['success' => true, 'message' => "Marked $affectedRows notifications as read"]);
}

function deleteNotification() {
    global $conn;
    
    $notificationId = (int)($_POST['notification_id'] ?? 0);
    $userId = $_SESSION['user_id'] ?? 0;
    
    if ($notificationId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
        return;
    }
    
    // Archive notification row before deletion
    require_once __DIR__ . '/../Includes/archive.php';
    $rowRes = $conn->query("SELECT * FROM notifications WHERE notification_id = $notificationId AND user_id = $userId LIMIT 1");
    if ($rowRes && $rowRes->num_rows > 0) {
        $row = $rowRes->fetch_assoc();
        archive_record($conn, 'Notifications', $notificationId, $row);
    }

    $query = "DELETE FROM notifications WHERE notification_id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification deleted and archived']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
    }
}

function getPreferences() {
    global $conn;
    
    $userId = $_SESSION['user_id'] ?? 0;
    
    $query = "SELECT * FROM notification_preferences WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        // Create default preferences
        $insertQuery = "INSERT INTO notification_preferences (user_id) VALUES (?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param('i', $userId);
        $insertStmt->execute();
        
        $result = [
            'sentence_alerts' => true,
            'event_reminders' => true,
            'system_announcements' => true,
            'booking_updates' => true,
            'inmate_updates' => true,
            'email_notifications' => false,
            'push_notifications' => true
        ];
    }
    
    echo json_encode(['success' => true, 'preferences' => $result]);
}

function updatePreferences() {
    global $conn;
    
    $userId = $_SESSION['user_id'] ?? 0;
    $preferences = $_POST['preferences'] ?? [];
    
    $sentenceAlerts = isset($preferences['sentence_alerts']) ? 1 : 0;
    $eventReminders = isset($preferences['event_reminders']) ? 1 : 0;
    $systemAnnouncements = isset($preferences['system_announcements']) ? 1 : 0;
    $bookingUpdates = isset($preferences['booking_updates']) ? 1 : 0;
    $inmateUpdates = isset($preferences['inmate_updates']) ? 1 : 0;
    $emailNotifications = isset($preferences['email_notifications']) ? 1 : 0;
    $pushNotifications = isset($preferences['push_notifications']) ? 1 : 0;
    
    $query = "INSERT INTO notification_preferences 
        (user_id, sentence_alerts, event_reminders, system_announcements, booking_updates, inmate_updates, email_notifications, push_notifications) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
        ON DUPLICATE KEY UPDATE 
        sentence_alerts = VALUES(sentence_alerts),
        event_reminders = VALUES(event_reminders),
        system_announcements = VALUES(system_announcements),
        booking_updates = VALUES(booking_updates),
        inmate_updates = VALUES(inmate_updates),
        email_notifications = VALUES(email_notifications),
        push_notifications = VALUES(push_notifications),
        updated_at = NOW()";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('iiiiiiii', $userId, $sentenceAlerts, $eventReminders, $systemAnnouncements, $bookingUpdates, $inmateUpdates, $emailNotifications, $pushNotifications);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Preferences updated successfully']);
}

function createNotification() {
    global $conn;
    
    $userId = (int)($_POST['user_id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $message = $_POST['message'] ?? '';
    $type = $_POST['type'] ?? 'system_announcement';
    $priority = $_POST['priority'] ?? 'medium';
    $relatedModule = $_POST['related_module'] ?? '';
    $relatedId = (int)($_POST['related_id'] ?? 0);
    $expiresAt = $_POST['expires_at'] ?? null;
    
    if (empty($title) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Title and message are required']);
        return;
    }
    
    $query = "INSERT INTO notifications (user_id, title, message, type, priority, related_module, related_id, expires_at) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('isssssis', $userId, $title, $message, $type, $priority, $relatedModule, $relatedId, $expiresAt);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification created successfully', 'notification_id' => $conn->insert_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create notification']);
    }
}

function generateAutoNotifications() {
    global $conn;
    
    require_once __DIR__ . '/AutoNotificationGenerator.php';
    
    try {
        $generator = new AutoNotificationGenerator($conn);
        $results = $generator->generateAllNotifications();
        
        // Sum all categories returned by the generator if present
        $totalCreated = 0;
        foreach ($results as $key => $val) {
            if (is_array($val) && isset($val['notifications_created'])) {
                $totalCreated += (int)$val['notifications_created'];
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Generated {$totalCreated} automatic notifications",
            'results' => $results
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error generating automatic notifications: ' . $e->getMessage()
        ]);
    }
}

function getAutoNotificationStats() {
    global $conn;
    
    require_once __DIR__ . '/AutoNotificationGenerator.php';
    
    try {
        $generator = new AutoNotificationGenerator($conn);
        $stats = $generator->getNotificationStats();
        
        // Get upcoming releases and events
        $upcomingReleases = getUpcomingReleases();
        $upcomingEvents = getUpcomingEvents();
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'upcoming_releases' => $upcomingReleases,
            'upcoming_events' => $upcomingEvents
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error getting notification stats: ' . $e->getMessage()
        ]);
    }
}

function getUpcomingReleases() {
    global $conn;
    
    $query = "SELECT i.inmate_id, i.full_name, i.expected_release_date,
                     DATEDIFF(i.expected_release_date, CURDATE()) as days_until_release
              FROM inmates i 
              WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced') 
              AND i.expected_release_date IS NOT NULL
              AND i.expected_release_date > CURDATE()
              AND DATEDIFF(i.expected_release_date, CURDATE()) <= 7
              ORDER BY i.expected_release_date ASC
              LIMIT 10";
    
    $result = $conn->query($query);
    $releases = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $releases[] = $row;
        }
    }
    
    return $releases;
}

function getUpcomingEvents() {
    global $conn;
    
    $query = "SELECT event_id, title, event_date, event_time, location, event_type,
                     DATEDIFF(event_date, CURDATE()) as days_until_event
              FROM events 
              WHERE status = 'Scheduled'
              AND event_date > CURDATE()
              AND DATEDIFF(event_date, CURDATE()) <= 7
              ORDER BY event_date ASC
              LIMIT 10";
    
    $result = $conn->query($query);
    $events = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
    }
    
    return $events;
}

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
