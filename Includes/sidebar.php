<nav class="sidebar-container" id="contentSideBtn">
    
    <div class="sidebar-content">
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="#" class="nav-link active" data-page="../Dashboard/dashboard_content.php">
                    <i class="fa-solid fa-house-chimney"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../Booking/Booking.php">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span class="nav-text">Booking</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../InmateManagement/inmatemanagement.php">
                    <i class="fa-solid fa-user-injured"></i>
                    <span class="nav-text">Inmate Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../SentenceTracking/SentenceTracking.php">
                    <i class="fa-solid fa-scale-balanced"></i>
                    <span class="nav-text">Sentence Tracking</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../CellManagement/Cell_Management.php">
                    <i class="fa-solid fa-city"></i>
                    <span class="nav-text">Cell Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../VisitorManagement/VisitorManagement.php">
                    <i class="fa-solid fa-user-friends"></i>
                    <span class="nav-text">Visitor Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../EventManagement/event_content.php">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span class="nav-text">Event Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../StaffManagement/staff_content.php">
                    <i class="fa-solid fa-user-tie"></i>
                    <span class="nav-text">Staff Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../Analytics/analytics_content.php">
                    <i class="fa-solid fa-chart-simple"></i>
                    <span class="nav-text">Analytics</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="../Archive/archive_list.php">
                    <i class="fa-solid fa-archive"></i>
                    <span class="nav-text">Archive</span>
                </a>
            </li>
        </ul>
    </div>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?php 
                // Get fresh admin data for sidebar
                if (isset($_SESSION['admin_id']) && isset($conn)) {
                    $adminId = $_SESSION['admin_id'];
                    $stmt = $conn->prepare("SELECT full_name, profile_photo FROM admins WHERE id = ?");
                    $stmt->bind_param("i", $adminId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $admin = $result->fetch_assoc();
                    $stmt->close();
                    
                    if ($admin) {
                        $_SESSION['fullname'] = $admin['full_name'];
                        $_SESSION['admin_photo'] = $admin['profile_photo'];
                        $_SESSION['profile_picture'] = $admin['profile_photo'] ? '../' . $admin['profile_photo'] : '../Assets/images/admin-colored.png';
                    }
                }
                ?>
                <img src="<?php echo htmlspecialchars($_SESSION['profile_picture'] ?? '../Assets/images/admin-colored.png'); ?>?v=<?php echo time(); ?>" alt="User Avatar" onerror="this.src='../Assets/images/admin-colored.png'">
            </div>
            <div class="user-details">
                <span class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Admin'); ?></span>
                <span class="user-role"><?php echo ucfirst($_SESSION['role'] ?? 'Admin'); ?></span>
            </div>
        </div>
        <!-- Sidebar actions removed per requirement (Settings, Logout) -->
    </div>
</nav>
