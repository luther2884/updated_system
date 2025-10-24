<?php
/**
 * Manual Trigger for Notification Generation
 * Use this to manually generate notifications for testing
 */

// Include database connection
require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/AutoNotificationGenerator.php';

// Set headers for JSON response
header('Content-Type: application/json');

try {
    // Check database connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Initialize notification generator
    $generator = new AutoNotificationGenerator($conn);
    
    // Generate all notifications
    $results = $generator->generateAllNotifications();
    
    // Get statistics
    $stats = $generator->getNotificationStats();
    
    // Return results
    echo json_encode([
        'success' => true,
        'message' => 'Notifications generated successfully',
        'results' => $results,
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error generating notifications: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

// Close database connection
$conn->close();
?>
