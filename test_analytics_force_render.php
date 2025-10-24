<?php
session_start();
if (!isset($_SESSION['username'])) {
    echo "Please login first.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Force Analytics Render Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .chart-container { width: 100%; height: 300px; border: 1px solid #ddd; margin: 10px 0; }
        .kpi-card { border: 1px solid #ddd; padding: 10px; margin: 5px; border-radius: 5px; display: inline-block; min-width: 200px; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <h1>🚀 Force Analytics Render Test</h1>
    
    <div class="test-section success">
        <h2>✅ This page will force render charts and KPIs</h2>
        <p>This test bypasses all API calls and directly renders charts with test data.</p>
    </div>
    
    <div class="test-section">
        <h3>KPI Cards (should show numbers):</h3>
        <div class="kpi-card">
            <strong>Total Inmate Population:</strong><br>
            <h3 id="kpi-total-inmates">-</h3>
        </div>
        <div class="kpi-card">
            <strong>Monthly Admissions:</strong><br>
            <h3 id="kpi-monthly-admissions">-</h3>
        </div>
        <div class="kpi-card">
            <strong>Monthly Releases:</strong><br>
            <h3 id="kpi-monthly-releases">-</h3>
        </div>
        <div class="kpi-card">
            <strong>Average Stay Duration:</strong><br>
            <h3 id="kpi-avg-stay">-</h3>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Population Trends Chart:</h3>
        <div class="chart-container">
            <canvas id="population-trends-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Gender Distribution Chart:</h3>
        <div class="chart-container">
            <canvas id="gender-distribution-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Age Distribution Chart:</h3>
        <div class="chart-container">
            <canvas id="age-distribution-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Status Distribution Chart:</h3>
        <div class="chart-container">
            <canvas id="status-distribution-chart"></canvas>
        </div>
    </div>
    
    <script>
    console.log('Force Analytics Render Test loaded');
    
    // Force update KPIs
    function updateKPIs() {
        console.log('Updating KPIs...');
        const kpiData = {
            'kpi-total-inmates': 25,
            'kpi-monthly-admissions': 7,
            'kpi-monthly-releases': 0,
            'kpi-avg-stay': 262
        };
        
        Object.entries(kpiData).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                element.textContent = value;
                console.log(`Updated ${id} with value: ${value}`);
            } else {
                console.log(`Element ${id} not found`);
            }
        });
    }
    
    // Force create charts
    function createCharts() {
        console.log('Creating charts...');
        
        // Test data
        const testData = {
            monthly_admissions_releases: [
                { month: 'Jan 2025', admissions: 5, releases: 3 },
                { month: 'Feb 2025', admissions: 8, releases: 4 },
                { month: 'Mar 2025', admissions: 6, releases: 2 },
                { month: 'Apr 2025', admissions: 7, releases: 5 },
                { month: 'May 2025', admissions: 9, releases: 3 },
                { month: 'Jun 2025', admissions: 8, releases: 6 }
            ],
            gender_distribution: [
                { gender: 'Male', count: 20 },
                { gender: 'Female', count: 5 }
            ],
            age_groups: {
                '<20': 3,
                '20-29': 8,
                '30-39': 10,
                '40-49': 3,
                '50+': 1
            },
            status_distribution: [
                { status: 'Active', count: 20 },
                { status: 'Awaiting Trial', count: 3 },
                { status: 'Sentenced', count: 2 }
            ]
        };
        
        // Population Trends Chart
        const populationCtx = document.getElementById('population-trends-chart');
        if (populationCtx) {
            new Chart(populationCtx, {
                type: 'line',
                data: {
                    labels: testData.monthly_admissions_releases.map(item => item.month),
                    datasets: [
                        {
                            label: 'Admissions',
                            data: testData.monthly_admissions_releases.map(item => item.admissions),
                            borderColor: '#e74c3c',
                            backgroundColor: 'rgba(231, 76, 60, 0.1)',
                            tension: 0.4
                        },
                        {
                            label: 'Releases',
                            data: testData.monthly_admissions_releases.map(item => item.releases),
                            borderColor: '#27ae60',
                            backgroundColor: 'rgba(39, 174, 96, 0.1)',
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top' } },
                    scales: { y: { beginAtZero: true } }
                }
            });
            console.log('Population trends chart created');
        }
        
        // Gender Distribution Chart
        const genderCtx = document.getElementById('gender-distribution-chart');
        if (genderCtx) {
            new Chart(genderCtx, {
                type: 'doughnut',
                data: {
                    labels: testData.gender_distribution.map(item => item.gender),
                    datasets: [{
                        data: testData.gender_distribution.map(item => item.count),
                        backgroundColor: ['#3498db', '#e74c3c', '#f39c12']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
            console.log('Gender distribution chart created');
        }
        
        // Age Distribution Chart
        const ageCtx = document.getElementById('age-distribution-chart');
        if (ageCtx) {
            new Chart(ageCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(testData.age_groups),
                    datasets: [{
                        label: 'Count',
                        data: Object.values(testData.age_groups),
                        backgroundColor: '#9b59b6'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top' } },
                    scales: { y: { beginAtZero: true } }
                }
            });
            console.log('Age distribution chart created');
        }
        
        // Status Distribution Chart
        const statusCtx = document.getElementById('status-distribution-chart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: testData.status_distribution.map(item => item.status),
                    datasets: [{
                        data: testData.status_distribution.map(item => item.count),
                        backgroundColor: ['#3498db', '#e74c3c', '#f39c12', '#9b59b6', '#1abc9c', '#34495e']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
            console.log('Status distribution chart created');
        }
    }
    
    // Run everything on page load
    window.onload = function() {
        console.log('Page loaded, forcing render...');
        updateKPIs();
        createCharts();
        console.log('Force render complete!');
    };
    </script>
    
    <div class="test-section success">
        <h2>🎯 Expected Results:</h2>
        <p>If this test works, you should see:</p>
        <ul>
            <li>✅ KPI numbers: 25, 7, 0, 262</li>
            <li>✅ 4 working charts with data</li>
            <li>✅ Console messages showing chart creation</li>
        </ul>
        <p>If this works, the issue is with the main analytics page data loading.</p>
    </div>
</body>
</html>
