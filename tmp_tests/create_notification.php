<?php
// Integration test: create a notification for user_id=1
session_start();
$_SESSION['username'] = 'admin';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

$_POST = [
    'user_id' => 1,
    'title' => 'Integration test',
    'message' => 'Test notification today',
    'type' => 'system_announcement',
    'priority' => 'high',
    'related_module' => 'dashboard',
    'related_id' => 0
];
$_GET = ['action' => 'create_notification'];

include __DIR__ . '/../Notifications/api.php';

?>