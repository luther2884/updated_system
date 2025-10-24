<?php
/**
 * Test Script for Automatic Notification System
 * This script demonstrates the notification system functionality
 */

session_start();

// Set a test session for demonstration
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'admin';
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
}

require_once __DIR__ . '/Includes/db.php';
require_once __DIR__ . '/Notifications/AutoNotificationGenerator.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification System Test</title>
    <link rel="stylesheet" href="Assets/css/dashboard.css">
    <script src="https://kit.fontawesome.com/aa6d55bc68.js" crossorigin="anonymous"></script>
</head>
<body>
    <div class="demo-container">
        <div class="demo-header">
            <div class="demo-logo">
                <div style="width: 40px; height: 40px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #001f54; font-weight: bold;">PJ</div>
                <span>Notification System Test</span>
            </div>
            
            <div class="demo-nav">
                <!-- Facebook-style Notification Bell -->
                <div class="notification-container">
                    <div class="notification-bell" id="notificationBell">
                        <i class="fa-solid fa-bell"></i>
                        <span class="notification-badge" id="notificationBadge">0</span>
                    </div>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h3>Notifications</h3>
                            <div class="notification-actions">
                                <button id="markAllReadBtn" class="btn-mark-all">Mark All Read</button>
                            </div>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <div class="notification-loading">Loading notifications...</div>
                        </div>
                        <div class="notification-footer">
                            <a href="#" id="viewAllNotifications">View All Notifications</a>
                        </div>
                    </div>
                </div>
                
                <!-- User Profile -->
                <div style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <div style="width: 40px; height: 40px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #001f54; font-weight: bold;">A</div>
                    <span>Test User</span>
                </div>
            </div>
        </div>
        
        <div class="demo-content">
            <h1>🔔 Automatic Notification System Test</h1>
            <p>This page demonstrates the automatic notification system for inmate releases and events.</p>
            
            <div class="feature-grid">
                <div class="feature-card">
                    <h3>🚀 Test Actions</h3>
                    <button onclick="generateTestNotifications()" class="btn-mark-all" style="margin: 5px;">Generate Test Notifications</button>
                    <button onclick="generateAutoNotifications()" class="btn-mark-all" style="margin: 5px;">Generate Auto Notifications</button>
                    <button onclick="clearAllNotifications()" class="btn-mark-all" style="margin: 5px;">Clear All Notifications</button>
                </div>
                
                <div class="feature-card">
                    <h3>📊 System Status</h3>
                    <div id="systemStatus">
                        <p>Loading system status...</p>
                    </div>
                </div>
                
                <div class="feature-card">
                    <h3>📅 Upcoming Releases</h3>
                    <div id="upcomingReleases">
                        <p>Loading upcoming releases...</p>
                    </div>
                </div>
                
                <div class="feature-card">
                    <h3>📅 Upcoming Events</h3>
                    <div id="upcomingEvents">
                        <p>Loading upcoming events...</p>
                    </div>
                </div>
            </div>
            
            <div class="demo-notification">
                <h4>How the System Works</h4>
                <ul>
                    <li><strong>Automatic Generation:</strong> The system checks daily for inmates scheduled for release in 1 week and 1 day</li>
                    <li><strong>Event Reminders:</strong> Events are checked for 1 week and 1 day before the event date</li>
                    <li><strong>Facebook-style UI:</strong> Notifications appear in a floating dropdown with red badge count</li>
                    <li><strong>Smart Navigation:</strong> Clicking notifications navigates to related inmate or event records</li>
                    <li><strong>Real-time Updates:</strong> Badge count updates automatically every 30 seconds</li>
                </ul>
            </div>
        </div>
    </div>
    
    <script src="Assets/js/NotificationSystem.js"></script>
    <script>
        // Test functions
        async function generateTestNotifications() {
            try {
                const response = await fetch('Notifications/api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=create_notification&user_id=1&title=Test Notification&message=This is a test notification to demonstrate the system&type=sentence_alert&priority=medium&related_module=inmate_management&related_id=1'
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Test notification created successfully!');
                    if (window.notificationSystem) {
                        window.notificationSystem.loadNotifications();
                        window.notificationSystem.loadUnreadCount();
                    }
                } else {
                    alert('Failed to create test notification: ' + data.message);
                }
            } catch (error) {
                console.error('Error creating test notification:', error);
                alert('Error creating test notification');
            }
        }
        
        async function generateAutoNotifications() {
            if (window.notificationSystem) {
                await window.notificationSystem.generateAutoNotifications();
                alert('Auto notifications generated! Check the notification bell.');
            }
        }
        
        async function clearAllNotifications() {
            if (confirm('Are you sure you want to clear all notifications?')) {
                try {
                    const response = await fetch('Notifications/api.php?action=mark_all_read');
                    const data = await response.json();
                    if (data.success) {
                        alert('All notifications marked as read!');
                        if (window.notificationSystem) {
                            window.notificationSystem.loadNotifications();
                            window.notificationSystem.loadUnreadCount();
                        }
                    }
                } catch (error) {
                    console.error('Error clearing notifications:', error);
                }
            }
        }
        
        // Load system status
        async function loadSystemStatus() {
            try {
                const response = await fetch('Notifications/api.php?action=get_auto_notification_stats');
                const data = await response.json();
                
                if (data.success) {
                    const stats = data.stats;
                    const releases = data.upcoming_releases;
                    const events = data.upcoming_events;
                    
                    document.getElementById('systemStatus').innerHTML = `
                        <p><strong>Total Notifications:</strong> ${stats.total}</p>
                        <p><strong>Unread:</strong> ${stats.unread}</p>
                        <p><strong>Sentence Alerts:</strong> ${stats.sentence_alerts}</p>
                        <p><strong>Event Reminders:</strong> ${stats.event_reminders}</p>
                    `;
                    
                    document.getElementById('upcomingReleases').innerHTML = releases.length > 0 ? 
                        releases.map(r => `<p>${r.full_name} - ${r.days_until_release} days (${r.expected_release_date})</p>`).join('') :
                        '<p>No upcoming releases</p>';
                    
                    document.getElementById('upcomingEvents').innerHTML = events.length > 0 ? 
                        events.map(e => `<p>${e.title} - ${e.days_until_event} days (${e.event_date})</p>`).join('') :
                        '<p>No upcoming events</p>';
                }
            } catch (error) {
                console.error('Error loading system status:', error);
            }
        }
        
        // Load status on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadSystemStatus();
        });
    </script>
</body>
</html>





