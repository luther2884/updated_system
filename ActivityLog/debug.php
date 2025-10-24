<?php
// Prevent error output
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../Includes/db.php';

    // Test database connection
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    // Test session
    session_start();
    if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["username"])) {
        throw new Exception("No active session");
    }

    // Test activity_logs table
    $query = "SHOW TABLES LIKE 'activity_logs'";
    $result = $conn->query($query);
    if (!$result || $result->num_rows === 0) {
        throw new Exception("activity_logs table does not exist");
    }

    // Test sample query
    $query = "SELECT * FROM activity_logs LIMIT 1";
    $result = $conn->query($query);
    if (!$result) {
        throw new Exception("Cannot query activity_logs: " . $conn->error);
    }

    $columnInfo = [];
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        foreach ($row as $column => $value) {
            $columnInfo[$column] = gettype($value);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Debug successful',
        'data' => [
            'session' => [
                'admin_id' => $_SESSION["admin_id"] ?? null,
                'username' => $_SESSION["username"] ?? null
            ],
            'database' => [
                'connected' => true,
                'table_exists' => true,
                'columns' => $columnInfo
            ]
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'trace' => debug_backtrace()
    ]);
}