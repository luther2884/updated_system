<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

$errorMessage = "";

// Handle LOGIN form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $adminKey = trim($_POST['admin_key']);

    if ($email && $password && $adminKey) {
        // Validate admin key first
        if ($adminKey !== 'JMS_123456789') {
            $errorMessage = "Invalid Admin Key.";
        } else {
        // Try new enhanced admin system first
        $stmt = $conn->prepare("SELECT id, full_name, badge_number, rank, email, password, profile_photo, status FROM admins WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                // Store admin info in session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_badge'] = $admin['badge_number'];
                $_SESSION['admin_rank'] = $admin['rank'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_photo'] = $admin['profile_photo'];
                $_SESSION['admin_role'] = 'admin';
                $_SESSION['username'] = $admin['email']; // For compatibility
                $_SESSION['role'] = 'admin';
                
                      // Log login activity
                      require_once __DIR__ . '/../Admin/admin_api.php';
                      logActivity($admin['id'], $admin['full_name'], $admin['badge_number'], $admin['profile_photo'], 'Login', "Logged into the system", 'Auth', 0);
                
                header("Location: ../Dashboard/dashboard.php");
                exit();
            } else {
                $errorMessage = "Invalid email or password.";
            }
        } else {
            // Fallback to old system
            $stmt = $conn->prepare("SELECT password, role FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $email, $email);
            $stmt->execute();
            $stmt->bind_result($hashedPassword, $role);
            if ($stmt->fetch()) {
                if ($role === 'admin' || $role === 'officer') {
                    if (password_verify($password, $hashedPassword)) {
                        $_SESSION['username'] = $email;
                        $_SESSION['role'] = $role;
                        header("Location: ../Dashboard/dashboard.php");
                        exit();
                    } else {
                        $errorMessage = "Invalid email or password.";
                    }
                } else {
                    $errorMessage = "Access denied. Please use the user login page.";
                }
            } else {
                $errorMessage = "Invalid email or password.";
            }
        }
        $stmt->close();
        }
    } else {
        $errorMessage = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Visitor Login | Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        .error {
            color: #ff4d4d;
            background: #ffe6e6;
            padding: 8px;
            border-radius: 10px;
            font-size: 14px;
            margin-top: 10px;
            margin-bottom: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">

        <!-- LOGIN FORM -->
        <div class="form-container <?php echo $showSignUp ? '' : 'active'; ?>" id="loginForm">
            <h1>Login</h1>
            <p class="welcome-text">Welcome to Jail Management System</p>

            <form action="admin_login.php" method="POST" autocomplete="off">
                <input type="hidden" name="login" value="1">

                <label>EMAIL</label>
                <div class="input-box">
                    <i class='bx bx-user'></i>
                    <input type="email" name="email" id="loginEmail" 
                           placeholder="Enter Email" required>
                </div>

                <label>PASSWORD</label>
                <div class="input-box">
                    <i class='bx bx-lock-alt'></i>
                    <input type="password" name="password" id="loginPassword" placeholder="Enter Password" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('loginPassword', this)"></i>
                </div>

                <label>ADMIN KEY</label>
                <div class="input-box">
                    <i class='bx bx-key'></i>
                    <input type="password" name="admin_key" id="adminKey" placeholder="Enter Admin Key" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('adminKey', this)"></i>
                </div>

                <?php if (!empty($errorMessage)): ?>
                <div class="error"><?php echo $errorMessage; ?></div>
                <?php endif; ?>

                <div class="terms-container">
                    <label>
                        <input type="checkbox" required>
                        By logging in, you accept our <a href="terms.php">Terms & Conditions</a>
                    </label>
                </div>

                <button type="submit" class="login-btn">Login</button>
            </form>

            <div class="forgot-password">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>

            <div class="signup">
                Dont have an account? <a href="../Admin/create_admin_account.php">Sign Up</a>
            </div>

            <div class="home">
                <a href="../homepage/index.php" class="home-link"><i class="fa-solid fa-house"></i></a>
            </div>
        </div>


    </div>

    <script>
        const loginForm = document.getElementById("loginForm");
        const signupForm = document.getElementById("signupForm");
        const showSignupLink = document.getElementById("showSignup");
        const showLoginLink = document.getElementById("showLogin");

        if (showSignupLink) {
            showSignupLink.addEventListener("click", function(e) {
                e.preventDefault();
                loginForm.classList.remove("active");
                signupForm.classList.add("active");
            });
        }

        if (showLoginLink) {
            showLoginLink.addEventListener("click", function(e) {
                e.preventDefault();
                signupForm.classList.remove("active");
                loginForm.classList.add("active");
            });
        }

        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
