<?php
session_start();
if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["username"])) {
    header("Location: ../Auth/admin_login.php");
    exit();
}

require_once __DIR__ . '/../Includes/db.php';

// Handle both admin and user sessions
if (isset($_SESSION["admin_id"])) {
    // Admin session - get fresh data from database
    $adminId = $_SESSION["admin_id"];
    $stmt = $conn->prepare("SELECT full_name, email, profile_photo, rank FROM admins WHERE id = ?");
    $stmt->bind_param("i", $adminId);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();

    if ($admin) {
        $fullname = $admin['full_name'];
        $userRole = 'admin';

        // Update session with fresh data
        $_SESSION['admin_name'] = $fullname;
        $_SESSION['fullname'] = $fullname;
        $_SESSION['profile_picture'] = $admin['profile_photo'] ? '../' . $admin['profile_photo'] : '../Assets/images/admin-colored.png';
        $_SESSION['role'] = 'admin';
    } else {
        $fullname = $_SESSION["admin_name"] ?? 'Admin';
        $userRole = 'admin';
    }
} else {
    // Legacy user session
    $username = $_SESSION["username"];
    $userRole = $_SESSION["role"] ?? 'user';

    // Check if user has access to activity log (admin, officer, staff only)
    if (!in_array($userRole, ['admin', 'officer', 'staff'])) {
        header("Location: ../Auth/user_home.php");
        exit();
    }

    $query = $conn->prepare("SELECT fullname FROM users WHERE username = ?");
    $query->bind_param("s", $username);
    $query->execute();
    $query->bind_result($fullname);
    $query->fetch();
    $query->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Activity Log | Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/dashboard.css" />
    <link rel="stylesheet" href="../Assets/css/Booking.css">
    <link rel="stylesheet" href="../Assets/css/inmatemanagement.css">
    <link rel="stylesheet" href="../Assets/css/SentenceTracking.css">
    <link rel="stylesheet" href="../Assets/css/Cell_Management.css">
    <link rel="stylesheet" href="../Assets/css/VisitorManagement.css">
    <link rel="stylesheet" href="../Assets/css/EnhancedSidebar.css">
    <link rel="stylesheet" href="../Assets/css/NotificationSystem.css">
    <link rel="stylesheet" href="../Assets/css/ActivityLog.css">
    <script src="https://kit.fontawesome.com/aa6d55bc68.js" crossorigin="anonymous"></script>
    <script src="../Assets/js/Settings.js"></script>
</head>

<body>
    <?php include __DIR__ . '/../Includes/sidebar.php'; ?>

    <!-- Mobile backdrop overlay -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <header class="header-container">
        <div class="sidebar-toggle-btn" id="sidebarToggle">
            <img src="../Assets/images/hamburger.png" height="20" width="20" alt="Toggle Sidebar">
        </div>
        <div class="head-logo">
            <img src="../Assets/images/pnp-main-logo.png?v=3" alt="logo" />
            <span class="logo-text">Navotas Police Jail Management System</span>
        </div>

        <!-- Facebook-style Notification Bell -->
        <div class="notification-container">
            <div class="notification-bell" id="notificationBell">
                <i class="fa-solid fa-bell"></i>
                <span class="notification-badge hidden" id="notificationBadge">0</span>
            </div>
            <div class="notification-dropdown" id="notificationDropdown">
                <div class="notification-header">
                    <h3>Notifications</h3>
                    <div class="notification-actions">
                        <button id="markAllReadBtn" class="btn-mark-all">Mark All Read</button>
                    </div>
                </div>
                <div class="notification-list" id="notificationList">
                    <div class="notification-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <p>Loading notifications...</p>
                    </div>
                </div>
                <div class="notification-footer">
                    <a href="#" id="viewAllNotifications">View All Notifications</a>
                </div>
            </div>
        </div>

        <div class="user-avatar-dropdown">
            <div class="button-dropdown" id="openBtn">
                <img src="../Assets/images/admin-colored.png" height="40" width="40" alt="User Avatar" />
                <img src="../Assets/images/drop-down-arrow.png" height="15" width="15" alt="Dropdown Arrow" />
            </div>
            <div class="dropdown-content" id="modalBox">
                <div class="user-info">
                    <img src="../Assets/images/admin-colored.png" height="40" width="40" alt="User Avatar" />
                    <div class="user-info-name">
                        <h4><?php echo htmlspecialchars($fullname ?: $username); ?></h4>
                        <p>Administrator</p>
                    </div>
                </div>
                <div class="user-links">
                    <a href="../Dashboard/edit-profile.php" class="nav-link">
                        <img src="../Assets/images/edit.png" height="25" width="25" alt="Edit Profile" />
                        <p>Edit Profile</p>
                    </a>
                    <a href="#" class="nav-link">
                        <img src="../Assets/images/save-instagram.png" height="25" width="25" alt="Saves" />
                        <p>Saves</p>
                    </a>
                </div>
                <div class="logout">
                    <a href="../Auth/logout.php" class="nav-link">
                        <img src="../Assets/images/logout.png" height="25" width="25" alt="Log Out" />
                        <p>Log Out</p>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <section id="main-content" class="main-content-container">
        <div class="activity-log-container">
            <div class="activity-log-header">
                <h1>Activity Log</h1>
                <p>Track all system activities and admin actions</p>
            </div>

            <!-- Filter Bar -->
            <div class="activity-filter-bar">
                <div class="filter-group">
                    <label for="searchFilter">Search:</label>
                    <input type="text" id="searchFilter" placeholder="Search activities..." />
                </div>
                <div class="filter-group">
                    <label for="adminFilter">Admin:</label>
                    <select id="adminFilter">
                        <option value="">All Admins</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="actionFilter">Action Type:</label>
                    <select id="actionFilter">
                        <option value="">All Actions</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="dateFromFilter">From Date:</label>
                    <input type="date" id="dateFromFilter" />
                </div>
                <div class="filter-group">
                    <label for="dateToFilter">To Date:</label>
                    <input type="date" id="dateToFilter" />
                </div>
                <div class="filter-actions">
                    <button id="applyFilters" class="btn-primary">Apply Filters</button>
                    <button id="clearFilters" class="btn-secondary">Clear</button>
                </div>
            </div>

            <!-- Activity List -->
            <div class="activity-list-container">
                <div class="activity-loader">
                    <div class="spinner"></div>
                    <p>Loading activities...</p>
                </div>
                <div class="activity-error"></div>
                <div id="activityList" class="activity-list">
                    <!-- Activities will be loaded here -->
                </div>
                <div id="noActivities" class="no-activities" style="display: none;">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <p>No activities found</p>
                </div>
            </div>

            <!-- Pagination -->
            <div id="pagination" class="pagination-container">
                <!-- Pagination will be loaded here -->
            </div>
        </div>
    </section>

    <script src="../Assets/js/Dashboard.js"></script>
    <script src="../Assets/js/NotificationSystem.js"></script>
    <script src="../Assets/js/EnhancedSidebar.js"></script>
    <script src="../Assets/js/ActivityLog.js"></script>
</body>

</html>