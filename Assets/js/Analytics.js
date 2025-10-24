/**
 * Analytics and Report Generation Module
 * Modern, responsive analytics dashboard with Chart.js integration
 */

if (typeof window.AnalyticsDashboard !== 'undefined') {
    console.warn('AnalyticsDashboard already defined — skipping Analytics.js to avoid duplicate declaration');
} else {

class AnalyticsDashboard {
    constructor() {
        this.charts = {};
        this.currentSection = 'overview';
        this.data = {};
        this.filters = {
            dateRange: 30,
            facility: ''
        };
        this.isInitialized = false;
    }

    static getInstance() {
        if (!window.analyticsDashboard) {
            window.analyticsDashboard = new AnalyticsDashboard();
        }
        return window.analyticsDashboard;
    }
    
    init() {
        console.log('Analytics Dashboard initialized');
        this.setupEventListeners();
        this.loadInitialData();
        this.setupAutoRefresh();
    }
    
    setupEventListeners() {
        // Navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const section = item.dataset.section;
                this.switchSection(section);
            });
        });
        
        // Header controls
        document.getElementById('refresh-data')?.addEventListener('click', () => this.refreshData());
        document.getElementById('export-all')?.addEventListener('click', () => this.exportAllReports());
        document.getElementById('date-range')?.addEventListener('change', (e) => {
            this.filters.dateRange = parseInt(e.target.value);
            this.refreshData();
        });
        document.getElementById('facility-filter')?.addEventListener('change', (e) => {
            this.filters.facility = e.target.value;
            this.refreshData();
        });
        
        // Chart controls
        document.querySelectorAll('.chart-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleChartToggle(e.target));
        });
        
        // Table actions
        document.querySelectorAll('[id$="-search"]').forEach(input => {
            input.addEventListener('input', (e) => this.handleSearch(e.target));
        });
        
        // Filter buttons
        document.querySelectorAll('[id$="-filter"]').forEach(btn => {
            btn.addEventListener('click', (e) => this.showFilterModal(e.target.id));
        });
        
        // Export buttons
        document.querySelectorAll('[id$="-export"]').forEach(btn => {
            btn.addEventListener('click', (e) => this.exportSectionData(e.target.id));
        });
        
        // Add buttons
        document.querySelectorAll('[id^="add-"]').forEach(btn => {
            btn.addEventListener('click', (e) => this.showAddModal(e.target.id));
        });
        
        // Report generation
        document.querySelectorAll('[data-report]').forEach(btn => {
            btn.addEventListener('click', (e) => this.generateReport(e.target));
        });
    }
    
    async switchSection(section) {
        console.log('Switching to section:', section);
        
        try {
            // Update navigation state
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            const activeNav = document.querySelector(`[data-section="${section}"]`);
            if (activeNav) {
                activeNav.classList.add('active');
                console.log('Navigation updated');
            }
            
            // Hide all sections first
            document.querySelectorAll('.analytics-section').forEach(sec => {
                sec.classList.remove('active');
                sec.style.display = 'none';
            });
            
            // Load section content if needed
            await this.loadSectionContent(section);
        } catch (error) {
            console.error('Error switching section:', error);
            // Continue to attempt to show the section even if loading failed
        }

        // Show and activate new section
        const targetSection = document.getElementById(`${section}-section`);
        if (targetSection) {
            targetSection.style.display = 'block';
            // Force reflow
            void targetSection.offsetWidth;
            targetSection.classList.add('active');
        }
        
        // Update header with transition
        await this.updateSectionHeader(section);
        
        // Load and render section data
        await this.loadSectionData(section);
        
        // Update current section
        this.currentSection = section;
        
        // Ensure all interactive elements are properly bound
        this.bindSectionInteractions(section);
    }

    // Placeholder for loading section content. In some setups the HTML for
    // sections is already present in the page; this method allows async
    // loading if required. Returning immediately is safe and idempotent.
    async loadSectionContent(section) {
        // If you have an endpoint to fetch section fragments, implement it here.
        return;
    }
    
    bindSectionInteractions(section) {
        // Rebind all interactive elements in the current section
        const currentSection = document.getElementById(`${section}-section`);
        if (!currentSection) return;
        
        // Bind click handlers
        currentSection.querySelectorAll('button, a').forEach(element => {
            const existingHandler = element._clickHandler;
            if (existingHandler) {
                element.removeEventListener('click', existingHandler);
            }
            
            const newHandler = (e) => {
                e.preventDefault();
                const action = element.dataset.action;
                if (action) {
                    this.handleAction(action, element);
                }
            };
            
            element._clickHandler = newHandler;
            element.addEventListener('click', newHandler);
        });
        
        // Bind form inputs
        currentSection.querySelectorAll('input, select').forEach(element => {
            const existingHandler = element._inputHandler;
            if (existingHandler) {
                element.removeEventListener('input', existingHandler);
                element.removeEventListener('change', existingHandler);
            }
            
            const newHandler = (e) => {
                const action = element.dataset.action;
                if (action) {
                    this.handleAction(action, element);
                }
            };
            
            element._inputHandler = newHandler;
            element.addEventListener('input', newHandler);
            element.addEventListener('change', newHandler);
        });
    }

    // Generic action handler for bound elements. Implement specific actions
    // as needed (open modals, navigate, perform inline edits, etc.).
    handleAction(action, element) {
        console.log('handleAction called:', action, element);
        switch (action) {
            case 'refresh':
                this.refreshData();
                break;
            case 'export':
                this.exportAllReports();
                break;
            default:
                // No-op; useful to add custom handlers
                break;
        }
    }
    
    updateSectionHeader(section) {
        const titles = {
            'overview': 'Analytics Overview',
            'inmate-population': 'Inmate Population Analytics',
            'prison-crime': 'Prison Crime Analytics',
            'health-trends': 'Health Condition Trends Analytics',
            'visitation-trends': 'Visitation Trends Analytics',
            'report-generation': 'Generation of Analytic Report'
        };
        
        const descriptions = {
            'overview': 'Comprehensive analytics and reporting for jail management',
            'inmate-population': 'Analysis of inmate demographics, population trends, and distribution patterns',
            'prison-crime': 'Detailed analysis of crime patterns, types, and trends within the facility',
            'health-trends': 'Medical conditions analysis, health compliance trends, and treatment effectiveness',
            'visitation-trends': 'Visitor patterns, frequency analysis, and visitation trends within the facility',
            'report-generation': 'Generate comprehensive reports in multiple formats for all analytics modules'
        };
        
        document.getElementById('section-title').textContent = titles[section];
        document.getElementById('section-description').textContent = descriptions[section];
    }
    
    async loadInitialData() {
        this.showLoading(true);
        
        try {
            // Load overview data
            await this.loadOverviewData();
            
            // Load current section data
            await this.loadSectionData(this.currentSection);
            
            console.log('All data loaded successfully');
        } catch (error) {
            console.error('Error loading data:', error);
            this.showError('Failed to load analytics data. Please try again.');
        } finally {
            this.showLoading(false);
        }
    }
    
    async loadOverviewData() {
        // Simulate API call with mock data
        const overviewData = {
            totalInmates: 1247,
            totalCrimes: 89,
            healthAlerts: 23,
            totalVisitors: 3456
        };
        
        // Update overview cards
        document.getElementById('total-inmates').textContent = overviewData.totalInmates.toLocaleString();
        document.getElementById('total-crimes').textContent = overviewData.totalCrimes.toLocaleString();
        document.getElementById('health-alerts').textContent = overviewData.healthAlerts.toLocaleString();
        document.getElementById('total-visitors').textContent = overviewData.totalVisitors.toLocaleString();
    }
    
    async loadSectionData(section) {
        switch (section) {
            case 'inmate-population':
                await this.loadInmatePopulationData();
                break;
            case 'prison-crime':
                await this.loadPrisonCrimeData();
                break;
            case 'health-trends':
                await this.loadHealthTrendsData();
                break;
            case 'visitation-trends':
                await this.loadVisitationTrendsData();
                break;
            case 'report-generation':
                await this.loadReportGenerationData();
                break;
        }
    }
    
    async loadInmatePopulationData() {
        // Create population trends chart
        this.createPopulationTrendsChart();
        
        // Create demographics chart
        this.createDemographicsChart();
        
        // Load table data
        this.loadInmateTableData();
    }
    
    createPopulationTrendsChart() {
        const ctx = document.getElementById('population-trends-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Inmate Population',
                data: [1200, 1250, 1300, 1280, 1320, 1350, 1380, 1400, 1420, 1450, 1470, 1500],
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Capacity',
                data: [1500, 1500, 1500, 1500, 1500, 1500, 1500, 1500, 1500, 1500, 1500, 1500],
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        this.createChart(ctx, 'line', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e2e8f0'
                    }
                },
                x: {
                    grid: {
                        color: '#e2e8f0'
                    }
                }
            }
        });
    }
    
    createDemographicsChart() {
        const ctx = document.getElementById('demographics-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Male', 'Female', 'Other'],
            datasets: [{
                data: [75, 20, 5],
                backgroundColor: [
                    '#2563eb',
                    '#10b981',
                    '#f59e0b'
                ],
                borderWidth: 0
            }]
        };
        
        this.createChart(ctx, 'doughnut', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        });
    }
    
    async loadPrisonCrimeData() {
        // Create crime types chart
        this.createCrimeTypesChart();
        
        // Create crime trends chart
        this.createCrimeTrendsChart();
        
        // Load table data
        this.loadCrimeTableData();
    }
    
    createCrimeTypesChart() {
        const ctx = document.getElementById('crime-types-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Assault', 'Theft', 'Drug Possession', 'Fraud', 'Other'],
            datasets: [{
                data: [35, 25, 20, 15, 5],
                backgroundColor: [
                    '#ef4444',
                    '#f59e0b',
                    '#10b981',
                    '#06b6d4',
                    '#8b5cf6'
                ],
                borderWidth: 0
            }]
        };
        
        this.createChart(ctx, 'pie', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        });
    }
    
    createCrimeTrendsChart() {
        const ctx = document.getElementById('crime-trends-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Crime Incidents',
                data: [12, 15, 8, 20, 18, 25, 22, 19, 16, 14, 17, 21],
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        this.createChart(ctx, 'line', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e2e8f0'
                    }
                },
                x: {
                    grid: {
                        color: '#e2e8f0'
                    }
                }
            }
        });
    }
    
    async loadHealthTrendsData() {
        // Create medical conditions chart
        this.createMedicalConditionsChart();
        
        // Create health trends chart
        this.createHealthTrendsChart();
        
        // Load table data
        this.loadMedicalTableData();
    }
    
    createMedicalConditionsChart() {
        const ctx = document.getElementById('medical-conditions-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Diabetes', 'Hypertension', 'Mental Health', 'Respiratory', 'Other'],
            datasets: [{
                data: [30, 25, 20, 15, 10],
                backgroundColor: [
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#06b6d4',
                    '#8b5cf6'
                ],
                borderWidth: 0
            }]
        };
        
        this.createChart(ctx, 'doughnut', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        });
    }
    
    createHealthTrendsChart() {
        const ctx = document.getElementById('health-trends-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Medical Consultations',
                data: [45, 52, 38, 65, 58, 72, 68, 61, 55, 48, 59, 66],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        this.createChart(ctx, 'line', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e2e8f0'
                    }
                },
                x: {
                    grid: {
                        color: '#e2e8f0'
                    }
                }
            }
        });
    }
    
    async loadVisitationTrendsData() {
        // Create visitor patterns chart
        this.createVisitorPatternsChart();
        
        // Create visitation trends chart
        this.createVisitationTrendsChart();
        
        // Load table data
        this.loadVisitorTableData();
    }
    
    createVisitorPatternsChart() {
        const ctx = document.getElementById('visitor-patterns-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Family', 'Legal', 'Religious', 'Medical', 'Other'],
            datasets: [{
                data: [60, 20, 10, 5, 5],
                backgroundColor: [
                    '#2563eb',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6'
                ],
                borderWidth: 0
            }]
        };
        
        this.createChart(ctx, 'pie', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        });
    }
    
    createVisitationTrendsChart() {
        const ctx = document.getElementById('visitation-trends-chart');
        if (!ctx) return;
        
        const data = {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Daily Visitors',
                data: [120, 150, 180, 200, 160, 80, 60],
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        this.createChart(ctx, 'line', data, {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e2e8f0'
                    }
                },
                x: {
                    grid: {
                        color: '#e2e8f0'
                    }
                }
            }
        });
    }
    
    async loadReportGenerationData() {
        // Report generation data is static, no charts needed
        console.log('Report generation section loaded');
    }
    
    // Table data loading methods
    loadInmateTableData() {
        const tbody = document.getElementById('inmate-table-body');
        if (!tbody) return;
        
        const mockData = [
            { id: 'I001', name: 'John Smith', age: 35, gender: 'Male', crime: 'Theft', status: 'Active' },
            { id: 'I002', name: 'Sarah Johnson', age: 28, gender: 'Female', crime: 'Fraud', status: 'Active' },
            { id: 'I003', name: 'Mike Davis', age: 42, gender: 'Male', crime: 'Assault', status: 'Sentenced' },
            { id: 'I004', name: 'Emily Brown', age: 31, gender: 'Female', crime: 'Drug Possession', status: 'Active' },
            { id: 'I005', name: 'David Wilson', age: 39, gender: 'Male', crime: 'Theft', status: 'Awaiting Trial' }
        ];
        
        tbody.innerHTML = mockData.map(item => `
            <tr>
                <td>${item.id}</td>
                <td>${item.name}</td>
                <td>${item.age}</td>
                <td>${item.gender}</td>
                <td>${item.crime}</td>
                <td><span class="status-badge status-${item.status.toLowerCase()}">${item.status}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
    
    loadCrimeTableData() {
        const tbody = document.getElementById('crime-table-body');
        if (!tbody) return;
        
        const mockData = [
            { id: 'C001', type: 'Assault', severity: 'High', date: '2024-01-15', location: 'Block A', status: 'Under Investigation' },
            { id: 'C002', type: 'Theft', severity: 'Medium', date: '2024-01-14', location: 'Block B', status: 'Resolved' },
            { id: 'C003', type: 'Drug Possession', severity: 'High', date: '2024-01-13', location: 'Block C', status: 'Under Investigation' },
            { id: 'C004', type: 'Fraud', severity: 'Low', date: '2024-01-12', location: 'Block A', status: 'Resolved' },
            { id: 'C005', type: 'Assault', severity: 'Medium', date: '2024-01-11', location: 'Block D', status: 'Under Investigation' }
        ];
        
        tbody.innerHTML = mockData.map(item => `
            <tr>
                <td>${item.id}</td>
                <td>${item.type}</td>
                <td><span class="severity-badge severity-${item.severity.toLowerCase()}">${item.severity}</span></td>
                <td>${item.date}</td>
                <td>${item.location}</td>
                <td><span class="status-badge status-${item.status.toLowerCase().replace(' ', '-')}">${item.status}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
    
    loadMedicalTableData() {
        const tbody = document.getElementById('medical-table-body');
        if (!tbody) return;
        
        const mockData = [
            { id: 'M001', inmate: 'John Smith', condition: 'Diabetes', date: '2024-01-15', treatment: 'Insulin', status: 'Ongoing' },
            { id: 'M002', inmate: 'Sarah Johnson', condition: 'Hypertension', date: '2024-01-14', treatment: 'Medication', status: 'Stable' },
            { id: 'M003', inmate: 'Mike Davis', condition: 'Mental Health', date: '2024-01-13', treatment: 'Counseling', status: 'Ongoing' },
            { id: 'M004', inmate: 'Emily Brown', condition: 'Respiratory', date: '2024-01-12', treatment: 'Inhaler', status: 'Stable' },
            { id: 'M005', inmate: 'David Wilson', condition: 'Diabetes', date: '2024-01-11', treatment: 'Insulin', status: 'Ongoing' }
        ];
        
        tbody.innerHTML = mockData.map(item => `
            <tr>
                <td>${item.id}</td>
                <td>${item.inmate}</td>
                <td>${item.condition}</td>
                <td>${item.date}</td>
                <td>${item.treatment}</td>
                <td><span class="status-badge status-${item.status.toLowerCase()}">${item.status}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
    
    loadVisitorTableData() {
        const tbody = document.getElementById('visitor-table-body');
        if (!tbody) return;
        
        const mockData = [
            { id: 'V001', visitor: 'Jane Smith', inmate: 'John Smith', relationship: 'Wife', date: '2024-01-15', duration: '2 hours' },
            { id: 'V002', visitor: 'Robert Johnson', inmate: 'Sarah Johnson', relationship: 'Father', date: '2024-01-14', duration: '1.5 hours' },
            { id: 'V003', visitor: 'Lisa Davis', inmate: 'Mike Davis', relationship: 'Sister', date: '2024-01-13', duration: '1 hour' },
            { id: 'V004', visitor: 'Tom Brown', inmate: 'Emily Brown', relationship: 'Brother', date: '2024-01-12', duration: '2.5 hours' },
            { id: 'V005', visitor: 'Mary Wilson', inmate: 'David Wilson', relationship: 'Mother', date: '2024-01-11', duration: '1 hour' }
        ];
        
        tbody.innerHTML = mockData.map(item => `
            <tr>
                <td>${item.id}</td>
                <td>${item.visitor}</td>
                <td>${item.inmate}</td>
                <td>${item.relationship}</td>
                <td>${item.date}</td>
                <td>${item.duration}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
    
    // Chart creation method
    createChart(ctx, type, data, options) {
        // Destroy existing chart if it exists
        if (this.charts[ctx.id]) {
            this.charts[ctx.id].destroy();
        }
        
        this.charts[ctx.id] = new Chart(ctx, {
            type: type,
            data: data,
            options: options
        });
    }
    
    // Event handlers
    handleChartToggle(button) {
        const chartContainer = button.closest('.chart-card');
        const buttons = chartContainer.querySelectorAll('.chart-btn');
        
        buttons.forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');
        
        // Here you would switch chart data based on the button
        console.log('Chart toggled to:', button.dataset.chart);
    }
    
    handleSearch(input) {
        const query = input.value.toLowerCase();
        const tableId = input.id.replace('-search', '-table-body');
        const tbody = document.getElementById(tableId);
        
        if (!tbody) return;
        
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    }
    
    showFilterModal(filterId) {
        // Implement filter modal functionality
        console.log('Show filter modal for:', filterId);
        this.showNotification('Filter functionality would be implemented here', 'info');
    }
    
    exportSectionData(exportId) {
        const section = exportId.replace('-export', '');
        console.log('Export data for section:', section);
        this.showNotification(`Exporting ${section} data...`, 'success');
    }
    
    showAddModal(addId) {
        const section = addId.replace('add-', '');
        console.log('Show add modal for:', section);
        this.showNotification(`Add ${section} functionality would be implemented here`, 'info');
    }
    
    async generateReport(button) {
        const reportType = button.dataset.report;
        const format = button.dataset.format;
        
        console.log(`Generating ${reportType} report in ${format} format`);
        
        this.showLoading(true);
        
        try {
            // Simulate report generation
            await new Promise(resolve => setTimeout(resolve, 2000));
            
            this.showNotification(`${reportType} report generated successfully in ${format.toUpperCase()} format`, 'success');
        } catch (error) {
            this.showNotification('Failed to generate report. Please try again.', 'error');
        } finally {
            this.showLoading(false);
        }
    }
    
    async refreshData() {
        this.showLoading(true);
        
        try {
            await this.loadInitialData();
            console.log('Data refreshed successfully');
        } catch (error) {
            console.error('Error refreshing data:', error);
            this.showError('Failed to refresh data. Please try again.');
        } finally {
            this.showLoading(false);
        }
    }
    
    async exportAllReports() {
        console.log('Exporting all reports...');
        this.showNotification('Exporting all reports...', 'info');
    }
    
    setupAutoRefresh() {
        // Auto-refresh every 5 minutes
        setInterval(() => {
            console.log('Auto-refreshing data...');
            this.refreshData();
        }, 300000);
    }
    
    // Utility methods
    showLoading(show) {
        const overlay = document.getElementById('loading-overlay');
        if (overlay) {
            overlay.classList.toggle('active', show);
        }
    }
    
    showError(message) {
        this.showNotification(message, 'error');
    }
    
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            color: white;
            font-weight: 500;
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            max-width: 400px;
        `;
        
        const colors = {
            success: '#10b981',
            error: '#ef4444',
            info: '#06b6d4',
            warning: '#f59e0b'
        };
        
        notification.style.background = colors[type] || colors.info;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => {
                if (document.body.contains(notification)) {
                    document.body.removeChild(notification);
                }
            }, 300);
        }, 5000);
    }
    
    // Cleanup
    destroy() {
        // Destroy all charts
        Object.values(this.charts).forEach(chart => {
            if (chart && typeof chart.destroy === 'function') {
                chart.destroy();
            }
        });
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Only create an instance if one does not already exist. This avoids
    // overwriting an instance created elsewhere (for example, by an inline
    // initializer that also calls init()).
    if (!window.analyticsDashboard || !(window.analyticsDashboard instanceof AnalyticsDashboard)) {
        window.analyticsDashboard = new AnalyticsDashboard();
    } else {
        console.log('analytics.js: analyticsDashboard instance already exists; preserving it');
    }
});

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .status-active {
        background: #dcfce7;
        color: #166534;
    }
    
    .status-sentenced {
        background: #fef3c7;
        color: #92400e;
    }
    
    .status-awaiting-trial {
        background: #dbeafe;
        color: #1e40af;
    }
    
    .status-resolved {
        background: #dcfce7;
        color: #166534;
    }
    
    .status-under-investigation {
        background: #fef3c7;
        color: #92400e;
    }
    
    .status-ongoing {
        background: #dbeafe;
        color: #1e40af;
    }
    
    .status-stable {
        background: #dcfce7;
        color: #166534;
    }
    
    .severity-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .severity-high {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .severity-medium {
        background: #fef3c7;
        color: #92400e;
    }
    
    .severity-low {
        background: #dcfce7;
        color: #166534;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .btn-icon {
        background: none;
        border: none;
        color: var(--text-secondary);
        cursor: pointer;
        padding: 0.25rem;
        border-radius: 0.25rem;
        transition: var(--transition);
    }
    
    .btn-icon:hover {
        background: var(--bg-tertiary);
        color: var(--text-primary);
    }
`;
document.head.appendChild(style);
}
