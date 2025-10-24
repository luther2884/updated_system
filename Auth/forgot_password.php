<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../assets/vendor/PHPMailer/src/Exception.php';
require __DIR__ . '/../assets/vendor/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../assets/vendor/PHPMailer/src/SMTP.php';

require_once __DIR__ . '/../Includes/db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Normalize input (trim and lowercase) to avoid mismatch due to case or stray spaces
    $input = strtolower(trim($_POST["email"]));

    // Use case-insensitive lookup by both username and email (matching login logic)
    $sql = "SELECT * FROM users WHERE LOWER(username) = ? OR LOWER(email) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $input, $input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(50));

        // Use prepared statement to update reset_token
        // Update reset token using user_id for more reliable matching
        $updateSql = "UPDATE users SET reset_token = ? WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("si", $token, $user['user_id']);
        $updateStmt->execute();

        // Generate reset link - works for both local and production
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        
        // For local development, use the correct path
        if (strpos($host, 'localhost') !== false) {
            $resetLink = "http://localhost/updated-system-main/Auth/reset_password.php?token=$token";
        } else {
            // For production, use dynamic path
            $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
            $resetLink = "$protocol://$host$scriptDir/reset_password.php?token=$token";
        }

        // 📩 Setup PHPMailer
        $mail = new PHPMailer(true);

        try {

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'jailmanagementsystem@gmail.com';
            $mail->Password = 'qvgaaarotcoadlbv'; // Gmail App Password (no spaces)
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Sender and recipient (set explicitly to avoid empty From)
            $mail->setFrom('jailmanagementsystem@gmail.com', 'Navotas Police Jail Management System');
            // Use the actual email from the user record, fallback to input if no email
            $recipientEmail = !empty($user['email']) ? $user['email'] : $input;
            $mail->addAddress($recipientEmail);

            // Email content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request';
            $mail->Body = "Hi, <br><br>Click the link below to reset your password:<br>
                              <a href='$resetLink'>$resetLink</a><br><br>
                              If you didn't request this, please ignore this email.";

            $mail->send();
            $message = "A password reset link has been sent to your email.";
        } catch (Exception $e) {
            $message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $message = "No account found with this email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .message {
            margin-top: 10px;
            font-size: 14px;
            color: #0074cc;
            background: #e6f2ff;
            padding: 8px;
            border-radius: 8px;
            text-align: center;
        }

        .error {
            color: #ff4d4d;
            background-color: #ffe6e6;
            padding: 8px;
            border-radius: 10px;
            font-size: 14px;
            margin-top: 5px;
            margin-bottom: 10px;
            box-shadow: inset 2px 2px 4px #d1d1d1, inset -2px -2px 4px #ffffff;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Forgot Password</h2>
        <p style="text-align: center; color: #666; margin-bottom: 20px; font-size: 14px;">
            Enter your email address or username to receive a password reset link.
        </p>
        <form method="POST">
            <label>EMAIL OR USERNAME</label>
            <div class="input-box">
                <span class="icon">📧</span>
                <input type="text" name="email" placeholder="Enter your email or username" required>
            </div>

            <?php if (!empty($message)): ?>
                <div class="<?php echo strpos($message, 'No account') !== false ? 'error' : 'message'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="login-btn">Send Reset Link</button>

            <div class="signup">
                Remembered your password? <a href="admin_login.php">Login</a>
            </div>
        </form>
    </div>
</body>

</html>