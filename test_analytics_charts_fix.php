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
    <title>🔧 Analytics Charts Fix Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
        .fix-box { 
            background: #17a2b8; color: white; padding: 20px; border-radius: 10px; 
            margin: 20px 0; text-align: center; font-size: 18px; font-weight: bold;
        }
        .test-section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; background: white; }
        .chart-test { border: 2px solid #007bff; padding: 20px; margin: 10px 0; border-radius: 5px; }
        .chart-test h3 { color: #007bff; margin-top: 0; }
        canvas { max-height: 300px; }
    </style>
</head>
<body>
    <div class="fix-box">
        🔧 ANALYTICS CHARTS FIX APPLIED! 🔧
    </div>
    
    <div class="test-section">
        <h2>🔧 What I Fixed:</h2>
        <ul>
            <li><strong>Forced immediate loading:</strong> Analytics now loads immediately when DOM is ready</li>
            <li><strong>Added timeout fallback:</strong> Charts load with a 100ms delay to ensure DOM is ready</li>
            <li><strong>Enhanced error handling:</strong> Better debugging and error messages in console</li>
            <li><strong>Double loading:</strong> Charts try to load immediately AND after timeout</li>
            <li><strong>Better canvas detection:</strong> More detailed logging for canvas element detection</li>
        </ul>
    </div>
    
    <div class="test-section">
        <h2>🧪 Test the Main Analytics:</h2>
        <p><a href="Analytics/analytics_content.php" target="_blank" style="background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 18px;">🚀 Test Main Analytics Dashboard</a></p>
    </div>
    
    <div class="test-section">
        <h2>📊 Quick Chart Test (Should Work):</h2>
        <div class="chart-test">
            <h3>Test Line Chart</h3>
            <canvas id="test-line-chart" width="400" height="200"></canvas>
        </div>
        <div class="chart-test">
            <h3>Test Pie Chart</h3>
            <canvas id="test-pie-chart" width="400" height="200"></canvas>
        </div>
    </div>
    
    <div class="test-section">
        <h2>🔍 Console Messages to Look For:</h2>
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; font-family: monospace;">
            ✅ "Analytics page loaded"<br>
            ✅ "Chart.js available: true"<br>
            ✅ "DOM loaded, initializing analytics..."<br>
            ✅ "Using direct fallback analytics..."<br>
            ✅ "Initializing fallback analytics..."<br>
            ✅ "Loading KPI data..."<br>
            ✅ "Updated kpi-total-inmates with value: 25"<br>
            ✅ "Loading basic charts..."<br>
            ✅ "Creating admissions/releases chart..."<br>
            ✅ "Canvas found, creating chart..."<br>
            ✅ "✅ Admissions/Releases chart created successfully"<br>
            ✅ "✅ Crime type chart created successfully"<br>
            ✅ "✅ Gender distribution chart created successfully"<br>
            ✅ "✅ Age distribution chart created successfully"<br>
            ✅ "✅ Status distribution chart created successfully"
        </div>
    </div>
    
    <div class="test-section">
        <h2>📊 Expected Results:</h2>
        <ul>
            <li>✅ <strong>KPI numbers:</strong> 25, 7, 0, 262 (not dashes)</li>
            <li>✅ <strong>Working charts:</strong> Line chart, pie chart, donut chart, bar chart</li>
            <li>✅ <strong>Clean console:</strong> Success messages, no errors</li>
            <li>✅ <strong>Charts visible:</strong> All chart areas should show actual graphs</li>
        </ul>
    </div>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
    console.log('🔧 Analytics Charts Fix Test loaded');
    
    // Test charts on this page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Creating test charts...');
        
        // Test line chart
        const lineCtx = document.getElementById('test-line-chart');
        if (lineCtx) {
            new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Test Data',
                        data: [12, 19, 3, 5, 2, 3],
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
            console.log('✅ Test line chart created');
        }
        
        // Test pie chart
        const pieCtx = document.getElementById('test-pie-chart');
        if (pieCtx) {
            new Chart(pieCtx, {
                type: 'pie',
                data: {
                    labels: ['Red', 'Blue', 'Yellow', 'Green'],
                    datasets: [{
                        data: [12, 19, 3, 5],
                        backgroundColor: ['#ff6384', '#36a2eb', '#ffce56', '#4bc0c0']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
            console.log('✅ Test pie chart created');
        }
    });
    </script>
</body>
</html>
