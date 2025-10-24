<?php
// Try multiple database configurations
$configs = [
    ['host' => 'localhost:3307', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
    ['host' => 'localhost:3308', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
    ['host' => 'localhost:3306', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
    ['host' => '127.0.0.1:3306', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'db' => 'jailmanagement_system'],
];

$conn = null;
$lastError = '';

foreach ($configs as $config) {
    try {
        $conn = new mysqli($config['host'], $config['user'], $config['pass'], $config['db']);
        
        if ($conn->connect_error) {
            $lastError = "Host: {$config['host']}, User: {$config['user']} - " . $conn->connect_error;
            $conn = null;
            continue;
        } else {
            // Connected successfully
            break;
        }
    } catch (Exception $e) {
        $lastError = "Host: {$config['host']}, User: {$config['user']} - " . $e->getMessage();
        $conn = null;
        continue;
    }
}

if (!$conn) {
    // Show user-friendly error message
    if (php_sapi_name() !== 'cli') {
        echo "<div style='background: #ffebee; color: #c62828; padding: 20px; margin: 20px; border-radius: 5px; border-left: 4px solid #c62828;'>";
        echo "<h3>🔒 MySQL Access Denied - Configuration Required</h3>";
        echo "<div style='background: white; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>🚀 Quick Fix Options:</h4>";
        echo "<ol>";
        echo "<li><strong>Check XAMPP Control Panel:</strong> Ensure MySQL service is running</li>";
        echo "<li><strong>Try phpMyAdmin:</strong> Open <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
        echo "<li><strong>Reset MySQL Password:</strong> Follow instructions in <a href='#Instructions' target='_blank'>MYSQ_FIX_INSTRUCTIONS.md</a></li>";
        echo "<li><strong>Use Alternative Port:</strong> Try port 3307 if MySQL is configured differently</li>";
        echo "</ol>";
        echo "</div>";
        echo "<p><strong>Last Error:</strong> " . htmlspecialchars($lastError) . "</p>";
        echo "<details style='margin-top: 15px;'>";
        echo "<summary style='cursor: pointer; font-weight: bold;'>🔧 Manual Solutions</summary>";
        echo "<div style='margin-top: 10px; padding: 10px; background: #f5f5f5; border-radius: 5px;'>";
        echo "<h5>Option 1: Reset Root Password</h5>";
        echo "<p>Open Command Prompt as Administrator and run:</p>";
        echo "<code style='background: white; padding: 5px; border-radius: 3px; display: block; margin: 5px 0;'>cd C:\\xampp\\mysql\\bin</code>";
        echo "<code style='background: white; padding: 5px; border-radius: 3px; display: block; margin: 5px 0;'>mysql -u root -p</code>";
        echo "<code style='background: white; padding: 5px; border-radius: 3px; display: block; margin: 5px 0;'>SET PASSWORD FOR 'root'@'localhost' = PASSWORD('');</code>";
        echo "<hr>";
        echo "<h5>Option 2: Use phpMyAdmin</h5>";
        echo "<p>1. Open <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a></p>";
        echo "<p>2. Create database 'jailmanagement_system'</p>";
        echo "<p>3. Import database_schema.sql file</p>";
        echo "</div>";
        echo "</details>";
        echo "</div>";
    }
    die("MySQL Access Denied. Please configure MySQL access.");
}

// Set charset to utf8
$conn->set_charset("utf8");

// Enable error reporting for development
if (defined('DEVELOPMENT') && DEVELOPMENT) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}
?>
