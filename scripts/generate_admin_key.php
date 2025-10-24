<?php
/**
 * Generate a secure admin key and print its plain value and hash.
 * Usage (from project root): php scripts/generate_admin_key.php
 *
 * After running, copy the printed HASH and paste it into
 * `Includes/config.php` as the ADMIN_KEY_HASH value.
 */

$random = bin2hex(random_bytes(24)); // 48 hex chars => 24 bytes
$plainKey = 'JMS-' . strtoupper(substr($random, 0, 12));
$hash = password_hash($plainKey, PASSWORD_DEFAULT);

echo "Generated Admin Key (keep this secret):\n" . $plainKey . "\n\n";
echo "Hash to paste into Includes/config.php as ADMIN_KEY_HASH:\n" . $hash . "\n\n";

echo "Example edit (replace the empty string in Includes/config.php):\n";
echo "define('ADMIN_KEY_HASH', '" . addslashes($hash) . "');\n";

// Optional: Offer to write the hash directly if run interactively
if (php_sapi_name() === 'cli') {
    echo "\nWould you like to automatically write this hash to Includes/config.php? (y/N): ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    if (trim(strtolower($line)) === 'y') {
        $configPath = __DIR__ . '/../Includes/config.php';
        $config = file_get_contents($configPath);
        $new = preg_replace("/define\('ADMIN_KEY_HASH'\s*,\s*'[^']*'\);/", "define('ADMIN_KEY_HASH', '" . addslashes($hash) . "');", $config);
        if ($new === $config) {
            // fallback: append define
            $new = $config . "\n// Added by generate_admin_key.php\ndefine('ADMIN_KEY_HASH', '" . addslashes($hash) . "');\n";
        }
        file_put_contents($configPath, $new);
        echo "Wrote hash to $configPath\n";
    }
}

?>