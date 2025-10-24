<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';
?>

<link rel="stylesheet" href="../Assets/css/inmatemanagement.css">
<div class="container">
    <div class="title"><h1>Inmate Management</h1></div>

    <div class="wrapper">
        <div class="table-header">
            <button id="add-inmate-btn">+ Add Inmate</button>
            <input type="text" id="search-input" placeholder="Search by name...">
            <div class="filters">
                <select id="age-filter">
                    <option value="">All Age</option>
                    <option value="under18">Under 18</option>
                    <option value="18-25">18-25</option>
                    <option value="26-35">26-35</option>
                    <option value="36-50">36-50</option>
                    <option value="50plus">50+</option>
                </select>
                <select id="gender-filter">
                    <option value="">All Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>

        <div class="table-content">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Inmate ID</th>
                        <th>Inmate Name</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Status</th>
                        <th>Date Admitted</th>
                        <th>Expected Release</th>
                        <th>Cell Number</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="table-body"></tbody>
            </table>
        </div>


    </div>
</div>

<div id="inmate-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <span class="close-btn" onclick="document.getElementById('inmate-modal').style.display='none'">&times;</span>
        <h2 id="modal-title">Add Inmate</h2>
        <div id="modal-page-indicator" style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #3498db;">Page 1 of 4: Basic Details</div>

        <div class="inmate-search-section">
            <div class="booking-search-container">
                <input type="text" id="booking-search-input" placeholder="Type to search bookings/inmates or click dropdown arrow..." autocomplete="off">
                <div class="dropdown-arrow" id="booking-dropdown-arrow">▼</div>
                <div class="booking-dropdown" id="booking-dropdown" style="display: none;"></div>
            </div>
            <input type="hidden" id="selected-booking-id" name="booking_id">
        </div>
        <div id="search-status-message" class="status-message"></div>
        <form id="inmate-form" method="POST" action="api.php">
            <input type="hidden" name="action" value="save_inmate">
            <input type="hidden" id="inmate-id" name="inmate_id" value="">
            <input type="hidden" id="original-inmate-status" name="original_status" value="">


            <div class="form-page" id="page-1">
                <div id="profile-picture-section" style="float: left; width: 150px; margin-right: 20px; text-align: center;">
                    <div id="profile-picture-preview" style="width: 150px; height: 150px; border-radius: 8px; border: 2px solid #ccc; background-color: #eee; margin-bottom: 10px; overflow: hidden; display: flex; justify-content: center; align-items: center;">
                        <img id="current-profile-picture" src="" alt="Profile" style="max-width: 100%; max-height: 100%; display: none;">
                        <span id="profile-placeholder" style="color: #999; font-size: 12px;">No Image</span>
                    </div>

                    <input type="file" id="profile-picture" name="profile_picture" accept="image/*" style="display: none;">
                    <button type="button" id="upload-btn" class="nav-btn" style="width: 100%; padding: 5px 0; margin-bottom: 5px;">Select Photo</button>
                    <button type="button" id="clear-profile-btn" class="nav-btn" style="width: 100%; padding: 5px 0; background-color: #e74c3c; color: white; display: none;">Remove Photo</button>

                    <input type="hidden" name="current_profile_path" id="current-profile-path">
                    <input type="hidden" name="clear_profile" id="clear-profile-flag" value="false">
                </div>

                <div style="overflow: hidden;">
                    <div class="form-grid">
                        <label>
                            First Name*
                            <input type="text" id="first_name" name="first_name" required>
                        </label>
                        <label>
                            Last Name*
                            <input type="text" id="last_name" name="last_name" required>
                        </label>
                        <label>
                            Middle Name
                            <input type="text" id="middle_name" name="middle_name">
                        </label>
                        <label>
                            Suffix (Jr, Sr, etc.)
                            <input type="text" id="suffix" name="suffix">
                        </label>

                        <label>
                            Date of Birth*
                            <input type="date" id="dob" name="dob" required>
                        </label>
                        <label>
                            Age
                            <input type="number" id="age" name="age" readonly>
                        </label>
                        <label>
                            Gender*
                            <select id="gender" name="gender" required>
                                <option value="">-- Select Gender --</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </label>

                        <label>
                            Status
                            <select id="status" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Awaiting Trial">Awaiting Trial</option>
                                <option value="Sentenced">Sentenced</option>
                                <option value="Released">Released</option>
                            </select>
                        </label>
                        <label>
                            Date Admitted
                            <input type="datetime-local" id="admitted" name="admitted">
                        </label>
                        <label>
                            Expected Release Date
                            <input type="date" id="release" name="release">
                        </label>

                        <label>
                            Cell Type
                            <select id="cell-type" name="cell_type">
                                <option value="">-- Select Cell Type --</option>
                                <option value="Normal">Normal</option>
                                <option value="Temporary">Temporary</option>
                                <option value="Special">Special</option>
                            </select>
                        </label>
                        <label>
                            Cell Number
                            <select id="cell-number" name="cell_number">
                                <option value="">-- Select Cell --</option>
                            </select>
                        </label>

                        <label style="grid-column: span 2;">
                            Primary Charge/Offense
                            <input type="text" id="charge" name="charge">
                        </label>

                        <h3 style="grid-column: span 2; margin-top: 10px;">Physical Attributes / Vitals</h3>
                        <div style="border-top: 1px solid #eee; grid-column: span 2; margin-top: -15px; margin-bottom: 5px;"></div>

                        <label>
                            Height (cm)
                            <input type="number" step="0.1" id="height" name="height">
                        </label>
                        <label>
                            Weight (kg)
                            <input type="number" step="0.1" id="weight" name="weight">
                        </label>

                        <label>
                            Eye Color
                            <input type="text" id="eye_color" name="eye_color">
                        </label>
                        <label>
                            Hair Color
                            <input type="text" id="hair_color" name="hair_color">
                        </label>
                        <label>
                            Blood Type (e.g., A+, O-)
                            <select id="blood_type" name="blood_type">
                                <option value="">-- Select Type --</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </label>
                        <label></label>
                    </div>
                </div>
                <div style="clear: both;"></div> </div>


            <div class="form-page" id="page-2" style="display:none;">
                <h3 style="grid-column: span 2; margin-bottom: 15px;">Medical Information</h3>
                <div class="form-grid">
                    <label style="grid-column: span 2;">
                        Existing Medical Condition(s) (e.g., Asthma, Diabetes)
                        <input type="text" id="medical_condition" name="medical_condition">
                    </label>
                    <label style="grid-column: span 2;">
                        Medications (Name, Dosage, Frequency)
                        <textarea id="medications" name="medications" rows="3"></textarea>
                    </label>
                    <label style="grid-column: span 2;">
                        Allergies (Food, Drug, Environmental)
                        <textarea id="allergies" name="allergies" rows="3"></textarea>
                    </label>
                    <label style="grid-column: span 2;">
                        Medical Notes / History
                        <textarea id="medical_notes" name="medical_notes" rows="4"></textarea>
                    </label>
                </div>
            </div>


            <div class="form-page" id="page-3" style="display:none;">
                <h3 style="grid-column: span 2; margin-bottom: 15px;">Educational Background</h3>
                <div class="form-grid">
                    <label>
                        Highest Education Level
                        <select id="education_level" name="education_level" onchange="window.InmateManager && window.InmateManager.toggleEducationYears && window.InmateManager.toggleEducationYears()">
                            <option value="">-- Select Level --</option>
                            <option value="N/A">N/A</option>
                            <option value="Kindergarten">Kindergarten</option>
                            <option value="Elementary">Elementary</option>
                            <option value="High School">High School</option>
                            <option value="Vocational">Vocational</option>
                            <option value="College">College</option>
                            <option value="Postgraduate">Postgraduate</option>
                        </select>
                    </label>
                    <label>
                        School / Institution Name
                        <input type="text" id="school_name" name="school_name">
                    </label>
                    <label>
                        Degree / Course (if applicable)
                        <input type="text" id="degree" name="degree">
                    </label>
                    <label>
                        Honors / Achievements
                        <input type="text" id="honors" name="honors">
                    </label>
                    <label>
                        Start Year
                        <input type="number" min="1900" max="2099" step="1" id="start_year" name="start_year">
                    </label>
                    <label>
                        End Year
                        <input type="number" min="1900" max="2099" step="1" id="end_year" name="end_year">
                    </label>
                    <label style="grid-column: span 2;">
                        Education Notes
                        <textarea id="education_notes" name="education_notes" rows="3"></textarea>
                    </label>
                </div>
            </div>


            <div class="form-page" id="page-4" style="display:none;">
                <h3 style="grid-column: span 2; margin-bottom: 15px;">Authorized Visitors Management</h3>
                
                <!-- Add Visitor Form -->
                <div class="visitor-form-section" style="grid-column: span 2; margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9;">
                    <h4 style="margin-top: 0; color: #2c3e50;">Add Authorized Visitor</h4>
                    <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                        <input type="text" id="visitor_first_name" placeholder="First Name" required>
                        <input type="text" id="visitor_middle_name" placeholder="Middle Name">
                        <input type="text" id="visitor_last_name" placeholder="Last Name" required>
                    </div>
                    <div class="form-grid" style="grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                        <input type="text" id="visitor_relationship" placeholder="Relationship (e.g., Spouse, Parent)" required>
                        <input type="email" id="visitor_email" placeholder="Email Address" data-no-uppercase>
                    </div>
                    <div class="form-grid" style="grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                        <input type="tel" id="visitor_phone" placeholder="Phone Number">
                        <input type="date" id="visitor_date_authorized">
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" id="add-visitor-btn" class="btn-primary">Add Visitor</button>
                        <button type="button" id="clear-visitor-form-btn" class="btn-secondary">Clear Form</button>
                    </div>
                    <div id="visitor-error-message" class="error-message" style="display: none; margin-top: 10px; color: #e74c3c;"></div>
                </div>

                <!-- Current Visitors List -->
                <div style="grid-column: span 2;">
                    <h4 style="color: #2c3e50; margin-bottom: 15px;">Current Authorized Visitors</h4>
                    <div id="current-visitors-list" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;">
                        <!-- Visitors will be loaded here -->
                    </div>
                </div>
            </div>


            <div id="modal-footer" style="display: flex; justify-content: space-between; margin-top: 20px;">
                <button type="button" id="prev-page-btn" class="nav-btn" style="background-color: #95a5a6; color: white; display: none;">&larr; Previous</button>
                <div style="flex-grow: 1;"></div> <button type="button" id="next-page-btn" class="nav-btn" style="background-color: #3498db; color: white;">Next &rarr;</button>
                <button type="submit" id="submit-form-btn" style="display: none; background-color: #27ae60; color: white;">Save Inmate Record</button>
            </div>
        </form>
    </div>
</div>

<div id="confirm-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 400px;">
        <h3>Confirm Save</h3>
        <p>Are you sure you want to save this inmate?</p>
        <div style="text-align: right; margin-top: 20px;">
            <button id="confirm-cancel" style="background-color:#e74c3c;">Cancel</button>
            <button id="confirm-save" style="background-color:#27ae60;">Save</button>
        </div>
    </div>
</div>

<div id="show-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <span id="show-close-btn" class="close-btn" onclick="document.getElementById('show-modal').style.display='none'">&times;</span>
        <h2>Inmate Details</h2>
        <div id="show-content" style="line-height: 1.6; font-size: 14px;"></div>
        
        <!-- Authorized Visitors Section -->
        <div id="authorized-visitors-section" style="margin-top: 30px; display: none;">
            <h3 style="border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-bottom: 20px; color: #3498db;">Authorized Visitors</h3>
            <div id="visitors-list" style="max-height: 300px; overflow-y: auto;">
                <!-- Visitors will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Visitor Details Modal -->
<div id="visitor-details-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 500px;">
        <span id="visitor-close-btn" class="close-btn" onclick="document.getElementById('visitor-details-modal').style.display='none'">&times;</span>
        <h2>Visitor Details</h2>
        <div id="visitor-details-content" style="line-height: 1.6; font-size: 14px;"></div>
    </div>
</div>

<div id="toast" class="toast" style="position: fixed; top: 20px; right: 20px; padding:12px 20px; border-radius:6px; box-shadow:0 5px 15px rgba(0,0,0,0.2); z-index:2000;"></div>

<script src="../Assets/js/GlobalUppercase.js"></script>
<script src="../Assets/js/inmatemanagement.js"></script>
