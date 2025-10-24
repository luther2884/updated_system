<?php
// Integration test: mark today's notifications as read for user_id=1
session_start();
$_SESSION['username'] = 'admin';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

$_POST = ['action' => 'mark_all_read', 'today' => '1'];

include __DIR__ . '/../Notifications/api.php';

?>