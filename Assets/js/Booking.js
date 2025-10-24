window.BookingUI = {
    init(container) {
	console.log("BookingUI initialized");

        // Wait for DOM elements to be available
        setTimeout(() => {
            this.initializeElements();
            this.setupEventListeners();
            this.fetchData();
        }, 100);
    },

    initializeElements() {
        this.tableBody = document.getElementById('users-table-body');
        this.addBookingBtn = document.getElementById('add-booking-btn');
        this.crudModal = document.getElementById('crud-modal');
        this.modalTitle = document.getElementById('modal-title');
        this.closeModalBtn = document.querySelector('.close-btn');
        this.bookingForm = document.getElementById('booking-form');
        this.searchInput = document.getElementById('search-input');
        this.genderFilter = document.getElementById('gender-filter');
        this.ageFilter = document.getElementById('age-filter');
        this.saveBtn = document.getElementById('save-btn');
        this.refreshButton = document.getElementById('refreshButton');
        
        // Webcam elements
        this.webcamToggleBtn = document.getElementById('webcam-toggle-btn');
        this.webcamInterface = document.getElementById('webcam-interface');
        this.webcamVideo = document.getElementById('webcam-video');
        this.captureBtn = document.getElementById('capture-btn');
        this.closeWebcamBtn = document.getElementById('close-webcam-btn');
        this.capturedImagesContainer = document.getElementById('captured-images-container');
        this.noCapturedImages = document.getElementById('no-captured-images');
        this.mugshotsInput = document.getElementById('mugshots');
        
        // Fingerprint scanner elements
        this.fingerprintScanBtn = document.getElementById('fingerprint-scan-btn');
        this.fingerprintScannerInterface = document.getElementById('fingerprint-scanner-interface');
        this.fingerprintScanner = document.getElementById('fingerprint-scanner');
        this.startFingerprintScanBtn = document.getElementById('start-fingerprint-scan-btn');
        this.closeFingerprintScannerBtn = document.getElementById('close-fingerprint-scanner-btn');
        this.scannedFingerprintsContainer = document.getElementById('scanned-fingerprints-container');
        this.noScannedFingerprints = document.getElementById('no-scanned-fingerprints');
        this.fingerprintsInput = document.getElementById('fingerprints');
        
        // Medical record webcam elements
        this.medicalWebcamToggleBtn = document.getElementById('medical-webcam-toggle-btn');
        this.medicalWebcamInterface = document.getElementById('medical-webcam-interface');
        this.medicalWebcamVideo = document.getElementById('medical-webcam-video');
        this.medicalCaptureBtn = document.getElementById('medical-capture-btn');
        this.medicalCloseWebcamBtn = document.getElementById('medical-close-webcam-btn');
        this.medicalCapturedImagesContainer = document.getElementById('medical-captured-images-container');
        this.noMedicalCapturedImages = document.getElementById('no-medical-captured-images');
        this.medicalRecordsInput = document.getElementById('medical-records');
        
        // Evidence webcam elements
        this.evidenceWebcamToggleBtn = document.getElementById('evidence-webcam-toggle-btn');
        this.evidenceWebcamInterface = document.getElementById('evidence-webcam-interface');
        this.evidenceWebcamVideo = document.getElementById('evidence-webcam-video');
        this.evidenceCaptureBtn = document.getElementById('evidence-capture-btn');
        this.evidenceCloseWebcamBtn = document.getElementById('evidence-close-webcam-btn');
        this.evidenceCapturedImagesContainer = document.getElementById('evidence-captured-images-container');
        this.noEvidenceCapturedImages = document.getElementById('no-evidence-captured-images');
        this.evidenceFilesInput = document.getElementById('evidence-files');
        this.evidenceDescriptionsContainer = document.getElementById('evidence-descriptions-container');
        this.noEvidenceDescriptions = document.getElementById('no-evidence-descriptions');
        
        // Webcam state
        this.stream = null;
        this.capturedImages = [];
        
        // Medical webcam state
        this.medicalStream = null;
        this.medicalCapturedImages = [];
        
        // Evidence webcam state
        this.evidenceStream = null;
        this.evidenceCapturedImages = [];
        
        // Fingerprint scanner state
        this.fingerprintScannerActive = false;
        this.scannedFingerprints = [];
    },

    setupEventListeners() {
        this.API_ENDPOINT = "../Booking/api.php";
    this.bookings = [];
        this.currentBookingId = null;
        this.currentAction = 'add';

        if (this.refreshButton) {
            this.refreshButton.addEventListener('click', () => window.location.reload());
        }

        if (this.addBookingBtn) {
            this.addBookingBtn.addEventListener('click', () => this.openAddModal());
        }

        if (this.closeModalBtn) {
            this.closeModalBtn.addEventListener('click', () => this.closeModal());
        }

        if (this.bookingForm) {
            this.bookingForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }

        if (this.searchInput) {
            this.searchInput.addEventListener('input', () => this.fetchData());
        }

        if (this.genderFilter) {
            this.genderFilter.addEventListener('change', () => this.fetchData());
        }

        if (this.ageFilter) {
            this.ageFilter.addEventListener('change', () => this.fetchData());
        }

        // Add age field validation
        const ageField = document.getElementById('age');
        if (ageField) {
            ageField.addEventListener('input', () => this.validateAgeField());
            ageField.addEventListener('blur', () => this.validateAgeField());
        }

        
        // Webcam event listeners
        if (this.webcamToggleBtn) {
            this.webcamToggleBtn.addEventListener('click', () => this.toggleWebcam());
        }
        
        if (this.captureBtn) {
            this.captureBtn.addEventListener('click', () => this.capturePhoto());
        }
        
        if (this.closeWebcamBtn) {
            this.closeWebcamBtn.addEventListener('click', () => this.closeWebcam());
        }
        
        // Medical record webcam event listeners
        if (this.medicalWebcamToggleBtn) {
            this.medicalWebcamToggleBtn.addEventListener('click', () => this.toggleMedicalWebcam());
        }
        
        if (this.medicalCaptureBtn) {
            this.medicalCaptureBtn.addEventListener('click', () => this.captureMedicalRecord());
        }
        
        if (this.medicalCloseWebcamBtn) {
            this.medicalCloseWebcamBtn.addEventListener('click', () => this.closeMedicalWebcam());
        }
        
        // Evidence webcam event listeners
        if (this.evidenceWebcamToggleBtn) {
            this.evidenceWebcamToggleBtn.addEventListener('click', () => this.toggleEvidenceWebcam());
        }
        
        if (this.evidenceCaptureBtn) {
            this.evidenceCaptureBtn.addEventListener('click', () => this.captureEvidencePhoto());
        }
        
        if (this.evidenceCloseWebcamBtn) {
            this.evidenceCloseWebcamBtn.addEventListener('click', () => this.closeEvidenceWebcam());
        }
        
        // Fingerprint scanner event listeners
        if (this.fingerprintScanBtn) {
            this.fingerprintScanBtn.addEventListener('click', () => this.toggleFingerprintScanner());
        }
        
        if (this.startFingerprintScanBtn) {
            this.startFingerprintScanBtn.addEventListener('click', () => this.startFingerprintScan());
        }
        
        if (this.closeFingerprintScannerBtn) {
            this.closeFingerprintScannerBtn.addEventListener('click', () => this.closeFingerprintScanner());
        }
    },

	// Force uppercase behavior for all text inputs and textareas within a scope
	enforceUppercaseScope(scope) {
		const container = scope || document;
		const fields = container.querySelectorAll('input[type="text"], input[type="search"], input[type="tel"], input[type="email"], input[type="url"], textarea');
		fields.forEach((el) => {
			if (el.hasAttribute('data-no-uppercase')) return;
			const handler = function() { this.value = (this.value || '').toUpperCase(); };
			el.addEventListener('input', handler);
			el.addEventListener('keyup', handler);
			el.addEventListener('change', handler);
			// Normalize any prefilled value
			if (el.value) el.value = el.value.toUpperCase();
		});
	},

    async fetchData() {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?search=${this.searchInput?.value || ''}&gender=${this.genderFilter?.value || ''}&age=${this.ageFilter?.value || ''}&limit=1000`);
            if (!response.ok) {
                // Try to read response body to capture server error HTML or JSON
                let bodyText = '';
                try { bodyText = await response.text(); } catch (e) { bodyText = '<unable to read response body>'; }
                console.error(`fetchData: HTTP ${response.status} ${response.statusText}`, bodyText);
                this.showToast('Server error while fetching bookings (see console).', 'error');
                return;
            }
            // Be defensive: sometimes server returns HTML (PHP warnings/errors) which causes json() to throw
            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            if (!contentType.includes('application/json')) {
                const text = await response.text();
                console.error('fetchData: Expected JSON but received non-JSON response:', text);
                this.showToast('Server returned an unexpected response (see console).', 'error');
                return;
            }
            const data = await response.json();
            if (data.success) {
                this.bookings = data.data;
                this.renderTable();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error fetching data: ' + error.message, 'error');
            console.error('Fetch error:', error);
        }
    },

    renderTable() {
        if (!this.tableBody) return;
        
        this.tableBody.innerHTML = '';
        
        if (this.bookings.length === 0) {
            this.tableBody.innerHTML = '<tr><td colspan="12">No bookings found.</td></tr>';
            return;
        }
        
        this.bookings.forEach((booking, index) => {
            const row = this.tableBody.insertRow();
            row.innerHTML = `
                <td>${booking.booking_code ? booking.booking_code : booking.booking_id}</td>
                <td>${booking.booking_id}</td>
                <td>${booking.full_name}</td>
                <td>${booking.age}</td>
                <td>${booking.gender}</td>
                <td>${booking.charge}</td>
                <td><span class="status ${booking.status.toLowerCase().replace(' ', '-')}">${booking.status}</span></td>
                <td>${this.formatDateTime(booking.booked_at)}</td>
                <td>${booking.arresting_officer || 'N/A'}</td>
                <td>${this.formatCurrencyPHP(booking.bail_amount)}</td>
                <td>${this.formatDateTime(booking.last_update)}</td>
                <td>
                    <button class="view-btn" data-id="${booking.booking_id}">View</button>
                    <button class="edit-btn" data-id="${booking.booking_id}">Edit</button>
                    <button class="delete-btn" data-id="${booking.booking_id}">Delete</button>
                </td>
            `;
        });
        
        this.attachTableEventListeners();
    },

    attachTableEventListeners() {
        if (!this.tableBody) return;

        this.tableBody.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewBooking(e.target.dataset.id));
        });

        this.tableBody.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.editBooking(e.target.dataset.id));
        });

        this.tableBody.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.deleteBooking(e.target.dataset.id));
        });

        // Inject Archive and Print buttons if not present
        this.tableBody.querySelectorAll('tr').forEach((row, idx) => {
            const actionCell = row.cells[row.cells.length - 1];
            if (!actionCell) return;

            // Create a non-wrapping inline container if not present
            let inline = actionCell.querySelector('.actions-inline');
            if (!inline) {
                inline = document.createElement('div');
                inline.className = 'actions-inline';
                inline.style.display = 'inline-flex';
                inline.style.flexWrap = 'nowrap';
                inline.style.alignItems = 'center';
                inline.style.gap = '8px';
                inline.style.whiteSpace = 'nowrap';

                // Move existing children (View/Edit) into the inline container
                const buttons = Array.from(actionCell.querySelectorAll('button'));
                buttons.forEach(btn => inline.appendChild(btn));
                actionCell.appendChild(inline);
            }

            const id = this.bookings[idx]?.booking_id;
            // Add Archive if missing
            if (!inline.querySelector('.archive-btn')) {
                const archiveBtn = document.createElement('button');
                archiveBtn.className = 'archive-btn';
                archiveBtn.textContent = 'Archive';
                archiveBtn.dataset.id = id;
                archiveBtn.addEventListener('click', () => this.archiveBooking(id));
                inline.appendChild(archiveBtn);
            }
            // Add Print if missing
            if (!inline.querySelector('.print-btn')) {
                const printBtn = document.createElement('button');
                printBtn.className = 'print-btn';
                printBtn.textContent = 'Print PDF';
                printBtn.dataset.id = id;
                printBtn.addEventListener('click', () => this.printBooking(id));
                inline.appendChild(printBtn);
            }
        });
    },

    async viewBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            if (!contentType.includes('application/json')) {
                const text = await response.text();
                console.error('viewBooking: Expected JSON but received non-JSON response:', text);
                this.showToast('Server returned an unexpected response while loading booking (see console).', 'error');
                return;
            }
            const data = await response.json();
            
            if (data.success) {
                this.populateModal(data.data, 'view');
                this.crudModal.style.display = 'flex';
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error loading booking: ' + error.message, 'error');
        }
    },

    async editBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            if (!contentType.includes('application/json')) {
                const text = await response.text();
                console.error('editBooking: Expected JSON but received non-JSON response:', text);
                this.showToast('Server returned an unexpected response while loading booking for edit (see console).', 'error');
                return;
            }
            const data = await response.json();
            
            if (data.success) {
                this.populateModal(data.data, 'edit');
                this.crudModal.style.display = 'flex';
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error loading booking: ' + error.message, 'error');
        }
    },

    async deleteBooking(bookingId) {
        if (confirm('Are you sure you want to delete this booking?')) {
        try {
            const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('booking_id', bookingId);

                const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.fetchData();
            } else {
                    this.showToast(data.message, 'error');
            }
        } catch (error) {
                this.showToast('Error deleting booking: ' + error.message, 'error');
            }
        }
    },

    async archiveBooking(bookingId) {
        if (!bookingId) return;
        if (!confirm('Archive this booking?')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'archive');
            formData.append('booking_id', bookingId);

            const response = await fetch(this.API_ENDPOINT, { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                this.showToast(data.message, 'success');
                this.fetchData();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error archiving booking: ' + error.message, 'error');
        }
    },

    async printBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const { success, data, message } = await response.json();
            if (!success) {
                this.showToast(message || 'Failed to load booking for print', 'error');
                return;
            }
            const printable = this.buildPrintableHtml(data);
            const win = window.open('', '_blank');
            if (!win) return;
            win.document.write(printable);
            win.document.close();
            win.focus();
            win.print();
        } catch (e) {
            this.showToast('Print failed: ' + e.message, 'error');
        }
    },

    buildPrintableHtml(booking) {
        const style = `
            <style>
                body{font-family: Arial, sans-serif; padding:20px}
                h2{margin:0 0 10px}
                .row{display:flex; gap:20px; margin-bottom:8px}
                .label{width:180px; color:#555}
                .value{flex:1; font-weight:bold}
                hr{margin:16px 0}
            </style>`;
        const row = (label, value) => `<div class="row"><div class="label">${label}</div><div class="value">${value ?? 'N/A'}</div></div>`;
        const html = `
            <html><head><title>Booking #${booking.booking_id}</title>${style}</head><body>
                <h2>Booking Details</h2><hr>
                ${row('Booking ID', booking.booking_id)}
                ${row('Full Name', booking.full_name)}
                ${row('Age', booking.age)}
                ${row('Gender', booking.gender)}
                ${row('Charge', booking.charge)}
                ${row('Status', booking.status)}
                ${row('Booked At', booking.booked_at)}
                ${row('Arresting Officer', booking.arresting_officer)}
                ${row('Bail Amount', (window && window.BookingUI && window.BookingUI.formatCurrencyPHP ? window.BookingUI.formatCurrencyPHP(booking.bail_amount) : '₱' + (Number(booking.bail_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2, maximumFractionDigits:2}))))}
                ${row('Last Update', booking.last_update)}
                <hr>
                <h3>Emergency Contact Information</h3>
                ${row('Emergency Contact Name', `${booking.emergency_first_name || ''} ${booking.emergency_middle_name || ''} ${booking.emergency_last_name || ''}`.trim())}
                ${row('Emergency Contact Email', booking.emergency_email)}
                ${row('Emergency Contact Phone', booking.emergency_phone)}
                ${row('Relationship', booking.emergency_relationship)}
            </body></html>`;
        return html;
    },

    formatCurrencyPHP(amount) {
        const num = Number(amount || 0);
        if (!isFinite(num)) return '₱0.00';
        return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },

    openAddModal() {
        this.modalTitle.textContent = 'Add New Booking';
        this.bookingForm.reset();
        this.currentBookingId = null;
        this.currentAction = 'add';
        this.crudModal.style.display = 'flex';
        document.body.classList.add('modal-open');
        
        // Initialize age validation state
        setTimeout(() => this.validateAgeField(), 100);

		// Apply uppercase behavior to modal fields
		setTimeout(() => this.enforceUppercaseScope(this.crudModal), 0);
    },

    closeModal() {
        this.crudModal.style.display = 'none';
        document.body.classList.remove('modal-open');
    },

    populateModal(booking, action) {
        this.currentAction = action;
        this.currentBookingId = booking.booking_id;
        
        // Clear any existing file displays first
        this.clearFileDisplays();
        
        if (action === 'view') {
            this.modalTitle.textContent = 'View Booking Details';
            this.bookingForm.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = true;
            });
            this.saveBtn.style.display = 'none';
            
            // Hide all file upload sections and webcam interfaces in View mode
            this.hideFileUploadSections();
        } else {
            this.modalTitle.textContent = 'Edit Booking';
            this.bookingForm.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = false;
            });
            this.saveBtn.style.display = 'block';
            
            // Show file upload sections in Edit mode
            this.showFileUploadSections();
        }

    // Populate form fields (use correct IDs with underscores)
    document.getElementById('booking_id').value = booking.booking_id || '';
    document.getElementById('inmate_id').value = booking.inmate_id || '';
    // Support legacy bookings where only full_name existed
    if (booking.first_name || booking.last_name) {
        document.getElementById('first_name').value = booking.first_name || '';
        const midEl = document.getElementById('middle_name');
        if (midEl) midEl.value = booking.middle_name || '';
        document.getElementById('last_name').value = booking.last_name || '';
    } else if (document.getElementById('first_name')) {
        const parts = (booking.full_name || '').trim().split(/\s+/);
        const first = parts.shift() || '';
        const last = parts.pop() || '';
        const middle = parts.length ? parts.join(' ') : '';
        document.getElementById('first_name').value = first;
        const midEl = document.getElementById('middle_name');
        if (midEl) midEl.value = middle;
        document.getElementById('last_name').value = last;
    }
    document.getElementById('age').value = booking.age || '';
    document.getElementById('gender').value = booking.gender || '';
    document.getElementById('charge').value = booking.charge || '';
    document.getElementById('status').value = booking.status || '';
    document.getElementById('booked_at').value = booking.booked_at ? booking.booked_at.substring(0, 16) : '';
    document.getElementById('arresting_officer').value = booking.arresting_officer || '';
    document.getElementById('bail_amount').value = booking.bail_amount || '';
    
    // Populate emergency contact fields
    document.getElementById('emergency_last_name').value = booking.emergency_last_name || '';
    document.getElementById('emergency_first_name').value = booking.emergency_first_name || '';
    document.getElementById('emergency_middle_name').value = booking.emergency_middle_name || '';
    document.getElementById('emergency_email').value = booking.emergency_email || '';
    document.getElementById('emergency_phone').value = booking.emergency_phone || '';
    document.getElementById('emergency_relationship').value = booking.emergency_relationship || '';
    
    // Validate age field after populating
    setTimeout(() => this.validateAgeField(), 100);

		// Apply uppercase behavior to populated fields in modal
		setTimeout(() => this.enforceUppercaseScope(this.crudModal), 0);
		
		// Load existing files if viewing (with delay to ensure modal is rendered)
		if (action === 'view') {
			setTimeout(() => {
				this.loadExistingFiles(booking.booking_id);
			}, 100);
		}
    },

    async handleFormSubmit(e) {
        e.preventDefault();
        
        // Validate age field
        const ageField = document.getElementById('age');
        const age = parseInt(ageField.value);
        
        if (isNaN(age) || age < 18) {
            this.showToast('Age not accepted — minors are not allowed. Please enter an age of 18 or above.', 'error');
            ageField.focus();
            ageField.classList.add('error');
            return;
        } else if (age > 150) {
            this.showToast('Please input valid age', 'error');
            ageField.focus();
            ageField.classList.add('error');
            return;
        } else {
            ageField.classList.remove('error');
        }
        
        // Ensure all text-like values are uppercase before collecting form data
        this.enforceUppercaseScope(this.bookingForm);
        const formData = new FormData(this.bookingForm);
        formData.append('action', this.currentAction === 'add' ? 'create' : 'update');
        
        if (this.currentBookingId) {
            formData.append('booking_id', this.currentBookingId);
        }

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // If this was a create action and we have evidence descriptions, save them
                if (this.currentAction === 'add' && data.booking_id && this.evidenceCapturedImages.length > 0) {
                    const evidenceResult = await this.saveEvidenceDescriptions(data.booking_id);
                    if (evidenceResult.success) {
                        this.showToast(data.message + ' Evidence descriptions saved.', 'success');
                    } else {
                        this.showToast(data.message + ' Warning: ' + evidenceResult.message, 'warning');
                    }
                } else {
                    this.showToast(data.message, 'success');
                }
                this.closeModal();
                this.fetchData();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error saving booking: ' + error.message, 'error');
        }
    },

    validateAgeField() {
        const ageField = document.getElementById('age');
        const saveBtn = document.getElementById('save-btn');
        if (!ageField) return;
        
        const age = parseInt(ageField.value);
        const hasValue = ageField.value.trim() !== '';
        
        // Clear any existing styling classes
        ageField.classList.remove('error', 'valid');
        
        // Remove any existing error message
        const existingError = document.querySelector('.age-error-message');
        if (existingError) {
            existingError.remove();
        }
        
        // Determine if age is valid
        const isValidAge = hasValue && !isNaN(age) && age >= 18 && age <= 150;
        const isInvalidAge = hasValue && (isNaN(age) || age < 18 || age > 150);
        
        // Update Save button state
        if (saveBtn) {
            if (isInvalidAge) {
                saveBtn.disabled = true;
            } else {
                saveBtn.disabled = false;
            }
        }
        
        // Show warning for invalid age
        if (isInvalidAge) {
            // Add error styling
            ageField.classList.add('error');
            
            // Add error message
            const errorMessage = document.createElement('div');
            errorMessage.className = 'age-error-message';
            errorMessage.style.cssText = `
                color: #dc3545;
                font-size: 0.85em;
                margin-top: 4px;
                margin-bottom: 8px;
                font-weight: 500;
                display: block;
                position: relative;
                z-index: 10;
                background: transparent;
                padding: 2px 0;
            `;
            
            if (age < 18) {
                errorMessage.textContent = 'Cannot add — age must be 18 or above';
            } else if (age > 150) {
                errorMessage.textContent = 'Please input valid age';
            } else {
                errorMessage.textContent = 'Please enter a valid age';
            }
            
            // Insert the error message right after the age field
            ageField.insertAdjacentElement('afterend', errorMessage);
        } else if (hasValue && isValidAge) {
            // Show success styling for valid age
            ageField.classList.add('valid');
        }
    },



    formatDateTime(dateString) {
        if (!dateString) return 'N/A';
        return new Date(dateString).toLocaleString();
    },

    showToast(message, type) {
        // Simple alert for now - can be enhanced with toast notifications
        alert(message);
    },

    // Webcam functionality
    async toggleWebcam() {
        if (this.stream) {
            this.closeWebcam();
        } else {
            await this.openWebcam();
        }
    },

    async openWebcam() {
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.webcamVideo.srcObject = this.stream;
            this.webcamInterface.style.display = 'block';
            this.webcamToggleBtn.textContent = '📷 Close Webcam';
            this.webcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.captureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeWebcam() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }
        
        this.webcamVideo.srcObject = null;
        this.webcamInterface.style.display = 'none';
        this.webcamToggleBtn.textContent = '📷 Open Webcam';
        this.webcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.captureBtn.disabled = true;
    },

    capturePhoto() {
        if (!this.stream) {
            this.showToast('Please open webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.webcamVideo.videoWidth;
        canvas.height = this.webcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.webcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const filename = `mugshot_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Add to captured images array
                this.capturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateCapturedImagesPreview();
                
                // Add to mugshots input
                this.addToMugshotsInput(file);
                
                this.showToast(`Photo captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateCapturedImagesPreview() {
        if (this.capturedImages.length === 0) {
            this.noCapturedImages.style.display = 'block';
            this.capturedImagesContainer.style.display = 'none';
            return;
        }
        
        this.noCapturedImages.style.display = 'none';
        this.capturedImagesContainer.style.display = 'grid';
        
        // Clear existing previews
        this.capturedImagesContainer.innerHTML = '';
        
        // Add each captured image
        this.capturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.position = 'relative';
            imageDiv.style.border = '2px solid #ddd';
            imageDiv.style.borderRadius = '8px';
            imageDiv.style.overflow = 'hidden';
            imageDiv.style.backgroundColor = '#fff';
            imageDiv.style.transition = 'transform 0.2s, box-shadow 0.2s';
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.width = '100%';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.style.display = 'block';
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '✖';
            removeBtn.type = 'button';
            removeBtn.style.position = 'absolute';
            removeBtn.style.top = '5px';
            removeBtn.style.right = '5px';
            removeBtn.style.background = '#dc3545';
            removeBtn.style.color = 'white';
            removeBtn.style.border = 'none';
            removeBtn.style.borderRadius = '50%';
            removeBtn.style.width = '26px';
            removeBtn.style.height = '26px';
            removeBtn.style.cursor = 'pointer';
            removeBtn.style.fontSize = '14px';
            removeBtn.style.display = 'flex';
            removeBtn.style.alignItems = 'center';
            removeBtn.style.justifyContent = 'center';
            removeBtn.addEventListener('click', () => this.removeCapturedImage(index));
            
            const filenameDiv = document.createElement('div');
            filenameDiv.textContent = imageData.filename;
            filenameDiv.style.fontSize = '10px';
            filenameDiv.style.padding = '2px 5px';
            filenameDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
            filenameDiv.style.color = 'white';
            filenameDiv.style.position = 'absolute';
            filenameDiv.style.bottom = '0';
            filenameDiv.style.left = '0';
            filenameDiv.style.right = '0';
            filenameDiv.style.textAlign = 'center';
            filenameDiv.style.whiteSpace = 'nowrap';
            filenameDiv.style.overflow = 'hidden';
            filenameDiv.style.textOverflow = 'ellipsis';
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            imageDiv.appendChild(filenameDiv);
            this.capturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeCapturedImage(index) {
        // Revoke object URL to free memory
        URL.revokeObjectURL(this.capturedImages[index].url);
        
        // Remove from array
        this.capturedImages.splice(index, 1);
        
        // Update preview
        this.updateCapturedImagesPreview();
        
        // Update mugshots input
        this.updateMugshotsInput();
        
        this.showToast('Image removed', 'success');
    },

    addToMugshotsInput(file) {
        // Create a new FileList-like object
        const dt = new DataTransfer();
        
        // Add existing files from input
        if (this.mugshotsInput.files) {
            for (let i = 0; i < this.mugshotsInput.files.length; i++) {
                dt.items.add(this.mugshotsInput.files[i]);
            }
        }
        
        // Add new captured image
        dt.items.add(file);
        
        // Update the input
        this.mugshotsInput.files = dt.files;
    },

    updateMugshotsInput() {
        const dt = new DataTransfer();
        
        // Add all captured images as files
        this.capturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.mugshotsInput.files = dt.files;
    },

    // Fingerprint scanner functionality
    toggleFingerprintScanner() {
        if (this.fingerprintScannerActive) {
            this.closeFingerprintScanner();
        } else {
            this.openFingerprintScanner();
        }
    },

    openFingerprintScanner() {
        this.fingerprintScannerInterface.style.display = 'block';
        this.fingerprintScanBtn.textContent = '👆 Close Scanner';
        this.fingerprintScanBtn.style.backgroundColor = '#dc3545';
        
        // Enable start scan button
        this.startFingerprintScanBtn.disabled = false;
        
        // Show scanner ready state
        this.fingerprintScanner.innerHTML = '<div style="color: #28a745; font-size: 18px;">🔍 Fingerprint Scanner Ready<br><small>Place finger on scanner</small></div>';
    },

    closeFingerprintScanner() {
        this.fingerprintScannerInterface.style.display = 'none';
        this.fingerprintScanBtn.textContent = '👆 Scan Fingerprint';
        this.fingerprintScanBtn.style.backgroundColor = '#28a745';
        
        // Disable start scan button
        this.startFingerprintScanBtn.disabled = true;
        
        // Reset scanner display
        this.fingerprintScanner.innerHTML = 'Fingerprint Scanner Ready';
        this.fingerprintScannerActive = false;
    },

    startFingerprintScan() {
        if (this.fingerprintScannerActive) {
            this.showToast('Scanner is already active', 'error');
            return;
        }

        this.fingerprintScannerActive = true;
        
        // Show scanning animation
        this.fingerprintScanner.innerHTML = '<div style="color: #ffc107; font-size: 18px;">🔍 Scanning...<br><small>Please keep finger steady</small></div>';
        
        // Simulate fingerprint scanning process
        setTimeout(() => {
            this.simulateFingerprintScan();
        }, 2000);
    },

    simulateFingerprintScan() {
        // Create a simulated fingerprint image
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        canvas.width = 200;
        canvas.height = 200;
        
        // Create a fingerprint-like pattern
        context.fillStyle = '#f0f0f0';
        context.fillRect(0, 0, canvas.width, canvas.height);
        
        // Draw fingerprint ridges
        context.strokeStyle = '#333';
        context.lineWidth = 2;
        context.beginPath();
        
        // Create curved lines to simulate fingerprint ridges
        for (let i = 0; i < 20; i++) {
            const y = 20 + (i * 8);
            const amplitude = 10 + Math.random() * 10;
            const frequency = 0.02 + Math.random() * 0.01;
            
            context.beginPath();
            context.moveTo(0, y);
            
            for (let x = 0; x < canvas.width; x += 2) {
                const wave = Math.sin(x * frequency) * amplitude;
                context.lineTo(x, y + wave);
            }
            context.stroke();
        }
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const filename = `fingerprint_${timestamp}.png`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/png' });
                
                // Add to scanned fingerprints array
                this.scannedFingerprints.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateScannedFingerprintsPreview();
                
                // Add to fingerprints input
                this.addToFingerprintsInput(file);
                
                // Reset scanner
                this.fingerprintScanner.innerHTML = '<div style="color: #28a745; font-size: 18px;">✅ Scan Complete<br><small>Ready for next scan</small></div>';
                this.fingerprintScannerActive = false;
                
                this.showToast(`Fingerprint scanned: ${filename}`, 'success');
            }
        }, 'image/png', 0.9);
    },

    updateScannedFingerprintsPreview() {
        if (this.scannedFingerprints.length === 0) {
            this.noScannedFingerprints.style.display = 'block';
            this.scannedFingerprintsContainer.style.display = 'none';
            return;
        }
        
        this.noScannedFingerprints.style.display = 'none';
        this.scannedFingerprintsContainer.style.display = 'grid';
        
        // Clear existing previews
        this.scannedFingerprintsContainer.innerHTML = '';
        
        // Add each scanned fingerprint
        this.scannedFingerprints.forEach((fingerprintData, index) => {
            const fingerprintDiv = document.createElement('div');
            fingerprintDiv.style.position = 'relative';
            fingerprintDiv.style.border = '2px solid #ddd';
            fingerprintDiv.style.borderRadius = '8px';
            fingerprintDiv.style.overflow = 'hidden';
            fingerprintDiv.style.backgroundColor = '#fff';
            fingerprintDiv.style.transition = 'transform 0.2s, box-shadow 0.2s';
            
            const img = document.createElement('img');
            img.src = fingerprintData.url;
            img.style.width = '100%';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.style.display = 'block';
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.style.position = 'absolute';
            removeBtn.style.top = '5px';
            removeBtn.style.right = '5px';
            removeBtn.style.background = 'rgba(220, 53, 69, 0.8)';
            removeBtn.style.color = 'white';
            removeBtn.style.border = 'none';
            removeBtn.style.borderRadius = '50%';
            removeBtn.style.width = '25px';
            removeBtn.style.height = '25px';
            removeBtn.style.cursor = 'pointer';
            removeBtn.style.fontSize = '12px';
            removeBtn.addEventListener('click', () => this.removeScannedFingerprint(index));
            
            const filenameDiv = document.createElement('div');
            filenameDiv.textContent = fingerprintData.filename;
            filenameDiv.style.fontSize = '10px';
            filenameDiv.style.padding = '2px 5px';
            filenameDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
            filenameDiv.style.color = 'white';
            filenameDiv.style.position = 'absolute';
            filenameDiv.style.bottom = '0';
            filenameDiv.style.left = '0';
            filenameDiv.style.right = '0';
            filenameDiv.style.textAlign = 'center';
            filenameDiv.style.whiteSpace = 'nowrap';
            filenameDiv.style.overflow = 'hidden';
            filenameDiv.style.textOverflow = 'ellipsis';
            
            fingerprintDiv.appendChild(img);
            fingerprintDiv.appendChild(removeBtn);
            fingerprintDiv.appendChild(filenameDiv);
            this.scannedFingerprintsContainer.appendChild(fingerprintDiv);
        });
    },

    removeScannedFingerprint(index) {
        // Revoke object URL to free memory
        URL.revokeObjectURL(this.scannedFingerprints[index].url);
        
        // Remove from array
        this.scannedFingerprints.splice(index, 1);
        
        // Update preview
        this.updateScannedFingerprintsPreview();
        
        // Update fingerprints input
        this.updateFingerprintsInput();
        
        this.showToast('Fingerprint removed', 'success');
    },

    addToFingerprintsInput(file) {
        // Create a new FileList-like object
        const dt = new DataTransfer();
        
        // Add existing files from input
        if (this.fingerprintsInput.files) {
            for (let i = 0; i < this.fingerprintsInput.files.length; i++) {
                dt.items.add(this.fingerprintsInput.files[i]);
            }
        }
        
        // Add new scanned fingerprint
        dt.items.add(file);
        
        // Update the input
        this.fingerprintsInput.files = dt.files;
    },

    updateFingerprintsInput() {
        const dt = new DataTransfer();
        
        // Add all scanned fingerprints as files
        this.scannedFingerprints.forEach(fingerprintData => {
            dt.items.add(fingerprintData.file);
        });
        
        // Update the input
        this.fingerprintsInput.files = dt.files;
    },

    // Medical Record Webcam Functions
    async toggleMedicalWebcam() {
        if (this.medicalStream) {
            this.closeMedicalWebcam();
        } else {
            await this.openMedicalWebcam();
        }
    },

    async openMedicalWebcam() {
        try {
            this.medicalStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.medicalWebcamVideo.srcObject = this.medicalStream;
            this.medicalWebcamInterface.style.display = 'block';
            this.medicalWebcamToggleBtn.textContent = '📷 Close Medical Webcam';
            this.medicalWebcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.medicalCaptureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing medical webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeMedicalWebcam() {
        if (this.medicalStream) {
            this.medicalStream.getTracks().forEach(track => track.stop());
            this.medicalStream = null;
        }
        
        this.medicalWebcamVideo.srcObject = null;
        this.medicalWebcamInterface.style.display = 'none';
        this.medicalWebcamToggleBtn.textContent = '📷 Open Webcam for Medical Record';
        this.medicalWebcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.medicalCaptureBtn.disabled = true;
    },

    captureMedicalRecord() {
        if (!this.medicalStream) {
            this.showToast('Please open medical webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.medicalWebcamVideo.videoWidth;
        canvas.height = this.medicalWebcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.medicalWebcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename with the specified format
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                const filename = `medicalRecord_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Add to captured medical images array
                this.medicalCapturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateMedicalCapturedImagesPreview();
                
                // Add to medical records input
                this.addToMedicalRecordsInput(file);
                
                this.showToast(`Medical record captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateMedicalCapturedImagesPreview() {
        if (!this.medicalCapturedImagesContainer || !this.noMedicalCapturedImages) return;
        
        if (this.medicalCapturedImages.length === 0) {
            this.medicalCapturedImagesContainer.style.display = 'none';
            this.noMedicalCapturedImages.style.display = 'block';
            return;
        }
        
        this.medicalCapturedImagesContainer.style.display = 'grid';
        this.noMedicalCapturedImages.style.display = 'none';
        
        this.medicalCapturedImagesContainer.innerHTML = '';
        
        this.medicalCapturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.cssText = `
                position: relative;
                border: 2px solid #ddd;
                border-radius: 8px;
                overflow: hidden;
                background-color: #fff;
            `;
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.cssText = `
                width: 100%;
                height: 100px;
                object-fit: cover;
                display: block;
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.type = 'button';
            removeBtn.style.cssText = `
                position: absolute;
                top: 5px;
                right: 5px;
                background: rgba(220, 53, 69, 0.8);
                color: white;
                border: none;
                border-radius: 50%;
                width: 25px;
                height: 25px;
                cursor: pointer;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            removeBtn.addEventListener('click', () => this.removeMedicalCapturedImage(index));
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            this.medicalCapturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeMedicalCapturedImage(index) {
        const imageData = this.medicalCapturedImages[index];
        URL.revokeObjectURL(imageData.url);
        this.medicalCapturedImages.splice(index, 1);
        this.updateMedicalCapturedImagesPreview();
        this.updateMedicalRecordsInput();
        this.showToast('Medical record removed', 'info');
    },

    addToMedicalRecordsInput(file) {
        if (!this.medicalRecordsInput) return;
        
        const dt = new DataTransfer();
        
        // Add existing files
        for (let i = 0; i < this.medicalRecordsInput.files.length; i++) {
            dt.items.add(this.medicalRecordsInput.files[i]);
        }
        
        // Add new file
        dt.items.add(file);
        
        // Update the input
        this.medicalRecordsInput.files = dt.files;
    },

    updateMedicalRecordsInput() {
        if (!this.medicalRecordsInput) return;
        
        const dt = new DataTransfer();
        
        // Add all captured medical images
        this.medicalCapturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.medicalRecordsInput.files = dt.files;
    },

    // Evidence Webcam Functions
    async toggleEvidenceWebcam() {
        if (this.evidenceStream) {
            this.closeEvidenceWebcam();
        } else {
            await this.openEvidenceWebcam();
        }
    },

    async openEvidenceWebcam() {
        try {
            this.evidenceStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.evidenceWebcamVideo.srcObject = this.evidenceStream;
            this.evidenceWebcamInterface.style.display = 'block';
            this.evidenceWebcamToggleBtn.textContent = '📷 Close Evidence Webcam';
            this.evidenceWebcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.evidenceCaptureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing evidence webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeEvidenceWebcam() {
        if (this.evidenceStream) {
            this.evidenceStream.getTracks().forEach(track => track.stop());
            this.evidenceStream = null;
        }
        
        this.evidenceWebcamVideo.srcObject = null;
        this.evidenceWebcamInterface.style.display = 'none';
        this.evidenceWebcamToggleBtn.textContent = '📷 Open Webcam for Evidence';
        this.evidenceWebcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.evidenceCaptureBtn.disabled = true;
    },

    captureEvidencePhoto() {
        if (!this.evidenceStream) {
            this.showToast('Please open evidence webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.evidenceWebcamVideo.videoWidth;
        canvas.height = this.evidenceWebcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.evidenceWebcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename with the specified format
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                const filename = `evidence_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Create unique evidence ID for this photo
                const evidenceId = 'evidence_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                
                // Add to captured evidence images array
                this.evidenceCapturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename,
                    evidenceId: evidenceId,
                    descriptions: ''
                });
                
                // Update preview
                this.updateEvidenceCapturedImagesPreview();
                
                // Add to evidence files input
                this.addToEvidenceFilesInput(file);
                
                // Add description input for this photo
                this.addEvidenceDescriptionInput(evidenceId, filename);
                
                this.showToast(`Evidence photo captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateEvidenceCapturedImagesPreview() {
        if (!this.evidenceCapturedImagesContainer || !this.noEvidenceCapturedImages) return;
        
        if (this.evidenceCapturedImages.length === 0) {
            this.evidenceCapturedImagesContainer.style.display = 'none';
            this.noEvidenceCapturedImages.style.display = 'block';
            return;
        }
        
        this.evidenceCapturedImagesContainer.style.display = 'grid';
        this.noEvidenceCapturedImages.style.display = 'none';
        
        this.evidenceCapturedImagesContainer.innerHTML = '';
        
        this.evidenceCapturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.cssText = `
                position: relative;
                border: 2px solid #ddd;
                border-radius: 8px;
                overflow: hidden;
                background-color: #fff;
            `;
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.cssText = `
                width: 100%;
                height: 100px;
                object-fit: cover;
                display: block;
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.type = 'button';
            removeBtn.style.cssText = `
                position: absolute;
                top: 5px;
                right: 5px;
                background: rgba(220, 53, 69, 0.8);
                color: white;
                border: none;
                border-radius: 50%;
                width: 25px;
                height: 25px;
                cursor: pointer;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            removeBtn.addEventListener('click', () => this.removeEvidenceCapturedImage(index));
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            this.evidenceCapturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeEvidenceCapturedImage(index) {
        const imageData = this.evidenceCapturedImages[index];
        URL.revokeObjectURL(imageData.url);
        
        // Remove corresponding description input
        this.removeEvidenceDescriptionInput(imageData.evidenceId);
        
        this.evidenceCapturedImages.splice(index, 1);
        this.updateEvidenceCapturedImagesPreview();
        this.updateEvidenceFilesInput();
        this.showToast('Evidence photo removed', 'info');
    },

    addToEvidenceFilesInput(file) {
        if (!this.evidenceFilesInput) return;
        
        const dt = new DataTransfer();
        
        // Add existing files
        for (let i = 0; i < this.evidenceFilesInput.files.length; i++) {
            dt.items.add(this.evidenceFilesInput.files[i]);
        }
        
        // Add new file
        dt.items.add(file);
        
        // Update the input
        this.evidenceFilesInput.files = dt.files;
    },

    updateEvidenceFilesInput() {
        if (!this.evidenceFilesInput) return;
        
        const dt = new DataTransfer();
        
        // Add all captured evidence images
        this.evidenceCapturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.evidenceFilesInput.files = dt.files;
    },

    addEvidenceDescriptionInput(evidenceId, filename) {
        // Hide the "no descriptions" message
        this.noEvidenceDescriptions.style.display = 'none';
        
        // Create description input container
        const descriptionDiv = document.createElement('div');
        descriptionDiv.className = 'evidence-description-item';
        descriptionDiv.setAttribute('data-evidence-id', evidenceId);
        descriptionDiv.style.cssText = `
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f8f9fa;
        `;
        
        // Create header with photo info
        const headerDiv = document.createElement('div');
        headerDiv.style.cssText = `
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        `;
        
        const titleDiv = document.createElement('div');
        titleDiv.innerHTML = `<strong>Photo: ${filename}</strong>`;
        titleDiv.style.color = '#333';
        
        const removeBtn = document.createElement('button');
        removeBtn.innerHTML = '❌';
        removeBtn.type = 'button';
        removeBtn.style.cssText = `
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        `;
        removeBtn.addEventListener('click', () => this.removeEvidenceDescriptionInput(evidenceId));
        
        headerDiv.appendChild(titleDiv);
        headerDiv.appendChild(removeBtn);
        
        // Create textarea for descriptions
        const textarea = document.createElement('textarea');
        textarea.name = `evidence_descriptions[${evidenceId}]`;
        textarea.placeholder = `Describe the confiscated items shown in this photo:\nExample:\n- 1x Mobile phone (Samsung Galaxy)\n- 2x Small plastic bags containing white powder\n- 1x Wallet with ID cards\n- 1x Knife (blade length: 8 inches)`;
        textarea.style.cssText = `
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            resize: vertical;
            box-sizing: border-box;
        `;
        textarea.addEventListener('input', (e) => {
            // Update the descriptions in the captured images array
            const imageData = this.evidenceCapturedImages.find(img => img.evidenceId === evidenceId);
            if (imageData) {
                imageData.descriptions = e.target.value;
            }
        });
        
        // Create help text
        const helpDiv = document.createElement('div');
        helpDiv.style.cssText = `
            margin-top: 8px;
            font-size: 12px;
            color: #666;
        `;
        helpDiv.innerHTML = '<strong>Tip:</strong> Be specific and detailed. Include quantities, descriptions, and any identifying marks or serial numbers.';
        
        // Assemble the description input
        descriptionDiv.appendChild(headerDiv);
        descriptionDiv.appendChild(textarea);
        descriptionDiv.appendChild(helpDiv);
        
        // Add to container
        this.evidenceDescriptionsContainer.appendChild(descriptionDiv);
    },

    removeEvidenceDescriptionInput(evidenceId) {
        // Remove the description input
        const descriptionDiv = this.evidenceDescriptionsContainer.querySelector(`[data-evidence-id="${evidenceId}"]`);
        if (descriptionDiv) {
            descriptionDiv.remove();
        }
        
        // Remove the corresponding image from captured images
        const imageIndex = this.evidenceCapturedImages.findIndex(img => img.evidenceId === evidenceId);
        if (imageIndex !== -1) {
            this.removeEvidenceCapturedImage(imageIndex);
        }
        
        // Show "no descriptions" message if no descriptions left
        if (this.evidenceDescriptionsContainer.children.length === 0) {
            this.noEvidenceDescriptions.style.display = 'block';
        }
    },

    async saveEvidenceDescriptions(bookingId) {
        if (this.evidenceCapturedImages.length === 0) {
            return { success: true, message: 'No evidence descriptions to save' };
        }

        try {
            const formData = new FormData();
            formData.append('action', 'save_evidence_descriptions');
            formData.append('booking_id', bookingId);
            
            // Collect evidence descriptions
            let descriptionsFound = false;
            this.evidenceCapturedImages.forEach(imageData => {
                if (imageData.descriptions && imageData.descriptions.trim()) {
                    const key = `evidence_descriptions[${imageData.evidenceId}]`;
                    formData.append(key, imageData.descriptions);
                    descriptionsFound = true;
                }
            });
            
            // Fallback - collect from DOM directly
            if (!descriptionsFound) {
                const descriptionInputs = this.evidenceDescriptionsContainer.querySelectorAll('textarea[name^="evidence_descriptions"]');
                descriptionInputs.forEach(textarea => {
                    if (textarea.value && textarea.value.trim()) {
                        formData.append(textarea.name, textarea.value);
                        descriptionsFound = true;
                    }
                });
            }
            
            if (!descriptionsFound) {
                return { success: true, message: 'No evidence descriptions to save' };
            }

            const response = await fetch('../Booking/api.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error saving evidence descriptions:', error);
            return { success: false, message: 'Error saving evidence descriptions: ' + error.message };
        }
    },

    destroy() {
        // Clean up webcam resources
        this.closeWebcam();
        
        // Clean up medical webcam resources
        this.closeMedicalWebcam();
        
        // Clean up evidence webcam resources
        this.closeEvidenceWebcam();
        
        // Clean up fingerprint scanner resources
        this.closeFingerprintScanner();
        
        // Revoke all object URLs
        this.capturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.medicalCapturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.evidenceCapturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.scannedFingerprints.forEach(fingerprintData => {
            URL.revokeObjectURL(fingerprintData.url);
        });
        
        console.log("BookingUI destroyed");
    },

    async loadExistingFiles(bookingId) {
        try {
            console.log('Loading files for booking ID:', bookingId);
            const response = await fetch(`${this.API_ENDPOINT}?action=get_files&booking_id=${bookingId}`);
            const data = await response.json();
            
            console.log('Files API response:', data);
            
            if (data.success && data.files && data.files.length > 0) {
                console.log('Found files:', data.files);
                this.displayExistingFiles(data.files);
                this.showDownloadButton();
            } else {
                console.log('No files found for booking:', bookingId);
                this.hideDownloadButton();
                this.showNoFilesMessage();
            }
        } catch (error) {
            console.error('Error loading existing files:', error);
            this.hideDownloadButton();
            this.showNoFilesMessage();
        }
    },

    displayExistingFiles(files) {
        console.log('Displaying files:', files);
        
        // Clear existing displays
        document.getElementById('existing-mugshots').innerHTML = '';
        document.getElementById('existing-fingerprints').innerHTML = '';
        document.getElementById('existing-medical-records').innerHTML = '';
        document.getElementById('existing-other-files').innerHTML = '';
        document.getElementById('existing-evidence-files').innerHTML = '';
        document.getElementById('no-existing-files').style.display = 'none';
        
        // Ensure PDF download button is visible
        this.showDownloadButton();
        
        // Also add a prominent PDF button at the top of the files display
        this.addProminentPDFButton();

        // Group files by type
        const filesByType = {
            mugshot: [],
            fingerprint: [],
            medical_record: [],
            other: [],
            evidence: []
        };

        files.forEach(file => {
            if (filesByType.hasOwnProperty(file.file_type)) {
                filesByType[file.file_type].push(file);
            }
        });

        // Display files for each type
        Object.keys(filesByType).forEach(type => {
            const containerId = `existing-${type.replace('_', '-')}s`;
            const container = document.getElementById(containerId);
            const files = filesByType[type];
            
            console.log(`Looking for container: ${containerId}`, container);
            
            if (files.length > 0) {
                const typeName = type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
                
                if (!container) {
                    console.warn(`Container not found: ${containerId}`);
                    return;
                }
                
                container.innerHTML = `<h4>${typeName}s (${files.length})</h4>`;
                
                files.forEach(file => {
                    const fileDiv = document.createElement('div');
                    fileDiv.setAttribute('data-file-id', file.file_id);
                    fileDiv.style.cssText = 'margin: 5px 0; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9; display: flex; justify-content: space-between; align-items: center;';
                    
                    const fileInfo = document.createElement('div');
                    fileInfo.style.cssText = 'display: flex; flex-direction: column; flex: 1;';
                    
                    const fileName = document.createElement('span');
                    fileName.textContent = file.original_name;
                    fileName.style.cssText = 'font-weight: bold; margin-bottom: 2px;';
                    
                    const fileSize = document.createElement('span');
                    fileSize.textContent = this.formatFileSize(file.file_path);
                    fileSize.style.cssText = 'color: #666; font-size: 12px;';
                    
                    fileInfo.appendChild(fileName);
                    fileInfo.appendChild(fileSize);
                    
                    // Add download button for each file
                    const downloadBtn = document.createElement('button');
                    downloadBtn.textContent = '📥 Download';
                    downloadBtn.style.cssText = 'padding: 4px 8px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; margin-left: 10px;';
                    downloadBtn.onclick = (e) => {
                        e.preventDefault();
                        console.log('Download button clicked for file:', file);
                        this.downloadIndividualFile(file);
                    };
                    
                    fileDiv.appendChild(fileInfo);
                    fileDiv.appendChild(downloadBtn);
                    
                    // Only add delete button in edit mode
                    const fileUploadSection = document.getElementById('file-upload-section');
                    const isEditMode = fileUploadSection && fileUploadSection.style.display !== 'none';
                    
                    if (isEditMode) {
                        const deleteBtn = document.createElement('button');
                        deleteBtn.textContent = '❌';
                        deleteBtn.title = 'Delete file';
                        deleteBtn.style.cssText = 'padding: 4px 8px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; margin-left: 5px;';
                        deleteBtn.onclick = (e) => {
                            e.preventDefault();
                            this.confirmDeleteFile(file);
                        };
                        fileDiv.appendChild(deleteBtn);
                    }
                    
                    container.appendChild(fileDiv);
                });
            }
        });
    },

    formatFileSize(filePath) {
        // Since we can't access file size from browser, just show a placeholder
        return 'File available';
    },

    showDownloadButton() {
        const downloadBtn = document.getElementById('download-files-btn');
        console.log('showDownloadButton called, button element:', downloadBtn);
        if (downloadBtn) {
            downloadBtn.style.display = 'block';
            downloadBtn.onclick = () => this.downloadFiles();
            console.log('Download button shown and click handler attached');
        } else {
            console.error('Download button element not found!');
        }
    },

    addProminentPDFButton() {
        // Remove any existing prominent button
        const existingBtn = document.getElementById('prominent-pdf-btn');
        if (existingBtn) {
            existingBtn.remove();
        }
        
        // Create a prominent PDF button
        const pdfButton = document.createElement('div');
        pdfButton.id = 'prominent-pdf-btn';
        pdfButton.style.cssText = `
            background: #28a745;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            text-align: center;
            margin: 15px 0;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            border: none;
        `;
        pdfButton.innerHTML = '📄 DOWNLOAD COMPLETE PDF REPORT';
        pdfButton.onclick = () => this.downloadFiles();
        
        // Insert it at the top of the existing files display
        const existingFilesDisplay = document.getElementById('existing-files-display');
        if (existingFilesDisplay) {
            existingFilesDisplay.insertBefore(pdfButton, existingFilesDisplay.firstChild);
            console.log('Prominent PDF button added');
        }
    },

    hideDownloadButton() {
        const downloadBtn = document.getElementById('download-files-btn');
        if (downloadBtn) {
            downloadBtn.style.display = 'none';
        }
    },

    showNoFilesMessage() {
        document.getElementById('no-existing-files').style.display = 'block';
    },

    downloadFiles() {
        if (!this.currentBookingId) {
            this.showToast('No booking selected for download', 'error');
            return;
        }

        // Show loading message
        this.showToast('Generating PDF report...', 'info');

        // Create a temporary link to trigger PDF download
        const downloadUrl = `${this.API_ENDPOINT}?action=generate_pdf&booking_id=${this.currentBookingId}`;
        
        // Open in new window/tab for print dialog
        const newWindow = window.open(downloadUrl, '_blank');
        
        if (newWindow) {
            this.showToast('PDF report opened in new window. Use Ctrl+P to save as PDF.', 'success');
        } else {
            // Fallback: create download link
            const link = document.createElement('a');
            link.href = downloadUrl;
            link.target = '_blank';
            link.style.display = 'none';
            
            // Add to DOM, click, and remove
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            this.showToast('PDF report opened. Use Ctrl+P to save as PDF.', 'success');
        }
    },

    downloadIndividualFile(file) {
        try {
            console.log('Starting download for file:', file);
            
            // Convert relative path to absolute URL
            let fileUrl = file.file_path;
            
            // If it's a relative path, make it absolute
            if (!file.file_path.startsWith('http')) {
                if (file.file_path.startsWith('/')) {
                    fileUrl = window.location.origin + file.file_path;
                } else {
                    fileUrl = window.location.origin + '/updated-system-main/' + file.file_path;
                }
            }
            
            // Properly encode the URL to handle spaces and special characters
            fileUrl = encodeURI(fileUrl);
            
            console.log('Downloading file:', file.original_name);
            console.log('File path:', file.file_path);
            console.log('Download URL:', fileUrl);
            
            // Show loading message
            this.showToast(`Preparing download for ${file.original_name}...`, 'info');
            
            // Create a download link for the individual file
            const link = document.createElement('a');
            link.href = fileUrl;
            link.download = file.original_name;
            link.target = '_blank'; // Open in new tab as fallback
            link.style.display = 'none';
            
            // Add to DOM, click, and remove
            document.body.appendChild(link);
            link.click();
            
            // Remove after a short delay
            setTimeout(() => {
                if (document.body.contains(link)) {
                    document.body.removeChild(link);
                }
            }, 1000);
            
            this.showToast(`Download started for ${file.original_name}`, 'success');
            
        } catch (error) {
            console.error('Error downloading file:', error);
            this.showToast(`Error downloading ${file.original_name}: ${error.message}`, 'error');
        }
    },

    confirmDeleteFile(file) {
        // Show custom confirmation modal
        this.showConfirmationModal(file);
    },

    showConfirmationModal(file) {
        const modal = document.getElementById('confirmation-modal');
        const filenameElement = document.getElementById('confirmation-filename');
        const messageElement = document.getElementById('confirmation-message');
        const cancelBtn = document.getElementById('confirmation-cancel');
        const deleteBtn = document.getElementById('confirmation-delete');
        
        if (!modal || !filenameElement || !messageElement || !cancelBtn || !deleteBtn) {
            console.error('Confirmation modal elements not found');
            // Fallback to default confirm
            const confirmed = confirm(`Are you sure you want to delete "${file.original_name}"?\n\nThis action cannot be undone.`);
            if (confirmed) {
                this.deleteFile(file);
            }
            return;
        }
        
        // Set file information
        filenameElement.textContent = file.original_name;
        messageElement.textContent = `Are you sure you want to delete "${file.original_name}"?`;
        
        // Store the file for deletion
        this.fileToDelete = file;
        
        // Show the modal
        modal.style.display = 'block';
        
        // Add event listeners
        const handleCancel = () => {
            this.hideConfirmationModal();
        };
        
        const handleDelete = () => {
            this.hideConfirmationModal();
            this.deleteFile(file);
        };
        
        const handleKeyPress = (e) => {
            if (e.key === 'Escape') {
                handleCancel();
            } else if (e.key === 'Enter') {
                handleDelete();
            }
        };
        
        // Remove existing listeners to prevent duplicates
        cancelBtn.removeEventListener('click', handleCancel);
        deleteBtn.removeEventListener('click', handleDelete);
        document.removeEventListener('keydown', handleKeyPress);
        
        // Add new listeners
        cancelBtn.addEventListener('click', handleCancel);
        deleteBtn.addEventListener('click', handleDelete);
        document.addEventListener('keydown', handleKeyPress);
        
        // Focus on cancel button for accessibility
        cancelBtn.focus();
    },

    hideConfirmationModal() {
        const modal = document.getElementById('confirmation-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        this.fileToDelete = null;
    },

    async deleteFile(file) {
        try {
            console.log('Deleting file:', file);
            
            // Show loading modal
            this.showLoadingModal(`Deleting ${file.original_name}...`);
            
            const formData = new FormData();
            formData.append('action', 'delete_file');
            formData.append('file_id', file.file_id);
            
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            // Hide loading modal
            this.hideLoadingModal();
            
            if (data.success) {
                // Show success modal
                this.showSuccessModal(`File "${file.original_name}" deleted successfully`, file.original_name);
                
                // Remove the file from the display
                this.removeFileFromDisplay(file);
                
                // Reload the files to update the display
                if (this.currentBookingId) {
                    await this.loadExistingFiles(this.currentBookingId);
                }
            } else {
                // Show error modal
                this.showErrorModal(`Error deleting file: ${data.message}`);
            }
            
        } catch (error) {
            console.error('Error deleting file:', error);
            this.hideLoadingModal();
            this.showErrorModal(`Error deleting file: ${error.message}`);
        }
    },

    removeFileFromDisplay(file) {
        // Find and remove the file element from all containers
        const containers = [
            'existing-mugshots',
            'existing-fingerprints', 
            'existing-medical-records',
            'existing-evidence-files',
            'existing-other-files'
        ];
        
        containers.forEach(containerId => {
            const container = document.getElementById(containerId);
            if (container) {
                const fileElements = container.querySelectorAll('div[data-file-id]');
                fileElements.forEach(element => {
                    if (element.getAttribute('data-file-id') == file.file_id) {
                        element.remove();
                    }
                });
            }
        });
    },

    showLoadingModal(message = 'Please wait while we process your request.') {
        const modal = document.getElementById('loading-modal');
        const messageElement = document.getElementById('loading-message');
        
        if (!modal || !messageElement) {
            console.error('Loading modal elements not found');
            return;
        }
        
        messageElement.textContent = message;
        modal.style.display = 'block';
    },

    hideLoadingModal() {
        const modal = document.getElementById('loading-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    showSuccessModal(message, filename = '') {
        const modal = document.getElementById('success-modal');
        const messageElement = document.getElementById('success-message');
        const filenameElement = document.getElementById('success-filename');
        const closeBtn = document.getElementById('success-close');
        
        if (!modal || !messageElement || !closeBtn) {
            console.error('Success modal elements not found');
            return;
        }
        
        messageElement.textContent = message;
        
        if (filenameElement && filename) {
            filenameElement.textContent = filename;
        }
        
        modal.style.display = 'block';
        
        // Add close event listener
        const handleClose = () => {
            this.hideSuccessModal();
        };
        
        closeBtn.removeEventListener('click', handleClose);
        closeBtn.addEventListener('click', handleClose);
        
        // Auto-close after 3 seconds
        setTimeout(() => {
            this.hideSuccessModal();
        }, 3000);
    },

    hideSuccessModal() {
        const modal = document.getElementById('success-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    showErrorModal(message) {
        const modal = document.getElementById('success-modal');
        const messageElement = document.getElementById('success-message');
        const filenameElement = document.getElementById('success-filename');
        const closeBtn = document.getElementById('success-close');
        const titleElement = modal.querySelector('h3');
        const iconElement = modal.querySelector('div[style*="font-size: 48px"]');
        
        if (!modal || !messageElement || !closeBtn) {
            console.error('Error modal elements not found');
            return;
        }
        
        // Change to error styling
        if (titleElement) titleElement.textContent = 'Error!';
        if (iconElement) {
            iconElement.textContent = '❌';
            iconElement.style.color = '#dc3545';
        }
        
        messageElement.textContent = message;
        
        if (filenameElement) {
            filenameElement.parentElement.style.display = 'none';
        }
        
        modal.style.display = 'block';
        
        // Add close event listener
        const handleClose = () => {
            this.hideErrorModal();
        };
        
        closeBtn.removeEventListener('click', handleClose);
        closeBtn.addEventListener('click', handleClose);
        
        // Reset styling after hiding
        setTimeout(() => {
            if (titleElement) titleElement.textContent = 'Success!';
            if (iconElement) {
                iconElement.textContent = '✅';
                iconElement.style.color = '#28a745';
            }
            if (filenameElement) {
                filenameElement.parentElement.style.display = 'block';
            }
        }, 100);
    },

    hideErrorModal() {
        const modal = document.getElementById('success-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    clearFileDisplays() {
        // Clear all file display containers
        const containers = [
            'existing-mugshots',
            'existing-fingerprints', 
            'existing-medical-records',
            'existing-other-files',
            'existing-evidence-files'
        ];
        
        containers.forEach(containerId => {
            const container = document.getElementById(containerId);
            if (container) {
                container.innerHTML = '';
            }
        });
        
        // Clear captured images containers
        const capturedContainers = [
            'captured-images-container',
            'scanned-fingerprints-container',
            'medical-captured-images-container',
            'evidence-captured-images-container'
        ];
        
        capturedContainers.forEach(containerId => {
            const container = document.getElementById(containerId);
            if (container) {
                container.innerHTML = '';
            }
        });
        
        // Clear captured images arrays
        this.capturedImages = [];
        this.capturedFingerprints = [];
        this.capturedMedicalImages = [];
        this.evidenceCapturedImages = [];
        
        // Hide download button and no files message
        this.hideDownloadButton();
        const noFilesMsg = document.getElementById('no-existing-files');
        if (noFilesMsg) {
            noFilesMsg.style.display = 'none';
        }
        
        console.log('File displays cleared for booking:', this.currentBookingId);
    },

    hideFileUploadSections() {
        // Hide the entire file upload section
        const fileUploadSection = document.getElementById('file-upload-section');
        if (fileUploadSection) {
            fileUploadSection.style.display = 'none';
        }
        
        // Hide all webcam interfaces
        const webcamInterfaces = [
            'webcam-interface',
            'fingerprint-webcam-interface', 
            'medical-webcam-interface',
            'evidence-webcam-interface'
        ];
        
        webcamInterfaces.forEach(interfaceId => {
            const interface = document.getElementById(interfaceId);
            if (interface) {
                interface.style.display = 'none';
            }
        });
        
        // Hide all webcam sections
        const webcamSections = [
            'webcam-section',
            'fingerprint-webcam-section',
            'medical-webcam-section', 
            'evidence-webcam-section'
        ];
        
        webcamSections.forEach(sectionId => {
            const section = document.getElementById(sectionId);
            if (section) {
                section.style.display = 'none';
            }
        });
        
        // Refresh file display to hide delete buttons in view mode
        if (this.currentBookingId) {
            this.loadExistingFiles(this.currentBookingId);
        }
    },

    showFileUploadSections() {
        // Show the file upload section
        const fileUploadSection = document.getElementById('file-upload-section');
        if (fileUploadSection) {
            fileUploadSection.style.display = 'block';
        }
        
        // Show all webcam sections
        const webcamSections = [
            'webcam-section',
            'fingerprint-webcam-section',
            'medical-webcam-section', 
            'evidence-webcam-section'
        ];
        
        webcamSections.forEach(sectionId => {
            const section = document.getElementById(sectionId);
            if (section) {
                section.style.display = 'block';
            }
        });
        
        // Refresh file display to show delete buttons in edit mode
        if (this.currentBookingId) {
            this.loadExistingFiles(this.currentBookingId);
        }
    },
};