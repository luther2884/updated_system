<?php
/**
 * Enhanced Automatic Notification Generator
 * Creates notifications for inmate releases, events, and system alerts automatically
 */

class AutoNotificationGenerator {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Generate all automatic notifications
     */
    public function generateAllNotifications() {
        $results = [
            'inmate_releases' => $this->generateInmateReleaseNotifications(),
            'events' => $this->generateEventNotifications(),
            'transfers' => $this->generateTransferNotifications(),
            'medical_alerts' => $this->generateMedicalAlertNotifications(),
            'security_alerts' => $this->generateSecurityAlertNotifications(),
            'maintenance_reminders' => $this->generateMaintenanceReminders(),
            'total_created' => 0
        ];
        
        $results['total_created'] = $results['inmate_releases']['notifications_created'] + 
                                   $results['events']['notifications_created'] +
                                   $results['transfers']['notifications_created'] +
                                   $results['medical_alerts']['notifications_created'] +
                                   $results['security_alerts']['notifications_created'] +
                                   $results['maintenance_reminders']['notifications_created'];
        
        return $results;
    }
    
    /**
     * Generate notifications for inmate releases
     */
    public function generateInmateReleaseNotifications() {
        $notificationsCreated = 0;
        $errors = [];
        
        try {
         // Get inmates with release dates today or in the next 7 days (including today)
         // Note: inmates table does not have user_id column; we'll notify admins/officers/staff via getUsersForEventNotifications
         $query = "SELECT i.inmate_id, i.full_name, i.expected_release_date,
                 DATEDIFF(i.expected_release_date, CURDATE()) as days_until_release
             FROM inmates i 
             WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced') 
             AND i.expected_release_date IS NOT NULL
             AND DATEDIFF(i.expected_release_date, CURDATE()) BETWEEN 0 AND 7";
            
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $daysUntilRelease = (int)$row['days_until_release'];
                    $inmateId = $row['inmate_id'];
                    $inmateName = $row['full_name'];
                    $releaseDate = $row['expected_release_date'];
                    // Determine recipients (admins/officers/staff)
                    $users = $this->getUsersForEventNotifications('release');
                    
                    // Create notification for same-day release (today)
                    if ($daysUntilRelease == 0) {
                        foreach ($users as $userId) {
                            $this->createInmateReleaseNotification(
                                $userId,
                                $inmateId,
                                $inmateName,
                                $releaseDate,
                                'today',
                                'high'
                            );
                            $notificationsCreated++;
                        }
                    }

                    // Create notification for 1 week before (7 days)
                    if ($daysUntilRelease == 7) {
                        foreach ($users as $userId) {
                            $this->createInmateReleaseNotification(
                                $userId, 
                                $inmateId, 
                                $inmateName, 
                                $releaseDate, 
                                '1 week', 
                                'medium'
                            );
                            $notificationsCreated++;
                        }
                    }
                    
                    // Create notification for 1 day before
                    if ($daysUntilRelease == 1) {
                        foreach ($users as $userId) {
                            $this->createInmateReleaseNotification(
                                $userId, 
                                $inmateId, 
                                $inmateName, 
                                $releaseDate, 
                                '1 day', 
                                'high'
                            );
                            $notificationsCreated++;
                        }
                    }
                }
            }
            
        } catch (Exception $e) {
            $errors[] = "Error generating inmate release notifications: " . $e->getMessage();
        }
        
        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }
    
    /**
     * Generate notifications for events
     */
    public function generateEventNotifications() {
        $notificationsCreated = 0;
        $errors = [];
        
        try {
            // Get events in the next 7 days
            $query = "SELECT event_id, title, event_date, event_time, location, event_type,
                             DATEDIFF(event_date, CURDATE()) as days_until_event
                      FROM events 
                      WHERE status = 'Scheduled'
                      AND event_date > CURDATE()
                      AND DATEDIFF(event_date, CURDATE()) <= 7
                      AND event_date != CURDATE()";
            
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $daysUntilEvent = (int)$row['days_until_event'];
                    $eventId = $row['event_id'];
                    $eventTitle = $row['title'];
                    $eventDate = $row['event_date'];
                    $eventTime = $row['event_time'];
                    $location = $row['location'];
                    $eventType = $row['event_type'];
                    
                    // Get all users for event notifications (or specific users based on event type)
                    $users = $this->getUsersForEventNotifications($eventType);
                    
                    foreach ($users as $userId) {
                        // Create notification for 1 week before (7 days)
                        if ($daysUntilEvent == 7) {
                            $this->createEventNotification(
                                $userId, 
                                $eventId, 
                                $eventTitle, 
                                $eventDate, 
                                $eventTime, 
                                $location, 
                                '1 week', 
                                'medium'
                            );
                            $notificationsCreated++;
                        }
                        
                        // Create notification for 1 day before
                        if ($daysUntilEvent == 1) {
                            $this->createEventNotification(
                                $userId, 
                                $eventId, 
                                $eventTitle, 
                                $eventDate, 
                                $eventTime, 
                                $location, 
                                '1 day', 
                                'high'
                            );
                            $notificationsCreated++;
                        }
                    }
                }
            }
            
        } catch (Exception $e) {
            $errors[] = "Error generating event notifications: " . $e->getMessage();
        }
        
        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }
    
    /**
     * Create inmate release notification
     */
    private function createInmateReleaseNotification($userId, $inmateId, $inmateName, $releaseDate, $timeframe, $priority) {
        $title = "Release Alert";
        // Required wording per spec
        if ($timeframe === '1 week') {
            $message = "Inmate #{$inmateId} – scheduled for release next week";
        } elseif ($timeframe === '1 day') {
            $message = "Inmate #{$inmateId} – scheduled for release tomorrow";
        } elseif ($timeframe === 'today') {
            $message = "Inmate #{$inmateId} – scheduled for release today";
        } else {
            $message = "Inmate #{$inmateId} – scheduled for release on " . date('M j, Y', strtotime($releaseDate));
        }

        $this->insertNotification($userId, $title, $message, 'release_alert', $priority, 'sentence_tracking', $inmateId);
    }
    
    /**
     * Create event notification
     */
    private function createEventNotification($userId, $eventId, $eventTitle, $eventDate, $eventTime, $location, $timeframe, $priority) {
        $title = "Event Reminder";
        $timeStr = $eventTime ? " at " . date('g:i A', strtotime($eventTime)) : "";
        $locationStr = $location ? " in " . $location : "";
        $message = "Event '{$eventTitle}' is scheduled in {$timeframe} on " . date('M j, Y', strtotime($eventDate)) . "{$timeStr}{$locationStr}.";
        
        $this->insertNotification($userId, $title, $message, 'event_reminder', $priority, 'event_management', $eventId);
    }
    
    /**
     * Insert notification into database
     */
    private function insertNotification($userId, $title, $message, $type, $priority, $relatedModule, $relatedId) {
        // Check if notification already exists to avoid duplicates
        $checkQuery = "SELECT notification_id FROM notifications 
                       WHERE user_id = ? AND title = ? AND message = ? AND type = ? 
                       AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
        
        $checkStmt = $this->conn->prepare($checkQuery);
        $checkStmt->bind_param('isss', $userId, $title, $message, $type);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            return false; // Notification already exists
        }
        
        // Insert new notification
        $query = "INSERT INTO notifications (user_id, title, message, type, priority, related_module, related_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('isssssi', $userId, $title, $message, $type, $priority, $relatedModule, $relatedId);
        $stmt->execute();
        
        return $stmt->affected_rows > 0;
    }
    
    /**
     * Get users for event notifications
     */
    private function getUsersForEventNotifications($eventType) {
        $users = [];
        
        try {
            // Get all active users (admin, officer, staff)
            // Support both schemas: status='active' OR is_active=1
            $query = "SELECT user_id FROM users WHERE role IN ('admin', 'officer', 'staff') AND (status = 'active' OR is_active = 1)";
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row['user_id'];
                }
            }
            
            // If no users found, default to admin (user_id = 1)
            if (empty($users)) {
                $users[] = 1;
            }
            
        } catch (Exception $e) {
            // Fallback to admin user
            $users[] = 1;
        }
        
        return $users;
    }
    
    /**
     * Get notification statistics
     */
    public function getNotificationStats() {
        $stats = [];
        
        try {
            // Total notifications
            $query = "SELECT COUNT(*) as total FROM notifications";
            $result = $this->conn->query($query);
            $stats['total_notifications'] = $result->fetch_assoc()['total'];
            
            // Unread notifications
            $query = "SELECT COUNT(*) as unread FROM notifications WHERE status = 'unread'";
            $result = $this->conn->query($query);
            $stats['unread_notifications'] = $result->fetch_assoc()['unread'];
            
            // Notifications by type
            $query = "SELECT type, COUNT(*) as count FROM notifications GROUP BY type";
            $result = $this->conn->query($query);
            $stats['by_type'] = [];
            while ($row = $result->fetch_assoc()) {
                $stats['by_type'][$row['type']] = $row['count'];
            }
            
            // Recent notifications (last 24 hours)
            $query = "SELECT COUNT(*) as recent FROM notifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
            $result = $this->conn->query($query);
            $stats['recent_notifications'] = $result->fetch_assoc()['recent'];
            
        } catch (Exception $e) {
            $stats['error'] = $e->getMessage();
        }
        
        return $stats;
    }
    
    /**
     * Generate medical alert notifications
     */
    public function generateMedicalAlertNotifications() {
        $notificationsCreated = 0;
        $errors = [];
        
        try {
            // Check for overdue medical follow-ups
            $query = "SELECT mr.record_id, i.inmate_id, i.full_name, mr.follow_up_date, mr.diagnosis
                      FROM medical_records mr
                      JOIN inmates i ON mr.inmate_id = i.inmate_id
                      WHERE mr.follow_up_required = 1 
                      AND mr.follow_up_date <= CURDATE()
                      AND i.status = 'Active'";
            
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $inmateId = $row['inmate_id'];
                    $inmateName = $row['full_name'];
                    $followUpDate = $row['follow_up_date'];
                    $diagnosis = $row['diagnosis'];
                    
                    $title = "Medical Follow-up Overdue";
                    $message = "Inmate {$inmateName} has an overdue medical follow-up for: {$diagnosis}. Follow-up was due on " . date('M j, Y', strtotime($followUpDate)) . ".";
                    
                    $users = $this->getUsersForMedicalNotifications();
                    foreach ($users as $userId) {
                        $this->insertNotification($userId, $title, $message, 'medical_alert', 'high', 'medical', $inmateId);
                        $notificationsCreated++;
                    }
                }
            }
            
        } catch (Exception $e) {
            $errors[] = "Error generating medical alert notifications: " . $e->getMessage();
        }
        
        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }

    /**
     * Generate notifications for inmates ready for transfer
     * This looks for inmates whose status indicates a transfer is required or recommended.
     */
    public function generateTransferNotifications() {
        $notificationsCreated = 0;
        $errors = [];

        try {
            // Look for inmates with status values that indicate transfer readiness
            // Using status values avoids assuming extra schema columns exist
            $query = "SELECT i.inmate_id, i.full_name, i.status, c.cell_number
                      FROM inmates i
                      LEFT JOIN cells c ON i.cell_id = c.cell_id
                      WHERE i.status IN ('Awaiting Transfer', 'Ready for Transfer', 'Recommend Transfer')
                      OR i.status LIKE '%Transfer%'";

            $result = $this->conn->query($query);

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $inmateId = $row['inmate_id'];
                    $inmateName = $row['full_name'];
                    $status = $row['status'];
                    $cellNumber = $row['cell_number'] ?: 'Unknown';

                    $title = "Transfer Recommendation";
                    $message = "Inmate {$inmateName} (Cell: {$cellNumber}) has status '{$status}' and is recommended for transfer to a larger facility.";

                    // Default to notifying admins/officers
                    $users = $this->getUsersForEventNotifications('transfer');
                    foreach ($users as $userId) {
                        $this->insertNotification($userId, $title, $message, 'inmate_transfer', 'high', 'inmate_management', $inmateId);
                        $notificationsCreated++;
                    }
                }
            }

        } catch (Exception $e) {
            $errors[] = "Error generating transfer notifications: " . $e->getMessage();
        }

        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }
    
    /**
     * Generate security alert notifications
     */
    public function generateSecurityAlertNotifications() {
        $notificationsCreated = 0;
        $errors = [];
        
        try {
            // Check for high-risk inmates without recent security checks
            $query = "SELECT i.inmate_id, i.full_name, i.risk_level, i.cell_id, c.cell_number
                      FROM inmates i
                      LEFT JOIN cells c ON i.cell_id = c.cell_id
                      WHERE i.status = 'Active' 
                      AND i.risk_level IN ('High', 'Extreme')
                      AND i.updated_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $inmateId = $row['inmate_id'];
                    $inmateName = $row['full_name'];
                    $riskLevel = $row['risk_level'];
                    $cellNumber = $row['cell_number'];
                    
                    $title = "High-Risk Inmate Security Check";
                    $message = "High-risk inmate {$inmateName} (Risk Level: {$riskLevel}) in cell {$cellNumber} requires security attention. Last update was over 24 hours ago.";
                    
                    $users = $this->getUsersForSecurityNotifications();
                    foreach ($users as $userId) {
                        $this->insertNotification($userId, $title, $message, 'security_alert', 'high', 'security', $inmateId);
                        $notificationsCreated++;
                    }
                }
            }
            
        } catch (Exception $e) {
            $errors[] = "Error generating security alert notifications: " . $e->getMessage();
        }
        
        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }
    
    /**
     * Generate maintenance reminder notifications
     */
    public function generateMaintenanceReminders() {
        $notificationsCreated = 0;
        $errors = [];
        
        try {
            // Check for cells that need cleaning (not cleaned in 7 days)
            $query = "SELECT cell_id, cell_number, last_cleaned
                      FROM cells 
                      WHERE status != 'Out of Service'
                      AND (last_cleaned IS NULL OR last_cleaned < DATE_SUB(NOW(), INTERVAL 7 DAY))";
            
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $cellId = $row['cell_id'];
                    $cellNumber = $row['cell_number'];
                    $lastCleaned = $row['last_cleaned'];
                    
                    $title = "Cell Maintenance Required";
                    $message = "Cell {$cellNumber} requires cleaning. Last cleaned: " . ($lastCleaned ? date('M j, Y', strtotime($lastCleaned)) : 'Never') . ".";
                    
                    $users = $this->getUsersForMaintenanceNotifications();
                    foreach ($users as $userId) {
                        $this->insertNotification($userId, $title, $message, 'maintenance_reminder', 'medium', 'maintenance', $cellId);
                        $notificationsCreated++;
                    }
                }
            }
            
        } catch (Exception $e) {
            $errors[] = "Error generating maintenance reminder notifications: " . $e->getMessage();
        }
        
        return [
            'notifications_created' => $notificationsCreated,
            'errors' => $errors
        ];
    }
    
    /**
     * Get users for medical notifications
     */
    private function getUsersForMedicalNotifications() {
        $users = [];
        
        try {
            $query = "SELECT user_id FROM users WHERE role IN ('admin', 'officer') AND (status = 'active' OR is_active = 1)";
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row['user_id'];
                }
            }
            
            if (empty($users)) {
                $users[] = 1; // Default to admin
            }
            
        } catch (Exception $e) {
            $users[] = 1;
        }
        
        return $users;
    }
    
    /**
     * Get users for security notifications
     */
    private function getUsersForSecurityNotifications() {
        $users = [];
        
        try {
            $query = "SELECT user_id FROM users WHERE role IN ('admin', 'officer') AND (status = 'active' OR is_active = 1)";
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row['user_id'];
                }
            }
            
            if (empty($users)) {
                $users[] = 1; // Default to admin
            }
            
        } catch (Exception $e) {
            $users[] = 1;
        }
        
        return $users;
    }
    
    /**
     * Get users for maintenance notifications
     */
    private function getUsersForMaintenanceNotifications() {
        $users = [];
        
        try {
            $query = "SELECT user_id FROM users WHERE role IN ('admin', 'officer', 'staff') AND is_active = 1";
            $result = $this->conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row['user_id'];
                }
            }
            
            if (empty($users)) {
                $users[] = 1; // Default to admin
            }
            
        } catch (Exception $e) {
            $users[] = 1;
        }
        
        return $users;
    }
    
    /**
     * Clean up old notifications (older than 30 days)
     */
    public function cleanupOldNotifications($daysOld = 30) {
        try {
            $query = "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param('i', $daysOld);
            $stmt->execute();
            
            return $stmt->affected_rows;
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Create custom notification
     */
    public function createCustomNotification($userId, $title, $message, $type = 'system_announcement', $priority = 'medium', $relatedModule = '', $relatedId = 0) {
        return $this->insertNotification($userId, $title, $message, $type, $priority, $relatedModule, $relatedId);
    }
    
    /**
     * Bulk create notifications for multiple users
     */
    public function createBulkNotification($userIds, $title, $message, $type = 'system_announcement', $priority = 'medium', $relatedModule = '', $relatedId = 0) {
        $created = 0;
        
        foreach ($userIds as $userId) {
            if ($this->insertNotification($userId, $title, $message, $type, $priority, $relatedModule, $relatedId)) {
                $created++;
            }
        }
        
        return $created;
    }
}
?>