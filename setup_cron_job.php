<?php
/**
 * Cron Job Setup Script
 * This script helps set up the automatic notification system
 */

echo "=== Automatic Notification System Setup ===\n\n";

// Check if we're running from command line
if (php_sapi_name() !== 'cli') {
    echo "This script should be run from the command line.\n";
    echo "Usage: php setup_cron_job.php\n";
    exit(1);
}

echo "Setting up automatic notification system...\n\n";

// Get the current directory
$currentDir = __DIR__;
$notificationScript = $currentDir . '/Notifications/run_auto_notifications.php';

echo "Notification script path: $notificationScript\n";

// Check if the notification script exists
if (!file_exists($notificationScript)) {
    echo "ERROR: Notification script not found at $notificationScript\n";
    exit(1);
}

// Get PHP executable path
$phpPath = PHP_BINARY;
echo "PHP executable: $phpPath\n\n";

// Generate cron job entry
$cronEntry = "0 9 * * * $phpPath $notificationScript >> $currentDir/notification_logs.txt 2>&1";

echo "=== CRON JOB SETUP ===\n";
echo "Add this line to your crontab to run notifications daily at 9:00 AM:\n\n";
echo "$cronEntry\n\n";

echo "To add this to your crontab, run:\n";
echo "crontab -e\n\n";
echo "Then add the line above and save.\n\n";

echo "=== MANUAL TESTING ===\n";
echo "To test the notification system manually, run:\n";
echo "$phpPath $notificationScript\n\n";

echo "=== LOG FILES ===\n";
echo "Notification logs will be saved to: $currentDir/notification_logs.txt\n\n";

echo "=== WEB INTERFACE ===\n";
echo "You can also test the system through the web interface:\n";
echo "1. Open: http://your-domain/test_notification_system.php\n";
echo "2. Click 'Generate Auto Notifications' to test\n";
echo "3. Check the notification bell in the header\n\n";

echo "=== SYSTEM REQUIREMENTS ===\n";
echo "Make sure the following are set up:\n";
echo "1. Database connection is working\n";
echo "2. Notification tables are created (run notification_schema.sql)\n";
echo "3. PHP has write permissions for log files\n";
echo "4. Cron service is running on your server\n\n";

echo "Setup complete! 🎉\n";
?>





