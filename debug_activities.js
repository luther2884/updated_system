// Debug version of ActivityLog.js
console.log('Debug Activities script loaded');

// Recent Activities for Dashboard
class RecentActivities {
    constructor() {
        console.log('RecentActivities constructor called');
        this.init();
    }

    init() {
        console.log('RecentActivities init called');
        this.loadRecentActivities();
    }

    async loadRecentActivities() {
        console.log('loadRecentActivities called');
        const container = document.getElementById('recentActivitiesList');
        console.log('Container found:', container);
        
        if (!container) {
            console.error('recentActivitiesList container not found!');
            return;
        }

        try {
            console.log('Making API request...');
            const response = await fetch('../ActivityLog/api.php?action=get_recent_activities&limit=5');
            console.log('Response received:', response);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Data received:', data);

            if (data.success) {
                console.log('Success! Displaying activities:', data.data);
                this.displayRecentActivities(data.data);
            } else {
                console.error('API Error:', data.message);
                this.showError('Failed to load activities: ' + data.message);
            }
        } catch (error) {
            console.error('Error loading recent activities:', error);
            this.showError('Failed to load recent activities: ' + error.message);
        }
    }

    displayRecentActivities(activities) {
        console.log('displayRecentActivities called with:', activities);
        const container = document.getElementById('recentActivitiesList');
        if (!container) return;

        if (activities.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 20px; color: #7f8c8d;">
                    <i class="fa-solid fa-clipboard-list" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>No recent activities found</p>
                </div>
            `;
            return;
        }

        container.innerHTML = activities.map(activity => this.createRecentActivityHTML(activity)).join('');
        console.log('Activities displayed successfully');
    }

    showError(message) {
        console.error('Showing error:', message);
        const container = document.getElementById('recentActivitiesList');
        if (!container) return;

        container.innerHTML = `
            <div style="text-align: center; padding: 20px; color: #e74c3c;">
                <i class="fa-solid fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 10px;"></i>
                <p>${this.escapeHtml(message)}</p>
                <button onclick="window.recentActivities.loadRecentActivities()" style="margin-top: 10px; padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fa-solid fa-refresh"></i> Retry
                </button>
            </div>
        `;
    }

    createRecentActivityHTML(activity) {
        console.log('Creating HTML for activity:', activity);
        const adminPhoto = activity.admin_photo || '../Assets/images/admin-colored.png';

        return `
            <div class="recent-activity-item">
                <img src="${adminPhoto}" alt="Admin Photo" class="recent-activity-avatar" onerror="this.src='../Assets/images/admin-colored.png'">
                <div class="recent-activity-content">
                    <div class="recent-activity-description">${this.escapeHtml(activity.description)}</div>
                    <div class="recent-activity-meta">
                        <span class="recent-activity-admin">${this.escapeHtml(activity.admin_full_name)}</span>
                        <span class="recent-activity-rank">${this.escapeHtml(activity.admin_rank)}</span>
                        <span class="recent-activity-time">
                            <i class="fa-solid fa-clock"></i>
                            ${activity.time_ago}
                        </span>
                    </div>
                </div>
            </div>
        `;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, checking for recentActivitiesList...');
    if (document.getElementById('recentActivitiesList')) {
        console.log('recentActivitiesList found, initializing RecentActivities...');
        window.recentActivities = new RecentActivities();
    } else {
        console.error('recentActivitiesList not found in DOM!');
    }
});

console.log('Debug Activities script finished loading');
