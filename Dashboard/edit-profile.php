<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../Auth/admin_login.php");
    exit();
}

$adminId = $_SESSION['admin_id'];
$errorMsg = '';
$successMsg = '';

// Get current admin data
$admin = null;
if ($conn) {
    $stmt = $conn->prepare("SELECT full_name, email, rank, badge_number, profile_photo FROM admins WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $adminId);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Handle profile photo upload
    $newProfilePhoto = $admin['profile_photo'] ?? null;
    
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/admins/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileExtension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $fileName = strtolower(str_replace(' ', '_', $fullname)) . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $filePath)) {
            $newProfilePhoto = '/uploads/admins/' . $fileName;
            
            // Delete old profile photo if it exists
            if ($admin['profile_photo'] && $admin['profile_photo'] !== $newProfilePhoto) {
                $oldFilePath = '../' . $admin['profile_photo'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
        }
    }
    
    // Update database
    if ($conn) {
        $update = $conn->prepare("UPDATE admins SET full_name=?, email=?, profile_photo=? WHERE id=? LIMIT 1");
        if ($update) {
            $update->bind_param("sssi", $fullname, $email, $newProfilePhoto, $adminId);
            if ($update->execute()) {
                // Update session variables
                $_SESSION['fullname'] = $fullname;
                $_SESSION['admin_name'] = $fullname;
                $_SESSION['admin_email'] = $email;
                $_SESSION['admin_photo'] = $newProfilePhoto;
                $_SESSION['profile_picture'] = $newProfilePhoto ? '../' . $newProfilePhoto : '../Assets/images/admin-colored.png';
                
                // Refresh admin data from database
                $refreshStmt = $conn->prepare("SELECT full_name, email, rank, badge_number, profile_photo FROM admins WHERE id = ? LIMIT 1");
                $refreshStmt->bind_param("i", $adminId);
                $refreshStmt->execute();
                $refreshResult = $refreshStmt->get_result();
                $admin = $refreshResult->fetch_assoc();
                $refreshStmt->close();
                
                $successMsg = "✅ Profile updated successfully!";
            } else {
                $errorMsg = "❌ Error updating profile: " . $conn->error;
            }
            $update->close();
        }
    }
}

// Get current values for display
$fullname = $admin['full_name'] ?? '';
$email = $admin['email'] ?? '';
$rank = $admin['rank'] ?? '';
$badge = $admin['badge_number'] ?? '';
$profilePhoto = $admin['profile_photo'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Profile Setup</title>
    <link rel="stylesheet" href="../Assets/css/edit-profile.css">
    <style>
        .profile-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .profile-container {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 680px;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .profile-header h1 {
            margin: 0 0 6px 0;
            font-weight: 700;
            color: #1f2937;
        }
        .profile-header p {
            margin: 0;
            color: #6b7280;
        }
        .profile-photo-section {
            text-align: center;
            margin: 30px 0;
        }
        .profile-photo-section img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #3b82f6;
            box-shadow: 0 6px 16px rgba(59,130,246,.25);
        }
        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #3b82f6;
            color: #fff;
            border-radius: 999px;
            padding: 10px 16px;
            cursor: pointer;
            border: none;
            font-weight: 600;
            margin-top: 12px;
        }
        .upload-btn:hover {
            background: #2563eb;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            font-weight: 600;
            font-size: 14px;
            color: #374151;
            display: block;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
        }
        .form-group input:disabled {
            background: #f9fafb;
            color: #6b7280;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .btn-primary {
            background: #1f6feb;
            color: #fff;
            border: none;
            padding: 12px 16px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }
        .btn-primary:hover {
            background: #1d4ed8;
        }
        .btn-secondary {
            background: #9ca3af;
            color: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
            width: 100%;
        }
        .btn-secondary:hover {
            background: #6b7280;
        }
        .message {
            padding: 10px 14px;
            border-radius: 8px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
    </style>
</head>
<body>
    <div class="profile-page">
        <div class="profile-container">
            <div class="profile-header">
                <h1>Admin Profile Setup</h1>
                <p>Update your officer information and profile photo</p>
            </div>

            <div class="profile-photo-section">
                <img id="profile-image" src="<?php echo htmlspecialchars($profilePhoto ? '../' . $profilePhoto . '?v=' . time() : '../Assets/images/admin-colored.png'); ?>" alt="avatar" onerror="this.src='../Assets/images/admin-colored.png'">
                
                <button type="button" class="upload-btn" onclick="document.getElementById('profile_photo').click()">
                    📷 Change Photo
                </button>
            </div>

            <?php if (!empty($successMsg)): ?>
                <div class="message success"><?php echo $successMsg; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($errorMsg)): ?>
                <div class="message error"><?php echo $errorMsg; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input id="profile_photo" name="profile_photo" type="file" accept="image/*" style="display:none;" />
                <div class="form-group">
                    <label for="fullname">Full Name</label>
                    <input type="text" id="fullname" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Badge Number / Officer ID</label>
                        <input type="text" value="<?php echo htmlspecialchars($badge); ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label>Rank / Position</label>
                        <input type="text" value="<?php echo htmlspecialchars($rank); ?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>

                <button type="submit" class="btn-primary">💾 Save Profile Changes</button>
                <a href="../Dashboard/dashboard.php" class="btn-secondary">🏠 Back to Dashboard</a>
            </form>
        </div>
    </div>

    <script>
        // Handle profile photo preview
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validate file type
                if (!file.type.startsWith('image/')) {
                    alert('Please select a valid image file.');
                    this.value = '';
                    return;
                }
                
                // Validate file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB.');
                    this.value = '';
                    return;
                }
                
                // Show preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('profile-image');
                    img.src = e.target.result + '?v=' + Date.now();
                    
                    // Show success message
                    const button = document.querySelector('.upload-btn');
                    const originalText = button.innerHTML;
                    button.innerHTML = '✅ Photo Selected';
                    button.style.background = '#10b981';
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.style.background = '#3b82f6';
                    }, 2000);
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Force refresh profile image after successful update
        <?php if (!empty($successMsg)): ?>
        setTimeout(function() {
            const img = document.getElementById('profile-image');
            if (img) {
                const currentSrc = img.src;
                const newSrc = currentSrc.split('?')[0] + '?v=' + Date.now();
                img.src = newSrc;
            }
        }, 100);
        <?php endif; ?>
        
        // Add visual feedback for form submission
        document.querySelector('form').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('profile_photo');
            if (fileInput.files.length > 0) {
                const submitBtn = document.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '💾 Saving...';
                submitBtn.disabled = true;
            }
        });
    </script>
</body>
</html>