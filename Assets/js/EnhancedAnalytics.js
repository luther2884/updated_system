/**
 * Enhanced Analytics System for Jail Management
 * Provides comprehensive analytics and reporting functionality
 */

class EnhancedAnalytics {
    constructor() {
        this.charts = {};
        this.data = {};
        this.filters = {
            dateFrom: null,
            dateTo: null,
            facility: null,
            department: null
        };
        
        this.init();
    }
    
    init() {
        console.log("Enhanced Analytics initialized");
        this.setupEventListeners();
        this.injectModalMarkup();
        this.loadAnalytics();
        this.initializeCharts();
    }

    injectModalMarkup() {
        // Avoid duplicate injection
        if (document.getElementById('ea-modal-root')) return;

        const wrapper = document.createElement('div');
        wrapper.id = 'ea-modal-root';
        wrapper.innerHTML = `
            <style>
                #ea-modal-root .ea-modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 9999; }
                #ea-modal-root .ea-modal { background: white; padding: 20px; border-radius: 8px; width: 90%; max-width: 420px; box-shadow: 0 8px 24px rgba(0,0,0,0.2); }
                #ea-modal-root .ea-modal h3 { margin: 0 0 10px 0; }
                #ea-modal-root .ea-modal .ea-actions { display:flex; gap:10px; justify-content: flex-end; margin-top:15px; }
                #ea-modal-root .ea-spinner { display:none; position: fixed; inset:0; background: rgba(255,255,255,0.6); z-index:10000; align-items:center; justify-content:center; }
                #ea-modal-root .ea-spinner.show { display:flex; }
                #ea-modal-root .ea-spinner .dot { width:48px; height:48px; border-radius:50%; border:6px solid #eee; border-top-color:#667eea; animation: ea-spin 1s linear infinite; }
                @keyframes ea-spin { to { transform: rotate(360deg); } }
            </style>
            <div class="ea-spinner" id="ea-spinner"><div class="dot"></div></div>
            <div class="ea-modal-overlay" id="ea-modal" style="display:none;">
                <div class="ea-modal" role="dialog" aria-modal="true">
                    <h3 id="ea-modal-title">Confirm</h3>
                    <div id="ea-modal-body">Are you sure?</div>
                    <div class="ea-actions">
                        <button id="ea-modal-cancel" class="btn-secondary">Cancel</button>
                        <button id="ea-modal-confirm" class="btn-primary">Proceed</button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(wrapper);

        // Bind modal actions
        const modal = document.getElementById('ea-modal');
        const btnCancel = document.getElementById('ea-modal-cancel');
        const btnConfirm = document.getElementById('ea-modal-confirm');
        if (btnCancel) btnCancel.addEventListener('click', () => { modal.style.display = 'none'; });
        if (btnConfirm) btnConfirm.addEventListener('click', () => {
            modal.dataset.confirmed = 'true';
            modal.style.display = 'none';
        });
    }

    async showConfirm(title, message) {
        // Return true/false based on user's choice
        try {
            const modal = document.getElementById('ea-modal');
            const titleEl = document.getElementById('ea-modal-title');
            const bodyEl = document.getElementById('ea-modal-body');
            if (!modal || !titleEl || !bodyEl) {
                // Fallback
                return confirm(message || title);
            }

            modal.dataset.confirmed = 'false';
            titleEl.textContent = title || 'Confirm';
            bodyEl.textContent = message || '';
            modal.style.display = 'flex';

            // Wait for user action
            return await new Promise(resolve => {
                const interval = setInterval(() => {
                    if (modal.dataset.confirmed === 'true') { clearInterval(interval); resolve(true); }
                    if (modal.style.display === 'none' && modal.dataset.confirmed !== 'true') { clearInterval(interval); resolve(false); }
                }, 150);
            });
        } catch (e) {
            return confirm(message || title);
        }
    }

    showSpinner(show = true) {
        const spinner = document.getElementById('ea-spinner');
        if (!spinner) return;
        if (show) spinner.classList.add('show'); else spinner.classList.remove('show');
    }
    
    setupEventListeners() {
        // Date range picker
        const dateFrom = document.getElementById('date-from');
        const dateTo = document.getElementById('date-to');
        
        if (dateFrom && dateTo) {
            dateFrom.addEventListener('change', () => this.updateFilters());
            dateTo.addEventListener('change', () => this.updateFilters());
        }

        // Refresh button
        const refreshBtn = document.getElementById('refresh-analytics');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.loadAnalytics());
        }

        // Export buttons
        const exportPdfBtn = document.getElementById('export-pdf');
        const exportExcelBtn = document.getElementById('export-excel');
        
        if (exportPdfBtn) {
            exportPdfBtn.addEventListener('click', () => this.exportToPDF());
        }
        
        if (exportExcelBtn) {
            exportExcelBtn.addEventListener('click', () => this.exportToExcel());
        }
        
        // Filter controls
        const facilityFilter = document.getElementById('facility-filter');
        const departmentFilter = document.getElementById('department-filter');
        
        if (facilityFilter) {
            facilityFilter.addEventListener('change', () => this.updateFilters());
        }
        
        if (departmentFilter) {
            departmentFilter.addEventListener('change', () => this.updateFilters());
        }
    }
    
    async loadAnalytics() {
        try {
            console.log("Loading analytics data...");
            
            // Show loading state
            this.showLoading();
            
            // Load all analytics data
            await Promise.all([
                this.loadDashboardStats(),
                this.loadInmateAnalytics(),
                this.loadStaffAnalytics(),
                this.loadVisitorAnalytics(),
                this.loadEventAnalytics(),
                this.loadSecurityAnalytics(),
                this.loadMedicalAnalytics()
            ]);
            
            // Update all charts
            this.updateAllCharts();
            
            // Hide loading state
            this.hideLoading();
            
        } catch (error) {
            console.error('Error loading analytics:', error);
            this.showError('Failed to load analytics data');
        }
    }
    
    async loadDashboardStats() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_dashboard_stats');
            const data = await response.json();
            
            if (data.success) {
                this.data.dashboard = data.stats;
                this.updateDashboardStats();
            }
        } catch (error) {
            console.error('Error loading dashboard stats:', error);
        }
    }
    
    async loadInmateAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_inmate_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.inmates = data.analytics;
            }
        } catch (error) {
            console.error('Error loading inmate analytics:', error);
        }
    }
    
    async loadStaffAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_staff_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.staff = data.analytics;
            }
        } catch (error) {
            console.error('Error loading staff analytics:', error);
        }
    }
    
    async loadVisitorAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_visitor_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.visitors = data.analytics;
            }
        } catch (error) {
            console.error('Error loading visitor analytics:', error);
        }
    }
    
    async loadEventAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_event_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.events = data.analytics;
            }
        } catch (error) {
            console.error('Error loading event analytics:', error);
        }
    }
    
    async loadSecurityAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_security_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.security = data.analytics;
            }
        } catch (error) {
            console.error('Error loading security analytics:', error);
        }
    }
    
    async loadMedicalAnalytics() {
        try {
            const response = await fetch('../Analytics/api.php?action=get_medical_analytics');
            const data = await response.json();
            
            if (data.success) {
                this.data.medical = data.analytics;
            }
        } catch (error) {
            console.error('Error loading medical analytics:', error);
        }
    }
    
    updateDashboardStats() {
        const stats = this.data.dashboard;
        
        // Update stat cards
        this.updateStatCard('stat-total-inmates', stats.total_inmates || 0);
        this.updateStatCard('stat-total-staff', stats.total_staff || 0);
        this.updateStatCard('stat-total-cells', stats.total_cells || 0);
        this.updateStatCard('stat-upcoming-events', stats.upcoming_events || 0);
        this.updateStatCard('stat-occupancy-rate', (stats.occupancy_rate || 0) + '%');
        this.updateStatCard('stat-average-stay', (stats.average_stay || 0) + ' days');
        this.updateStatCard('stat-todays-visitors', stats.todays_visitors || 0);
        this.updateStatCard('stat-todays-bookings', stats.todays_bookings || 0);
    }
    
    updateStatCard(elementId, value) {
        const element = document.getElementById(elementId);
        if (element) {
            // Animate the number change
            this.animateNumber(element, parseInt(element.textContent) || 0, parseInt(value) || 0);
        }
    }
    
    animateNumber(element, start, end) {
        const duration = 1000;
        const startTime = performance.now();
        
        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const current = Math.round(start + (end - start) * progress);
            element.textContent = current;
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }
    
    initializeCharts() {
        // Initialize Chart.js if available
        if (typeof Chart !== 'undefined') {
            this.initializeChartJS();
        } else {
            console.warn('Chart.js not loaded, using fallback charts');
            this.initializeFallbackCharts();
        }
    }
    
    initializeChartJS() {
        // Monthly Trends Chart
        const monthlyCtx = document.getElementById('monthly-trends-chart');
        if (monthlyCtx) {
            this.charts.monthlyTrends = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'New Admissions',
                        data: [],
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { enabled: true }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }

        // Crime Distribution Chart
        const crimeCtx = document.getElementById('crime-distribution-chart');
        if (crimeCtx) {
            this.charts.crimeDistribution = new Chart(crimeCtx, {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [
                            '#e74c3c', '#3498db', '#2ecc71', '#f39c12', 
                            '#9b59b6', '#1abc9c', '#34495e', '#e67e22'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { enabled: true }
                    }
                }
            });
        }

        // Gender Distribution Chart
        const genderCtx = document.getElementById('gender-distribution-chart');
        if (genderCtx) {
            this.charts.genderDistribution = new Chart(genderCtx, {
                type: 'pie',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: ['#3498db', '#e74c3c', '#2ecc71']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { enabled: true }
                    }
                }
            });
        }

        // Age Groups Chart
        const ageCtx = document.getElementById('age-groups-chart');
        if (ageCtx) {
            this.charts.ageGroups = new Chart(ageCtx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Number of Inmates',
                        data: [],
                        backgroundColor: '#2ecc71'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: true }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }

        // Medical Data Chart
        const medicalCtx = document.getElementById('medical-data-chart');
        if (medicalCtx) {
            this.charts.medicalData = new Chart(medicalCtx, {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [
                            '#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#1abc9c'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { enabled: true }
                    }
                }
            });
        }
    }
    
    updateAllCharts() {
        // Update monthly trends
        if (this.charts.monthlyTrends && this.data.inmates?.monthlyTrends) {
            this.charts.monthlyTrends.data.labels = this.data.inmates.monthlyTrends.map(item => item.month);
            this.charts.monthlyTrends.data.datasets[0].data = this.data.inmates.monthlyTrends.map(item => item.count);
            this.charts.monthlyTrends.update();
        }

        // Update crime distribution
        if (this.charts.crimeDistribution && this.data.inmates?.crimeData) {
            this.charts.crimeDistribution.data.labels = this.data.inmates.crimeData.map(item => item.crime);
            this.charts.crimeDistribution.data.datasets[0].data = this.data.inmates.crimeData.map(item => item.count);
            this.charts.crimeDistribution.update();
        }

        // Update gender distribution
        if (this.charts.genderDistribution && this.data.inmates?.genderData) {
            this.charts.genderDistribution.data.labels = this.data.inmates.genderData.map(item => item.gender);
            this.charts.genderDistribution.data.datasets[0].data = this.data.inmates.genderData.map(item => item.count);
            this.charts.genderDistribution.update();
        }

        // Update age groups
        if (this.charts.ageGroups && this.data.inmates?.ageGroups) {
            this.charts.ageGroups.data.labels = Object.keys(this.data.inmates.ageGroups);
            this.charts.ageGroups.data.datasets[0].data = Object.values(this.data.inmates.ageGroups);
            this.charts.ageGroups.update();
        }

        // Update medical data
        if (this.charts.medicalData && this.data.medical?.conditions) {
            this.charts.medicalData.data.labels = this.data.medical.conditions.map(item => item.condition);
            this.charts.medicalData.data.datasets[0].data = this.data.medical.conditions.map(item => item.count);
            this.charts.medicalData.update();
        }
    }
    
    updateFilters() {
        const dateFrom = document.getElementById('date-from')?.value;
        const dateTo = document.getElementById('date-to')?.value;
        const facility = document.getElementById('facility-filter')?.value;
        const department = document.getElementById('department-filter')?.value;
        
        this.filters = {
            dateFrom,
            dateTo,
            facility,
            department
        };
        
        // Reload analytics with new filters
        this.loadAnalytics();
    }
    
    async exportToPDF() {
    // Confirm export via modal (fallbacks to native confirm)
    const ok = await this.showConfirm('Export analytics to PDF', 'Export analytics to PDF? This will open a printable report in a new window.');
    if (!ok) return;

    // Disable export buttons while exporting and show spinner
    const exportPdfBtn = document.getElementById('export-pdf');
    const exportExcelBtn = document.getElementById('export-excel');
    if (exportPdfBtn) exportPdfBtn.disabled = true;
    if (exportExcelBtn) exportExcelBtn.disabled = true;
    this.showSpinner(true);

    console.log('Exporting analytics to PDF...');

        // Capture chart canvases as images (if available)
        const canvasIds = ['monthly-trends-chart','crime-distribution-chart','gender-distribution-chart','age-groups-chart','medical-data-chart'];
        const images = {};
        canvasIds.forEach(id => {
            const c = document.getElementById(id);
            if (c && c.toDataURL) {
                try { images[id] = c.toDataURL('image/png'); } catch (e) { console.warn('Failed to capture canvas', id, e); }
            }
        });

        // Create a new window with the analytics content
        const printWindow = window.open('', '_blank');
        const container = document.querySelector('.container');
        const analyticsContent = container ? container.innerHTML : '';

        // Inline captured images into the content by replacing canvas elements
        let finalContent = analyticsContent;
        Object.keys(images).forEach(id => {
            const imgTag = `<div class="chart-container"><h3>${document.querySelector(`#${id}`)?.closest('.chart-container')?.querySelector('h3')?.textContent || ''}</h3><img src="${images[id]}" style="max-width:100%;height:auto;"/></div>`;
            // Replace the canvas container block
            finalContent = finalContent.replace(new RegExp(`<canvas id="${id}"[\s\S]*?<\/canvas>`, 'i'), imgTag);
        });

        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8" />
                <title>Jail Management Analytics Report</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; color: #222; }
                    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
                    .stat-card { border: 1px solid #ddd; padding: 20px; text-align: center; border-radius: 8px; }
                    .chart-container { border: 1px solid #ddd; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
                    img { display:block; margin: 0 auto; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <h1>Jail Management System - Analytics Report</h1>
                <p>Generated on: ${new Date().toLocaleString()}</p>
                ${finalContent}
            </body>
            </html>
        `);

        printWindow.document.close();
        // Wait a bit for images to load, then print
        setTimeout(() => {
            try { printWindow.focus(); printWindow.print(); } catch (e) { console.warn('Print failed', e); }
            // Re-enable buttons and hide spinner
            if (exportPdfBtn) exportPdfBtn.disabled = false;
            if (exportExcelBtn) exportExcelBtn.disabled = false;
            this.showSpinner(false);
        }, 700);
    }
    
    async exportToExcel() {
        const ok = await this.showConfirm('Export analytics to CSV', 'Export analytics to CSV (Excel)?');
        if (!ok) return;

        const exportExcelBtn = document.getElementById('export-excel');
        if (exportExcelBtn) exportExcelBtn.disabled = true;
        this.showSpinner(true);

        console.log('Exporting analytics to Excel...');

        // Create CSV data
        const csvData = this.generateCSVData();

        // Create and download file
        const blob = new Blob([csvData], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `jail_analytics_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);

        if (exportExcelBtn) exportExcelBtn.disabled = false;
        this.showSpinner(false);
    }
    
    generateCSVData() {
        let csv = 'Analytics Report\n';
        csv += `Generated on: ${new Date().toLocaleDateString()}\n\n`;
        
        // Dashboard stats
        if (this.data.dashboard) {
            csv += 'Dashboard Statistics\n';
            csv += 'Metric,Value\n';
            csv += `Total Inmates,${this.data.dashboard.total_inmates || 0}\n`;
            csv += `Total Staff,${this.data.dashboard.total_staff || 0}\n`;
            csv += `Total Cells,${this.data.dashboard.total_cells || 0}\n`;
            csv += `Occupancy Rate,${this.data.dashboard.occupancy_rate || 0}%\n`;
            csv += `Average Stay,${this.data.dashboard.average_stay || 0} days\n\n`;
        }
        
        // Crime distribution
        if (this.data.inmates?.crimeData) {
            csv += 'Crime Distribution\n';
            csv += 'Crime,Count\n';
            this.data.inmates.crimeData.forEach(item => {
                csv += `${item.crime},${item.count}\n`;
            });
            csv += '\n';
        }
        
        // Gender distribution
        if (this.data.inmates?.genderData) {
            csv += 'Gender Distribution\n';
            csv += 'Gender,Count\n';
            this.data.inmates.genderData.forEach(item => {
                csv += `${item.gender},${item.count}\n`;
            });
            csv += '\n';
        }
        
        return csv;
    }
    
    showLoading() {
        const loadingElement = document.getElementById('analytics-loading');
        if (loadingElement) {
            loadingElement.style.display = 'block';
        }
    }
    
    hideLoading() {
        const loadingElement = document.getElementById('analytics-loading');
        if (loadingElement) {
            loadingElement.style.display = 'none';
        }
    }
    
    showError(message) {
        const errorElement = document.getElementById('analytics-error');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
        } else {
            alert(message);
        }
    }
    
    destroy() {
        // Clean up charts
        Object.values(this.charts).forEach(chart => {
            if (chart && typeof chart.destroy === 'function') {
                chart.destroy();
            }
        });
        
        this.charts = {};
        this.data = {};
    }
}

// Initialize analytics when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.enhancedAnalytics = new EnhancedAnalytics();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = EnhancedAnalytics;
}
