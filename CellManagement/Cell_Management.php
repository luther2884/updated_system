<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get cells data
$cells = [];
$result = $conn->query("SELECT 
    c.cell_id,
    c.cell_number,
    c.cell_type,
    c.capacity,
    c.current_occupancy,
    c.gender,
    c.status,
    c.cell_condition,
    COUNT(i.inmate_id) as actual_occupancy
    FROM cells c
    LEFT JOIN inmates i ON c.cell_id = i.cell_id AND i.status = 'Active'
    GROUP BY c.cell_id
    ORDER BY c.cell_number");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cells[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/Cell_Management.css">

<div class="container">
    <div class="title">
        <h1><i class="fa-solid fa-building"></i> Cell Management</h1>
        <button id="add-cell-btn" class="btn-primary">
            <i class="fa-solid fa-plus"></i> Add Cell
        </button>
    </div>
    
    <div class="grid-container">
        <div class="grid-header">
            <input type="text" id="search-input" placeholder="Search cells...">
            <div class="filter-buttons">
                <select id="cell-type-filter">
                    <option value="">All Types</option>
                    <option value="Normal">Normal</option>
                    <option value="Temporary">Temporary</option>
                    <option value="Special">Special</option>
                </select>
                <select id="status-filter">
                    <option value="">All Status</option>
                    <option value="Available">Available</option>
                    <option value="Full">Full</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Out of Service">Out of Service</option>
                </select>
            </div>
        </div>

        <!-- Cell Grid (2x4 layout) -->
        <div class="cells-grid" id="cellsGrid">
            <!-- Cell boxes will be dynamically loaded here -->
        </div>

        <!-- Pagination Controls -->
        <div class="pagination-controls" id="paginationControls" style="display: none;">
            <button id="prevPageBtn" class="pagination-btn">
                <i class="fa-solid fa-chevron-left"></i> Previous
            </button>
            <span id="pageInfo">Page 1 of 1</span>
            <button id="nextPageBtn" class="pagination-btn">
                Next <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
    </div>
</div>

<!-- Cell Details Modal -->
<div id="cell-details-modal" class="modal">
    <div class="modal-content cell-details-modal">
        <span class="close-btn">&times;</span>
        <h2 id="cell-details-title">Cell Details</h2>
        
        <div class="cell-details-content">
            <div class="cell-info-section">
                <h3>Cell Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Cell Number:</label>
                        <span id="detail-cell-number">-</span>
                    </div>
                    <div class="info-item">
                        <label>Type:</label>
                        <span id="detail-cell-type">-</span>
                    </div>
                    <div class="info-item">
                        <label>Gender:</label>
                        <span id="detail-gender">-</span>
                    </div>
                    <div class="info-item">
                        <label>Capacity:</label>
                        <span id="detail-capacity">-</span>
                    </div>
                    <div class="info-item">
                        <label>Current Occupancy:</label>
                        <span id="detail-occupancy">-</span>
                    </div>
                    <div class="info-item">
                        <label>Status:</label>
                        <span id="detail-status">-</span>
                    </div>
                    <div class="info-item">
                        <label>Condition:</label>
                        <span id="detail-condition">-</span>
                    </div>
                </div>
            </div>

            <div class="detainees-section">
                <h3>Assigned Detainees</h3>
                <div id="detainees-list" class="detainees-list">
                    <!-- Detainees will be loaded here -->
                </div>
                
                <div class="assign-detainee-section">
                    <button id="assign-detainee-btn" class="btn-primary">
                        <i class="fa-solid fa-user-plus"></i> Assign Detainee
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Assign Detainee Modal -->
<div id="assign-detainee-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2>Assign Detainee to Cell</h2>
        
        <div class="assign-content">
            <div class="search-section">
                <input type="text" id="detainee-search" placeholder="Search detainees by name or ID...">
                <div id="detainee-results" class="detainee-results">
                    <!-- Search results will appear here -->
                </div>
            </div>
            
            <div class="selected-detainee" id="selected-detainee" style="display: none;">
                <h4>Selected Detainee:</h4>
                <div id="selected-detainee-info"></div>
            </div>

            <div class="modal-footer" style="display:flex; gap:10px; justify-content:flex-end; margin-top:16px;">
                <button id="assign-cancel-btn" class="btn-secondary">Cancel</button>
                <button id="assign-action-btn" class="btn-primary" disabled>Assign</button>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Cell Modal -->
<div id="cell-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2 id="modal-title">Add New Cell</h2>
        <form id="cell-form">
            <input type="hidden" id="cell-id">
            
            <label for="cell-number">Cell Number:</label>
            <input type="text" id="cell-number" name="cell_number" required>
            
            <label for="cell-type">Cell Type:</label>
            <select id="cell-type" name="cell_type" required>
                <option value="">Select Type...</option>
                <option value="Normal">Normal</option>
                <option value="Temporary">Temporary</option>
                <option value="Special">Special</option>
            </select>
            
            <label for="capacity">Capacity:</label>
            <input type="number" id="capacity" name="capacity" min="1" max="100" required>
            
            <label for="gender">Gender:</label>
            <select id="gender" name="gender" required>
                <option value="">Select Gender...</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <option value="Available">Available</option>
                <option value="Full">Full</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Out of Service">Out of Service</option>
            </select>
            
            <label for="cell-condition">Condition:</label>
            <select id="cell-condition" name="cell_condition" required>
                <option value="Good">Good</option>
                <option value="Fair">Fair</option>
                <option value="Poor">Poor</option>
                <option value="Under Repair">Under Repair</option>
            </select>
            
            <button type="submit" id="save-cell-btn">Save Cell</button>
        </form>
    </div>
</div>

<script src="../Assets/js/CellManagement.js"></script>