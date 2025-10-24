<?php
// Redirect to new enhanced admin creation form
header('Location: ../Admin/create_admin_account.php');
exit();

$errorMessage = '';
$successMessage = '';

// Handle form submission to create admin account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Normalize email to avoid duplicates due to case/spacing
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $password2 = trim($_POST['password2'] ?? '');
    $pastedKey = trim($_POST['admin_key'] ?? '');

    if ($password !== $password2) {
        $errorMessage = 'Passwords do not match.';
    } elseif (empty($email) || empty($password) || empty($pastedKey)) {
        $errorMessage = 'Please fill all fields and paste the Admin Key.';
    } else {
        // Validate against backend key
        if (!function_exists('validate_admin_key') || !validate_admin_key($pastedKey)) {
            $errorMessage = 'Invalid Admin Key.';
        } else {
            // Key is valid: create admin account
            // Check duplicate email
            $dup = $conn->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
            $dup->bind_param('s', $email);
            $dup->execute();
            $dup->store_result();
            if ($dup->num_rows > 0) {
                $errorMessage = 'Email already exists.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // We'll use email local-part as username
                $username = explode('@', $email)[0];
                $fullname = $username;

                $sql = "INSERT INTO users (fullname, username, email, password, role) VALUES (?, ?, ?, ?, 'admin')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('ssss', $fullname, $username, $email, $hashedPassword);
                if ($stmt->execute()) {
                    // Redirect to login with success message
                    header('Location: login.php?admin_created=1');
                    exit();
                } else {
                    $errorMessage = 'Error creating admin account: ' . $stmt->error;
                }
                $stmt->close();
            }
            $dup->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Admin Account | Jail Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../Assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        .key-box {
            display: flex;
            gap: 8px;
            align-items: center;
            background: rgba(0, 0, 0, 0.12);
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 10px
        }

        .key-text {
            font-family: monospace;
            background: transparent;
            color: #fff;
            padding: 6px 8px;
            border-radius: 8px
        }

        .copy-btn {
            background: rgba(255, 255, 255, 0.06);
            border: none;
            color: #fff;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer
        }

        .regen-link {
            background: transparent;
            color: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.04);
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none
        }
    </style>
</head>

<body>
    <div class="auth-page">
        <div class="auth-card minimal">
            <div class="left">
                <div class="logo">Jail Management System</div>
                <h1>Create Admin Account</h1>

                <?php if (!empty($errorMessage)): ?>
                    <div class="error-box"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>

                <?php if (!empty($successMessage)): ?>
                    <div class="success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>

                <p class="sub">Enter the Admin Key provided by the system administrator.</p>

                <form action="signup.php" method="POST" class="auth-form" autocomplete="off">
                    <label>Email</label>
                    <div class="input-wrap">
                        <input type="email" name="email" placeholder="admin@example.com" required>
                    </div>

                    <label>Password</label>
                    <div class="input-wrap password">
                        <input type="password" name="password" id="password" placeholder="Enter password" required>
                        <i class="fa-regular fa-eye toggle" onclick="togglePassword('password', this)"></i>
                    </div>

                    <label>Confirm Password</label>
                    <div class="input-wrap password">
                        <input type="password" name="password2" id="password2" placeholder="Confirm password" required>
                        <i class="fa-regular fa-eye toggle" onclick="togglePassword('password2', this)"></i>
                    </div>

                    <label>Admin Key</label>
                    <div class="input-wrap">
                        <input type="text" name="admin_key" placeholder="Paste Admin Key here" required>
                    </div>

                    <button type="submit" class="btn-signin">Create Admin Account</button>
                </form>

                <div class="auth-links" style="margin-top:16px">
                    <a href="login.php" class="auth-link">Back to Login</a>
                    <a href="../Homepage/index.php" class="auth-link home-link"><i class="fa-solid fa-house"></i>
                        Home</a>
                </div>

            </div>
        </div>
    </div>

    <script src="../Assets/js/auth.js"></script>
    <script></script>
</body>

</html>