# 🔔 Automatic Notification System

## Overview

The Automatic Notification System generates notifications for inmate releases and events without user interaction. The system checks release dates and event dates daily, creating notifications exactly 1 week before and 1 day before the scheduled dates.

## Features

### ✅ Automatic Generation
- **Inmate Releases**: Notifications created 1 week and 1 day before release
- **Events**: Notifications created 1 week and 1 day before event date
- **No User Interaction**: Completely automated process
- **Duplicate Prevention**: System prevents creating duplicate notifications

### ✅ Facebook-style UI
- **Floating Dropdown**: Notification panel appears as overlay (no header height changes)
- **Red Badge**: Shows unread notification count with pulsing animation
- **Click Outside to Close**: Intuitive user interaction
- **Responsive Design**: Works on all device sizes
- **Dark Mode Support**: Full theme compatibility

### ✅ Smart Navigation
- **Context-aware Routing**: Clicking notifications navigates to related records
- **Auto-close**: Dropdown closes after navigation
- **Mark as Read**: Notifications marked as read when clicked
- **Real-time Updates**: Badge count updates every 30 seconds

## System Architecture

### Database Schema
```sql
-- Notifications table (already exists)
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('sentence_alert', 'event_reminder', 'system_announcement', 'booking_update', 'inmate_update'),
    status ENUM('unread', 'read') DEFAULT 'unread',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    related_module VARCHAR(50),
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL
);
```

### Core Components

1. **AutoNotificationGenerator.php** - Main notification generation logic
2. **run_auto_notifications.php** - Cron job script
3. **NotificationSystem.js** - Frontend JavaScript handling
4. **dashboard.css** - Facebook-style notification UI styles

## Installation & Setup

### 1. Database Setup
The notification tables should already exist from the `notification_schema.sql` file.

### 2. File Structure
```
Notifications/
├── AutoNotificationGenerator.php    # Core notification logic
├── run_auto_notifications.php       # Cron job script
├── NotificationHelper.php         # Helper functions
└── api.php                         # API endpoints

Assets/js/
└── NotificationSystem.js           # Frontend JavaScript

Assets/css/
└── dashboard.css                   # Notification styles (added)

test_notification_system.php        # Test interface
setup_cron_job.php                 # Cron setup helper
```

### 3. Cron Job Setup
Run the setup script to get cron job instructions:
```bash
php setup_cron_job.php
```

Add the generated cron entry to your crontab:
```bash
crontab -e
# Add: 0 9 * * * /usr/bin/php /path/to/Notifications/run_auto_notifications.php
```

### 4. Manual Testing
Access the test interface: `http://your-domain/test_notification_system.php`

## Usage

### Automatic Operation
The system runs automatically via cron job:
- **Daily at 9:00 AM**: Checks for upcoming releases and events
- **Creates notifications**: 1 week and 1 day before dates
- **Logs activity**: All actions logged to `notification_logs.txt`

### Manual Testing
1. **Web Interface**: Use `test_notification_system.php`
2. **Command Line**: Run `php Notifications/run_auto_notifications.php`
3. **API Endpoints**: Use notification API for manual generation

### Notification Types

#### Inmate Release Notifications
- **1 Week Before**: "Inmate Release Reminder - 1 week"
- **1 Day Before**: "Inmate Release Reminder - 1 day"
- **Priority**: High for 1-day, Medium for 1-week
- **Navigation**: Links to Inmate Management or Sentence Tracking

#### Event Notifications
- **1 Week Before**: "Event Reminder - 1 week"
- **1 Day Before**: "Event Reminder - 1 day"
- **Priority**: High for 1-day, Medium for 1-week
- **Navigation**: Links to Event Management

## API Endpoints

### Get Notifications
```
GET /Notifications/api.php?action=get_notifications&limit=10
```

### Get Unread Count
```
GET /Notifications/api.php?action=get_unread_count
```

### Mark as Read
```
POST /Notifications/api.php
action=mark_as_read&notification_id=123
```

### Mark All as Read
```
POST /Notifications/api.php
action=mark_all_read
```

### Generate Auto Notifications
```
POST /Notifications/api.php
action=generate_auto_notifications
```

### Get System Stats
```
GET /Notifications/api.php?action=get_auto_notification_stats
```

## Configuration

### Notification Timing
The system checks for:
- **1 week (7 days) before** release/event date
- **1 day (1 day) before** release/event date

### User Roles
Notifications are created for users with roles:
- `admin`
- `officer` 
- `staff`

### Cleanup Settings
- **Old notifications**: Automatically cleaned after 30 days
- **Expired notifications**: Marked as read when expired

## Troubleshooting

### Common Issues

1. **Notifications not generating**
   - Check cron job is running
   - Verify database connection
   - Check log files for errors

2. **UI not working**
   - Ensure JavaScript is enabled
   - Check browser console for errors
   - Verify CSS is loading properly

3. **Database errors**
   - Run `notification_schema.sql` to create tables
   - Check database connection settings
   - Verify user permissions

### Log Files
- **Notification logs**: `notification_logs.txt`
- **PHP errors**: Check server error logs
- **Cron logs**: Check system cron logs

### Testing Commands
```bash
# Test notification generation
php Notifications/run_auto_notifications.php

# Check cron job
crontab -l

# Test database connection
php test_database.php
```

## Customization

### Adding New Notification Types
1. Update `AutoNotificationGenerator.php`
2. Add new notification type to database enum
3. Update frontend JavaScript if needed

### Changing Timing
Modify the day checks in `AutoNotificationGenerator.php`:
```php
// Change from 7 days to 14 days
if ($daysUntilRelease == 14) {
    // Create notification
}
```

### UI Customization
- **Colors**: Modify CSS variables in `dashboard.css`
- **Layout**: Update notification dropdown styles
- **Animations**: Customize CSS transitions

## Security Considerations

- **SQL Injection**: All queries use prepared statements
- **XSS Prevention**: HTML content is properly escaped
- **Access Control**: Notifications respect user roles
- **Rate Limiting**: Consider implementing for API endpoints

## Performance

### Optimization Features
- **Efficient Queries**: Uses indexes and optimized SQL
- **Polling Interval**: 30-second intervals for real-time updates
- **Cleanup**: Automatic removal of old notifications
- **Caching**: Consider implementing for high-traffic systems

### Monitoring
- **Log Files**: Monitor `notification_logs.txt`
- **Database**: Check notification table size
- **Performance**: Monitor cron job execution time

## Support

For issues or questions:
1. Check log files first
2. Test with `test_notification_system.php`
3. Verify database and cron setup
4. Check browser console for JavaScript errors

## Future Enhancements

Potential improvements:
- **Email Notifications**: Send email alerts
- **Push Notifications**: Browser push notifications
- **Custom Timing**: User-configurable reminder periods
- **Bulk Operations**: Mass notification management
- **Analytics**: Notification engagement tracking





