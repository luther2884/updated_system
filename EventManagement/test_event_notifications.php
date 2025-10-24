<?php
/**
 * Test Event Notification System
 * Run this script to manually test the notification system
 */

require_once __DIR__ . '/../Includes/db.php';

echo "Event Notification System Test\n";
echo "=============================\n\n";

// Test the scheduler
require_once __DIR__ . '/EventNotificationScheduler.php';

$scheduler = new EventNotificationScheduler($conn);
$scheduler->runScheduledNotifications();

echo "\nTest completed. Check the notifications table for new entries.\n";

// Show recent notifications
echo "\nRecent notifications created:\n";
echo "============================\n";

$query = "SELECT n.*, u.username, s.first_name, s.last_name 
          FROM notifications n 
          LEFT JOIN users u ON n.user_id = u.user_id 
          LEFT JOIN staff s ON u.email = s.email 
          WHERE n.type = 'event_reminder' 
          AND n.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
          ORDER BY n.created_at DESC 
          LIMIT 10";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['notification_id']}\n";
        echo "User: {$row['username']} ({$row['first_name']} {$row['last_name']})\n";
        echo "Title: {$row['title']}\n";
        echo "Message: {$row['message']}\n";
        echo "Priority: {$row['priority']}\n";
        echo "Created: {$row['created_at']}\n";
        echo "---\n";
    }
} else {
    echo "No recent event notifications found.\n";
    echo "This could mean:\n";
    echo "1. No events are scheduled for the next 7 days\n";
    echo "2. No staff are assigned to upcoming events\n";
    echo "3. Staff don't have corresponding user accounts\n";
}

echo "\nTo set up automated notifications, run: php setup_event_cron.php\n";
?>
