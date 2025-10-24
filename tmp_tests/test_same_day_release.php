<?php
// Integration test: set an inmate release date to today and run the auto notification generator
session_start();
$_SESSION['username'] = 'admin';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

require_once __DIR__ . '/../Includes/db.php';

// Pick an existing inmate id (use inmate_id = 1)
$inmateId = 1;

// Set expected_release_date to today
$today = date('Y-m-d');
$upd = $conn->prepare("UPDATE inmates SET expected_release_date = ?, status = 'Sentenced' WHERE inmate_id = ?");
$upd->bind_param('si', $today, $inmateId);
$upd->execute();

// Run the generator
require_once __DIR__ . '/../Notifications/AutoNotificationGenerator.php';
$gen = new AutoNotificationGenerator($conn);
$results = $gen->generateAllNotifications();

echo json_encode(['results' => $results]);

// Fetch notifications for inmate
$stmt = $conn->prepare("SELECT * FROM notifications WHERE related_module IN ('inmate_management','inmate') AND related_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param('i', $inmateId);
$stmt->execute();
$res = $stmt->get_result();
$notes = [];
while ($r = $res->fetch_assoc()) $notes[] = $r;

echo "\n" . json_encode(['notifications' => $notes]);

?>