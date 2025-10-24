<?php
// Integration test: list today's notifications for user_id=1
session_start();
$_SESSION['username'] = 'admin';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

$_GET = ['action' => 'get_notifications', 'limit' => 20, 'today' => '1'];

include __DIR__ . '/../Notifications/api.php';

?>