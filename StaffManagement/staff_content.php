<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// First, ensure all admins are synced to staff table
require_once __DIR__ . '/../Admin/admin_api.php';
syncAllAdminsToStaff();

// Get staff data ordered by created_at DESC to show newest first
// But sequential numbers should be based on creation order (oldest = 1, newest = highest)
$staff = [];
$sql = "
    SELECT s.*, 
           CONCAT(s.first_name, ' ', s.last_name) as full_name,
           ROW_NUMBER() OVER (ORDER BY s.created_at ASC) AS sequential_number
    FROM staff s
    ORDER BY s.created_at DESC
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $staff[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/StaffManagement.css">

<div class="container">
    <div class="title"><h1>STAFF MANAGEMENT</h1></div>
    
    <div class="table-container">
        <div class="table-header">
            <button id="add-staff-btn">+ Add Staff</button>
            <input type="text" id="staff-search" placeholder="Search staff...">
            <div class="filter-buttons">
                <select id="status-filter">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Suspended">Suspended</option>
                </select>
            </div>
        </div>

        <div class="table-content">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Staff ID</th>
                        <th>Badge Number</th>
                        <th>Full Name</th>
                        <th>Position</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Hire Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="staff-table-body">
                    <?php foreach ($staff as $member): ?>
                    <tr>
                        <td><?php echo $member['sequential_number']; ?></td>
                        <td><?php echo $member['staff_id']; ?></td>
                        <td><?php echo htmlspecialchars($member['badge_number']); ?></td>
                        <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($member['position']); ?></td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                        <td><?php echo htmlspecialchars($member['phone'] ?? 'Not provided'); ?></td>
                        <td><span class="status <?php echo strtolower($member['status']); ?>"><?php echo $member['status']; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($member['hire_date'])); ?></td>
                        <td>
                            <button class="view-staff-btn" data-id="<?php echo $member['staff_id']; ?>">View</button>
                            <button class="edit-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Edit</button>
                            <button class="archive-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Archive</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Staff Modal -->
<div id="staff-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2 id="modal-title">Add New Staff</h2>
        <form id="staff-form">
            <input type="hidden" id="staff-id">
            
            <div class="form-row">
                <label for="full-name">Full Name:</label>
                <input type="text" id="full-name" required placeholder="Enter Full Name">
            </div>
            
            <div class="form-row">
                <label for="badge-number">Badge Number:</label>
                <input type="text" id="badge-number" required placeholder="e.g., PNP-2025-XXXX">
            </div>
            
            <div class="form-row">
                <label for="position">Position:</label>
                <select id="position" required>
                    <option value="">Select Position</option>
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
            
            <div class="form-row">
                <label for="email">Email Address:</label>
                <input type="email" id="email" placeholder="Enter Email Address">
            </div>
            
            <div class="form-row">
                <label for="phone">Phone Number:</label>
                <input type="tel" id="phone" placeholder="Enter Phone Number">
            </div>
            
            <button type="submit" id="save-staff-btn">Save Staff</button>
        </form>
    </div>
</div>

<script src="../Assets/js/StaffManagement.js"></script>





