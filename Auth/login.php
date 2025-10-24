<?php
// Admin-only login page
session_start();
require_once __DIR__ . '/../Includes/db.php';
require_once __DIR__ . '/../Includes/config.php';

$errorMessage = "";

// Handle LOGIN form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $adminKey = trim($_POST['admin_key'] ?? '');

    if (empty($username) || empty($password) || empty($adminKey)) {
        $errorMessage = "Please fill in Email/Username, Password, and Admin Key.";
    } else {
        // Look up user (allow login by username or email). Also fetch any per-user admin_key_hash.
    $stmt = $conn->prepare("SELECT user_id, username, email, password, role, fullname, admin_key_hash FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            // Only allow admin role
            if ($row['role'] !== 'admin') {
                $errorMessage = "Only Admin accounts are allowed to login here.";
            } else {
                // Validate admin key against backend configuration only
                $adminKeyValid = function_exists('validate_admin_key') ? validate_admin_key($adminKey) : false;

                if (!$adminKeyValid) {
                    $errorMessage = "Invalid Admin Key. Access denied.";
                } elseif (password_verify($password, $row['password'])) {
                    // Successful login
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = 'admin';
                    $_SESSION['fullname'] = $row['fullname'];
                    header("Location: ../Dashboard/dashboard.php");
                    exit();
                } else {
                    $errorMessage = "Invalid username or password.";
                }
            }
        } else {
            $errorMessage = "Invalid username or password.";
        }
        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin Login | Jail Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../Assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>
    <div class="auth-page">
        <div class="auth-card minimal">
            <div class="left">
                <div class="logo">Jail Management System</div>
                <h1>Admin Sign In</h1>

                <?php if (!empty($errorMessage)): ?>
                    <div class="error-box"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>

                <form action="login.php" method="POST" class="auth-form" autocomplete="off">
                    <input type="hidden" name="login" value="1">

                    <label>Email or Username</label>
                    <div class="input-wrap">
                        <input type="text" name="username" placeholder="admin@example.com or username" required>
                    </div>

                    <label>Password</label>
                    <div class="input-wrap password">
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                        <i class="fa-regular fa-eye toggle" onclick="togglePassword('password', this)"></i>
                    </div>

                    <label>Admin Key</label>
                    <div class="input-wrap">
                        <input type="text" name="admin_key" id="admin_key" placeholder="Enter Admin Key" required>
                    </div>

                    <button type="submit" class="btn-signin">Sign In</button>
                </form>

                <div class="auth-links">
                    <a href="../Auth/forgot_password.php" class="auth-link">Forgot Password?</a>
                    <a href="../Auth/signup.php" class="auth-link">Sign Up</a>
                    <a href="../Homepage/index.php" class="auth-link home-link"><i class="fa-solid fa-house"></i> Home</a>
                </div>

            </div>
        </div>
    </div>

    <script src="../Assets/js/auth.js"></script>
</body>
</html>


