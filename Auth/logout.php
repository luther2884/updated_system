<?php
session_start();

// Log logout activity if admin is logged in
if (isset($_SESSION['admin_id'])) {
    require_once __DIR__ . '/../Admin/admin_api.php';
    logActivity($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_badge'], $_SESSION['admin_photo'], 'Logout', "Logged out of the system", 'Auth', 0, $_SESSION['admin_rank']);
}

// Destroy all session data
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect to admin login page (updated version)
header("Location: admin_login.php");
exit();
?>