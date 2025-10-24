<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account - Navotas Police Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-form-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-header h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .form-header p {
            color: #7f8c8d;
            font-size: 16px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
        }

        .input-group {
            display: flex;
            align-items: center;
            position: relative;
        }

        .input-group input {
            flex: 1;
            padding-right: 45px;
        }

        .input-group .btn-outline-secondary {
            position: absolute;
            right: 2px;
            top: 50%;
            transform: translateY(-50%);
            padding: 8px 12px;
            border: none;
            background: transparent;
            color: #7f8c8d;
            cursor: pointer;
            border-radius: 6px;
            transition: color 0.3s ease;
        }

        .input-group .btn-outline-secondary:hover {
            color: #3498db;
            background: rgba(52, 152, 219, 0.1);
        }

        .paste-warning {
            position: absolute;
            left: 0;
            bottom: -20px;
            color: #dc3545;
            font-size: 12px;
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
            pointer-events: none;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .photo-upload-section {
            grid-column: 1 / -1;
            border: 2px dashed #bdc3c7;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
        }

        .photo-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            display: none;
            border: 4px solid #3498db;
        }

        .upload-icon {
            font-size: 48px;
            color: #bdc3c7;
            margin-bottom: 15px;
        }

        .upload-text {
            color: #7f8c8d;
            margin-bottom: 15px;
        }

        .file-input {
            display: none;
        }

        .upload-btn {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .upload-btn:hover {
            background: #2980b9;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .error-message {
            background: #e74c3c;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }

        .success-message {
            background: #27ae60;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }

        .required {
            color: #e74c3c;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-form-container">
        <div class="form-header">
            <h1><i class="fa-solid fa-user-shield"></i> Create Admin Account</h1>
            <p>Create a new administrator account with profile photo and tracking capabilities</p>
        </div>

        <div id="error-message" class="error-message"></div>
        <div id="success-message" class="success-message"></div>

        <form id="admin-form" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" required placeholder="L_NAME, F_NAME, M_NAME" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();">
                </div>

                <div class="form-group">
                    <label for="badge_number">Badge Number <span class="required">*</span></label>
                    <input type="text" id="badge_number" name="badge_number" required placeholder="PNP-2025-XXXX">
                </div>

                <div class="form-group">
                    <label for="rank">Rank / Position <span class="required">*</span></label>
                    <select id="rank" name="rank" required>
                        <option value="">Select Rank</option>
                        <option value="Police General">Police General</option>
                        <option value="Police Lieutenant General">Police Lieutenant General</option>
                        <option value="Police Major General">Police Major General</option>
                        <option value="Police Brigadier General">Police Brigadier General</option>
                        <option value="Police Colonel">Police Colonel</option>
                        <option value="Police Lieutenant Colonel">Police Lieutenant Colonel</option>
                        <option value="Police Major">Police Major</option>
                        <option value="Police Captain">Police Captain</option>
                        <option value="Police Lieutenant">Police Lieutenant</option>
                        <option value="Police Executive Master Sergeant">Police Executive Master Sergeant</option>
                        <option value="Police Chief Master Sergeant">Police Chief Master Sergeant</option>
                        <option value="Police Senior Master Sergeant">Police Senior Master Sergeant</option>
                        <option value="Police Master Sergeant">Police Master Sergeant</option>
                        <option value="Police Staff Sergeant">Police Staff Sergeant</option>
                        <option value="Police Corporal">Police Corporal</option>
                        <option value="Patrolman/Patrolwoman">Patrolman/Patrolwoman</option>
                    </select>
                </div>


                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" required placeholder="09123456789">
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter Password" required minlength="8">
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleVisibility('password')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group" style="position: relative;">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div class="input-group">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type your password" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleVisibility('confirm_password')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                    <small id="pasteWarning" class="paste-warning">
                        ⚠️ <span>Pasting is disabled for security reasons</span>
                    </small>
                </div>

                <div class="form-group">
                    <label for="admin_key">Admin Key <span class="required">*</span></label>
                    <div class="input-group">
                        <input type="password" id="admin_key" name="admin_key" class="form-control" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleVisibility('admin_key')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label>Profile Photo</label>
                    <div class="photo-upload-section">
                        <img id="photo-preview" class="photo-preview" alt="Profile Photo Preview">
                        <div id="upload-placeholder">
                            <i class="fa-solid fa-camera upload-icon"></i>
                            <div class="upload-text">Click to upload profile photo</div>
                            <button type="button" class="upload-btn" onclick="document.getElementById('profile_photo').click()">
                                <i class="fa-solid fa-upload"></i> Choose Photo
                            </button>
                        </div>
                        <input type="file" id="profile_photo" name="profile_photo" class="file-input" accept="image/*">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='../index.php'">
                    <i class="fa-solid fa-arrow-left"></i> Back to Login
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus"></i> Create Admin Account
                </button>
            </div>
        </form>
    </div>

    <script>
        // Block paste, copy, and cut on confirm password field
        const confirmPassword = document.getElementById('confirm_password');
        const pasteWarning = document.getElementById('pasteWarning');

        ['paste', 'copy', 'cut'].forEach(eventType => {
            confirmPassword.addEventListener(eventType, (e) => {
                e.preventDefault();
                pasteWarning.style.opacity = '1';
                clearTimeout(pasteWarning.timeout);
                pasteWarning.timeout = setTimeout(() => {
                    pasteWarning.style.opacity = '0';
                }, 3000);
            });
        });

        // Toggle password visibility
        function toggleVisibility(id) {
            const input = document.getElementById(id);
            const button = input.parentElement.querySelector('button');
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Photo preview functionality
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('photo-preview');
                    const placeholder = document.getElementById('upload-placeholder');
                    
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        });

        // Form submission
        document.getElementById('admin-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const errorDiv = document.getElementById('error-message');
            const successDiv = document.getElementById('success-message');
            
            // Hide previous messages
            errorDiv.style.display = 'none';
            successDiv.style.display = 'none';
            
            // Validate passwords match
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                errorDiv.textContent = 'Passwords do not match';
                errorDiv.style.display = 'block';
                return;
            }
            
            try {
                // Add the action parameter
                formData.append('action', 'create_admin');
                
                const response = await fetch('admin_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    successDiv.textContent = result.message;
                    successDiv.style.display = 'block';
                    this.reset();
                    document.getElementById('photo-preview').style.display = 'none';
                    document.getElementById('upload-placeholder').style.display = 'block';
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.style.display = 'block';
                }
            } catch (error) {
                errorDiv.textContent = 'Error creating admin account: ' + error.message;
                errorDiv.style.display = 'block';
            }
        });
    </script>
</body>
</html>
