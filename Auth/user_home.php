<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Check if user has correct role
if ($_SESSION['role'] !== 'user') {
    header("Location: ../Dashboard/dashboard.php");
    exit();
}

$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'] ?? $username;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        .user-dashboard {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .dashboard-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        .welcome-header {
            margin-bottom: 30px;
        }
        .welcome-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }
        .welcome-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }
        .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .user-info h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
        }
        .info-value {
            color: #2c3e50;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3498db;
            color: white;
        }
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        .features-section {
            margin-top: 30px;
            text-align: left;
        }
        .features-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            text-align: center;
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 8px 0;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .feature-list li i {
            color: #27ae60;
        }
    </style>
</head>
<body>
    <div class="user-dashboard">
        <div class="dashboard-container">
            <div class="welcome-header">
                <h1><i class="fas fa-user-circle"></i> User Dashboard</h1>
                <p>Welcome to the Jail Management System</p>
            </div>

            <div class="user-info">
                <h3><i class="fas fa-user"></i> Account Information</h3>
                <div class="info-item">
                    <span class="info-label">Full Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($fullname); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?php echo htmlspecialchars($username); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Role:</span>
                    <span class="info-value">Visitor/User</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Login Time:</span>
                    <span class="info-value"><?php echo date('M d, Y H:i:s'); ?></span>
                </div>
            </div>

            <div class="action-buttons">
                <a href="../homepage/index.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Homepage
                </a>
                <a href="forgot_password.php" class="btn btn-secondary">
                    <i class="fas fa-key"></i> Change Password
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>

            <div class="features-section">
                <h3><i class="fas fa-info-circle"></i> Available Features</h3>
                <ul class="feature-list">
                    <li><i class="fas fa-check"></i> View public information</li>
                    <li><i class="fas fa-check"></i> Access homepage content</li>
                    <li><i class="fas fa-check"></i> Change account settings</li>
                    <li><i class="fas fa-check"></i> Contact system administrators</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>