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
    <title>KPI Elements Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .error { background: #f8d7da; border-color: #f5c6cb; }
        .kpi-card { border: 1px solid #ddd; padding: 10px; margin: 5px; border-radius: 5px; display: inline-block; min-width: 200px; }
    </style>
</head>
<body>
    <h1>🔍 KPI Elements Test</h1>
    
    <div class="test-section">
        <h2>Testing KPI Element IDs</h2>
        <p>This page tests if the KPI element IDs exist and can be updated:</p>
    </div>
    
    <div class="test-section">
        <h3>KPI Cards (should show numbers, not dashes):</h3>
        <div class="kpi-card">
            <strong>Total Inmate Population:</strong><br>
            <span id="kpi-total-inmates">-</span>
        </div>
        <div class="kpi-card">
            <strong>Monthly Admissions:</strong><br>
            <span id="kpi-monthly-admissions">-</span>
        </div>
        <div class="kpi-card">
            <strong>Monthly Releases:</strong><br>
            <span id="kpi-monthly-releases">-</span>
        </div>
        <div class="kpi-card">
            <strong>Average Stay Duration:</strong><br>
            <span id="kpi-avg-stay">-</span>
        </div>
        <div class="kpi-card">
            <strong>Occupancy Rate:</strong><br>
            <span id="kpi-occupancy">-</span>
        </div>
        <div class="kpi-card">
            <strong>Health Alerts:</strong><br>
            <span id="kpi-health-alerts">-</span>
        </div>
    </div>
    
    <div class="test-section">
        <h3>Test Buttons:</h3>
        <button onclick="testKPIElements()">Test KPI Elements</button>
        <button onclick="updateKPIs()">Update KPIs with Test Data</button>
        <button onclick="checkElements()">Check Element Existence</button>
    </div>
    
    <div class="test-section">
        <h3>Console Output:</h3>
        <div id="console-output" style="background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; white-space: pre-wrap;"></div>
    </div>
    
    <script>
    function log(message) {
        console.log(message);
        const output = document.getElementById('console-output');
        output.textContent += message + '\n';
    }
    
    function testKPIElements() {
        log('Testing KPI elements...');
        
        const kpiIds = [
            'kpi-total-inmates',
            'kpi-monthly-admissions', 
            'kpi-monthly-releases',
            'kpi-avg-stay',
            'kpi-occupancy',
            'kpi-health-alerts'
        ];
        
        kpiIds.forEach(id => {
            const element = document.getElementById(id);
            if (element) {
                log(`✅ Found element: ${id}`);
            } else {
                log(`❌ Missing element: ${id}`);
            }
        });
    }
    
    function updateKPIs() {
        log('Updating KPIs with test data...');
        
        const testData = {
            'kpi-total-inmates': 25,
            'kpi-monthly-admissions': 7,
            'kpi-monthly-releases': 0,
            'kpi-avg-stay': 262,
            'kpi-occupancy': 75.5,
            'kpi-health-alerts': 3
        };
        
        Object.entries(testData).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                element.textContent = value;
                log(`Updated ${id} with value: ${value}`);
            } else {
                log(`❌ Cannot update ${id} - element not found`);
            }
        });
    }
    
    function checkElements() {
        log('Checking all elements in the page...');
        const allElements = document.querySelectorAll('[id]');
        log(`Total elements with IDs: ${allElements.length}`);
        
        const kpiElements = Array.from(allElements).filter(el => el.id.startsWith('kpi-'));
        log(`KPI elements found: ${kpiElements.length}`);
        kpiElements.forEach(el => log(`  - ${el.id}`));
    }
    
    // Auto-run tests on page load
    window.onload = function() {
        log('Page loaded, running tests...');
        testKPIElements();
        checkElements();
    };
    </script>
    
    <div class="test-section success">
        <h2>🎯 Expected Results:</h2>
        <p>If the test is successful, you should see:</p>
        <ul>
            <li>✅ All 6 KPI elements found</li>
            <li>✅ Numbers instead of dashes after clicking "Update KPIs"</li>
            <li>✅ Console output showing element detection</li>
        </ul>
    </div>
</body>
</html>
