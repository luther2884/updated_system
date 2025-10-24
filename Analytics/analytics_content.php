<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';
?>

<link rel="stylesheet" href="../Assets/css/Analytics.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="../Assets/css/NotificationSystem.css?v=<?php echo time(); ?>">

<!-- JavaScript -->
<script src="../Assets/js/analytics-debug.js?v=<?php echo time(); ?>"></script>
<script src="../Assets/js/analytics-core.js?v=<?php echo time(); ?>"></script>
<script src="../Assets/js/analytics.js?v=<?php echo time(); ?>"></script>
<script src="../Assets/js/analytics-handlers.js?v=<?php echo time(); ?>"></script>

<!-- Debug Console -->
<div id="debug-console"
    style="display: none; position: fixed; bottom: 0; right: 0; background: rgba(0,0,0,0.8); color: #fff; padding: 10px; max-width: 400px; z-index: 9999;">
    <div id="debug-output"></div>
</div>

<script>
    // Enhanced debug logging
    function debugLog(message, type = 'info') {
        const debugOutput = document.getElementById('debug-output');
        const debugConsole = document.getElementById('debug-console');

        if (debugOutput && debugConsole) {
            const timestamp = new Date().toLocaleTimeString();
            const logEntry = document.createElement('div');
            logEntry.className = `debug-${type}`;
            logEntry.innerHTML = `[${timestamp}] ${message}`;

            debugOutput.appendChild(logEntry);
            debugConsole.style.display = 'block';

            // Limit number of entries
            while (debugOutput.children.length > 10) {
                debugOutput.removeChild(debugOutput.firstChild);
            }
        }

        // Also log to browser console
        console[type](message);
    }

    // Show debug console with keyboard shortcut (Ctrl + D)
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey && e.key === 'd') {
            const debugConsole = document.getElementById('debug-console');
            if (debugConsole) {
                debugConsole.style.display = debugConsole.style.display === 'none' ? 'block' : 'none';
            }
            e.preventDefault();
        }
    });

    <script>
// Force hard refresh if cached
        if (performance.navigation.type === 1) {
            window.location.reload(true);
}

        // Initialize Analytics Dashboard
        document.addEventListener('DOMContentLoaded', function() {
    try {
            // Force light mode classes
            document.body.classList.add('light-mode');

        // Apply immediate styles
        const mainContent = document.querySelector('.analytics-main');
        if (mainContent) {
            mainContent.style.setProperty('background-color', '#ffffff', 'important');
        mainContent.style.setProperty('color', '#1e293b', 'important');
        }

        // Initialize analytics dashboard
        const dashboard = AnalyticsDashboard.getInstance();
        if (!dashboard.isInitialized) {
            dashboard.init();
        dashboard.isInitialized = true;
        console.log('Analytics Dashboard initialized successfully');
        }

        // Setup sidebar toggle functionality
        const sidebarToggle = document.getElementById('sidebarToggle');
        const closeSidebar = document.getElementById('closeSidebar');
        const sidebar = document.querySelector('.analytics-sidebar');

        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                console.log('Sidebar toggled');
            });
        }

        if (closeSidebar && sidebar) {
            closeSidebar.addEventListener('click', () => {
                sidebar.classList.remove('active');
                console.log('Sidebar closed');
            });
        }

        // Load initial section
        if (dashboard.currentSection) {
            dashboard.switchSection(dashboard.currentSection);
        console.log('Initial section loaded:', dashboard.currentSection);
        }

    } catch (error) {
            console.error('Error initializing Analytics Dashboard:', error);
    }
});
</script>

<!-- Force light mode -->
<style>
    /* Override any existing theme */
    :root {
        --bg-primary: #ffffff !important;
        --bg-secondary: #f8fafc !important;
        --bg-tertiary: #f1f5f9 !important;
        --text-primary: #1e293b !important;
        --text-secondary: #64748b !important;
    }

    /* Ensure light mode is applied */
    body.light-mode .analytics-dashboard,
    body .analytics-dashboard {
        background-color: var(--bg-secondary) !important;
    }

    body.light-mode .analytics-main,
    body .analytics-main {
        background-color: var(--bg-primary) !important;
        color: var(--text-primary) !important;
    }

    body.light-mode .analytics-section,
    body .analytics-section {
        background-color: var(--bg-primary) !important;
        color: var(--text-primary) !important;
    }

    body.light-mode .analytics-header,
    body .analytics-header {
        background-color: var(--bg-primary) !important;
        border-bottom: 1px solid var(--border-color) !important;
    }

    /* Override dark mode specific styles */
    .dark-theme .analytics-main,
    [data-theme="dark"] .analytics-main {
        background-color: var(--bg-primary) !important;
        color: var(--text-primary) !important;
    }

    .analytics-dashboard {
        background: var(--bg-secondary) !important;
    }

    .analytics-main {
        background: var(--bg-primary) !important;
        color: var(--text-primary) !important;
    }

    .analytics-section {
        background: var(--bg-primary) !important;
    }
</style>

<div class="analytics-dashboard">
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Navigation Sidebar -->
    <div class="analytics-sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-chart-line"></i> Analytics Dashboard</h2>
            <button class="close-sidebar" id="closeSidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="analytics-nav">
            <ul>
                <li class="nav-item active" data-section="overview">
                    <a href="#overview">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Overview</span>
                    </a>
                </li>
                <li class="nav-item" data-section="inmate-population">
                    <a href="#inmate-population">
                        <i class="fas fa-users"></i>
                        <span>Inmate Population</span>
                    </a>
                </li>
                <li class="nav-item" data-section="prison-crime">
                    <a href="#prison-crime">
                        <i class="fas fa-gavel"></i>
                        <span>Prison Crime</span>
                    </a>
                </li>
                <li class="nav-item" data-section="health-trends">
                    <a href="#health-trends">
                        <i class="fas fa-heartbeat"></i>
                        <span>Health Trends</span>
                    </a>
                </li>
                <li class="nav-item" data-section="visitation-trends">
                    <a href="#visitation-trends">
                        <i class="fas fa-user-friends"></i>
                        <span>Visitation Trends</span>
                    </a>
                </li>
                <li class="nav-item" data-section="report-generation">
                    <a href="#report-generation">
                        <i class="fas fa-file-alt"></i>
                        <span>Report Generation</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="analytics-main"
        style="background: var(--bg-primary) !important; color: var(--text-primary) !important;">
        <!-- Header -->
        <div class="analytics-header"
            style="background: var(--bg-primary) !important; border-bottom: 1px solid var(--border-color);">
            <div class="header-content">
                <h1 id="section-title" style="color: var(--text-primary) !important;">Analytics Overview</h1>
                <p id="section-description" style="color: var(--text-secondary) !important;">Comprehensive analytics and
                    reporting for jail management</p>
            </div>
            <div class="header-actions">
                <div class="filter-controls">
                    <select id="date-range" class="form-select">
                        <option value="7">Last 7 days</option>
                        <option value="30" selected>Last 30 days</option>
                        <option value="90">Last 90 days</option>
                        <option value="365">Last year</option>
                    </select>
                    <select id="facility-filter" class="form-select">
                        <option value="">All Facilities</option>
                        <option value="main">Main Facility</option>
                        <option value="temporary">Temporary Holding</option>
                    </select>
                </div>
                <button class="btn btn-primary" id="refresh-data">
                    <i class="fas fa-sync-alt"></i>
                    Refresh
                </button>
                <button class="btn btn-secondary" id="export-all">
                    <i class="fas fa-download"></i>
                    Export All
                </button>
            </div>
        </div>

        <!-- Overview Section -->
        <div class="analytics-section active" id="overview-section">
            <div class="overview-grid">
                <div class="overview-card">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="total-inmates">-</h3>
                        <p>Total Inmates</p>
                        <div class="card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+5.2%</span>
                        </div>
                    </div>
                </div>
                <div class="overview-card">
                    <div class="card-icon">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="total-crimes">-</h3>
                        <p>Crime Incidents</p>
                        <div class="card-trend negative">
                            <i class="fas fa-arrow-down"></i>
                            <span>-2.1%</span>
                        </div>
                    </div>
                </div>
                <div class="overview-card">
                    <div class="card-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="health-alerts">-</h3>
                        <p>Health Alerts</p>
                        <div class="card-trend neutral">
                            <i class="fas fa-minus"></i>
                            <span>0%</span>
                        </div>
                    </div>
                </div>
                <div class="overview-card">
                    <div class="card-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="total-visitors">-</h3>
                        <p>Total Visitors</p>
                        <div class="card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+8.7%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inmate Population Analytics Section -->
        <div class="analytics-section" id="inmate-population-section">
            <div class="section-header">
                <h2><i class="fas fa-users"></i> Inmate Population Analytics</h2>
                <div class="section-actions">
                    <button class="btn btn-outline" id="inmate-filter">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                    <button class="btn btn-outline" id="inmate-export">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Population Trends</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="population-trends">Trends</button>
                            <button class="chart-btn" data-chart="population-distribution">Distribution</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="population-trends-chart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Demographics</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="gender-distribution">Gender</button>
                            <button class="chart-btn" data-chart="age-distribution">Age</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="demographics-chart"></canvas>
                    </div>
                </div>
            </div>

            <div class="data-table-container">
                <div class="table-header">
                    <h3>Inmate Population Details</h3>
                    <div class="table-actions">
                        <input type="text" id="inmate-search" placeholder="Search inmates..." class="search-input">
                        <button class="btn btn-sm" id="add-inmate">
                            <i class="fas fa-plus"></i>
                            Add Inmate
                        </button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="data-table" id="inmate-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Age</th>
                                <th>Gender</th>
                                <th>Crime</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="inmate-table-body">
                            <!-- Data will be loaded dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Prison Crime Analytics Section -->
        <div class="analytics-section" id="prison-crime-section">
            <div class="section-header">
                <h2><i class="fas fa-gavel"></i> Prison Crime Analytics</h2>
                <div class="section-actions">
                    <button class="btn btn-outline" id="crime-filter">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                    <button class="btn btn-outline" id="crime-export">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Crime Types</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="crime-types">Types</button>
                            <button class="chart-btn" data-chart="crime-severity">Severity</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="crime-types-chart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Crime Trends</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="crime-trends">Trends</button>
                            <button class="chart-btn" data-chart="crime-locations">Locations</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="crime-trends-chart"></canvas>
                    </div>
                </div>
            </div>

            <div class="data-table-container">
                <div class="table-header">
                    <h3>Crime Incidents</h3>
                    <div class="table-actions">
                        <input type="text" id="crime-search" placeholder="Search crimes..." class="search-input">
                        <button class="btn btn-sm" id="add-crime">
                            <i class="fas fa-plus"></i>
                            Add Incident
                        </button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="data-table" id="crime-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Severity</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="crime-table-body">
                            <!-- Data will be loaded dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Health Condition Trends Analytics Section -->
        <div class="analytics-section" id="health-trends-section">
            <div class="section-header">
                <h2><i class="fas fa-heartbeat"></i> Health Condition Trends Analytics</h2>
                <div class="section-actions">
                    <button class="btn btn-outline" id="health-filter">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                    <button class="btn btn-outline" id="health-export">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Medical Conditions</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="medical-conditions">Conditions</button>
                            <button class="chart-btn" data-chart="treatment-status">Treatment</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="medical-conditions-chart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Health Trends</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="health-trends">Trends</button>
                            <button class="chart-btn" data-chart="medication-compliance">Compliance</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="health-trends-chart"></canvas>
                    </div>
                </div>
            </div>

            <div class="data-table-container">
                <div class="table-header">
                    <h3>Medical Records</h3>
                    <div class="table-actions">
                        <input type="text" id="health-search" placeholder="Search medical records..."
                            class="search-input">
                        <button class="btn btn-sm" id="add-medical">
                            <i class="fas fa-plus"></i>
                            Add Record
                        </button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="data-table" id="medical-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Inmate</th>
                                <th>Condition</th>
                                <th>Date</th>
                                <th>Treatment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="medical-table-body">
                            <!-- Data will be loaded dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Visitation Trends Analytics Section -->
        <div class="analytics-section" id="visitation-trends-section">
            <div class="section-header">
                <h2><i class="fas fa-user-friends"></i> Visitation Trends Analytics</h2>
                <div class="section-actions">
                    <button class="btn btn-outline" id="visitation-filter">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                    <button class="btn btn-outline" id="visitation-export">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Visitor Patterns</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="visitor-patterns">Patterns</button>
                            <button class="chart-btn" data-chart="visitor-demographics">Demographics</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="visitor-patterns-chart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Visitation Trends</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-chart="visitation-trends">Trends</button>
                            <button class="chart-btn" data-chart="visitation-hours">Hours</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="visitation-trends-chart"></canvas>
                    </div>
                </div>
            </div>

            <div class="data-table-container">
                <div class="table-header">
                    <h3>Visitor Records</h3>
                    <div class="table-actions">
                        <input type="text" id="visitor-search" placeholder="Search visitors..." class="search-input">
                        <button class="btn btn-sm" id="add-visitor">
                            <i class="fas fa-plus"></i>
                            Add Visitor
                        </button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="data-table" id="visitor-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Visitor Name</th>
                                <th>Inmate</th>
                                <th>Relationship</th>
                                <th>Visit Date</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="visitor-table-body">
                            <!-- Data will be loaded dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Generation of Analytic Report Section -->
        <div class="analytics-section" id="report-generation-section">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Generation of Analytic Report</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="generate-report">
                        <i class="fas fa-file-pdf"></i>
                        Generate Report
                    </button>
                </div>
            </div>

            <div class="report-options">
                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="report-content">
                        <h3>Inmate Population Report</h3>
                        <p>Comprehensive analysis of inmate demographics, population trends, and distribution patterns.
                        </p>
                        <div class="report-actions">
                            <button class="btn btn-outline" data-report="inmate-population" data-format="pdf">
                                <i class="fas fa-file-pdf"></i>
                                PDF
                            </button>
                            <button class="btn btn-outline" data-report="inmate-population" data-format="csv">
                                <i class="fas fa-file-csv"></i>
                                CSV
                            </button>
                            <button class="btn btn-outline" data-report="inmate-population" data-format="excel">
                                <i class="fas fa-file-excel"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <div class="report-content">
                        <h3>Crime Analysis Report</h3>
                        <p>Detailed analysis of crime patterns, types, and trends within the facility.</p>
                        <div class="report-actions">
                            <button class="btn btn-outline" data-report="crime-analysis" data-format="pdf">
                                <i class="fas fa-file-pdf"></i>
                                PDF
                            </button>
                            <button class="btn btn-outline" data-report="crime-analysis" data-format="csv">
                                <i class="fas fa-file-csv"></i>
                                CSV
                            </button>
                            <button class="btn btn-outline" data-report="crime-analysis" data-format="excel">
                                <i class="fas fa-file-excel"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="report-content">
                        <h3>Health Trends Report</h3>
                        <p>Medical conditions analysis, health compliance trends, and treatment effectiveness.</p>
                        <div class="report-actions">
                            <button class="btn btn-outline" data-report="health-trends" data-format="pdf">
                                <i class="fas fa-file-pdf"></i>
                                PDF
                            </button>
                            <button class="btn btn-outline" data-report="health-trends" data-format="csv">
                                <i class="fas fa-file-csv"></i>
                                CSV
                            </button>
                            <button class="btn btn-outline" data-report="health-trends" data-format="excel">
                                <i class="fas fa-file-excel"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="report-content">
                        <h3>Visitation Report</h3>
                        <p>Visitor patterns, frequency analysis, and visitation trends within the facility.</p>
                        <div class="report-actions">
                            <button class="btn btn-outline" data-report="visitation" data-format="pdf">
                                <i class="fas fa-file-pdf"></i>
                                PDF
                            </button>
                            <button class="btn btn-outline" data-report="visitation" data-format="csv">
                                <i class="fas fa-file-csv"></i>
                                CSV
                            </button>
                            <button class="btn btn-outline" data-report="visitation" data-format="excel">
                                <i class="fas fa-file-excel"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="report-content">
                        <h3>Executive Summary</h3>
                        <p>Comprehensive overview of all analytics modules with key insights and recommendations.</p>
                        <div class="report-actions">
                            <button class="btn btn-outline" data-report="executive-summary" data-format="pdf">
                                <i class="fas fa-file-pdf"></i>
                                PDF
                            </button>
                            <button class="btn btn-outline" data-report="executive-summary" data-format="csv">
                                <i class="fas fa-file-csv"></i>
                                CSV
                            </button>
                            <button class="btn btn-outline" data-report="executive-summary" data-format="excel">
                                <i class="fas fa-file-excel"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loading-overlay">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p>Loading analytics data...</p>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script
    src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
<script src="../Assets/js/Analytics.js"></script>