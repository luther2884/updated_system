/**
 * Facebook-style Notification System
 * Handles automatic notification generation and display
 */

class NotificationSystem {
    constructor() {
        this.notificationBell = document.getElementById('notificationBell');
        this.notificationDropdown = document.getElementById('notificationDropdown');
        this.notificationBadge = document.getElementById('notificationBadge');
        this.notificationList = document.getElementById('notificationList');
    this.markAllReadBtn = document.getElementById('markAllReadBtn');
    // rename DOM reference to avoid colliding with method name
    this.viewAllBtn = document.getElementById('viewAllNotifications');
        
        this.isDropdownOpen = false;
        this.notifications = [];
        this.unreadCount = 0;
        this.pollingInterval = null;
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        // Generate any pending automatic notifications (release/event/etc.) then load current notifications
        // This ensures the admin bell shows freshly generated items when the dashboard is opened.
        this.generateAutoNotifications().finally(() => {
            this.loadNotifications();
        });
        this.startPolling();
    }
    
    bindEvents() {
        // Toggle notification dropdown
        if (this.notificationBell) {
            this.notificationBell.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleDropdown();
            });
        }
        
        // Mark all as read
        if (this.markAllReadBtn) {
            this.markAllReadBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.markAllAsRead();
            });
        }
        
        // View all notifications
        if (this.viewAllBtn) {
            this.viewAllBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.viewAllNotifications();
            });
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (this.isDropdownOpen && 
                !this.notificationDropdown.contains(e.target) && 
                !this.notificationBell.contains(e.target)) {
                this.closeDropdown();
            }
        });
        
        // Handle notification clicks
        if (this.notificationList) {
            this.notificationList.addEventListener('click', (e) => {
                const notificationItem = e.target.closest('.notification-item');
                if (notificationItem) {
                    this.handleNotificationClick(notificationItem);
                }
            });
        }
    }
    
    toggleDropdown() {
        if (this.isDropdownOpen) {
            this.closeDropdown();
        } else {
            this.openDropdown();
        }
    }
    
    openDropdown() {
        this.isDropdownOpen = true;
        this.notificationDropdown.classList.add('show');
        // Load today's notifications by default when opening the bell
        this.loadNotifications({ today: true });
    }
    
    closeDropdown() {
        this.isDropdownOpen = false;
        this.notificationDropdown.classList.remove('show');
    }
    
    // options: { today: boolean, limit: number }
    async loadNotifications(options = {}) {
        try {
            let url = '../Notifications/api.php?action=get_notifications&limit=' + (options.limit || 10);
            if (options.today) url += '&today=1';
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                this.notifications = data.notifications;
                this.renderNotifications();
            } else {
                console.error('Failed to load notifications:', data.message);
                this.showError('Failed to load notifications');
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
            this.showError('Error loading notifications');
        }
    }
    
    async loadUnreadCount() {
        try {
            const response = await fetch('../Notifications/api.php?action=get_unread_count');
            const data = await response.json();
            
            if (data.success) {
                this.unreadCount = data.count;
                this.updateBadge();
            }
        } catch (error) {
            console.error('Error loading unread count:', error);
        }
    }
    
    renderNotifications() {
        if (!this.notificationList) return;
        
        if (this.notifications.length === 0) {
            this.notificationList.innerHTML = `
                <div class="notification-empty">
                    <i class="fa-solid fa-bell-slash"></i>
                    <p>No notifications</p>
                    <small>You're all caught up!</small>
                </div>
            `;
            return;
        }
        
        const notificationsHtml = this.notifications.map(notification => {
            const isUnread = notification.status === 'unread';
            const priorityClass = notification.priority.toLowerCase();
            const typeIcon = this.getNotificationIcon(notification.type);
            
            return `
                <div class="notification-item ${isUnread ? 'unread' : ''}" data-id="${notification.id}">
                    <div class="notification-icon ${priorityClass}">
                        <i class="fa-solid ${typeIcon}"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title">${this.escapeHtml(notification.title)}</div>
                        <div class="notification-message">${this.escapeHtml(notification.message)}</div>
                        <div class="notification-meta">
                            <span class="notification-time">${notification.time_ago}</span>
                            <span class="notification-priority ${priorityClass}">${notification.priority.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="notification-actions">
                        <button class="mark-read-btn" onclick="event.stopPropagation(); notificationSystem.markAsRead(${notification.id})" 
                                title="Mark as read">
                            <i class="fa-solid fa-check"></i>
                        </button>
                        <button class="delete-btn" onclick="event.stopPropagation(); notificationSystem.deleteNotification(${notification.id})" 
                                title="Delete notification">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
        
        this.notificationList.innerHTML = notificationsHtml;
    }
    
    async handleNotificationClick(notificationItem) {
        const notificationId = notificationItem.dataset.id;
        const notification = this.notifications.find(n => n.id == notificationId);
        
        if (!notification) return;
        
        // Mark as read
        if (notification.status === 'unread') {
            await this.markAsRead(notificationId);
            notificationItem.classList.remove('unread');
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            this.updateBadge();
        }
        
        // Navigate to related content
        this.navigateToNotification(notification);
        
        // Close dropdown after a short delay
        setTimeout(() => {
            this.closeDropdown();
        }, 200);
    }
    
    async markAsRead(notificationId) {
        try {
            const response = await fetch('../Notifications/api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_as_read&notification_id=${notificationId}`
            });
            
            const data = await response.json();
            if (!data.success) {
                console.error('Failed to mark notification as read:', data.message);
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }
    
    async markAllAsRead() {
        try {
            const response = await fetch('../Notifications/api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                // if dropdown is open and we loaded today's notifications, mark today's only
                body: 'action=mark_all_read' + (this.isDropdownOpen ? '&today=1' : '')
            });
            
            const data = await response.json();
            if (data.success) {
                // Update UI
                this.notifications.forEach(notification => {
                    notification.status = 'read';
                });
                this.unreadCount = 0;
                this.updateBadge();
                this.renderNotifications();
            } else {
                console.error('Failed to mark all notifications as read:', data.message);
            }
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }
    
    navigateToNotification(notification) {
        // Navigate based on notification type and related module
        const { type, related_module, related_id } = notification;
        
        let targetPage = '';
        
        switch (related_module) {
            case 'inmate_management':
                targetPage = '../InmateManagement/inmatemanagement.php';
                break;
            case 'sentence_tracking':
                targetPage = '../SentenceTracking/SentenceTracking.php';
                break;
            case 'event_management':
                targetPage = '../EventManagement/event_content.php';
                break;
            case 'booking':
                targetPage = '../Booking/Booking.php';
                break;
            default:
                // Default to dashboard
                targetPage = '../Dashboard/dashboard_content.php';
        }
        
        // Navigate to the target page
        if (targetPage) {
            // Use the existing navigation system if available
            if (window.loadPage) {
                window.loadPage(targetPage);
            } else {
                // Fallback to direct navigation
                window.location.href = targetPage;
            }
        }
    }
    
    updateBadge() {
        if (this.notificationBadge) {
            if (this.unreadCount > 0) {
                this.notificationBadge.textContent = this.unreadCount;
                this.notificationBadge.classList.remove('hidden');
            } else {
                this.notificationBadge.classList.add('hidden');
            }
        }
    }
    
    startPolling() {
        // Poll for new notifications every 30 seconds
        this.pollingInterval = setInterval(() => {
            this.loadUnreadCount();
        }, 30000);
        
        // Initial load
        this.loadUnreadCount();
    }

    async generateAutoNotifications() {
        try {
            const response = await fetch('../Notifications/api.php?action=generate_auto_notifications');
            const data = await response.json();
            if (data && data.success) {
                console.log('Auto notifications generated:', data.message || data.results || data);
                // Refresh the unread count and list after generation
                await this.loadUnreadCount();
                await this.loadNotifications();
            } else {
                console.warn('Auto notifications generation returned no data or failed:', data);
            }
        } catch (err) {
            console.error('Error generating automatic notifications:', err);
        }
    }
    
    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
        }
    }
    
    showError(message) {
        if (this.notificationList) {
            this.notificationList.innerHTML = `
                <div class="notification-error">
                    <i class="fa-solid fa-exclamation-triangle"></i>
                    <p>${message}</p>
                </div>
            `;
        }
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    getNotificationIcon(type) {
        const icons = {
            'system_announcement': 'fa-bullhorn',
            'inmate_release': 'fa-user-check',
            'event_reminder': 'fa-calendar',
            'booking_update': 'fa-file-text',
            'inmate_update': 'fa-user-edit',
            'medical_alert': 'fa-heart-pulse',
            'security_alert': 'fa-shield-halved',
            'maintenance_reminder': 'fa-tools',
            'release_alert': 'fa-user-clock'
        };
        return icons[type] || 'fa-bell';
    }
    
    async deleteNotification(notificationId) {
        if (!confirm('Are you sure you want to delete this notification?')) {
            return;
        }
        
        try {
            const response = await fetch('../Notifications/api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_notification&notification_id=${notificationId}`
            });
            
            const data = await response.json();
            if (data.success) {
                // Remove from local state
                const notification = this.notifications.find(n => n.id == notificationId);
                if (notification) {
                    if (notification.status === 'unread') {
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }
                    this.notifications = this.notifications.filter(n => n.id != notificationId);
                    this.renderNotifications();
                    this.updateBadge();
                }
            } else {
                console.error('Failed to delete notification:', data.message);
            }
        } catch (error) {
            console.error('Error deleting notification:', error);
        }
    }
    
    viewAllNotifications() {
        // Create a modal for viewing all notifications
        this.showAllNotificationsModal();
    }
    
    showAllNotificationsModal() {
        const modal = document.createElement('div');
        modal.className = 'notification-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>All Notifications</h3>
                    <button class="close-btn" onclick="this.closest('.notification-modal').remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="notification-filters">
                        <select id="notification-filter">
                            <option value="">All Types</option>
                            <option value="system_announcement">System Announcements</option>
                            <option value="inmate_release">Inmate Releases</option>
                            <option value="event_reminder">Event Reminders</option>
                            <option value="medical_alert">Medical Alerts</option>
                            <option value="security_alert">Security Alerts</option>
                            <option value="release_alert">Release Alerts</option>
                            <option value="maintenance_reminder">Maintenance Reminders</option>
                        </select>
                        <select id="notification-status-filter">
                            <option value="">All Status</option>
                            <option value="unread">Unread</option>
                            <option value="read">Read</option>
                        </select>
                    </div>
                    <div id="all-notifications-list" class="all-notifications-list">
                        <div class="loading">Loading notifications...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button onclick="notificationSystem.markAllAsRead()">Mark All Read</button>
                    <button onclick="this.closest('.notification-modal').remove()">Close</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        this.loadAllNotifications();
        this.bindFilterEvents();
    }
    
    async loadAllNotifications() {
        try {
            const response = await fetch('../Notifications/api.php?action=get_notifications&limit=100');
            const data = await response.json();
            
            if (data.success) {
                this.allNotifications = data.notifications; // Store for filtering
                this.renderAllNotifications();
            }
        } catch (error) {
            console.error('Error loading all notifications:', error);
        }
    }
    
    renderAllNotifications() {
        const container = document.getElementById('all-notifications-list');
        if (!container) return;
        
        const typeFilter = document.getElementById('notification-filter')?.value || '';
        const statusFilter = document.getElementById('notification-status-filter')?.value || '';
        
        let filteredNotifications = this.allNotifications || [];
        
        // Apply type filter
        if (typeFilter) {
            filteredNotifications = filteredNotifications.filter(n => n.type === typeFilter);
        }
        
        // Apply status filter
        if (statusFilter) {
            filteredNotifications = filteredNotifications.filter(n => n.status === statusFilter);
        }
        
        if (filteredNotifications.length === 0) {
            container.innerHTML = `
                <div class="notification-empty">
                    <i class="fa-solid fa-bell-slash"></i>
                    <p>No notifications found</p>
                    <small>Try adjusting your filters</small>
                </div>
            `;
            return;
        }
        
        container.innerHTML = filteredNotifications.map(notification => {
            const isUnread = notification.status === 'unread';
            const priorityClass = notification.priority.toLowerCase();
            const typeIcon = this.getNotificationIcon(notification.type);
            
            return `
                <div class="notification-item ${isUnread ? 'unread' : ''}" data-id="${notification.id}">
                    <div class="notification-icon ${priorityClass}">
                        <i class="fa-solid ${typeIcon}"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title">${this.escapeHtml(notification.title)}</div>
                        <div class="notification-message">${this.escapeHtml(notification.message)}</div>
                        <div class="notification-meta">
                            <span class="notification-time">${notification.time_ago}</span>
                            <span class="notification-priority ${priorityClass}">${notification.priority.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="notification-actions">
                        <button class="mark-read-btn" onclick="notificationSystem.markAsRead(${notification.id})">
                            <i class="fa-solid fa-check"></i>
                        </button>
                        <button class="delete-btn" onclick="notificationSystem.deleteNotification(${notification.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    bindFilterEvents() {
        const typeFilter = document.getElementById('notification-filter');
        const statusFilter = document.getElementById('notification-status-filter');
        
        if (typeFilter) {
            typeFilter.addEventListener('change', () => {
                this.renderAllNotifications();
            });
        }
        
        if (statusFilter) {
            statusFilter.addEventListener('change', () => {
                this.renderAllNotifications();
            });
        }
    }
    
    // Public method to manually trigger notification generation
    async generateAutoNotifications() {
        try {
            const response = await fetch('../Notifications/api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=generate_auto_notifications'
            });
            
            const data = await response.json();
            if (data.success) {
                console.log('Auto notifications generated:', data.message);
                // Refresh notifications
                this.loadNotifications();
                this.loadUnreadCount();
            } else {
                console.error('Failed to generate auto notifications:', data.message);
            }
        } catch (error) {
            console.error('Error generating auto notifications:', error);
        }
    }
    
    // Cleanup method
    destroy() {
        this.stopPolling();
        // Remove event listeners if needed
    }
}

// Initialize notification system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.notificationSystem = new NotificationSystem();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = NotificationSystem;
}