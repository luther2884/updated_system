<?php
// Quick diagnostic to verify backend Admin Key wiring
require_once __DIR__ . '/../Includes/config.php';

header('Content-Type: text/plain');
$key = isset($_GET['key']) ? $_GET['key'] : '';

echo "Configured ADMIN_KEY_HASH: " . (defined('ADMIN_KEY_HASH') ? (ADMIN_KEY_HASH !== '' ? 'set' : 'empty') : 'undefined') . "\n";
echo "Configured ADMIN_KEY_PLAIN: " . (defined('ADMIN_KEY_PLAIN') ? (ADMIN_KEY_PLAIN !== '' ? 'set' : 'empty') : 'undefined') . "\n\n";

if (!function_exists('validate_admin_key')) {
    echo "validate_admin_key() not found.\n";
    exit;
}

echo "Testing key: '" . $key . "'\n";
echo "Valid? " . (validate_admin_key($key) ? 'YES' : 'NO') . "\n";
?>


