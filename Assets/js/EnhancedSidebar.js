/**
 * Enhanced Sidebar Management System
 * Provides collapsible sidebar with navigation badges and user interactions
 */

class EnhancedSidebar {
    constructor() {
        this.sidebar = document.getElementById('contentSideBtn');
        this.toggleBtn = document.getElementById('sidebarToggle');
        this.closeBtn = document.getElementById('closeSideBtn');
        this.backdrop = document.getElementById('sidebarBackdrop');
        this.mainContent = document.querySelector('.main-content-container');
        this.header = document.querySelector('.header-container');
        this.navLinks = document.querySelectorAll('.nav-link');
        this.badges = {};
        
        this.isCollapsed = false;
        this.isMobile = window.innerWidth <= 768;
        
        this.init();
    }
    
    updateToggleIcon() {
        if (!this.toggleBtn || !this.toggleIconSpan) return;
        const isVisible = this.isMobile ? this.sidebar.classList.contains('show') : !this.sidebar.classList.contains('collapsed');
        // White icons: × when visible, ☰ when hidden
        this.toggleIconSpan.textContent = isVisible ? '✖' : '☰';
        this.toggleBtn.setAttribute('aria-label', isVisible ? 'Close sidebar' : 'Open sidebar');
        this.toggleBtn.title = isVisible ? 'Close sidebar' : 'Open sidebar';
    }

    init() {
        this.setupEventListeners();
        this.setupNavigation();
        this.loadBadgeData();
        this.setupResponsive();
        this.initializeActiveState();
        
        // Ensure sidebar is visible by default on desktop
        if (!this.isMobile && this.sidebar) {
            this.sidebar.classList.remove('collapsed');
            if (this.mainContent) {
                this.mainContent.style.marginLeft = '280px';
            }
            // Header stays fixed; do not shift
        }
    }
    
    setupEventListeners() {
        // Toggle button
        if (this.toggleBtn) {
            // Replace image with text icon span (white)
            const iconImg = this.toggleBtn.querySelector('img');
            if (iconImg) iconImg.remove();
            this.toggleIconSpan = document.createElement('span');
            this.toggleIconSpan.style.color = '#ffffff';
            this.toggleIconSpan.style.fontSize = '20px';
            this.toggleIconSpan.style.lineHeight = '1';
            this.toggleIconSpan.setAttribute('aria-hidden', 'true');
            this.toggleBtn.appendChild(this.toggleIconSpan);
            this.updateToggleIcon();

            this.toggleBtn.addEventListener('click', () => this.toggleSidebar());
        }
        
        // Close button
        if (this.closeBtn) {
            this.closeBtn.addEventListener('click', () => this.closeSidebar());
        }
        
        // Navigation links (native navigation; keep default browser behavior)
        this.navLinks.forEach(link => {
            // no interception here
        });
        
        // Window resize
        window.addEventListener('resize', () => this.handleResize());
        
        // Click outside to close (mobile)
        document.addEventListener('click', (e) => this.handleOutsideClick(e));
        
        // Backdrop click to close sidebar
        if (this.backdrop) {
            this.backdrop.addEventListener('click', () => this.closeSidebar());
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));
    }
    
    setupNavigation() {
        // Initialize navigation system - use data-page for dynamic loading
        this.navLinks.forEach(link => {
            const page = link.getAttribute('data-page');
            if (page) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.navigateToPage(page, link);
                });
            }
        });
    }
    
    async navigateToPage(page, linkElement) {
        try {
            // Add loading state
            linkElement.classList.add('loading');
            
            // Update active state
            this.updateActiveState(linkElement);
            
            // Use dashboard manager for dynamic content loading
            if (window.dashboardManager && typeof window.dashboardManager.loadPage === 'function') {
                console.log('Using dashboard manager to load:', page);
                await window.dashboardManager.loadPage(page);
            } else if (typeof window.loadPage === 'function') {
                console.log('Using window.loadPage to load:', page);
                await window.loadPage(page);
            } else {
                // Fallback: try to load content directly
                console.warn('No dashboard manager available, trying direct content load...');
                try {
                    const response = await fetch(page, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    if (response.ok) {
                        const html = await response.text();
                        const mainContent = document.getElementById('main-content');
                        if (mainContent) {
                            mainContent.innerHTML = html;
                            console.log('✅ Content loaded directly');
                        } else {
                            throw new Error('Main content area not found');
                        }
                    } else {
                        throw new Error(`Failed to load ${page}: ${response.status}`);
                    }
                } catch (error) {
                    console.error('❌ Direct content load failed:', error);
                    this.showError('Failed to load page. Please refresh and try again.');
                    return;
                }
            }
            
            // Close sidebar on mobile after navigation
            if (this.isMobile) {
                this.closeSidebar();
            }
            
        } catch (error) {
            console.error('❌ Navigation error:', error);
            this.showError('Failed to load page: ' + error.message);
        } finally {
            // Remove loading state
            linkElement.classList.remove('loading');
        }
    }
    
    updateActiveState(activeLink) {
        // Remove active class from all links
        this.navLinks.forEach(link => link.classList.remove('active'));
        
        // Add active class to clicked link
        activeLink.classList.add('active');
        
        // Store active page in localStorage
        const page = activeLink.getAttribute('data-page');
        if (page) {
            localStorage.setItem('activePage', page);
        }
    }
    
    initializeActiveState() {
        // Restore active state from localStorage
        const activePage = localStorage.getItem('activePage');
        if (activePage) {
            const activeLink = document.querySelector(`[data-page="${activePage}"]`);
            if (activeLink) {
                this.updateActiveState(activeLink);
            }
        }
    }
    
    toggleSidebar() {
        if (this.isMobile) {
            this.sidebar.classList.toggle('show');
            if (this.backdrop) {
                this.backdrop.classList.toggle('show');
            }
            this.updateToggleIcon();
        } else {
            this.isCollapsed = !this.isCollapsed;
            this.sidebar.classList.toggle('collapsed', this.isCollapsed);
            document.body.classList.toggle('sidebar-collapsed', this.isCollapsed);
            
            if (this.mainContent) {
                this.mainContent.style.marginLeft = this.isCollapsed ? '0' : '280px';
            }
            // Header stays fixed; do not shift
            
            // Store state in localStorage
            localStorage.setItem('sidebarCollapsed', this.isCollapsed);
            this.updateToggleIcon();
        }
    }
    
    closeSidebar() {
        if (this.isMobile) {
            this.sidebar.classList.remove('show');
            if (this.backdrop) {
                this.backdrop.classList.remove('show');
            }
        } else {
            // On desktop, 'close' should collapse the sidebar
            this.isCollapsed = true;
            this.sidebar.classList.add('collapsed');
            document.body.classList.add('sidebar-collapsed');
            
            if (this.mainContent) {
                this.mainContent.style.marginLeft = '0';
            }
            // Header stays fixed; do not shift
            localStorage.setItem('sidebarCollapsed', true);
        }
    }
    
    openSidebar() {
        if (this.isMobile) {
            this.sidebar.classList.add('show');
            if (this.backdrop) {
                this.backdrop.classList.add('show');
            }
        } else {
            this.isCollapsed = false;
            this.sidebar.classList.remove('collapsed');
            document.body.classList.remove('sidebar-collapsed');
            
            if (this.mainContent) {
                this.mainContent.style.marginLeft = '280px';
            }
            // Header stays fixed; do not shift
            localStorage.setItem('sidebarCollapsed', false);
        }
    }
    
    handleResize() {
        const wasMobile = this.isMobile;
        this.isMobile = window.innerWidth <= 768;
        
        if (wasMobile !== this.isMobile) {
            // Reset sidebar state when switching between mobile and desktop
            this.sidebar.classList.remove('show', 'collapsed');
            this.mainContent.style.marginLeft = this.isMobile ? '0' : '280px';
            this.updateToggleIcon();
            
            if (!this.isMobile) {
                // Restore collapsed state on desktop
                const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                if (collapsed) {
                    this.isCollapsed = true;
                    this.sidebar.classList.add('collapsed');
                    this.mainContent.style.marginLeft = '0';
                }
                this.updateToggleIcon();
            }
        }
    }
    
    handleOutsideClick(e) {
        if (this.isMobile && this.sidebar.classList.contains('show')) {
            if (!this.sidebar.contains(e.target) && !this.toggleBtn.contains(e.target)) {
                this.closeSidebar();
            }
        }
    }
    
    handleKeyboard(e) {
        // Ctrl/Cmd + B to toggle sidebar
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            this.toggleSidebar();
        }
        
        // Escape to close sidebar (mobile)
        if (e.key === 'Escape' && this.isMobile && this.sidebar.classList.contains('show')) {
            this.closeSidebar();
        }
    }
    
    async loadBadgeData() {
        try {
            // Load badge data from various APIs
            const badgePromises = [
                this.loadDashboardBadges(),
                this.loadBookingBadges(),
                this.loadInmateBadges(),
                this.loadSentenceBadges(),
                this.loadCellBadges(),
                this.loadVisitorBadges(),
                this.loadEventBadges(),
                this.loadStaffBadges()
            ];
            
            await Promise.all(badgePromises);
            this.updateAllBadges();
            
        } catch (error) {
            console.error('Error loading badge data:', error);
        }
    }
    
    async loadDashboardBadges() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_dashboard_stats');
            const text = await response.text();
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (err) {
                console.error('loadDashboardBadges: response was not valid JSON. Response text:', text);
                return;
            }

            if (data && data.success) {
                // Prefer explicit stats.recent_activities, fallback to overview total visitors as a badge
                this.badges.dashboard = data.stats?.recent_activities ?? data.data?.total_visitors ?? 0;
            }
        } catch (error) {
            console.error('Error loading dashboard badges:', error);
        }
    }
    
    async loadBookingBadges() {
        try {
            const response = await fetch('../Booking/api.php?action=get_today_count');
            const data = await response.json();
            
            if (data.success) {
                this.badges.booking = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading booking badges:', error);
        }
    }
    
    async loadInmateBadges() {
        try {
            const response = await fetch('../InmateManagement/api.php?action=get_pending_count');
            const data = await response.json();
            
            if (data.success) {
                this.badges.inmate = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading inmate badges:', error);
        }
    }
    
    async loadSentenceBadges() {
        try {
            const response = await fetch('../SentenceTracking/api.php?action=get_upcoming_releases');
            const data = await response.json();
            
            if (data.success) {
                this.badges.sentence = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading sentence badges:', error);
        }
    }
    
    async loadCellBadges() {
        try {
            const response = await fetch('../CellManagement/api.php?action=get_maintenance_needed');
            const data = await response.json();
            
            if (data.success) {
                this.badges.cell = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading cell badges:', error);
        }
    }
    
    async loadVisitorBadges() {
        try {
            const response = await fetch('../VisitorManagement/api.php?action=get_pending_approvals');
            const data = await response.json();
            
            if (data.success) {
                this.badges.visitor = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading visitor badges:', error);
        }
    }
    
    async loadEventBadges() {
        try {
            const response = await fetch('../EventManagement/api.php?action=get_today_events');
            const data = await response.json();
            
            if (data.success) {
                this.badges.event = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading event badges:', error);
        }
    }
    
    async loadStaffBadges() {
        try {
            const response = await fetch('../StaffManagement/api.php?action=get_attendance_issues');
            const data = await response.json();
            
            if (data.success) {
                this.badges.staff = data.count || 0;
            }
        } catch (error) {
            console.error('Error loading staff badges:', error);
        }
    }
    
    updateAllBadges() {
        // Update each badge
        Object.keys(this.badges).forEach(key => {
            this.updateBadge(key, this.badges[key]);
        });
    }
    
    updateBadge(type, count) {
        const badgeElement = document.getElementById(`${type}-badge`);
        if (badgeElement) {
            if (count > 0) {
                badgeElement.textContent = count > 99 ? '99+' : count;
                badgeElement.style.display = 'inline-block';
            } else {
                badgeElement.style.display = 'none';
            }
        }
    }
    
    setupResponsive() {
        // Initialize responsive behavior
        this.handleResize();
        
        // Restore collapsed state on desktop
        if (!this.isMobile) {
            const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            this.isCollapsed = collapsed;
            
            if (collapsed) {
                this.sidebar.classList.add('collapsed');
                document.body.classList.add('sidebar-collapsed');
                if (this.mainContent) {
                    this.mainContent.style.marginLeft = '0';
                }
            } else {
                this.sidebar.classList.remove('collapsed');
                document.body.classList.remove('sidebar-collapsed');
                if (this.mainContent) {
                    this.mainContent.style.marginLeft = '280px';
                }
            }
        }
    }
    
    showError(message) {
        // Create error toast
        const toast = document.createElement('div');
        toast.className = 'error-toast';
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #e74c3c;
            color: white;
            padding: 12px 20px;
            border-radius: 4px;
            z-index: 10000;
            animation: slideInRight 0.3s ease;
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }
    
    // Public methods for external use
    refreshBadges() {
        this.loadBadgeData();
    }
    
    setBadge(type, count) {
        this.badges[type] = count;
        this.updateBadge(type, count);
    }
    
    getBadge(type) {
        return this.badges[type] || 0;
    }
    
    // Handle navigation clicks
    handleNavigation(e, link) {
        const href = link.getAttribute('data-page');
        if (!href || href === '#') return;
        
        e.preventDefault();
        e.stopPropagation();
        console.log('Navigation clicked:', href);

        if (window.dashboardManager && typeof window.dashboardManager.loadPage === 'function') {
            console.log('Using dashboard manager to load:', href);
            window.dashboardManager.loadPage(href);
        } else if (typeof window.loadPage === 'function') {
            console.log('Using window.loadPage to load:', href);
            window.loadPage(href);
        } else {
            // Fallback: try to load content directly into main-content
            console.warn('No dashboard manager available, trying direct content load...');
            const mainContent = document.getElementById('main-content');
            if (mainContent) {
                fetch(href)
                    .then(response => response.text())
                    .then(html => {
                        mainContent.innerHTML = html;
                        console.log('✅ Content loaded directly');
                    })
                    .catch(error => {
                        console.error('❌ Direct content load failed:', error);
                        this.showError('Failed to load page. Please refresh and try again.');
                    });
            } else {
                console.error('Main content area not found, preventing navigation');
                this.showError('System navigation not available. Please refresh the page.');
            }
        }
        // Update active state and close sidebar on mobile
        this.updateActiveState(link);
        if (this.isMobile) { this.closeSidebar(); }
    }
    
    destroy() {
        // Clean up event listeners
        if (this.toggleBtn) {
            this.toggleBtn.removeEventListener('click', this.toggleSidebar);
        }
        
        if (this.closeBtn) {
            this.closeBtn.removeEventListener('click', this.closeSidebar);
        }
        
        this.navLinks.forEach(link => {
            link.removeEventListener('click', this.handleNavigation);
        });
        
        window.removeEventListener('resize', this.handleResize);
        document.removeEventListener('click', this.handleOutsideClick);
        document.removeEventListener('keydown', this.handleKeyboard);
    }
}

// Initialize sidebar when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.enhancedSidebar = new EnhancedSidebar();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = EnhancedSidebar;
}
