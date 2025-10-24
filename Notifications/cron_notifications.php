<?php
/**
 * Cron Job for Automatic Notification Generation
 * Run this script every hour to generate automatic notifications
 * 
 * Usage: php cron_notifications.php
 * Or add to crontab: 0 * * * * php /path/to/cron_notifications.php
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

// Include database connection
require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/AutoNotificationGenerator.php';

// Log file for cron job
$logFile = __DIR__ . '/cron_notifications.log';

function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND | LOCK_EX);
}

try {
    writeLog("Starting automatic notification generation");
    
    // Check database connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Initialize notification generator
    $generator = new AutoNotificationGenerator($conn);
    
    // Generate all notifications
    $results = $generator->generateAllNotifications();
    
    // Log results
    $totalCreated = $results['total_created'];
    $inmateReleases = $results['inmate_releases']['notifications_created'];
    $events = $results['events']['notifications_created'];
    
    writeLog("Notification generation completed:");
    writeLog("- Total notifications created: {$totalCreated}");
    writeLog("- Inmate release notifications: {$inmateReleases}");
    writeLog("- Event notifications: {$events}");
    
    // Log any errors
    if (!empty($results['inmate_releases']['errors'])) {
        foreach ($results['inmate_releases']['errors'] as $error) {
            writeLog("Inmate release error: {$error}");
        }
    }
    
    if (!empty($results['events']['errors'])) {
        foreach ($results['events']['errors'] as $error) {
            writeLog("Event error: {$error}");
        }
    }
    
    // Clean up old notifications (optional)
    $cleanedUp = $generator->cleanupOldNotifications(30);
    if ($cleanedUp > 0) {
        writeLog("Cleaned up {$cleanedUp} old notifications");
    }
    
    writeLog("Cron job completed successfully");
    
} catch (Exception $e) {
    writeLog("Error in cron job: " . $e->getMessage());
    exit(1);
}

// Close database connection
$conn->close();

writeLog("Cron job finished");
?>
