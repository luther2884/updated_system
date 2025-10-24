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
    <title>Chart Rendering Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .chart-container { width: 100%; height: 300px; border: 1px solid #ddd; margin: 10px 0; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <h1>🎯 Chart Rendering Test</h1>
    
    <div class="test-section success">
        <h2>✅ Canvas Elements Test</h2>
        <p>Testing if the canvas elements from your analytics page can render charts:</p>
    </div>
    
    <div class="test-section">
        <h3>Population Trends Chart</h3>
        <div class="chart-container">
            <canvas id="population-trends-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Gender Distribution Chart</h3>
        <div class="chart-container">
            <canvas id="gender-distribution-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Age Distribution Chart</h3>
        <div class="chart-container">
            <canvas id="age-distribution-chart"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Status Distribution Chart</h3>
        <div class="chart-container">
            <canvas id="status-distribution-chart"></canvas>
        </div>
    </div>
    
    <script>
    console.log('Chart Rendering Test loaded');
    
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
                plugins: {
                    legend: { position: 'top' }
                },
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
    
    console.log('All charts created successfully!');
    </script>
    
    <div class="test-section success">
        <h2>🎉 Test Results</h2>
        <p>If you see 4 charts above, the canvas elements and Chart.js are working perfectly!</p>
        <p><a href="Analytics/analytics_content.php">Go to Main Analytics Dashboard</a></p>
    </div>
</body>
</html>
