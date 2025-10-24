<?php
session_start();

// ✅ If user is already logged in, redirect to dashboard
if (isset($_SESSION["admin_id"]) || isset($_SESSION["username"])) {
    header("Location: ../Dashboard/dashboard.php"); 
    exit();
}

include __DIR__ . '/../Includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jail Management System - Officer Portal</title>
    <script src="https://kit.fontawesome.com/aa6d55bc68.js" crossorigin="anonymous"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(-45deg, #0f1f44, #1f3b6a, #142952, #203d73);
            background-size: 400% 400%;
            animation: gradientShift 20s ease infinite;
            min-height: 100vh;
            color: #f2f4f8;
            margin: 0;
            padding: 0;
            position: relative;
            overflow: hidden;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../Assets/images/navotas-logo.png') no-repeat center;
            background-size: 50%;
            opacity: 0;
            filter: blur(2px);
            pointer-events: none;
            z-index: 1;
            animation: logoFadeIn 2s ease forwards, ambientMotion 25s ease-in-out infinite;
        }

        @keyframes logoFadeIn {
            from { opacity: 0; transform: scale(1.05); }
            to { opacity: 0.05; transform: scale(1); }
        }

        @keyframes ambientMotion {
            0%, 100% { filter: blur(0px) brightness(1); }
            50% { filter: blur(1px) brightness(1.05); }
        }

        .header {
            background: linear-gradient(135deg, #0f1f44 0%, #1f3b6a 100%);
            backdrop-filter: blur(15px);
            padding: 3rem 2rem 3rem 2rem;
            text-align: center;
            border-bottom: 1px solid #3a507b;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 10;
            opacity: 0;
            animation: fadeInUp 1.5s ease forwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeUpFast {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header-title {
            font-size: 2.6rem;
            font-weight: 700;
            color: #ffffff;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.3);
            margin-bottom: 0.8rem;
            line-height: 1.3;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-subtitle {
            font-size: 1.1rem;
            color: #c0c9e2;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.3);
            font-weight: 500;
            line-height: 1.6;
        }

        .main-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: calc(100vh - 160px);
            padding: 0.5rem 1.5rem 1rem 1.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            z-index: 5;
            margin-top: -40px;
        }

        .tagline {
            font-size: 0.9rem;
            color: #c0c9e2;
            font-style: italic;
            margin-top: 1.5rem;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            opacity: 0;
            animation: fadeUpFast 0.5s ease-out 0.15s forwards;
        }

        .login-section {
            background: rgba(25, 40, 70, 0.95);
            backdrop-filter: blur(10px);
            padding: 3.2rem;
            border-radius: 14px;
            border: 1px solid #3a507b;
            max-width: 360px;
            width: 100%;
            text-align: center;
            position: relative;
            box-shadow: 0 0 25px rgba(255, 215, 0, 0.15);
            opacity: 0;
            transform: translateY(10px);
            animation: modalFadeIn 0.4s ease-out forwards;
        }

        @keyframes modalFadeIn {
            from { 
                opacity: 0; 
                transform: translateY(10px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }


        .login-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #ffffff;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.4);
        }

        .login-description {
            font-size: 0.9rem;
            margin-bottom: 2rem;
            line-height: 1.6;
            color: #c0c9e2;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .login-button {
            background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%);
            color: #0f1f44;
            border: 1px solid #f1c644;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease-in-out;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            box-shadow: 0 6px 20px rgba(241, 198, 68, 0.3);
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
            animation: pulseGlow 10s infinite ease-in-out;
        }

        @keyframes pulseGlow {
            0%, 95%, 100% { box-shadow: 0 6px 20px rgba(241, 198, 68, 0.3); }
            97% { box-shadow: 0 0 20px rgba(255, 215, 0, 0.4); }
        }

        .login-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-button:hover::before {
            left: 100%;
        }

        .login-button:hover {
            background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%);
            transform: translateY(-2px);
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.3);
            animation: none;
        }

        .login-button i {
            margin-right: 0.5rem;
        }

        .security-notice {
            background: rgba(30, 42, 72, 0.9);
            border: 1px solid #3a507b;
            padding: 0.8rem;
            border-radius: 8px;
            font-size: 0.75rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            color: #c0c9e2;
            line-height: 1.4;
            font-weight: 500;
        }

        .security-notice i {
            color: #FFD43B;
            margin-right: 0.4rem;
            font-size: 0.8rem;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #081425;
            color: #b0b8c9;
            padding: 1rem 2rem;
            text-align: center;
            font-size: 0.7rem;
            border-top: 1px solid #3a507b;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
            z-index: 10;
        }

        .footer .copyright {
            margin-bottom: 0.3rem;
            font-weight: 500;
            color: #b0b8c9;
            line-height: 1.4;
        }

        .footer .motto {
            font-style: italic;
            opacity: 0.8;
            font-size: 0.65rem;
            color: #6b7280;
        }

        @media (max-width: 1366px) {
            .main-container {
                margin-top: -35px;
            }
        }

        @media (max-width: 1024px) {
            .main-container {
                margin-top: -30px;
            }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .header {
                padding: 1rem;
            }
            
            .main-container {
                padding: 1rem;
                margin-top: -25px;
            }
            
            .tagline {
                margin-top: 1.3rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1 class="header-title">Navotas Jail Management System</h1>
        <p class="header-subtitle">Bureau of Jail Management and Penology — National Capital Region, North Sector</p>
    </header>

    <main class="main-container">
        <div class="login-section">
            <h2 class="login-title">Authorized Officer Access</h2>
            <p class="login-description">
                This system is intended for use by authorized BJMP personnel only. Please log in using your official credentials.
            </p>
            <a href="../Auth/admin_login.php" class="login-button">
                🔐 Login to Officer Portal
            </a>
            
            <div class="security-notice">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Access to this system is monitored. Unauthorized use is strictly prohibited and may result in administrative or criminal action.</strong>
            </div>
        </div>
        
        <p class="tagline">For Authorized Personnel Only</p>
    </main>

    <footer class="footer">
        <div class="copyright">
            © 2025 Bureau of Jail Management and Penology — Navotas City Jail | NCR North Sector<br>
            All Rights Reserved.
        </div>
        <div class="motto">
            "Changing Lives, Building a Safer Nation."
        </div>
    </footer>

    <script>
        // Enhanced page load experience
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth scrolling behavior
            document.documentElement.style.scrollBehavior = 'smooth';
            
            // Add subtle parallax effect to watermark
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const watermark = document.querySelector('body::before');
                if (watermark) {
                    watermark.style.transform = `translateY(${scrolled * 0.1}px)`;
                }
            });
        });
    </script>
</body>
</html>