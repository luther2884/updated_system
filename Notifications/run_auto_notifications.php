<?php
/**
 * Automatic Notification Runner
 * This script should be run via cron job daily
 * Example cron: 0 9 * * * /usr/bin/php /path/to/run_auto_notifications.php
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Include required files
require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/AutoNotificationGenerator.php';

// Log function
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
    
    // Log to file
    $logFile = __DIR__ . '/notification_logs.txt';
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    // Also output to console if running from command line
    if (php_sapi_name() === 'cli') {
        echo $logMessage;
    }
}

try {
    logMessage("Starting automatic notification generation...");
    
    // Create notification generator
    $generator = new AutoNotificationGenerator($conn);
    
    // Generate all notifications
    $results = $generator->generateAllNotifications();
    
    // Log results
    $inmateResults = $results['inmate_releases'];
    $eventResults = $results['events'];
    $cleanupResults = $results['cleanup'];
    
    logMessage("Inmate release notifications: " . $inmateResults['notifications_created'] . " created");
    if (!empty($inmateResults['errors'])) {
        foreach ($inmateResults['errors'] as $error) {
            logMessage("Inmate notification error: " . $error);
        }
    }
    
    logMessage("Event notifications: " . $eventResults['notifications_created'] . " created");
    if (!empty($eventResults['errors'])) {
        foreach ($eventResults['errors'] as $error) {
            logMessage("Event notification error: " . $error);
        }
    }
    
    if ($cleanupResults['success']) {
        logMessage("Cleanup completed: " . $cleanupResults['old_notifications_cleaned'] . " old notifications cleaned, " . 
                  $cleanupResults['expired_marked_read'] . " expired notifications marked as read");
    } else {
        logMessage("Cleanup error: " . $cleanupResults['error']);
    }
    
    // Get final statistics
    $stats = $generator->getNotificationStats();
    logMessage("Notification statistics - Total: " . $stats['total'] . ", Unread: " . $stats['unread']);
    
    logMessage("Automatic notification generation completed successfully.");
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    
    // Exit with error code for cron monitoring
    exit(1);
}

logMessage("Script execution completed.");
?>





