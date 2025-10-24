// Analytics Core Functionality
document.addEventListener('DOMContentLoaded', function() {
    // If the class-based AnalyticsDashboard (analytics.js) is present,
    // prefer it as the single source of truth to avoid duplicate/Conflicting
    // dashboard instances and event bindings. Exit early so analytics.js
    // can initialise the class-based dashboard.
    if (typeof AnalyticsDashboard === 'function') {
        console.log('analytics-core: AnalyticsDashboard class detected — skipping core dashboard creation');
        return;
    }

    const dashboard = {
        currentSection: 'overview',
        
        init: function() {
            this.setupEventListeners();
            this.loadInitialSection();
            console.log('Analytics Core initialized');
        },
        
        setupEventListeners: function() {
            // Sidebar navigation
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    const section = item.dataset.section;
                    console.log('Navigation clicked:', section);
                    this.switchSection(section);
                });
            });
            
            // Mobile menu toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            const closeSidebar = document.getElementById('closeSidebar');
            const sidebar = document.querySelector('.analytics-sidebar');
            
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', () => {
                    console.log('Toggle sidebar');
                    sidebar.classList.toggle('active');
                });
            }
            
            if (closeSidebar && sidebar) {
                closeSidebar.addEventListener('click', () => {
                    console.log('Close sidebar');
                    sidebar.classList.remove('active');
                });
            }
            
            // Filter controls
            document.getElementById('date-range')?.addEventListener('change', (e) => {
                console.log('Date range changed:', e.target.value);
                this.refreshData();
            });
            
            document.getElementById('facility-filter')?.addEventListener('change', (e) => {
                console.log('Facility filter changed:', e.target.value);
                this.refreshData();
            });
        },
        
        switchSection: function(section) {
            console.log('Switching to section:', section);
            
            // Update navigation
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            const activeNav = document.querySelector(`[data-section="${section}"]`);
            if (activeNav) {
                activeNav.classList.add('active');
            }
            
            // Hide all sections
            document.querySelectorAll('.analytics-section').forEach(sec => {
                sec.classList.remove('active');
                sec.style.display = 'none';
            });
            
            // Show target section
            const targetSection = document.getElementById(`${section}-section`);
            if (targetSection) {
                targetSection.style.display = 'block';
                // Force reflow
                void targetSection.offsetWidth;
                targetSection.classList.add('active');
                
                // Load section data
                this.loadSectionData(section);
            }
            
            // Close mobile sidebar
            if (window.innerWidth <= 1024) {
                const sidebar = document.querySelector('.analytics-sidebar');
                if (sidebar) {
                    sidebar.classList.remove('active');
                }
            }
            
            this.currentSection = section;
        },
        
        loadSectionData: function(section) {
            const params = new URLSearchParams({
                action: `get_${section.replace('-', '_')}`,
                date_range: document.getElementById('date-range')?.value || '30',
                facility: document.getElementById('facility-filter')?.value || ''
            });
            
            console.log('Loading data for section:', section);
            
            fetch(`Analytics/api.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.updateSectionContent(section, data.data);
                        console.log('Section data loaded successfully');
                    } else {
                        console.error('Error loading section data:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Failed to load section data:', error);
                });
        },
        
        updateSectionContent: function(section, data) {
            const sectionElement = document.getElementById(`${section}-section`);
            if (!sectionElement) return;
            
            // Update section content based on data
            switch (section) {
                case 'overview':
                    this.updateOverviewContent(data);
                    break;
                case 'inmate-population':
                    this.updatePopulationContent(data);
                    break;
                // Add other section updates as needed
            }
        },
        
        refreshData: function() {
            if (this.currentSection) {
                this.loadSectionData(this.currentSection);
            }
        },
        
        loadInitialSection: function() {
            this.switchSection('overview');
        }
    };
    
    // Initialize dashboard
    dashboard.init();

    // Make dashboard accessible globally
    window.analyticsDashboard = dashboard;
});