<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get visitors data
$visitors = [];
$result = $conn->query("SELECT * FROM visitors ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $visitors[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/VisitorManagement.css">

<div class="container">
    <div class="title">
        <h1><i class="fa-solid fa-users"></i> Visitor Management</h1>
    </div>
    
    <div class="table-container">
        <div class="table-header">
            <input type="text" id="visitor-search" placeholder="Search visitors...">
            <div class="filter-buttons">
                <select id="status-filter">
                    <option value="">All Status</option>
                    <option value="inside">Inside</option>
                    <option value="out">Out</option>
                    <option value="scheduled">Scheduled</option>
                </select>
            </div>
        </div>

        <div class="table-content">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Visitor ID</th>
                        <th>Full Name</th>
                        <th>Contact Number</th>
                        <th>Company</th>
                        <th>Purpose</th>
                        <th>Person to Visit</th>
                        <th>Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Queue #</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="visitors-table-body">
                    <?php foreach ($visitors as $index => $visitor): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo $visitor['visitor_id']; ?></td>
                        <td><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($visitor['contact_number']); ?></td>
                        <td><?php echo htmlspecialchars($visitor['company']); ?></td>
                        <td><?php echo htmlspecialchars($visitor['purpose']); ?></td>
                        <td><?php echo htmlspecialchars($visitor['person_to_visit']); ?></td>
                        <td><span class="status <?php echo $visitor['status']; ?>"><?php echo ucfirst($visitor['status']); ?></span></td>
                        <td><?php echo $visitor['check_in_time'] ? date('M d, Y H:i', strtotime($visitor['check_in_time'])) : '-'; ?></td>
                        <td><?php echo $visitor['check_out_time'] ? date('M d, Y H:i', strtotime($visitor['check_out_time'])) : '-'; ?></td>
                        <td><?php echo $visitor['queue_number'] ?? '-'; ?></td>
                        <td>
                            <button class="view-visitor-btn" data-id="<?php echo $visitor['visitor_id']; ?>">View</button>
                            <button class="edit-visitor-btn" data-id="<?php echo $visitor['visitor_id']; ?>">Edit</button>
                            <button class="checkin-btn" data-id="<?php echo $visitor['visitor_id']; ?>" <?php echo $visitor['status'] === 'inside' ? 'disabled' : ''; ?>>Check In</button>
                            <button class="checkout-btn" data-id="<?php echo $visitor['visitor_id']; ?>" <?php echo $visitor['status'] === 'out' ? 'disabled' : ''; ?>>Check Out</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Visitor Modal -->
<div id="visitor-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2 id="modal-title">Add New Visitor</h2>
        <form id="visitor-form">
            <input type="hidden" id="visitor-id">
            
            <div class="form-row">
                <label for="first-name">First Name:</label>
                <input type="text" id="first-name" required>
                
                <label for="last-name">Last Name:</label>
                <input type="text" id="last-name" required>
            </div>
            
            <label for="contact-number">Contact Number:</label>
            <input type="tel" id="contact-number" required>
            
            <label for="company">Company:</label>
            <input type="text" id="company">
            
            <label for="purpose">Purpose:</label>
            <input type="text" id="purpose" required>
            
            <label for="person-to-visit">Person to Visit:</label>
            <input type="text" id="person-to-visit" required>
            
            <label for="status">Status:</label>
            <select id="status" required>
                <option value="scheduled">Scheduled</option>
                <option value="inside">Inside</option>
                <option value="out">Out</option>
            </select>
            
            <button type="submit" id="save-visitor-btn">Save Visitor</button>
        </form>
    </div>
</div>

<!-- QR libraries required for Visitor QR generation and scanning -->
<script src="../Assets/js/qrious.min.js"></script>
<script src="../Assets/js/html5-qrcode.min.js"></script>
<script src="../Assets/js/VisitorManagement.js"></script>