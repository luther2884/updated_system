<?php
/**
 * Event Notification Scheduler
 * Sends automated reminders for upcoming events
 * Should be run via cron job daily at 8:00 AM
 */

require_once __DIR__ . '/../Includes/db.php';

class EventNotificationScheduler {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Main function to run all notification checks
     */
    public function runScheduledNotifications() {
        echo "Starting Event Notification Scheduler at " . date('Y-m-d H:i:s') . "\n";
        
        try {
            // Check for events happening in 1 week (7 days)
            $this->sendWeekReminders();
            
            // Check for events happening in 1 day (tomorrow)
            $this->sendDayReminders();
            
            // Check for events happening today
            $this->sendTodayReminders();
            
            echo "Event Notification Scheduler completed successfully\n";
            
        } catch (Exception $e) {
            echo "Error in Event Notification Scheduler: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Send reminders for events happening in 1 week
     */
    private function sendWeekReminders() {
        $oneWeekFromNow = date('Y-m-d', strtotime('+7 days'));
        
        $query = "SELECT e.event_id, e.title, e.event_date, e.event_time, e.location, e.event_type,
                         GROUP_CONCAT(esa.staff_id) as staff_ids
                  FROM events e
                  LEFT JOIN event_staff_assignments esa ON e.event_id = esa.event_id
                  WHERE e.event_date = ? 
                  AND e.status IN ('Scheduled', 'Ongoing')
                  GROUP BY e.event_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('s', $oneWeekFromNow);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['staff_ids'])) {
                $staffIds = explode(',', $row['staff_ids']);
                $this->sendNotificationToStaff(
                    $staffIds,
                    'Event Reminder - 1 Week Notice',
                    "Reminder: Event '{$row['title']}' is scheduled for next week on {$row['event_date']} at {$row['event_time']} in {$row['location']}.",
                    $row['event_id']
                );
                $count++;
            }
        }
        $stmt->close();
        
        echo "Sent 1-week reminders for {$count} events\n";
    }
    
    /**
     * Send reminders for events happening tomorrow
     */
    private function sendDayReminders() {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        $query = "SELECT e.event_id, e.title, e.event_date, e.event_time, e.location, e.event_type,
                         GROUP_CONCAT(esa.staff_id) as staff_ids
                  FROM events e
                  LEFT JOIN event_staff_assignments esa ON e.event_id = esa.event_id
                  WHERE e.event_date = ? 
                  AND e.status IN ('Scheduled', 'Ongoing')
                  GROUP BY e.event_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('s', $tomorrow);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['staff_ids'])) {
                $staffIds = explode(',', $row['staff_ids']);
                $this->sendNotificationToStaff(
                    $staffIds,
                    'Event Reminder - Tomorrow',
                    "Reminder: Event '{$row['title']}' is scheduled for tomorrow ({$row['event_date']}) at {$row['event_time']} in {$row['location']}.",
                    $row['event_id']
                );
                $count++;
            }
        }
        $stmt->close();
        
        echo "Sent 1-day reminders for {$count} events\n";
    }
    
    /**
     * Send reminders for events happening today
     */
    private function sendTodayReminders() {
        $today = date('Y-m-d');
        
        $query = "SELECT e.event_id, e.title, e.event_date, e.event_time, e.location, e.event_type,
                         GROUP_CONCAT(esa.staff_id) as staff_ids
                  FROM events e
                  LEFT JOIN event_staff_assignments esa ON e.event_id = esa.event_id
                  WHERE e.event_date = ? 
                  AND e.status IN ('Scheduled', 'Ongoing')
                  GROUP BY e.event_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('s', $today);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['staff_ids'])) {
                $staffIds = explode(',', $row['staff_ids']);
                $this->sendNotificationToStaff(
                    $staffIds,
                    'Event Reminder - Today',
                    "Reminder: Event '{$row['title']}' is happening today at {$row['event_time']} in {$row['location']}. Please prepare accordingly.",
                    $row['event_id']
                );
                $count++;
            }
        }
        $stmt->close();
        
        echo "Sent today reminders for {$count} events\n";
    }
    
    /**
     * Send notification to staff members
     */
    private function sendNotificationToStaff($staffIds, $title, $message, $eventId) {
        foreach ($staffIds as $staffId) {
            $userId = $this->resolveUserIdForStaff((int)$staffId);
            if ($userId) {
                $this->createNotification($userId, $title, $message, 'event_reminder', 'high', 'EventManagement', $eventId);
            }
        }
    }
    
    /**
     * Resolve user ID for staff member
     */
    private function resolveUserIdForStaff($staffId) {
        $stmt = $this->conn->prepare("SELECT u.user_id FROM staff s JOIN users u ON (u.email = s.email) WHERE s.staff_id = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $staffId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        return $row ? (int)$row['user_id'] : null;
    }
    
    /**
     * Create notification in database
     */
    private function createNotification($userId, $title, $message, $type, $priority, $module, $relatedId) {
        // Ensure notifications table exists
        $this->conn->query("CREATE TABLE IF NOT EXISTS notifications (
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
        
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_id, title, message, type, priority, related_module, related_id) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('isssssi', $userId, $title, $message, $type, $priority, $module, $relatedId);
        $stmt->execute();
        $stmt->close();
    }
}

// Run the scheduler if called directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $scheduler = new EventNotificationScheduler($conn);
    $scheduler->runScheduledNotifications();
}
?>
