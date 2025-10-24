<?php
// Fix sentence length fields to store years, months, days separately
require_once 'Includes/db.php';

echo "Fixing sentence length fields...\n";

try {
    // Check if the columns exist
    $result = $conn->query("SHOW COLUMNS FROM sentences LIKE 'sentence_length_months'");
    if ($result->num_rows == 0) {
        echo "Adding sentence_length_months column...\n";
        $conn->query("ALTER TABLE sentences ADD COLUMN sentence_length_months INT DEFAULT 0 AFTER sentence_length_years");
    }
    
    $result = $conn->query("SHOW COLUMNS FROM sentences LIKE 'sentence_length_days'");
    if ($result->num_rows == 0) {
        echo "Adding sentence_length_days column...\n";
        $conn->query("ALTER TABLE sentences ADD COLUMN sentence_length_days INT DEFAULT 0 AFTER sentence_length_months");
    }
    
    // Convert existing decimal years to separate fields
    echo "Converting existing data...\n";
    $result = $conn->query("SELECT sentence_id, sentence_length_years FROM sentences WHERE sentence_length_years IS NOT NULL");
    
    while ($row = $result->fetch_assoc()) {
        $totalYears = floatval($row['sentence_length_years']);
        $years = floor($totalYears);
        $remainingMonths = ($totalYears - $years) * 12;
        $months = floor($remainingMonths);
        $days = floor(($remainingMonths - $months) * 30.44);
        
        // Update the record with separate values
        $stmt = $conn->prepare("UPDATE sentences SET sentence_length_years = ?, sentence_length_months = ?, sentence_length_days = ? WHERE sentence_id = ?");
        $stmt->bind_param('iiii', $years, $months, $days, $row['sentence_id']);
        $stmt->execute();
        $stmt->close();
        
        echo "Updated sentence ID {$row['sentence_id']}: {$totalYears} years -> {$years} years, {$months} months, {$days} days\n";
    }
    
    echo "Database fix completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
