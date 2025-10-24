<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
$userRole = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Archive Hub - Navotas Police Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <style>
        .archive-container {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .archive-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #0d6efd;
        }
        
        .archive-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0d6efd;
            margin: 0;
        }
        
        .archive-controls {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .archive-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
            overflow-x: auto;
        }
        
        .tab-button {
            padding: 12px 20px;
            border: none;
            background: #f8f9fa;
            color: #495057;
            cursor: pointer;
            border-radius: 8px 8px 0 0;
            font-weight: 500;
            transition: all 0.2s;
            white-space: nowrap;
        }
        
        .tab-button.active {
            background: #0d6efd;
            color: white;
        }
        
        .tab-button:hover:not(.active) {
            background: #e9ecef;
        }
        
        .filters-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #495057;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #0d6efd;
            box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .btn-primary {
            background: #0d6efd;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }
        
        .btn-primary:hover {
            background: #0b5ed7;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }
        
        .btn-secondary:hover {
            background: #5c636a;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.2s;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-success {
            background: #198754;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.2s;
        }
        
        .btn-success:hover {
            background: #157347;
        }
        
        .btn-info {
            background: #0dcaf0;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.2s;
        }
        
        .btn-info:hover {
            background: #0bb5d8;
        }
        
        .archive-table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .archive-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .archive-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }
        
        .archive-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .archive-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-archived {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-restored {
            background: #d1e7dd;
            color: #0f5132;
        }
        
        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .pagination-info {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .pagination-controls {
            display: flex;
            gap: 8px;
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            padding: 12px 16px;
            border-radius: 6px;
            color: white;
            font-weight: 500;
            margin-bottom: 8px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        }
        
        .toast.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .toast.success {
            background: #198754;
        }
        
        .toast.error {
            background: #dc3545;
        }
        
        .toast.info {
            background: #0dcaf0;
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 10000;
            display: none;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 8px;
            max-width: 90vw;
            max-height: 90vh;
            overflow: auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #495057;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
        }
        
        .close-btn:hover {
            color: #495057;
        }
        
        .json-viewer {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            max-height: 400px;
            overflow: auto;
        }
        
        .archived-badge {
            display: inline-block;
            background: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .archive-container {
                padding: 10px;
            }
            
            .archive-header {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .archive-controls {
                justify-content: center;
            }
            
            .filters-section {
                grid-template-columns: 1fr;
            }
            
            .archive-table {
                font-size: 0.85rem;
            }
            
            .archive-table th,
            .archive-table td {
                padding: 8px;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="archive-container" style="padding-top: 90px;">
        <div class="archive-header">
            <h1 class="archive-title">
                <i class="fa-solid fa-archive"></i> Archive Hub
            </h1>
            <div class="archive-controls">
                <a href="../Dashboard/dashboard.php" class="btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Module Tabs -->
        <div class="archive-tabs">
            <button class="tab-button active" data-module="">All Modules</button>
            <button class="tab-button" data-module="InmateManagement">Inmates</button>
            <button class="tab-button" data-module="Booking">Bookings</button>
            <button class="tab-button" data-module="VisitorManagement">Visitors</button>
            <button class="tab-button" data-module="EventManagement">Events</button>
            <button class="tab-button" data-module="StaffManagement">Staff</button>
            <button class="tab-button" data-module="SentenceTracking">Sentences</button>
            <button class="tab-button" data-module="CellManagement">Cells</button>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <div class="filter-group">
                <label for="archive-search">Global Search</label>
                <input type="text" id="archive-search" placeholder="Search by ID, name, or content...">
            </div>
            <div class="filter-group">
                <label for="archive-by-filter">Archived By</label>
                <select id="archive-by-filter">
                    <option value="">All Users</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="date-from-filter">From Date</label>
                <input type="date" id="date-from-filter">
            </div>
            <div class="filter-group">
                <label for="date-to-filter">To Date</label>
                <input type="date" id="date-to-filter">
            </div>
            <div class="action-buttons">
                <button id="archive-refresh" class="btn-primary">
                    <i class="fa-solid fa-refresh"></i> Refresh
                </button>
                <button id="archive-export" class="btn-secondary">
                    <i class="fa-solid fa-download"></i> Export CSV
                </button>
            </div>
        </div>

        <!-- Archive Table Container -->
        <div class="archive-table-container">
            <table id="archive-table" class="archive-table">
                <thead>
                    <tr id="table-headers">
                        <!-- Headers will be dynamically generated based on module -->
                    </tr>
                </thead>
                <tbody id="archive-table-body">
                    <!-- Data will be dynamically loaded -->
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <div class="pagination-info" id="pagination-info">
                Loading...
            </div>
            <div class="pagination-controls" id="pagination-controls">
                <!-- Pagination controls will be dynamically generated -->
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- View Modal -->
    <div class="modal-overlay" id="view-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Archive Record Details</h3>
                <button class="close-btn" id="close-view-modal">&times;</button>
            </div>
            <div class="modal-body" id="view-modal-body">
                <!-- Content will be dynamically loaded -->
            </div>
            <div class="modal-footer">
                <button class="btn-success" id="restore-from-modal">
                    <i class="fa-solid fa-undo"></i> Restore
                </button>
                <button class="btn-secondary" id="close-view-modal-btn">Close</button>
            </div>
        </div>
    </div>

    <script src="../Assets/js/Modal.js"></script>
    <script src="../Assets/js/Archive.js"></script>
</body>
</html>