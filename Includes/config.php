<?php
/**
 * Application configuration
 *
 * SECURITY NOTE: Configure a single backend Admin Key here.
 * Prefer storing a HASH (ADMIN_KEY_HASH). For quick local use, you may
 * set ADMIN_KEY_PLAIN; if both are set, the hash is used.
 */

// Hashed admin key placeholder. Run scripts/generate_admin_key.php to create
// a strong random admin key and write its hash here.
if (!defined('ADMIN_KEY_HASH')) {
    define('ADMIN_KEY_HASH', '');
}

// Optional: plain admin key for development. Leave empty in production.
if (!defined('ADMIN_KEY_PLAIN')) {
    define('ADMIN_KEY_PLAIN', 'JMS_123456789');
}

/**
 * Helper: validate an admin key string against configured backend key.
 */
if (!function_exists('validate_admin_key')) {
    function validate_admin_key($key) {
        $key = trim((string)$key);
        if ($key === '') return false;
        if (ADMIN_KEY_HASH !== '' && password_verify($key, ADMIN_KEY_HASH)) return true;
        if (ADMIN_KEY_PLAIN !== '' && hash_equals(ADMIN_KEY_PLAIN, $key)) return true;
        return false;
    }
}

