<?php
require_once __DIR__ . '/../Includes/db.php';

$message = "";

if (isset($_GET["token"])) {
    $token = $_GET["token"];
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // First, verify the token exists
        $checkSql = "SELECT user_id FROM users WHERE reset_token = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $token);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            // Token is valid, update password and clear token
            $newPassword = password_hash($_POST["password"], PASSWORD_DEFAULT);
            $updateSql = "UPDATE users SET password = ?, reset_token = NULL WHERE reset_token = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("ss", $newPassword, $token);
            $updateStmt->execute();
            
            if ($updateStmt->affected_rows > 0) {
                $message = "<p class='success'> Password reset successfully. <a href='admin_login.php'>Login</a></p>";
            } else {
                $message = "<p class='error'> Something went wrong. Please try again.</p>";
            }
        } else {
            $message = "<p class='error'> Invalid or expired reset link.</p>";
        }
    } else {
        // Check if token is valid when displaying the form
        $checkSql = "SELECT user_id FROM users WHERE reset_token = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $token);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows == 0) {
            $message = "<p class='error'> Invalid or expired reset link.</p>";
        }
    }
} else {
    $message = "<p class='error'> Invalid reset link.</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: linear-gradient(120deg, #2980b9, #6dd5fa);
        }
        .container {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 8px 20px rgba(0,0,0,0.15);
            width: 350px;
            text-align: center;
        }
        h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .input-box {
            position: relative;
            margin: 10px 0;
        }
        .input-box input {
            width: 100%;
            padding: 12px 40px 12px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            font-size: 16px;
        }
        .toggle-password:hover {
            color: #2980b9;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #2980b9;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background: #1f6391;
        }
        .error {
            margin-top: 15px;
            color: red;
            font-size: 14px;
        }
        .success {
            margin-top: 15px;
            color: green;
            font-size: 14px;
        }
        a {
            color: #2980b9;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Password</h2>
        <?php if ($message) echo $message; ?>
        
        <?php if (isset($_GET['token'])): ?>
        <form method="POST">
            <div class="input-box">
                <input type="password" id="newPassword" name="password" placeholder="Enter new password" required>
                <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('newPassword', this)"></i>
            </div>
            <button type="submit">Reset Password</button>
        </form>
        <?php endif; ?>
    </div>
    <script>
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
