<?php
/**
 * Setup Event Notification Cron Job
 * This script helps set up the cron job for automated event notifications
 */

echo "Event Notification Cron Job Setup\n";
echo "================================\n\n";

echo "To set up automated event notifications, you need to add a cron job that runs daily at 8:00 AM.\n\n";

echo "For Windows (using Task Scheduler):\n";
echo "1. Open Task Scheduler\n";
echo "2. Create Basic Task\n";
echo "3. Name: 'Event Notifications'\n";
echo "4. Trigger: Daily at 8:00 AM\n";
echo "5. Action: Start a program\n";
echo "6. Program: php\n";
echo "7. Arguments: " . __DIR__ . "/EventNotificationScheduler.php\n\n";

echo "For Linux/Unix (using crontab):\n";
echo "Run: crontab -e\n";
echo "Add this line:\n";
echo "0 8 * * * /usr/bin/php " . __DIR__ . "/EventNotificationScheduler.php\n\n";

echo "For XAMPP on Windows:\n";
echo "1. Open Command Prompt as Administrator\n";
echo "2. Run: schtasks /create /tn \"Event Notifications\" /tr \"C:\\xampp\\php\\php.exe " . __DIR__ . "\\EventNotificationScheduler.php\" /sc daily /st 08:00\n\n";

echo "Manual Test:\n";
echo "To test the notification system manually, run:\n";
echo "php " . __DIR__ . "/EventNotificationScheduler.php\n\n";

echo "The system will send notifications for:\n";
echo "- Events happening in 1 week (7 days from now)\n";
echo "- Events happening tomorrow (1 day from now)\n";
echo "- Events happening today\n\n";

echo "All notifications are sent at 8:00 AM daily.\n";
?>
