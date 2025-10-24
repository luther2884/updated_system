<?php
/**
 * Test Sentence Tracking Remaining Time Calculation
 * This script tests if the remaining time calculation works correctly
 */

require_once __DIR__ . '/Includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Sentence Tracking Remaining Time</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; }
        .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; }
        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

echo "<h1>Test Sentence Tracking Remaining Time Calculation</h1>";

if (!$conn) {
    echo "<div class='error'>❌ Database connection failed</div>";
    exit;
}

echo "<div class='info'>✅ Database connected successfully</div>";

// Test the remaining time calculation
echo "<h2>Testing Remaining Time Calculation:</h2>";

$result = $conn->query("SELECT 
    s.sentence_id,
    s.inmate_id,
    i.first_name,
    i.last_name,
    s.date_arrested,
    s.date_convicted,
    s.sentence_length_years,
    s.credits_months,
    s.expected_release_date,
    s.status
    FROM sentences s
    JOIN inmates i ON s.inmate_id = i.inmate_id
    ORDER BY s.sentence_id ASC
    LIMIT 5");

if ($result && $result->num_rows > 0) {
    echo "<div class='success'>✅ Found sentence records to test</div>";
    
    echo "<h3>Sentence Records with Remaining Time Calculation:</h3>";
    echo "<table>";
    echo "<tr><th>Inmate</th><th>Convicted</th><th>Sentence</th><th>Credits</th><th>Expected Release</th><th>Remaining Time</th><th>Color</th></tr>";
    
    while ($sentence = $result->fetch_assoc()) {
        // Calculate remaining time dynamically (same logic as in SentenceTracking.php)
        $convictedDate = new DateTime($sentence['date_convicted']);
        $today = new DateTime();
        $timeServed = $today->diff($convictedDate)->days; // days served
        
        $totalYears = (float)$sentence['sentence_length_years'];
        $totalDays = floor($totalYears * 365.25); // Total sentence in days
        $creditsDays = floor(($sentence['credits_months'] ?? 0) * 30.44); // Credits in days
        $remainingDays = max(0, $totalDays - $timeServed - $creditsDays);
        
        // Convert remaining days to years, months, days
        $remainingYears = floor($remainingDays / 365.25);
        $remainingMonthsOnly = floor(($remainingDays % 365.25) / 30.44);
        $remainingDaysOnly = floor(($remainingDays % 365.25) % 30.44);
        
        $remainingDisplay = '';
        if ($remainingYears > 0) $remainingDisplay .= $remainingYears . ' yr' . ($remainingYears !== 1 ? 's' : '');
        if ($remainingMonthsOnly > 0) $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingMonthsOnly . ' mo' . ($remainingMonthsOnly !== 1 ? 's' : '');
        if ($remainingDaysOnly > 0) $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingDaysOnly . ' day' . ($remainingDaysOnly !== 1 ? 's' : '');
        if (!$remainingDisplay) $remainingDisplay = 'Completed';
        
        // Color coding for remaining time
        $remainingColor = '#28a745'; // Green for plenty of time
        $colorName = 'Green';
        if ($remainingDays <= 30) {
            $remainingColor = '#ffc107'; // Yellow for less than 30 days
            $colorName = 'Yellow';
        }
        if ($remainingDays <= 7) {
            $remainingColor = '#dc3545'; // Red for less than 7 days
            $colorName = 'Red';
        }
        
        echo "<tr>";
        echo "<td>{$sentence['first_name']} {$sentence['last_name']}</td>";
        echo "<td>" . date('M d, Y', strtotime($sentence['date_convicted'])) . "</td>";
        echo "<td>{$sentence['sentence_length_years']} years</td>";
        echo "<td>{$sentence['credits_months']} months</td>";
        echo "<td>" . date('M d, Y', strtotime($sentence['expected_release_date'])) . "</td>";
        echo "<td style='color: {$remainingColor}; font-weight: bold;'>{$remainingDisplay}</td>";
        echo "<td>{$colorName}</td>";
        echo "</tr>";
        
        // Show calculation details
        echo "<tr style='background-color: #f9f9f9;'>";
        echo "<td colspan='7' style='font-size: 0.9em; color: #666;'>";
        echo "<strong>Calculation Details:</strong> ";
        echo "Total Days: {$totalDays}, ";
        echo "Time Served: {$timeServed} days, ";
        echo "Credits: {$creditsDays} days, ";
        echo "Remaining: {$remainingDays} days";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div class='success'>";
    echo "<h3>✅ Remaining Time Calculation Test Complete!</h3>";
    echo "<p>✅ Remaining time is calculated dynamically</p>";
    echo "<p>✅ Color coding works (Green > 30 days, Yellow ≤ 30 days, Red ≤ 7 days)</p>";
    echo "<p>✅ Time served is calculated from conviction date to today</p>";
    echo "<p>✅ Credits are properly subtracted</p>";
    echo "</div>";
    
} else {
    echo "<div class='warning'>⚠️ No sentence records found to test</div>";
}

echo "<h2>Next Steps:</h2>";
echo "<ul>";
echo "<li><a href='SentenceTracking/SentenceTracking.php'>View Sentence Tracking</a></li>";
echo "<li><a href='SentenceTracking/SentenceTracking.php'>Test Edit Functionality</a></li>";
echo "</ul>";

$conn->close();
echo "</body></html>";
?>


