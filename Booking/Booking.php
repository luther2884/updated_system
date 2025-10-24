<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';
?>

<link rel="stylesheet" href="../Assets/css/Booking.css">

<div class="container">
        <div class="title"><h1>BOOKING MANAGEMENT</h1></div>
        <div class="table-container">
            <div class="table-header">
                <button id = "add-booking-btn">+ Add Booking</button>
                <input type ="text" id="search-input" placeholder="Search...">
                <div class="filter-buttons">
                    <select name="gender" id="gender-filter">
                        <option value="all-gender">All Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>

                    <select name="age" id="age-filter">
                        <option value="all-age">All Age</option>
                        <option value="18-25">18-25</option>
                        <option value="26-35">26-35</option>
                        <option value="36-50">36-50</option>
                        <option value="50-plus">50+</option>
                    </select>
                </div>
            </div>

            <div class="table-content">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Charge</th>
                            <th>Status</th>
                            <th>Booked At</th>
                            <th>Arresting Officer</th>
                            <th>Bail Amount</th>
                            <th>Last Update</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="users-table-body">
                        </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- The Booking CRUD Modal (now also for viewing details) -->
    <div id="crud-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2 id="modal-title">Booking Details</h2> <!-- Added ID for dynamic title -->
            <form id="booking-form" enctype="multipart/form-data">
                <input type="hidden" id="booking_id" name="booking_id">
                <input type="hidden" id="inmate_id" name="inmate_id">
                <label>Full Name:</label>
                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:10px">
                    <input type="text" id="first_name" name="first_name" placeholder="First Name" required>
                    <input type="text" id="middle_name" name="middle_name" placeholder="Middle Name">
                    <input type="text" id="last_name" name="last_name" placeholder="Last Name" required>
                </div>
                <label for="age">Age:</label>
                <input type="number" id="age" name="age" required>
                <label for="gender">Gender:</label>
                <select name="gender" id="gender" required>
                    <option value="" disabled selected>Select Gender...</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
                <label for="charge">Charge:</label>
                <input type="text" id="charge" name="charge" required>
                <label for="status">Status:</label>
                <select name="status" id="status" required>
                    <option value="" disabled selected>Select Status...</option>
                    <option value="In Custody">In Custody</option>
                    <option value="Released">Released</option>
                    <option value="Transferred">Transferred</option>
                </select>
                <label for="booked_at">Booked At:</label>
                <input type="datetime-local" id="booked_at" name="booked_at" required>
                <label for="arresting_officer">Arresting Officer:</label>
                <input type="text" id="arresting_officer" name="arresting_officer" required>
                <label for="bail_amount">Bail Amount (₱):</label>
                <input type="number" id="bail_amount" name="bail_amount" step="0.01" placeholder="₱0.00" required>

                <!-- Emergency Contact Information Section -->
                <div class="emergency-contact-section">
                    <h3>Emergency Contact Information</h3>
                    
                    <label for="emergency_last_name">Last Name:</label>
                    <input type="text" id="emergency_last_name" name="emergency_last_name" placeholder="Last Name" required>
                    
                    <label for="emergency_first_name">First Name:</label>
                    <input type="text" id="emergency_first_name" name="emergency_first_name" placeholder="First Name" required>
                    
                    <label for="emergency_middle_name">Middle Name:</label>
                    <input type="text" id="emergency_middle_name" name="emergency_middle_name" placeholder="Middle Name" required>
                    
                    <label for="emergency_email">Email Address:</label>
                    <input type="email" id="emergency_email" name="emergency_email" placeholder="email@example.com" required data-no-uppercase>
                    
                    <label for="emergency_phone">Phone Number:</label>
                    <input type="tel" id="emergency_phone" name="emergency_phone" placeholder="+63 9XX XXX XXXX" required>
                    
                    <label for="emergency_relationship">Relationship:</label>
                    <input type="text" id="emergency_relationship" name="emergency_relationship" placeholder="e.g., Spouse, Parent, Sibling" required>
                </div>

                <!-- Section to display existing files -->
                <div id="existing-files-display" style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0;">Existing Uploads:</h3>
                        <button type="button" id="download-files-btn" style="display: block; padding: 8px 16px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; margin-left: auto;">
                            📄 Download PDF Report
                        </button>
                    </div>
                    <div id="existing-mugshots"></div>
                    <div id="existing-fingerprints"></div>
                    <div id="existing-medical-records"></div>
                    <div id="existing-other-files"></div>
                    <div id="existing-evidence-files"></div>
                    <p id="no-existing-files" style="display: none;">No files currently uploaded.</p>
                </div>

                <!-- NEW: Wrapper for all file upload fields (hidden in view-only mode) -->
                <div id="file-upload-section">
                    <!-- File Upload Fields -->
                    <label for="mugshots">Upload New Mugshots (multiple files):</label>
                    <input type="file" id="mugshots" name="mugshots[]" multiple accept="image/*">
                    
                    <!-- Webcam Capture Section -->
                    <div id="webcam-section" style="margin-top: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9;">
                        <label style="font-weight: bold; color: #333;">Capture Mugshots via Webcam:</label>
                        <button type="button" id="webcam-toggle-btn" style="margin-top: 10px; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
                            📷 Open Webcam
                        </button>
                        
                        <!-- Webcam Interface -->
                        <div id="webcam-interface" style="display: none; margin-top: 15px;">
                            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                <!-- Camera Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <video id="webcam-video" autoplay muted style="width: 100%; max-width: 400px; height: 300px; border: 2px solid #333; border-radius: 8px; background-color: #000;"></video>
                                    <div style="text-align: center; margin-top: 15px;">
                                        <button type="button" id="capture-btn" style="padding: 12px 24px; background-color: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; margin-right: 10px; min-width: 140px;">
                                            📸 Capture Photo
                                        </button>
                                        <button type="button" id="close-webcam-btn" style="padding: 12px 24px; background-color: #dc3545; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 140px;">
                                            ❌ Close Camera
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Captured Images Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <h4 style="margin-top: 0; color: #333;">Captured Images:</h4>
                                    <div id="captured-images-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; max-height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ddd; border-radius: 8px; background-color: #fff;">
                                        <!-- Captured images will appear here -->
                                    </div>
                                    <div id="no-captured-images" style="text-align: center; color: #666; font-style: italic; padding: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 8px;">
                                        No images captured yet
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Fingerprint Scanning Section -->
                    <div id="fingerprint-section" style="margin-top: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9;">
                        <label style="font-weight: bold; color: #333;">Fingerprint Scanning:</label>
                        <button type="button" id="fingerprint-scan-btn" style="margin-top: 10px; padding: 10px 20px; background-color: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
                            👆 Scan Fingerprint
                        </button>
                        
                        <!-- Fingerprint Scanner Interface -->
                        <div id="fingerprint-scanner-interface" style="display: none; margin-top: 15px;">
                            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                <!-- Scanner Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <div id="fingerprint-scanner" style="width: 100%; max-width: 400px; height: 300px; border: 2px solid #333; border-radius: 8px; background-color: #000; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px;">
                                        Fingerprint Scanner Ready
                                    </div>
                                    <div style="text-align: center; margin-top: 15px;">
                                        <button type="button" id="start-fingerprint-scan-btn" style="padding: 12px 24px; background-color: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; margin-right: 10px; min-width: 140px;">
                                            🔍 Start Scan
                                        </button>
                                        <button type="button" id="close-fingerprint-scanner-btn" style="padding: 12px 24px; background-color: #dc3545; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 140px;">
                                            ❌ Close Scanner
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Scanned Fingerprints Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <h4 style="margin-top: 0; color: #333;">Scanned Fingerprints:</h4>
                                    <div id="scanned-fingerprints-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; max-height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ddd; border-radius: 8px; background-color: #fff;">
                                        <!-- Scanned fingerprints will appear here -->
                                    </div>
                                    <div id="no-scanned-fingerprints" style="text-align: center; color: #666; font-style: italic; padding: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 8px;">
                                        No fingerprints scanned yet
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <label for="fingerprints">Upload New Fingerprints (multiple files):</label>
                    <input type="file" id="fingerprints" name="fingerprints[]" multiple accept="image/*,application/pdf">

                    <label for="medical-records">Upload New Medical Records (multiple files):</label>
                    <input type="file" id="medical-records" name="medical_records[]" multiple accept="image/*,application/pdf">

                    <!-- Medical Record Webcam Capture Section -->
                    <div id="medical-webcam-section" style="margin-top: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9;">
                        <label style="font-weight: bold; color: #333;">Capture Medical Record via Webcam:</label>
                        <button type="button" id="medical-webcam-toggle-btn" style="margin-top: 10px; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
                            📷 Open Webcam for Medical Record
                        </button>
                        
                        <!-- Medical Record Webcam Interface -->
                        <div id="medical-webcam-interface" style="display: none; margin-top: 15px;">
                            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                <!-- Camera Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <video id="medical-webcam-video" autoplay muted style="width: 100%; max-width: 400px; height: 300px; border: 2px solid #333; border-radius: 8px; background-color: #000;"></video>
                                    <div style="text-align: center; margin-top: 15px;">
                                        <button type="button" id="medical-capture-btn" style="padding: 12px 24px; background-color: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; margin-right: 10px; min-width: 140px;">
                                            📸 Capture Medical Record
                                        </button>
                                        <button type="button" id="medical-close-webcam-btn" style="padding: 12px 24px; background-color: #dc3545; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 140px;">
                                            ❌ Close Camera
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Captured Medical Record Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <h4 style="margin-top: 0; color: #333;">Captured Medical Records:</h4>
                                    <div id="medical-captured-images-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; max-height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ddd; border-radius: 8px; background-color: #fff;">
                                        <!-- Captured medical record images will appear here -->
                                    </div>
                                    <div id="no-medical-captured-images" style="text-align: center; color: #666; font-style: italic; padding: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 8px;">
                                        No medical records captured yet
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <label for="other-files">Upload New Other Files (multiple files):</label>
                    <input type="file" id="other-files" name="other_files[]" multiple>

                    <label for="evidence-files">Upload New Evidence Files (multiple files):</label>
                    <input type="file" id="evidence-files" name="evidence_files[]" multiple accept="image/*,application/pdf,video/*">

                    <!-- Evidence Webcam Capture Section -->
                    <div id="evidence-webcam-section" style="margin-top: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9;">
                        <label style="font-weight: bold; color: #333;">Capture Evidence Files via Webcam:</label>
                        <button type="button" id="evidence-webcam-toggle-btn" style="margin-top: 10px; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
                            📷 Open Webcam for Evidence
                        </button>
                        
                        <!-- Evidence Webcam Interface -->
                        <div id="evidence-webcam-interface" style="display: none; margin-top: 15px;">
                            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                <!-- Camera Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <video id="evidence-webcam-video" autoplay muted style="width: 100%; max-width: 400px; height: 300px; border: 2px solid #333; border-radius: 8px; background-color: #000;"></video>
                                    <div style="text-align: center; margin-top: 15px;">
                                        <button type="button" id="evidence-capture-btn" style="padding: 12px 24px; background-color: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; margin-right: 10px; min-width: 140px;">
                                            📸 Capture Evidence Photo
                                        </button>
                                        <button type="button" id="evidence-close-webcam-btn" style="padding: 12px 24px; background-color: #dc3545; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 140px;">
                                            ❌ Close Camera
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Captured Evidence Preview -->
                                <div style="flex: 1; min-width: 300px;">
                                    <h4 style="margin-top: 0; color: #333;">Captured Evidence Photos:</h4>
                                    <div id="evidence-captured-images-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; max-height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ddd; border-radius: 8px; background-color: #fff;">
                                        <!-- Captured evidence photos will appear here -->
                                    </div>
                                    <div id="no-evidence-captured-images" style="text-align: center; color: #666; font-style: italic; padding: 20px; background-color: #fff; border: 1px solid #ddd; border-radius: 8px;">
                                        No evidence photos captured yet
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Evidence Descriptions Section -->
                            <div style="margin-top: 20px; padding: 15px; background-color: #fff; border: 1px solid #ddd; border-radius: 8px;">
                                <h4 style="margin-top: 0; color: #333;">Evidence Descriptions:</h4>
                                <p style="color: #666; font-size: 14px; margin-bottom: 15px;">Describe the confiscated items shown in each photo. Each photo can have its own list of items.</p>
                                <div id="evidence-descriptions-container">
                                    <!-- Individual description inputs will be added here for each captured photo -->
                                    <div id="no-evidence-descriptions" style="text-align: center; color: #666; font-style: italic; padding: 20px; background-color: #f8f9fa; border: 1px dashed #ddd; border-radius: 8px;">
                                        No evidence photos captured yet. Capture photos to add descriptions.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" id="save-btn">Save</button>
            </form>
        </div>
    </div>

    <!-- Custom Confirmation Modal -->
    <div id="confirmation-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 500px; text-align: center;">
            <div style="padding: 20px;">
                <!-- Warning Icon -->
                <div style="font-size: 48px; color: #dc3545; margin-bottom: 15px;">
                    ⚠️
                </div>
                
                <!-- Title -->
                <h3 style="margin: 0 0 15px 0; color: #333; font-size: 20px;">
                    Confirm File Deletion
                </h3>
                
                <!-- Message -->
                <p id="confirmation-message" style="margin: 0 0 20px 0; color: #666; font-size: 16px; line-height: 1.5;">
                    Are you sure you want to delete this file?
                </p>
                
                <!-- File Info -->
                <div id="confirmation-file-info" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #dc3545;">
                    <div style="font-weight: bold; color: #333; margin-bottom: 5px;">File:</div>
                    <div style="color: #666; font-family: monospace; word-break: break-all;" id="confirmation-filename"></div>
                </div>
                
                <!-- Warning Text -->
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 12px; border-radius: 6px; margin: 15px 0;">
                    <div style="color: #856404; font-size: 14px;">
                        <strong>⚠️ Warning:</strong> This action cannot be undone. The file will be permanently deleted from both the database and server.
                    </div>
                </div>
                
                <!-- Buttons -->
                <div style="display: flex; gap: 15px; justify-content: center; margin-top: 25px;">
                    <button id="confirmation-cancel" style="padding: 12px 24px; background: #6c757d; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 100px;">
                        Cancel
                    </button>
                    <button id="confirmation-delete" style="padding: 12px 24px; background: #dc3545; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 100px;">
                        Delete File
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Loading Modal -->
    <div id="loading-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <div style="padding: 30px;">
                <!-- Loading Spinner -->
                <div style="font-size: 48px; color: #007bff; margin-bottom: 20px; animation: spin 1s linear infinite;">
                    ⏳
                </div>
                
                <!-- Title -->
                <h3 style="margin: 0 0 15px 0; color: #333; font-size: 18px;">
                    Processing...
                </h3>
                
                <!-- Message -->
                <p id="loading-message" style="margin: 0; color: #666; font-size: 14px;">
                    Please wait while we process your request.
                </p>
                
                <!-- Progress Bar -->
                <div style="background: #e9ecef; border-radius: 10px; height: 6px; margin: 20px 0; overflow: hidden;">
                    <div id="loading-progress" style="background: linear-gradient(90deg, #007bff, #0056b3); height: 100%; width: 0%; border-radius: 10px; animation: progress 2s ease-in-out infinite;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Success Modal -->
    <div id="success-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 450px; text-align: center;">
            <div style="padding: 30px;">
                <!-- Success Icon -->
                <div style="font-size: 48px; color: #28a745; margin-bottom: 20px; animation: bounce 0.6s ease-in-out;">
                    ✅
                </div>
                
                <!-- Title -->
                <h3 style="margin: 0 0 15px 0; color: #333; font-size: 20px;">
                    Success!
                </h3>
                
                <!-- Message -->
                <p id="success-message" style="margin: 0 0 20px 0; color: #666; font-size: 16px;">
                    Operation completed successfully.
                </p>
                
                <!-- File Info -->
                <div id="success-file-info" style="background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #28a745;">
                    <div style="font-weight: bold; color: #155724; margin-bottom: 5px;">File:</div>
                    <div style="color: #155724; font-family: monospace; word-break: break-all;" id="success-filename"></div>
                </div>
                
                <!-- Close Button -->
                <button id="success-close" style="padding: 12px 24px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; min-width: 100px;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script src="../Assets/js/GlobalUppercase.js"></script>
    <script src="../Assets/js/Booking.js"></script>