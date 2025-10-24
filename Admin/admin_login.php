<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Navotas Police Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(rgba(0, 115, 200, 0.5), rgba(0, 115, 200, 0.5)),
                        url('../Assets/images/Background.webp') no-repeat center center/cover;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .login-header {
            margin-bottom: 30px;
        }

        .login-header h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .login-header p {
            color: #7f8c8d;
            font-size: 14px;
            margin: 0;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #7f8c8d;
            font-size: 16px;
        }

        .input-icon input {
            padding-left: 45px;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            margin-bottom: 20px;
        }

        .login-btn:hover {
            background: #2980b9;
        }

        .login-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }

        .error-message {
            background: #e74c3c;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
            font-size: 14px;
        }

        .success-message {
            background: #27ae60;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
            font-size: 14px;
        }

        .login-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .login-links a {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }

        .login-links a:hover {
            text-decoration: underline;
        }

        .loading {
            display: none;
            margin-right: 10px;
        }

        .loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .demo-credentials {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            text-align: left;
        }

        .demo-credentials h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 14px;
        }

        .demo-credentials p {
            margin: 5px 0;
            font-size: 12px;
            color: #7f8c8d;
        }

        .demo-credentials strong {
            color: #2c3e50;
        }

        @media (max-width: 480px) {
            .login-card {
                margin: 20px;
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="login-card">
            <div class="login-header">
                <h1><i class="fa-solid fa-shield-halved"></i> Admin Login</h1>
                <p>Navotas Police Jail Management System</p>
            </div>

            <div id="error-message" class="error-message"></div>
            <div id="success-message" class="success-message"></div>

            <form id="login-form">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-envelope"></i>
                        <input type="email" id="email" name="email" required placeholder="Enter your email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                    </div>
                </div>

                <div class="form-group">
                    <label for="admin_key">Admin Key</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-key"></i>
                        <input type="password" id="admin_key" name="admin_key" required placeholder="Enter admin key: JMS_123456789">
                    </div>
                </div>

                <button type="submit" class="login-btn" id="login-btn">
                    <span class="loading" id="loading">
                        <i class="fa-solid fa-spinner"></i>
                    </span>
                    <span id="btn-text">Sign In</span>
                </button>
            </form>

            <div class="login-links">
                <a href="create_admin_account.php">Create Admin Account</a>
                <a href="../index.php">Back to Main Login</a>
            </div>

            <div class="demo-credentials">
                <h4><i class="fa-solid fa-info-circle"></i> Demo Credentials</h4>
                <p><strong>SPO1 John Reyes:</strong> john.reyes@pnp.gov.ph | admin123</p>
                <p><strong>PO3 Maria Santos:</strong> maria.santos@pnp.gov.ph | admin123</p>
                <p><strong>PO2 Carlos Mendoza:</strong> carlos.mendoza@pnp.gov.ph | admin123</p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('login-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const adminKey = document.getElementById('admin_key').value;
            const errorDiv = document.getElementById('error-message');
            const successDiv = document.getElementById('success-message');
            const loginBtn = document.getElementById('login-btn');
            const loading = document.getElementById('loading');
            const btnText = document.getElementById('btn-text');
            
            // Hide previous messages
            errorDiv.style.display = 'none';
            successDiv.style.display = 'none';
            
            // Show loading state
            loginBtn.disabled = true;
            loading.style.display = 'inline-block';
            btnText.textContent = 'Signing In...';
            
            try {
                const formData = new FormData();
                formData.append('action', 'login_admin');
                formData.append('email', email);
                formData.append('password', password);
                formData.append('admin_key', adminKey);
                
                const response = await fetch('admin_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    successDiv.textContent = 'Login successful! Redirecting...';
                    successDiv.style.display = 'block';
                    
                    // Store admin info in session (handled by PHP)
                    // Redirect to dashboard after a short delay
                    setTimeout(() => {
                        window.location.href = '../Dashboard/dashboard.php';
                    }, 1500);
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.style.display = 'block';
                }
            } catch (error) {
                errorDiv.textContent = 'Error: ' + error.message;
                errorDiv.style.display = 'block';
            } finally {
                // Reset button state
                loginBtn.disabled = false;
                loading.style.display = 'none';
                btnText.textContent = 'Sign In';
            }
        });

        // Auto-fill demo credentials on click
        document.querySelectorAll('.demo-credentials p').forEach(p => {
            p.style.cursor = 'pointer';
            p.addEventListener('click', function() {
                const text = this.textContent;
                const emailMatch = text.match(/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/);
                const passwordMatch = text.match(/\|\s*([^\s]+)/);
                
                if (emailMatch) {
                    document.getElementById('email').value = emailMatch[1];
                }
                if (passwordMatch) {
                    document.getElementById('password').value = passwordMatch[1];
                }
            });
        });
    </script>
</body>
</html>
