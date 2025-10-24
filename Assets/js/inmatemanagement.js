window.InmateManagement = {
    init(container) {
        console.log("InmateManagement initialized");
        
        // Initialize all DOM elements
        this.initializeElements();
        
        // Set up event listeners
        this.initializeEventListeners();
        
        // Load initial data
        this.loadInmates();
    },

    initializeElements() {
        // Main elements
        this.tableBody = document.getElementById('table-body');
        this.inmateModal = document.getElementById('inmate-modal');
        this.inmateForm = document.getElementById('inmate-form');
        this.modalTitle = document.getElementById('modal-title');
        this.addInmateBtn = document.getElementById('add-inmate-btn');
        this.searchInput = document.getElementById('search-input');
        this.ageFilter = document.getElementById('age-filter');
        this.genderFilter = document.getElementById('gender-filter');

        // Multi-page Modal Elements
        this.pageIndicator = document.getElementById('modal-page-indicator');
        this.prevPageBtn = document.getElementById('prev-page-btn');
        this.nextPageBtn = document.getElementById('next-page-btn');
        this.submitFormBtn = document.getElementById('submit-form-btn');
        this.formPages = [
            document.getElementById('page-1'),
            document.getElementById('page-2'),
            document.getElementById('page-3'),
            document.getElementById('page-4')
        ];
        this.currentPage = 0; // 0-indexed current page

        // Cell management elements
        this.cellTypeSelect = document.getElementById('cell-type');
        this.cellNumberSelect = document.getElementById('cell-number');

        // Search elements (for Pre-fill logic)
        this.bookingSearchInput = document.getElementById('booking-search-input');
        this.bookingDropdown = document.getElementById('booking-dropdown');
        this.bookingDropdownArrow = document.getElementById('booking-dropdown-arrow');
        this.searchStatusMessage = document.getElementById('search-status-message');


        // Confirmation Modal
        this.confirmModal = document.getElementById('confirm-modal');
        this.confirmSaveBtn = document.getElementById('confirm-save');
        this.confirmCancelBtn = document.getElementById('confirm-cancel');
        this.formSubmitData = null;

        // Show Details Modal
        this.showModal = document.getElementById('show-modal');
        this.showContent = document.getElementById('show-content');

        // Profile Picture Elements
        this.profilePictureInput = document.getElementById('profile-picture');
        this.currentProfilePicture = document.getElementById('current-profile-picture');
        this.profilePlaceholder = document.getElementById('profile-placeholder');
        this.uploadBtn = document.getElementById('upload-btn');
        this.clearProfileBtn = document.getElementById('clear-profile-btn');
        this.clearProfileFlag = document.getElementById('clear-profile-flag');

        // Authorized Visitors (Page 4)
        this.authFirst = document.getElementById('auth_full_first');
        this.authMiddle = document.getElementById('auth_full_middle');
        this.authLast = document.getElementById('auth_full_last');
        this.authRelationship = document.getElementById('auth_relationship');
        this.authAddress = document.getElementById('auth_address');
        this.authContact = document.getElementById('auth_contact');
        this.authDateAdded = document.getElementById('auth_date_added');
        this.authRemarks = document.getElementById('auth_remarks');
        this.authAddBtn = document.getElementById('add-authorized-visitor');
        this.authTableBody = document.getElementById('authorized-visitors-body');
        this.authorizedVisitors = [];
        if (this.authDateAdded) {
            const today = new Date();
            this.authDateAdded.value = today.toISOString().slice(0,10);
        }
    },

    initializeEventListeners() {
        // Add inmate button
        if (this.addInmateBtn) {
            console.log('Add inmate button found, adding event listener');
            this.addInmateBtn.addEventListener('click', () => {
                console.log('Add inmate button clicked!');
                this.openAddInmateModal();
            });
        } else {
            console.error('Add inmate button not found!');
        }
        
        // Initialize uppercase enforcement for modal
        this.initializeUppercaseEnforcement();
        
        // Search and filters
        if (this.searchInput) {
            this.searchInput.addEventListener('input', () => { 
                this.loadInmates(); 
            });
        }

        if (this.ageFilter) {
            this.ageFilter.addEventListener('change', () => { 
                this.loadInmates(); 
            });
        }

        if (this.genderFilter) {
            this.genderFilter.addEventListener('change', () => { 
                this.loadInmates(); 
            });
        }


        // Form submission
        if (this.inmateForm) {
            this.inmateForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
            console.log('Form submit event listener added');
        } else {
            console.error('Inmate form not found!');
        }

        // Confirmation modal
        if (this.confirmSaveBtn) {
            this.confirmSaveBtn.addEventListener('click', () => this.handleConfirmSave());
            console.log('Confirm save button event listener added');
        } else {
            console.error('Confirm save button not found!');
        }
        
        if (this.confirmCancelBtn) {
            this.confirmCancelBtn.addEventListener('click', () => this.handleConfirmCancel());
            console.log('Confirm cancel button event listener added');
        } else {
            console.error('Confirm cancel button not found!');
        }

        // Add direct click listener to submit button for debugging
        if (this.submitFormBtn) {
            this.submitFormBtn.addEventListener('click', (e) => {
                console.log('Submit button clicked directly!');
                e.preventDefault();
                this.handleFormSubmit(e);
            });
            console.log('Submit button direct click listener added');
        } else {
            console.error('Submit form button not found!');
        }

        // Close modals
        const closeBtn = document.querySelector('.close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.toggleInmateModal(false));
        }
        
        // Disable outside-click to close main inmate modal
        // Only close via explicit buttons

        // Show modal close
        const showCloseBtn = document.getElementById('show-close-btn');
        if (showCloseBtn) {
            showCloseBtn.addEventListener('click', () => this.showModal.style.display = 'none');
        }
        
        // Disable outside-click to close the show/details modal as well

        // Profile picture events
        if (this.uploadBtn) {
            this.uploadBtn.addEventListener('click', () => this.profilePictureInput.click());
        }
        
        if (this.profilePictureInput) {
            this.profilePictureInput.addEventListener('change', (e) => this.handleProfilePictureChange(e));
        }
        
        if (this.clearProfileBtn) {
            this.clearProfileBtn.addEventListener('click', () => this.handleClearProfile());
        }

        // Cell management
        if (this.cellTypeSelect) {
            this.cellTypeSelect.addEventListener('change', () => this.loadCellNumbers());
        }
        
        const genderSelect = document.getElementById('gender');
        if (genderSelect) {
            genderSelect.addEventListener('change', () => this.loadCellNumbers());
        }

        // Setup searchable dropdown for booking/inmate search
        if (this.bookingSearchInput) {
            this.setupBookingSearchDropdown();
        }

        // Multi-page navigation
        if (this.prevPageBtn) {
            this.prevPageBtn.addEventListener('click', () => this.showPage(this.currentPage - 1));
        }
        
        if (this.nextPageBtn) {
            this.nextPageBtn.addEventListener('click', () => this.showPage(this.currentPage + 1));
        }

        // Authorized visitors add/edit/delete
        if (this.authAddBtn) {
            this.authAddBtn.addEventListener('click', () => this.addAuthorizedVisitor());
        }

        // New visitor management
        const addVisitorBtn = document.getElementById('add-visitor-btn');
        if (addVisitorBtn) {
            addVisitorBtn.addEventListener('click', () => this.addVisitor());
        }

        const clearVisitorFormBtn = document.getElementById('clear-visitor-form-btn');
        if (clearVisitorFormBtn) {
            clearVisitorFormBtn.addEventListener('click', () => this.clearVisitorForm());
        }


        // Visitor details modal close
        const visitorCloseBtn = document.getElementById('visitor-close-btn');
        if (visitorCloseBtn) {
            visitorCloseBtn.addEventListener('click', () => this.closeVisitorDetailsModal());
        }

        const visitorDetailsModal = document.getElementById('visitor-details-modal');
        if (visitorDetailsModal) {
            visitorDetailsModal.addEventListener('click', (e) => {
                if (e.target === visitorDetailsModal) {
                    this.closeVisitorDetailsModal();
                }
            });
        }

        // DOB age calculation
        const dobInput = document.getElementById('dob');
        if (dobInput) {
            dobInput.addEventListener('change', () => this.calculateAge());
        }
        
        // Education level change handler
        const educationLevelSelect = document.getElementById('education_level');
        if (educationLevelSelect) {
            educationLevelSelect.addEventListener('change', () => {
                console.log('Education level changed via event listener');
                this.toggleEducationYears();
            });
        }
    },

    // Initialize uppercase enforcement for modal fields
    initializeUppercaseEnforcement() {
        // Function to apply uppercase to text inputs and textareas
        const applyUppercaseToField = (field) => {
            if (!field) return;
            
            // Skip email fields and fields with data-no-uppercase attribute
            if (field.type === 'email' || field.hasAttribute('data-no-uppercase')) {
                return;
            }
            
            // Only apply to text inputs, tel inputs, and textareas
            if (field.type === 'text' || field.type === 'tel' || field.tagName === 'TEXTAREA') {
                // Add visual uppercase styling
                field.style.textTransform = 'uppercase';
                
                // Add event listeners for real-time uppercase conversion
                const convertToUppercase = (e) => {
                    const start = e.target.selectionStart;
                    const end = e.target.selectionEnd;
                    e.target.value = e.target.value.toUpperCase();
                    e.target.setSelectionRange(start, end);
                };
                
                field.addEventListener('input', convertToUppercase);
                field.addEventListener('keyup', convertToUppercase);
                field.addEventListener('change', convertToUppercase);
            }
        };
        
        // Apply to existing fields in the modal
        const modal = document.getElementById('inmate-modal');
        if (modal) {
            const textInputs = modal.querySelectorAll('input[type="text"], input[type="tel"], textarea');
            textInputs.forEach(applyUppercaseToField);
        }
        
        // Also apply to visitor form fields in Page 4
        const visitorFields = [
            'visitor_first_name',
            'visitor_middle_name', 
            'visitor_last_name',
            'visitor_relationship',
            'visitor_phone'
        ];
        
        visitorFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            applyUppercaseToField(field);
        });
        
        // Ensure education level change handler is attached
        const educationLevelSelect = document.getElementById('education_level');
        if (educationLevelSelect) {
            // Remove any existing event listeners to avoid duplicates
            educationLevelSelect.removeEventListener('change', this.handleEducationLevelChange);
            // Add the event listener
            this.handleEducationLevelChange = () => {
                console.log('Education level changed via modal event listener');
                this.toggleEducationYears();
            };
            educationLevelSelect.addEventListener('change', this.handleEducationLevelChange);
        }
        
        console.log('Uppercase enforcement initialized for inmate management form');
    },
    
    // Test function for debugging education level N/A functionality
    testEducationNA() {
        console.log('Testing education N/A functionality...');
        const levelEl = document.getElementById('education_level');
        if (levelEl) {
            levelEl.value = 'N/A';
            console.log('Set education level to N/A');
            this.toggleEducationYears();
        } else {
            console.log('Education level element not found');
        }
    },

    // Utility functions
    showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        if (toast) {
            toast.textContent = message;
            toast.className = `toast show ${type}`;
            setTimeout(() => {
                toast.className = toast.className.replace('show', '');
            }, 3000);
        }
    },

    // Authorized Visitors helpers
    addAuthorizedVisitor() {
        const full = [this.authFirst?.value?.trim(), this.authMiddle?.value?.trim(), this.authLast?.value?.trim()].filter(Boolean).join(' ');
        const relationship = this.authRelationship?.value?.trim() || '';
        const address = this.authAddress?.value?.trim() || '';
        const contact = this.authContact?.value?.trim() || '';
        const dateAdded = this.authDateAdded?.value || new Date().toISOString().slice(0,10);
        const remarks = this.authRemarks?.value?.trim() || '';

        if (!full) { this.showToast('Please enter visitor name.', 'error'); return; }
        if (!relationship) { this.showToast('Please enter relationship.', 'error'); return; }

        const record = { id: Date.now(), full_name: full, relationship, address, contact_info: contact, date_added: dateAdded, remarks };
        this.authorizedVisitors.push(record);
        this.renderAuthorizedVisitors();

        if (this.authFirst) this.authFirst.value = '';
        if (this.authMiddle) this.authMiddle.value = '';
        if (this.authLast) this.authLast.value = '';
        if (this.authRelationship) this.authRelationship.value = '';
        if (this.authAddress) this.authAddress.value = '';
        if (this.authContact) this.authContact.value = '';
        if (this.authRemarks) this.authRemarks.value = '';
        if (this.authDateAdded) this.authDateAdded.value = new Date().toISOString().slice(0,10);
    },

    renderAuthorizedVisitors() {
        if (!this.authTableBody) return;
        this.authTableBody.innerHTML = '';
        this.authorizedVisitors.forEach((v) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding:6px;border-top:1px solid #eee;">${v.full_name}</td>
                <td style="padding:6px;border-top:1px solid #eee;">${v.relationship}</td>
                <td style="padding:6px;border-top:1px solid #eee;">${v.address}</td>
                <td style="padding:6px;border-top:1px solid #eee;">${v.contact_info || ''}</td>
                <td style="padding:6px;border-top:1px solid #eee;">${v.date_added}</td>
                <td style="padding:6px;border-top:1px solid #eee;">
                    <button type="button" data-id="${v.id}" class="btn-secondary av-edit">Edit</button>
                    <button type="button" data-id="${v.id}" class="btn-danger av-delete">Delete</button>
                </td>`;
            this.authTableBody.appendChild(tr);
        });

        // Wire actions
        this.authTableBody.querySelectorAll('.av-delete').forEach(btn => btn.addEventListener('click', (e)=>{
            const id = Number(e.currentTarget.getAttribute('data-id'));
            this.authorizedVisitors = this.authorizedVisitors.filter(x=>x.id!==id);
            this.renderAuthorizedVisitors();
        }));

        this.authTableBody.querySelectorAll('.av-edit').forEach(btn => btn.addEventListener('click', (e)=>{
            const id = Number(e.currentTarget.getAttribute('data-id'));
            const v = this.authorizedVisitors.find(x=>x.id===id);
            if (!v) return;
            // Load into fields for quick edit
            const [first, ...rest] = v.full_name.split(' ');
            const last = rest.length ? rest.pop() : '';
            const middle = rest.join(' ');
            if (this.authFirst) this.authFirst.value = first;
            if (this.authMiddle) this.authMiddle.value = middle;
            if (this.authLast) this.authLast.value = last;
            if (this.authRelationship) this.authRelationship.value = v.relationship;
            if (this.authAddress) this.authAddress.value = v.address;
            if (this.authContact) this.authContact.value = v.contact_info;
            if (this.authDateAdded) this.authDateAdded.value = v.date_added;
            if (this.authRemarks) this.authRemarks.value = v.remarks;
            // Remove old copy to replace on next add
            this.authorizedVisitors = this.authorizedVisitors.filter(x=>x.id!==id);
            this.renderAuthorizedVisitors();
        }));
    },

    toggleInmateModal(show = true) {
        console.log('toggleInmateModal called with show:', show);
        console.log('inmateModal element:', this.inmateModal);
        if (this.inmateModal) {
            this.inmateModal.style.display = show ? 'flex' : 'none';
            console.log('Modal display set to:', this.inmateModal.style.display);
        } else {
            console.error('inmateModal element not found!');
        }
    },

    cleanMySQLDate(dateString) {
        return (dateString && dateString !== '0000-00-00' && dateString.substring(0, 10) !== '0000-00-00') ? dateString : '';
    },

    calculateAge() {
        const dobInput = document.getElementById('dob');
        const ageInput = document.getElementById('age');
        
        if (dobInput && ageInput) {
            const dob = new Date(dobInput.value);
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const m = today.getMonth() - dob.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
                age--;
            }
            ageInput.value = age > 0 ? age : 0;
        }
    },

    // Profile picture functions
    updateProfilePicturePreview(filePath = null) {
        if (filePath) {
            this.currentProfilePicture.src = filePath;
            this.currentProfilePicture.style.display = 'block';
            this.profilePlaceholder.style.display = 'none';
            this.clearProfileBtn.style.display = 'block';
        } else {
            this.currentProfilePicture.src = '';
            this.currentProfilePicture.style.display = 'none';
            this.profilePlaceholder.style.display = 'block';
            this.clearProfileBtn.style.display = 'none';
        }
    },

    handleProfilePictureChange(event) {
        if (event.target.files && event.target.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                this.updateProfilePicturePreview(e.target.result);
                this.clearProfileFlag.value = 'false';
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    },

    handleClearProfile() {
        if (confirm('Are you sure you want to remove the profile picture?')) {
            this.profilePictureInput.value = '';
            this.updateProfilePicturePreview(null);
            this.clearProfileFlag.value = 'true';
        }
    },

    // Cell management
    async loadCellNumbers(selectedCellId = null) {
        const type = this.cellTypeSelect.value;
        const gender = document.getElementById('gender').value;

        // Reset cell number options
        this.cellNumberSelect.innerHTML = '<option value="">-- Select Cell --</option>';

        if (!type || !gender) return;

        try {
            const response = await fetch(`../InmateManagement/api.php?action=available_cells&cell_type=${type}&gender=${gender}`);
            const data = await response.json();

            if (data.success) {
                data.data.forEach(cell => {
                    const option = document.createElement('option');
                    option.value = cell.cell_id;
                    option.textContent = `${cell.cell_number} (Cap: ${cell.capacity}, Current: ${cell.current_occupancy})`;

                    if (selectedCellId == cell.cell_id) {
                        option.selected = true;
                    } else if (cell.current_occupancy >= cell.capacity && selectedCellId === null) {
                        option.disabled = true;
                    }
                    this.cellNumberSelect.appendChild(option);
                });
            } else {
                this.showToast(data.message || 'Failed to load cell options.', 'error');
            }
        } catch (error) {
            console.error('Error fetching cells:', error);
            this.showToast('Failed to connect to the server for cell options.', 'error');
        }
    },

    // Multi-page navigation
    showPage(index) {
        // Clamp index to valid range
        if (index < 0) index = 0;
        if (index >= this.formPages.length) index = this.formPages.length - 1;

        // Hide all pages and show the requested one
        this.formPages.forEach((page, i) => {
            if (page) page.style.display = i === index ? 'block' : 'none';
        });

        this.currentPage = index;

        // Update indicator
        const pageTitles = ["Basic Details & Vitals", "Medical Information", "Educational Background", "Family & Contacts"];
        this.pageIndicator.textContent = `Page ${this.currentPage + 1} of ${this.formPages.length}: ${pageTitles[this.currentPage]}`;

        // Update navigation buttons
        this.prevPageBtn.style.display = this.currentPage > 0 ? 'inline-block' : 'none';
        this.nextPageBtn.style.display = this.currentPage < this.formPages.length - 1 ? 'inline-block' : 'none';
        this.submitFormBtn.style.display = this.currentPage === this.formPages.length - 1 ? 'inline-block' : 'none';
    },

    // Setup searchable dropdown for booking/inmate search
    setupBookingSearchDropdown() {
        const searchInput = this.bookingSearchInput;
        const dropdown = this.bookingDropdown;
        const dropdownArrow = this.bookingDropdownArrow;
        
        if (!searchInput || !dropdown || !dropdownArrow) return;
        
        // Show dropdown on focus
        searchInput.addEventListener('focus', () => {
            this.showBookingDropdown();
        });
        
        // Keep dropdown open when clicking inside input
        searchInput.addEventListener('click', (e) => {
            e.stopPropagation();
            this.showBookingDropdown();
        });
        
        // Handle typing
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase();
            this.filterBookingOptions(query);
        });
        
        // Handle dropdown arrow click
        dropdownArrow.addEventListener('click', () => {
            if (dropdown.style.display === 'none') {
                this.showBookingDropdown();
            } else {
                this.hideBookingDropdown();
            }
        });
        
        // Handle keyboard navigation
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.hideBookingDropdown();
            }
        });
        
        // Hide dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !dropdown.contains(e.target) && !dropdownArrow.contains(e.target)) {
                this.hideBookingDropdown();
            }
        });
    },
    
    // Show booking dropdown
    showBookingDropdown() {
        const dropdown = this.bookingDropdown;
        if (!dropdown) return;
        
        const searchInput = this.bookingSearchInput;
        const query = searchInput ? searchInput.value.toLowerCase() : '';
        this.filterBookingOptions(query);
        dropdown.style.display = 'block';
    },
    
    // Hide booking dropdown
    hideBookingDropdown() {
        const dropdown = this.bookingDropdown;
        if (dropdown) {
            dropdown.style.display = 'none';
        }
    },
    
    // Filter and show booking options
    async filterBookingOptions(query = '') {
        const dropdown = this.bookingDropdown;
        if (!dropdown) return;
        
        dropdown.innerHTML = '';
        
        if (query.length < 1) {
            dropdown.innerHTML = '<div class="booking-dropdown-option disabled">Type to search...</div>';
            return;
        }
        
        try {
            // Debug logging
            console.log('Searching for:', query);
            
            // Search both inmates and bookings with flexible search
            const [inmateResponse, bookingResponse] = await Promise.all([
                fetch(`../InmateManagement/api.php?action=search&query=${encodeURIComponent(query)}`),
                fetch(`../Booking/api.php?action=search&query=${encodeURIComponent(query)}`)
            ]);
            
            const inmateData = await inmateResponse.json();
            const bookingData = await bookingResponse.json();
            
            // Debug logging
            console.log('Inmate search result:', inmateData);
            console.log('Booking search result:', bookingData);
            
            let hasResults = false;
            
            // Show inmate results (ALREADY ADDED - cannot be selected)
            if (inmateData.success && inmateData.inmate) {
                const inmate = inmateData.inmate;
                
                // Only show "Already Added" if the inmate has been properly admitted
                // (has date_admitted set, meaning they've been processed through inmate management)
                if (inmate.date_admitted) {
                    const option = document.createElement('div');
                    option.className = 'booking-dropdown-option disabled';
                    option.dataset.type = 'inmate';
                    option.dataset.id = inmate.inmate_id;
                    
                    if (inmate.status === 'Archived') {
                        option.textContent = `🔒 ${inmate.first_name} ${inmate.last_name} (Inmate ID: ${inmate.inmate_id}) - ARCHIVED`;
                    } else {
                        option.textContent = `✅ ${inmate.first_name} ${inmate.last_name} (Inmate ID: ${inmate.inmate_id}) - Already Added`;
                    }
                    
                    // Disabled - cannot be clicked
                    option.style.cursor = 'not-allowed';
                    option.style.opacity = '0.6';
                    
                    dropdown.appendChild(option);
                    hasResults = true;
                }
            }
            
            // Show booking results (NOT YET ADDED - can be selected)
            if (bookingData.success && bookingData.data) {
                const booking = bookingData.data;
                const option = document.createElement('div');
                option.className = 'booking-dropdown-option';
                option.dataset.type = 'booking';
                option.dataset.id = booking.booking_id;
                
                option.textContent = `📋 ${booking.first_name} ${booking.last_name} (Booking ID: ${booking.booking_id}) - Available to Add`;
                
                option.addEventListener('click', () => {
                    this.selectBookingOption(option);
                });
                
                dropdown.appendChild(option);
                hasResults = true;
            }
            
            if (!hasResults) {
                dropdown.innerHTML = '<div class="booking-dropdown-option disabled">No inmates or bookings found matching "' + query + '"</div>';
            }
            
        } catch (error) {
            dropdown.innerHTML = '<div class="booking-dropdown-option disabled">Error searching...</div>';
        }
    },
    
    // Select booking option
    selectBookingOption(option) {
        const searchInput = this.bookingSearchInput;
        const hiddenInput = document.getElementById('selected-booking-id');
        
        // Clean up the display text for the input field
        let displayText = option.textContent;
        displayText = displayText.replace('🔒 ', '').replace('✅ ', '').replace('📋 ', '');
        displayText = displayText.replace(' - ARCHIVED', '').replace(' - Already Added', '').replace(' - Available to Add', '');
        
        if (searchInput) searchInput.value = displayText;
        if (hiddenInput) hiddenInput.value = option.dataset.id;
        
        // Process the selection based on type
        if (option.dataset.type === 'inmate') {
            this.searchInmateById(option.dataset.id);
        } else if (option.dataset.type === 'booking') {
            this.searchBookingById(option.dataset.id);
        }
        
        this.hideBookingDropdown();
    },

    // Search inmate by ID
    async searchInmateById(inmateId) {
        this.searchStatusMessage.className = 'status-message';
        this.searchStatusMessage.textContent = 'Searching...';

        try {
            let response = await fetch(`../InmateManagement/api.php?action=inmate_full&inmate_id=${encodeURIComponent(inmateId)}`);
            let data = await response.json();

            if (data.success && data.inmate) {
                const inmate = data.inmate;

                if (inmate.status === 'Archived') {
                    this.searchStatusMessage.className = 'status-message error';
                    this.searchStatusMessage.textContent = `Error: Inmate ID ${inmateId} is ARCHIVED. Restoration must be done on the Archive Management page.`;
                    this.showToast(`Inmate ID ${inmateId} is ARCHIVED and cannot be edited.`, 'error');
                    return;
                }

                this.populateFormWithInmateData(data);
                this.searchStatusMessage.className = 'status-message success';
                this.searchStatusMessage.textContent = `Inmate ID ${inmateId} loaded successfully. You can now update the record.`;
                this.bookingSearchInput.disabled = true;
                
                // Enable visitor form for existing inmates
                this.enableVisitorForm();
            } else {
                this.searchStatusMessage.className = 'status-message error';
                this.searchStatusMessage.textContent = `Inmate ID ${inmateId} not found.`;
            }
        } catch (error) {
            this.searchStatusMessage.className = 'status-message error';
            this.searchStatusMessage.textContent = 'Error searching for inmate.';
        }
    },

    // Search booking by ID
    async searchBookingById(bookingId) {
        this.searchStatusMessage.className = 'status-message';
        this.searchStatusMessage.textContent = 'Searching...';

        try {
            console.log('Searching for booking ID:', bookingId);
            let response = await fetch(`../Booking/api.php?action=get&booking_id=${encodeURIComponent(bookingId)}`);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            let data = await response.json();
            console.log('Booking API response:', data);

            if (data.success && data.data) {
                const booking = data.data;
                console.log('Booking data received:', booking);
                this.populateFormWithBookingData(booking);
                this.searchStatusMessage.className = 'status-message success';
                this.searchStatusMessage.textContent = `Booking ID ${bookingId} loaded successfully. You can now complete the inmate record.`;
                this.bookingSearchInput.disabled = true;
            } else {
                this.searchStatusMessage.className = 'status-message error';
                this.searchStatusMessage.textContent = `Booking ID ${bookingId} not found. ${data.message || ''}`;
                console.error('Booking not found:', data);
            }
        } catch (error) {
            console.error('Error searching for booking:', error);
            this.searchStatusMessage.className = 'status-message error';
            this.searchStatusMessage.textContent = `Error searching for booking: ${error.message}`;
        }
    },

    // Search inmate functionality (legacy - now handled by dropdown)
    async searchInmate() {
        const inmateId = this.bookingSearchInput ? this.bookingSearchInput.value.trim() : '';
        this.searchStatusMessage.className = 'status-message';

        if (!inmateId) {
            this.searchStatusMessage.textContent = 'Please enter an Inmate ID or Booking ID.';
            return;
        }

        this.searchStatusMessage.textContent = 'Searching...';

        try {
            // First, try inmate lookup by ID using relative path
            let response = await fetch(`../InmateManagement/api.php?action=inmate_full&inmate_id=${encodeURIComponent(inmateId)}`);
            let data = await response.json();

            if (data.success && data.inmate) {
                const inmate = data.inmate;

                if (inmate.status === 'Archived') {
                    this.searchStatusMessage.className = 'status-message error';
                    this.searchStatusMessage.textContent = `Error: Inmate ID ${inmateId} is ARCHIVED. Restoration must be done on the Archive Management page.`;
                    this.showToast(`Inmate ID ${inmateId} is ARCHIVED and cannot be edited.`, 'error');
                    return;
                }

                this.populateFormWithInmateData(data);
                this.searchStatusMessage.className = 'status-message success';
                this.searchStatusMessage.textContent = `Inmate ID ${inmateId} loaded successfully. You can now update the record.`;
                if (this.bookingSearchInput) {
                    this.bookingSearchInput.disabled = true;
                }
                
                // Enable visitor form for existing inmates
                this.enableVisitorForm();
            } else {
                // If not found, attempt to treat input as Booking ID and prefill from bookings
                const bookingId = inmateId;
                let bData = { success: false };
                try {
                    let bRes = await fetch(`../Booking/api.php?action=get&booking_id=${encodeURIComponent(bookingId)}`);
                    if (bRes.ok) {
                        bData = await bRes.json();
                    }
                } catch (e) { 
                    // Ignore booking search errors
                }

                if (bData.success && bData.data) {
                    const b = bData.data;
                    // Attempt to split full name into first/last
                    const first = (b.first_name || '').trim();
                    const middle = (b.middle_name || '').trim();
                    const last = (b.last_name || '').trim();

                    document.getElementById('first_name').value = first;
                    document.getElementById('middle_name').value = middle;
                    document.getElementById('last_name').value = last;
                    document.getElementById('age').value = b.age || '';
                    document.getElementById('gender').value = b.gender || '';
                    document.getElementById('status').value = b.status || 'Active';
                    document.getElementById('charge').value = b.charge || '';

                    this.searchStatusMessage.className = 'status-message success';
                    this.searchStatusMessage.textContent = `Booking ID ${bookingId} found. Basic details pre-filled.`;
                    
                    // Disable visitor form for new inmates from booking
                    this.disableVisitorForm();
                } else {
                    document.getElementById('inmate-id').value = '';
                    this.searchStatusMessage.className = 'status-message warning';
                    this.searchStatusMessage.textContent = `Booking ID '${inmateId}' not found. You can proceed to add a new record.`;
                    this.inmateForm.reset();
                    if (this.bookingSearchInput) {
                        this.bookingSearchInput.value = inmateId;
                    }
                    this.updateProfilePicturePreview(null);
                    this.profilePictureInput.value = '';
                    this.clearProfileFlag.value = 'false';
                }
            }
        } catch (error) {
            this.searchStatusMessage.className = 'status-message error';
            
            // Try booking search as fallback
            try {
                const bookingResponse = await fetch(`../Booking/api.php?action=get&booking_id=${encodeURIComponent(inmateId)}`);
                const bookingData = await bookingResponse.json();
                
                if (bookingData.success && bookingData.data) {
                    const b = bookingData.data;
                    document.getElementById('first_name').value = b.first_name || '';
                    document.getElementById('middle_name').value = b.middle_name || '';
                    document.getElementById('last_name').value = b.last_name || '';
                    document.getElementById('age').value = b.age || '';
                    document.getElementById('gender').value = b.gender || '';
                    document.getElementById('status').value = b.status || 'Active';
                    document.getElementById('charge').value = b.charge || '';

                    this.searchStatusMessage.className = 'status-message success';
                    this.searchStatusMessage.textContent = `Booking ID ${inmateId} found. Basic details pre-filled.`;
                    
                    // Disable visitor form for new inmates from booking
                    this.disableVisitorForm();
                    return;
                }
            } catch (bookingError) {
                // Ignore booking fallback errors
            }
            
            // If all searches fail, show appropriate error
            if (String(error).includes('HTTP 403')) {
                this.searchStatusMessage.textContent = 'Session expired. Please log in again.';
            } else if (String(error).includes('HTTP 404')) {
                this.searchStatusMessage.textContent = `Booking ID '${inmateId}' not found.`;
            } else if (String(error).includes('HTTP')) {
                this.searchStatusMessage.textContent = 'Server error. Please try again or contact admin.';
            } else {
                this.searchStatusMessage.textContent = 'Error connecting to the server. Please check your connection.';
            }
        }
    },

    populateFormWithInmateData(data) {
        const inmate = data.inmate;
        const medical = data.medical || {};
        const education = data.education || {};
        const family = data.family || {};

        // Set the hidden ID field
        const inmateIdField = document.getElementById('inmate-id');
        if (inmateIdField) {
            inmateIdField.value = inmate.inmate_id;
        } else {
            console.error('inmate-id field not found');
        }

        // Page 1: Basic Details
        this.setFieldValue('first_name', inmate.first_name || '');
        this.setFieldValue('last_name', inmate.last_name || '');
        this.setFieldValue('middle_name', inmate.middle_name || '');
        this.setFieldValue('suffix', inmate.suffix || '');

        const dobDate = this.cleanMySQLDate(inmate.date_of_birth);
        this.setFieldValue('dob', dobDate ? dobDate.substring(0, 10) : '');

        this.setFieldValue('age', inmate.age || '');
        this.setFieldValue('gender', inmate.gender || '');
        this.setFieldValue('status', inmate.status || 'Active');

        const admittedDate = this.cleanMySQLDate(inmate.date_admitted);
        this.setFieldValue('admitted', admittedDate ? admittedDate.substring(0, 16).replace(' ', 'T') : '');

        const releaseDate = this.cleanMySQLDate(inmate.expected_release_date);
        this.setFieldValue('release', releaseDate ? releaseDate.substring(0, 10) : '');

        this.setFieldValue('charge', inmate.crime || '');
        this.setFieldValue('height', inmate.height || '');
        this.setFieldValue('weight', inmate.weight || '');
        this.setFieldValue('eye_color', inmate.eye_color || '');
        this.setFieldValue('hair_color', inmate.hair_color || '');
        this.setFieldValue('blood_type', inmate.blood_type || '');

        // Load cell options and select the current one
        this.setFieldValue('cell-type', inmate.cell_type || '');
        this.loadCellNumbers(inmate.cell_id);
        this.setFieldValue('cell-number', inmate.cell_id || '');

        // Profile Picture
        const profilePicturePath = inmate.profile_picture_path;
        this.updateProfilePicturePreview(profilePicturePath ? `../${profilePicturePath}` : null);
        this.profilePictureInput.value = '';
        this.clearProfileFlag.value = 'false';

        // Page 2: Medical
        this.setFieldValue('medical_condition', medical.medical_condition || '');
        this.setFieldValue('medications', medical.medications || '');
        this.setFieldValue('allergies', medical.allergies || '');
        this.setFieldValue('medical_notes', medical.notes || '');

        // Page 3: Education
        this.setFieldValue('education_level', education.level || '');
        this.toggleEducationYears();
        this.setFieldValue('school_name', education.school_name || '');
        this.setFieldValue('degree', education.degree || '');
        this.setFieldValue('honors', education.honors || '');
        this.setFieldValue('start_year', education.start_year || '');
        this.setFieldValue('end_year', education.end_year || '');
        this.setFieldValue('education_notes', education.notes || '');

        // Page 4: Family
        // Split existing stored full_name into parts for display
        if (family.full_name) {
            const parts = family.full_name.trim().split(/\s+/);
            const first = parts.shift() || '';
            const last = parts.length ? parts.pop() : '';
            const middle = parts.length ? parts.join(' ') : '';
            
            this.setFieldValue('family_first_name', first);
            this.setFieldValue('family_middle_name', middle);
            this.setFieldValue('family_last_name', last);
        }
        this.setFieldValue('relation', family.relation || '');
        this.setFieldValue('contact_info', family.contact_info || '');
        this.setFieldValue('family_notes', family.notes || '');
    },

    // Populate form with booking data
    populateFormWithBookingData(booking) {
        console.log('Populating form with booking data:', booking);
        
        // Set the hidden ID field to the inmate_id from booking
        const inmateIdField = document.getElementById('inmate-id');
        if (inmateIdField) {
            inmateIdField.value = booking.inmate_id || '';
        } else {
            console.error('inmate-id field not found');
        }

        // Page 1: Basic Details from booking data
        this.setFieldValue('first_name', booking.first_name || '');
        this.setFieldValue('last_name', booking.last_name || '');
        this.setFieldValue('middle_name', booking.middle_name || '');
        this.setFieldValue('suffix', booking.suffix || '');

        // Calculate age from booking data if available
        this.setFieldValue('age', booking.age || '');
        this.setFieldValue('gender', booking.gender || '');
        
        // Set status to Active for new inmates from bookings
        this.setFieldValue('status', 'Active');

        // Set admission date to current date/time for new inmates
        const now = new Date();
        const currentDateTime = now.toISOString().slice(0, 16); // Format: YYYY-MM-DDTHH:MM
        this.setFieldValue('admitted', currentDateTime);

        // Set charge from booking
        this.setFieldValue('charge', booking.charge || '');

        // Clear other fields that aren't available from booking
        this.setFieldValue('dob', '');
        this.setFieldValue('release', '');
        this.setFieldValue('height', '');
        this.setFieldValue('weight', '');
        this.setFieldValue('eye_color', '');
        this.setFieldValue('hair_color', '');
        this.setFieldValue('blood_type', '');

        // Clear cell selection
        this.setFieldValue('cell-type', '');
        this.setFieldValue('cell-number', '');

        // Clear profile picture
        this.updateProfilePicturePreview(null);
        this.profilePictureInput.value = '';
        this.clearProfileFlag.value = 'false';

        // Page 2: Medical - clear all fields
        this.setFieldValue('medical_condition', '');
        this.setFieldValue('medications', '');
        this.setFieldValue('allergies', '');
        this.setFieldValue('medical_notes', '');

        // Page 3: Education - clear all fields
        this.setFieldValue('education_level', '');
        this.setFieldValue('school_name', '');
        this.setFieldValue('degree', '');
        this.setFieldValue('honors', '');
        this.setFieldValue('start_year', '');
        this.setFieldValue('end_year', '');
        this.setFieldValue('education_notes', '');
        
        // Ensure education fields are properly enabled after clearing
        this.toggleEducationYears();

        // Page 4: Family - clear all fields
        this.setFieldValue('family_first_name', '');
        this.setFieldValue('family_middle_name', '');
        this.setFieldValue('family_last_name', '');
        this.setFieldValue('relation', '');
        this.setFieldValue('contact_info', '');
        this.setFieldValue('family_notes', '');

        console.log('Form populated with booking data successfully');
        
        // Re-apply uppercase enforcement after populating form
        setTimeout(() => {
            this.initializeUppercaseEnforcement();
        }, 50);
    },

    // Helper function to safely set field values
    setFieldValue(fieldId, value) {
        const field = document.getElementById(fieldId);
        if (field) {
            field.value = value || '';
        } else {
            console.warn(`Field with ID '${fieldId}' not found`);
        }
    },

    // Form handling
    handleFormSubmit(e) {
        e.preventDefault();
        console.log('Form submission triggered!');
        
        // Debug: Check if all required fields are filled
        const requiredFields = [
            'first_name', 'last_name', 'age', 'gender', 'status'
        ];
        
        let missingFields = [];
        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && (!field.value || field.value.trim() === '')) {
                missingFields.push(fieldId);
            }
        });
        
        if (missingFields.length > 0) {
            console.log('Missing required fields:', missingFields);
            this.showToast('Please fill in all required fields: ' + missingFields.join(', '), 'error');
            return;
        }
        
        console.log('All required fields are filled, proceeding with submission...');
        this.formSubmitData = new FormData(this.inmateForm);
        // If education is N/A, remove year fields so they are skipped
        const eduLevel = (document.getElementById('education_level').value || '').toUpperCase();
        if (eduLevel === 'N/A') {
            this.formSubmitData.delete('start_year');
            this.formSubmitData.delete('end_year');
        }
        // Compose family full name from parts for backward-compatible API
        const ff = (id)=>{ const el=document.getElementById(id); return el ? el.value.trim() : ''; };
        const famFirst = ff('family_first_name');
        const famMiddle = ff('family_middle_name');
        const famLast = ff('family_last_name');
        if (famFirst || famMiddle || famLast) {
            const full = [famFirst, famMiddle, famLast].filter(Boolean).join(' ').trim();
            this.formSubmitData.set('family_name', full);
        }

        // Attach authorized visitors JSON
        if (Array.isArray(this.authorizedVisitors) && this.authorizedVisitors.length) {
            this.formSubmitData.set('authorized_visitors', JSON.stringify(this.authorizedVisitors));
        }

        // Attach image file (if selected)
        if (this.profilePictureInput.files && this.profilePictureInput.files.length > 0) {
            this.formSubmitData.append('profile_picture', this.profilePictureInput.files[0]);
        } else if (this.clearProfileFlag.value === 'true') {
            this.formSubmitData.append('clear_profile', 'true');
        }

        this.formSubmitData.set('action', 'save_inmate');
        console.log('Showing confirmation modal...');
        console.log('Confirm modal element:', this.confirmModal);
        this.confirmModal.style.display = 'flex';
    },

    async handleConfirmSave() {
        this.confirmModal.style.display = 'none';
        this.confirmSaveBtn.disabled = true;

        try {
            const response = await fetch('../InmateManagement/api.php', {
                method: 'POST',
                body: this.formSubmitData
            });

            const data = await response.json();

            if (data.success) {
                this.showToast(data.message);
                this.toggleInmateModal(false);
                this.loadInmates();
            } else {
                this.showToast(data.message || 'Error processing request.', 'error');
            }
        } catch (error) {
            this.showToast('Network error or server connection failed.', 'error');
            console.error('Form submission error:', error);
        } finally {
            this.confirmSaveBtn.disabled = false;
        }
    },

    handleConfirmCancel() {
        this.confirmModal.style.display = 'none';
    },

    // Modal functions
    openAddInmateModal() {
        console.log('openAddInmateModal called');
        console.log('inmateModal:', this.inmateModal);
        console.log('inmateForm:', this.inmateForm);
        console.log('modalTitle:', this.modalTitle);
        
        this.inmateForm.reset();
        this.modalTitle.textContent = 'Add New Inmate';
        document.getElementById('inmate-id').value = '';

        // Reset search elements
        if (this.bookingSearchInput) {
            this.bookingSearchInput.value = '';
            this.bookingSearchInput.disabled = false;
        }
        if (this.searchStatusMessage) {
        this.searchStatusMessage.style.display = 'block';
        this.searchStatusMessage.className = 'status-message';
        }
        if (this.searchStatusMessage) {
        this.searchStatusMessage.textContent = 'Enter Inmate ID or Booking ID to pre-fill basic details.';
        }

        // Reset profile picture section
        this.updateProfilePicturePreview(null);
        this.profilePictureInput.value = '';
        this.clearProfileFlag.value = 'false';

        // Disable visitor form for new inmates
        this.disableVisitorForm();

        this.toggleInmateModal(true);
        this.toggleEducationYears();
        this.showPage(0);
        this.loadCellNumbers();
        
        // Apply uppercase enforcement to modal fields
        setTimeout(() => {
            this.initializeUppercaseEnforcement();
        }, 100);
    },

    toggleEducationYears() {
        console.log('toggleEducationYears called');
        const levelEl = document.getElementById('education_level');
        const startEl = document.getElementById('start_year');
        const endEl = document.getElementById('end_year');
        const schoolEl = document.getElementById('school_name');
        const degreeEl = document.getElementById('degree');
        const honorsEl = document.getElementById('honors');
        
        console.log('Education level element:', levelEl);
        console.log('Education level value:', levelEl ? levelEl.value : 'not found');
        
        if (!levelEl) {
            console.log('Education level element not found');
            return;
        }
        const isNA = (levelEl.value || '').toUpperCase() === 'N/A';
        console.log('Is N/A selected:', isNA);
        
        // Handle start year and end year fields
        if (startEl && endEl) {
            startEl.disabled = isNA;
            endEl.disabled = isNA;
            startEl.placeholder = isNA ? 'N/A' : '';
            endEl.placeholder = isNA ? 'N/A' : '';
            
            if (isNA) {
                startEl.value = 'N/A';
                endEl.value = 'N/A';
            } else {
                // Clear the fields if switching from N/A to another option
                if (startEl.value === 'N/A') startEl.value = '';
                if (endEl.value === 'N/A') endEl.value = '';
            }
        }
        
        // Handle other education fields
        if (schoolEl) {
            console.log('School element found:', schoolEl);
            if (isNA) {
                console.log('Setting school to N/A');
                schoolEl.value = 'N/A';
                schoolEl.disabled = true;
            } else {
                if (schoolEl.value === 'N/A') schoolEl.value = '';
                schoolEl.disabled = false;
            }
        } else {
            console.log('School element not found');
        }
        
        if (degreeEl) {
            console.log('Degree element found:', degreeEl);
            if (isNA) {
                console.log('Setting degree to N/A');
                degreeEl.value = 'N/A';
                degreeEl.disabled = true;
            } else {
                if (degreeEl.value === 'N/A') degreeEl.value = '';
                degreeEl.disabled = false;
            }
        } else {
            console.log('Degree element not found');
        }
        
        if (honorsEl) {
            console.log('Honors element found:', honorsEl);
            if (isNA) {
                console.log('Setting honors to N/A');
                honorsEl.value = 'N/A';
                honorsEl.disabled = true;
            } else {
                if (honorsEl.value === 'N/A') honorsEl.value = '';
                honorsEl.disabled = false;
            }
        } else {
            console.log('Honors element not found');
        }
    },

    // Data loading and display
    async loadInmates() {
        const query = this.searchInput ? this.searchInput.value.trim() : '';
        const ageFilterValue = this.ageFilter ? this.ageFilter.value : '';
        const genderFilterValue = this.genderFilter ? this.genderFilter.value : '';

        const url = `../InmateManagement/api.php?action=inmates&limit=1000&search=${query}&age=${ageFilterValue}&gender=${genderFilterValue}`;

        try {
            const response = await fetch(url);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.renderTable(data.data);
            } else {
                this.showToast(data.message || 'Failed to fetch inmate data.', 'error');
                this.renderTable([]);
            }
        } catch (error) {
            this.showToast('Network/Server connection failed during initial load. Check Console for details.', 'error');
            console.error('Fetch error during loadInmates:', error);
            this.renderTable([]);
        }
    },

    renderTable(inmates) {
        if (!this.tableBody) return;
        
        this.tableBody.innerHTML = '';
        if (inmates.length === 0) {
            this.tableBody.innerHTML = '<tr><td colspan="10">No inmates found.</td></tr>';
            return;
        }

        inmates.forEach((inmate, index) => {
            const row = this.tableBody.insertRow();

            const formatDateTime = (dt) => {
                const cleanedDate = this.cleanMySQLDate(dt);
                if (!cleanedDate) return 'N/A';
                const date = new Date(cleanedDate.replace(' ', 'T'));
                if (isNaN(date)) return dt;
                return date.toLocaleDateString();
            };

            row.innerHTML = `
                <td>${inmate.sequential_number}</td>
                <td>${inmate.inmate_id}</td>
                <td>${inmate.last_name}, ${inmate.first_name} ${inmate.middle_name ? inmate.middle_name.charAt(0) + '.' : ''}</td>
                <td>${inmate.age || 'N/A'}</td>
                <td>${inmate.gender || 'N/A'}</td>
                <td>${inmate.status || 'N/A'}</td>
                <td>${formatDateTime(inmate.date_admitted)}</td>
                <td>${formatDateTime(inmate.expected_release_date)}</td>
                <td>${inmate.cell_number || 'Unassigned'}</td>
                <td>
                    <button class="show-btn" data-id="${inmate.inmate_id}">View</button>
                    <button class="edit-btn" data-id="${inmate.inmate_id}">Edit</button>
                    <button class="archive-btn" data-id="${inmate.inmate_id}">Archive</button>
                    <button class="print-btn" data-id="${inmate.inmate_id}">Print PDF</button>
                </td>
            `;
        });


        // Attach event listeners to new buttons
        this.attachTableEventListeners();
    },

    attachTableEventListeners() {
        if (!this.tableBody) return;

        this.tableBody.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleEdit(e));
        });
        
        this.tableBody.querySelectorAll('.archive-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleArchive(e));
        });
        
        this.tableBody.querySelectorAll('.show-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleShow(e));
        });

        this.tableBody.querySelectorAll('.print-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handlePrint(e));
        });
    },

    // CRUD operations
    async handleEdit(e) {
        const inmateId = e.target.dataset.id;
        console.log('Edit button clicked for inmate ID:', inmateId);
        
        if (!inmateId) {
            console.error('No inmate ID found in dataset');
            this.showToast('Invalid inmate ID.', 'error');
            return;
        }
        
        this.inmateForm.reset();
        this.modalTitle.textContent = 'Edit Inmate Record';
        document.getElementById('inmate-id').value = inmateId;

        if (this.bookingSearchInput) {
            this.bookingSearchInput.value = inmateId;
            this.bookingSearchInput.disabled = true;
        }
        this.searchStatusMessage.style.display = 'none';

        // Enable visitor form for existing inmates
        this.enableVisitorForm();

        this.toggleInmateModal(true);
        this.showPage(0);

        try {
            console.log('Fetching inmate details for ID:', inmateId);
            const apiUrl = `../InmateManagement/api.php?action=inmate_full&inmate_id=${inmateId}`;
            console.log('API URL:', apiUrl);
            
            const response = await fetch(apiUrl);
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('Response error text:', errorText);
                throw new Error(`HTTP error! status: ${response.status}, message: ${errorText}`);
            }
            
            const responseText = await response.text();
            console.log('Raw response text:', responseText);
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON parse error:', parseError);
                console.error('Response text that failed to parse:', responseText);
                throw new Error('Invalid JSON response from server');
            }
            
            console.log('Parsed response data:', data);

            if (data.success && data.inmate) {
                console.log('Inmate data loaded successfully:', data.inmate);
                this.populateFormWithInmateData(data);
                // Load authorized visitors for editing
                this.loadCurrentVisitors(inmateId);
            } else {
                console.error('API returned error:', data.message);
                this.showToast(data.message || 'Failed to fetch inmate details for editing.', 'error');
                this.toggleInmateModal(false);
            }
        } catch (error) {
            console.error('Edit fetch error:', error);
            this.showToast('Error loading inmate details: ' + error.message, 'error');
            this.toggleInmateModal(false);
        }
    },

    async handleShow(e) {
        const inmateId = e.target.dataset.id;
        this.showModal.style.display = 'flex';
        this.showContent.innerHTML = 'Loading details...';

        try {
            const response = await fetch(`../InmateManagement/api.php?action=inmate_full&inmate_id=${inmateId}`);
            const data = await response.json();

            if (data.success && data.inmate) {
                const inmate = data.inmate;
                const medical = data.medical || {};
                const education = data.education || {};
                const emergencyContact = data.emergency_contact || {};

                const formatDateTime = (dt) => {
                    const cleanedDate = this.cleanMySQLDate(dt);
                    if (!cleanedDate) return 'N/A';
                    const date = new Date(cleanedDate.replace(' ', 'T'));
                    if (isNaN(date)) return dt;
                    return date.toLocaleDateString() + (cleanedDate.includes('T') || cleanedDate.includes(':') ? ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : '');
                };

                const profilePicturePath = inmate.profile_picture_path;
                const profilePictureHtml = profilePicturePath
                    ? `<img src="../${profilePicturePath}" alt="Profile Picture" style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-bottom: 10px;">`
                    : `<div style="width: 150px; height: 150px; border-radius: 8px; border: 2px solid #ccc; background-color: #eee; display: flex; justify-content: center; align-items: center; color: #999; font-size: 12px; margin-bottom: 10px;">No Image</div>`;

                let html = `
                    <div style="text-align: center; margin-bottom: 20px;">
                        ${profilePictureHtml}
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                        <h3 style="grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 10px; color: #3498db;">Basic Details</h3>
                        <div><strong>ID:</strong> ${inmate.inmate_id}</div>
                        <div><strong>Name:</strong> ${inmate.last_name}, ${inmate.first_name} ${inmate.middle_name || ''}</div>
                        <div><strong>DOB:</strong> ${this.cleanMySQLDate(inmate.date_of_birth) || 'N/A'}</div>
                        <div><strong>Age:</strong> ${inmate.age || 'N/A'}</div>
                        <div><strong>Gender:</strong> ${inmate.gender || 'N/A'}</div>
                        <div><strong>Status:</strong> ${inmate.status || 'N/A'}</div>
                        <div><strong>Admitted:</strong> ${formatDateTime(inmate.date_admitted)}</div>
                        <div><strong>Release:</strong> ${formatDateTime(inmate.expected_release_date)}</div>
                        <div><strong>Cell:</strong> ${inmate.cell_number || 'Unassigned'} (${inmate.cell_type || 'N/A'})</div>
                        <div><strong>Charge:</strong> ${inmate.crime || 'N/A'}</div>

                        <h3 style="grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; margin-bottom: 10px; color: #3498db;">Physical & Vitals</h3>
                        <div><strong>Height (cm):</strong> ${inmate.height || 'N/A'}</div>
                        <div><strong>Weight (kg):</strong> ${inmate.weight || 'N/A'}</div>
                        <div><strong>Eye Color:</strong> ${inmate.eye_color || 'N/A'}</div>
                        <div><strong>Hair Color:</strong> ${inmate.hair_color || 'N/A'}</div>
                        <div><strong>Blood Type:</strong> ${inmate.blood_type || 'N/A'}</div>
                        <div></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                        <h3 style="grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; margin-bottom: 10px; color: #3498db;">Medical</h3>
                        <div style="grid-column: span 2;"><strong>Condition(s):</strong> ${medical.medical_condition || 'None reported'}</div>
                        <div style="grid-column: span 2;"><strong>Allergies:</strong> ${medical.allergies || 'None reported'}</div>
                        <div style="grid-column: span 2;"><strong>Medications:</strong> ${medical.medications || 'None'}</div>
                        <div style="grid-column: span 2;"><strong>Notes:</strong> ${medical.notes || 'N/A'}</div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                        <h3 style="grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; margin-bottom: 10px; color: #3498db;">Education</h3>
                        <div><strong>Highest Level:</strong> ${education.level || 'N/A'}</div>
                        <div><strong>Institution:</strong> ${education.school_name || 'N/A'}</div>
                        <div><strong>Degree/Course:</strong> ${education.degree || 'N/A'}</div>
                        <div><strong>Years:</strong> ${education.start_year || 'N/A'} - ${education.end_year || 'N/A'}</div>
                        <div style="grid-column: span 2;"><strong>Honors:</strong> ${education.honors || 'N/A'}</div>
                        <div style="grid-column: span 2;"><strong>Notes:</strong> ${education.notes || 'N/A'}</div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <h3 style="grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; margin-bottom: 10px; color: #3498db;">Emergency Contact Information</h3>
                        ${Object.keys(emergencyContact).length > 0 ? `
                            <div><strong>Last Name:</strong> ${emergencyContact.emergency_last_name || 'N/A'}</div>
                            <div><strong>First Name:</strong> ${emergencyContact.emergency_first_name || 'N/A'}</div>
                            <div><strong>Middle Name:</strong> ${emergencyContact.emergency_middle_name || 'N/A'}</div>
                            <div><strong>Email Address:</strong> ${emergencyContact.emergency_email || 'N/A'}</div>
                            <div><strong>Phone Number:</strong> ${emergencyContact.emergency_phone || 'N/A'}</div>
                            <div><strong>Relationship:</strong> ${emergencyContact.emergency_relationship || 'N/A'}</div>
                        ` : `
                            <div style="grid-column: span 2; text-align: center; color: #666; font-style: italic; padding: 20px;">
                                No emergency contact information available for this inmate.
                            </div>
                        `}
                    </div>
                `;

                this.showContent.innerHTML = html;
                
                // Load authorized visitors
                this.loadAuthorizedVisitors(inmateId);
            } else {
                this.showContent.innerHTML = `<p style="text-align: center; color: #e74c3c;">${data.message || 'Failed to load inmate details.'}</p>`;
            }
        } catch (error) {
            this.showContent.innerHTML = '<p style="text-align: center; color: #e74c3c;">Error loading details. Check server connection.</p>';
            console.error('Show fetch error:', error);
        }
    },

    handleArchive(e) {
        const inmateId = e.target.dataset.id;
        if (confirm(`Are you sure you want to archive Inmate ID ${inmateId}? This moves the record to the archive.`)) {
            fetch('../InmateManagement/api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=archive_inmate&inmate_id=${inmateId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.showToast(data.message);
                    this.loadInmates();
                } else {
                    this.showToast(data.message || 'Failed to archive inmate.', 'error');
                }
            })
            .catch(error => {
                this.showToast('Network error during archive operation.', 'error');
                console.error('Archive error:', error);
            });
        }
    },

    async handlePrint(e) {
        const inmateId = e.target.dataset.id;
        try {
            const response = await fetch(`../InmateManagement/api.php?action=inmate_full&inmate_id=${inmateId}`);
            const data = await response.json();
            if (data.success && data.inmate) {
                const html = this.buildPrintableHtml(data);
                const win = window.open('', '_blank');
                if (!win) return;
                win.document.write(html);
                win.document.close();
                win.focus();
                win.print();
            } else {
                this.showToast(data.message || 'Failed to load inmate for print.', 'error');
            }
        } catch (error) {
            this.showToast('Print failed. Please try again.', 'error');
            console.error('Print error:', error);
        }
    },

    buildPrintableHtml(payload) {
        const inmate = payload.inmate || {};
        const medical = payload.medical || {};
        const education = payload.education || {};
        const family = payload.family || {};

        const style = `
            <style>
                body{font-family: Arial, sans-serif; padding:20px}
                h2{margin:0 0 10px}
                h3{margin:18px 0 8px}
                .row{display:flex; gap:18px; margin-bottom:6px}
                .label{width:200px; color:#555}
                .value{flex:1; font-weight:bold}
                hr{margin:14px 0}
            </style>`;
        const row = (label, value) => `<div class="row"><div class="label">${label}</div><div class="value">${(value ?? '') || 'N/A'}</div></div>`;
        const cleanDate = (dt) => this.cleanMySQLDate(dt) || '';

        return `
            <html><head><title>Inmate #${inmate.inmate_id || ''}</title>${style}</head><body>
                <h2>Inmate Details</h2><hr>
                ${row('Inmate ID', inmate.inmate_id)}
                ${row('Name', `${inmate.last_name || ''}, ${inmate.first_name || ''} ${inmate.middle_name || ''}`.trim())}
                ${row('DOB', cleanDate(inmate.date_of_birth)?.substring(0,10))}
                ${row('Age', inmate.age)}
                ${row('Gender', inmate.gender)}
                ${row('Status', inmate.status)}
                ${row('Date Admitted', cleanDate(inmate.date_admitted))}
                ${row('Expected Release', cleanDate(inmate.expected_release_date)?.substring(0,10))}
                ${row('Cell', `${inmate.cell_number || 'Unassigned'} (${inmate.cell_type || 'N/A'})`)}
                ${row('Primary Charge', inmate.crime)}
                ${row('Height (cm)', inmate.height)}
                ${row('Weight (kg)', inmate.weight)}
                ${row('Eye Color', inmate.eye_color)}
                ${row('Hair Color', inmate.hair_color)}
                ${row('Blood Type', inmate.blood_type)}

                <h3>Medical</h3><hr>
                ${row('Condition(s)', medical.medical_condition)}
                ${row('Allergies', medical.allergies)}
                ${row('Medications', medical.medications)}
                ${row('Notes', medical.notes)}

                <h3>Education</h3><hr>
                ${row('Highest Level', education.level)}
                ${row('Institution', education.school_name)}
                ${row('Degree/Course', education.degree)}
                ${row('Years', `${education.start_year || ''} - ${education.end_year || ''}`)}
                ${row('Honors', education.honors)}
                ${row('Notes', education.notes)}

                <h3>Family & Contacts</h3><hr>
                ${row('Full Name', family.full_name)}
                ${row('Relationship', family.relation)}
                ${row('Contact Info', family.contact_info)}
                ${row('Notes', family.notes)}
            </body></html>`;
    },

    // Authorized Visitors Management Functions
    async loadAuthorizedVisitors(inmateId) {
        try {
            const response = await fetch(`../InmateManagement/api.php?action=get_authorized_visitors&inmate_id=${inmateId}`);
            const data = await response.json();

            const visitorsSection = document.getElementById('authorized-visitors-section');
            const visitorsList = document.getElementById('visitors-list');

            if (data.success && data.visitors && data.visitors.length > 0) {
                visitorsSection.style.display = 'block';
                
                let html = '';
                data.visitors.forEach(visitor => {
                    const fullName = `${visitor.last_name}, ${visitor.first_name} ${visitor.middle_name ? visitor.middle_name.charAt(0) + '.' : ''}`.trim();
                    html += `
                        <div class="visitor-card">
                            <div class="visitor-info">
                                <div class="visitor-name">${fullName}</div>
                                <div class="visitor-relationship">${visitor.relationship}</div>
                            </div>
                            <div class="visitor-actions">
                                <button class="view-visitor-btn" onclick="window.InmateManagement.viewVisitorDetails(${visitor.id})">View Full Info</button>
                            </div>
                        </div>
                    `;
                });
                visitorsList.innerHTML = html;
            } else {
                visitorsSection.style.display = 'block';
                visitorsList.innerHTML = '<div class="empty-visitors">No authorized visitors found for this inmate.</div>';
            }
        } catch (error) {
            console.error('Error loading authorized visitors:', error);
        }
    },

    async viewVisitorDetails(visitorId) {
        try {
            const response = await fetch(`../InmateManagement/api.php?action=get_visitor_details&visitor_id=${visitorId}`);
            const data = await response.json();

            if (data.success && data.visitor) {
                const visitor = data.visitor;
                const fullName = `${visitor.last_name}, ${visitor.first_name} ${visitor.middle_name || ''}`.trim();
                
                const html = `
                    <div class="visitor-details-grid">
                        <div class="detail-item">
                            <div class="detail-label">Full Name</div>
                            <div class="detail-value">${fullName}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Relationship</div>
                            <div class="detail-value">${visitor.relationship}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email Address</div>
                            <div class="detail-value">${visitor.email || 'N/A'}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Phone Number</div>
                            <div class="detail-value">${visitor.phone || 'N/A'}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Date Authorized</div>
                            <div class="detail-value">${visitor.date_authorized || 'N/A'}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Inmate</div>
                            <div class="detail-value">${visitor.inmate_last_name}, ${visitor.inmate_first_name}</div>
                        </div>
                    </div>
                `;

                document.getElementById('visitor-details-content').innerHTML = html;
                document.getElementById('visitor-details-modal').style.display = 'flex';
            } else {
                this.showToast(data.message || 'Failed to load visitor details.', 'error');
            }
        } catch (error) {
            this.showToast('Error loading visitor details.', 'error');
            console.error('Error loading visitor details:', error);
        }
    },

    closeVisitorDetailsModal() {
        document.getElementById('visitor-details-modal').style.display = 'none';
    },

    disableVisitorForm() {
        // Disable all visitor form inputs
        const visitorInputs = [
            'visitor_first_name', 'visitor_middle_name', 'visitor_last_name',
            'visitor_relationship', 'visitor_email', 'visitor_phone', 'visitor_date_authorized'
        ];
        
        visitorInputs.forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                input.disabled = true;
                input.placeholder = 'Save inmate record first to add visitors';
            }
        });
        
        // Disable buttons
        const addBtn = document.getElementById('add-visitor-btn');
        const clearBtn = document.getElementById('clear-visitor-form-btn');
        if (addBtn) {
            addBtn.disabled = true;
            addBtn.textContent = 'Save Inmate First';
        }
        if (clearBtn) {
            clearBtn.disabled = true;
        }
    },

    enableVisitorForm() {
        // Enable all visitor form inputs
        const visitorInputs = [
            'visitor_first_name', 'visitor_middle_name', 'visitor_last_name',
            'visitor_relationship', 'visitor_email', 'visitor_phone', 'visitor_date_authorized'
        ];
        
        visitorInputs.forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                input.disabled = false;
                // Reset placeholder
                switch(id) {
                    case 'visitor_first_name': input.placeholder = 'First Name'; break;
                    case 'visitor_middle_name': input.placeholder = 'Middle Name'; break;
                    case 'visitor_last_name': input.placeholder = 'Last Name'; break;
                    case 'visitor_relationship': input.placeholder = 'Relationship (e.g., Spouse, Parent)'; break;
                    case 'visitor_email': input.placeholder = 'Email Address'; break;
                    case 'visitor_phone': input.placeholder = 'Phone Number'; break;
                }
            }
        });
        
        // Enable buttons
        const addBtn = document.getElementById('add-visitor-btn');
        const clearBtn = document.getElementById('clear-visitor-form-btn');
        if (addBtn) {
            addBtn.disabled = false;
            addBtn.textContent = 'Add Visitor';
        }
        if (clearBtn) {
            clearBtn.disabled = false;
        }
    },

    async addVisitor() {
        const inmateId = document.getElementById('inmate-id').value;
        const firstName = document.getElementById('visitor_first_name').value.trim();
        const middleName = document.getElementById('visitor_middle_name').value.trim();
        const lastName = document.getElementById('visitor_last_name').value.trim();
        const relationship = document.getElementById('visitor_relationship').value.trim();
        const email = document.getElementById('visitor_email').value.trim();
        const phone = document.getElementById('visitor_phone').value.trim();
        const dateAuthorized = document.getElementById('visitor_date_authorized').value || new Date().toISOString().slice(0, 10);

        console.log('Adding visitor for inmate ID:', inmateId);
        console.log('Visitor data:', { firstName, middleName, lastName, relationship, email, phone, dateAuthorized });

        // Validation
        if (!firstName || !lastName || !relationship) {
            this.showVisitorError('Please fill in all required fields (First Name, Last Name, Relationship).');
            return;
        }

        if (email && !this.isValidEmail(email)) {
            this.showVisitorError('Please enter a valid email address.');
            return;
        }

        if (!inmateId || inmateId <= 0) {
            console.error('Invalid inmate ID:', inmateId);
            this.showVisitorError('Cannot add visitor yet. Please save the inmate record first, then edit it to add visitors.');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'add_authorized_visitor');
            formData.append('inmate_id', inmateId);
            formData.append('first_name', firstName);
            formData.append('middle_name', middleName);
            formData.append('last_name', lastName);
            formData.append('relationship', relationship);
            formData.append('email', email);
            formData.append('phone', phone);
            formData.append('date_authorized', dateAuthorized);

            const response = await fetch('../InmateManagement/api.php', {
                method: 'POST',
                body: formData
            });

            console.log('API response status:', response.status);
            const responseText = await response.text();
            console.log('API response text:', responseText);
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON parse error:', parseError);
                this.showVisitorError('Invalid response from server: ' + responseText);
                return;
            }

            console.log('Parsed API response:', data);

            if (data.success) {
                this.showToast(data.message);
                this.clearVisitorForm();
                this.loadCurrentVisitors(inmateId);
            } else {
                console.error('API returned error:', data.message);
                this.showVisitorError(data.message);
            }
        } catch (error) {
            console.error('Error adding visitor:', error);
            this.showVisitorError('Error adding visitor: ' + error.message);
        }
    },

    clearVisitorForm() {
        document.getElementById('visitor_first_name').value = '';
        document.getElementById('visitor_middle_name').value = '';
        document.getElementById('visitor_last_name').value = '';
        document.getElementById('visitor_relationship').value = '';
        document.getElementById('visitor_email').value = '';
        document.getElementById('visitor_phone').value = '';
        document.getElementById('visitor_date_authorized').value = new Date().toISOString().slice(0, 10);
        this.hideVisitorError();
    },

    async loadCurrentVisitors(inmateId) {
        try {
            const response = await fetch(`../InmateManagement/api.php?action=get_authorized_visitors&inmate_id=${inmateId}`);
            const data = await response.json();

            const visitorsList = document.getElementById('current-visitors-list');

            if (data.success && data.visitors && data.visitors.length > 0) {
                let html = '';
                data.visitors.forEach(visitor => {
                    const fullName = `${visitor.last_name}, ${visitor.first_name} ${visitor.middle_name ? visitor.middle_name.charAt(0) + '.' : ''}`.trim();
                    html += `
                        <div class="visitor-card">
                            <div class="visitor-info">
                                <div class="visitor-name">${fullName}</div>
                                <div class="visitor-relationship">${visitor.relationship}</div>
                            </div>
                            <div class="visitor-actions">
                                <button class="remove-visitor-btn" onclick="window.InmateManagement.removeVisitor(${visitor.id})">❌ Remove</button>
                            </div>
                        </div>
                    `;
                });
                visitorsList.innerHTML = html;
            } else {
                visitorsList.innerHTML = '<div class="empty-visitors">No authorized visitors found for this inmate.</div>';
            }
        } catch (error) {
            console.error('Error loading current visitors:', error);
            document.getElementById('current-visitors-list').innerHTML = '<div class="empty-visitors">Error loading visitors.</div>';
        }
    },

    async removeVisitor(visitorId) {
        if (!confirm('Are you sure you want to remove this visitor?')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'delete_authorized_visitor');
            formData.append('visitor_id', visitorId);

            const response = await fetch('../InmateManagement/api.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showToast(data.message);
                const inmateId = document.getElementById('inmate-id').value;
                this.loadCurrentVisitors(inmateId);
            } else {
                this.showToast(data.message || 'Error removing visitor.', 'error');
            }
        } catch (error) {
            this.showToast('Error removing visitor.', 'error');
            console.error('Error removing visitor:', error);
        }
    },

    showVisitorError(message) {
        const errorDiv = document.getElementById('visitor-error-message');
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
    },

    hideVisitorError() {
        const errorDiv = document.getElementById('visitor-error-message');
        errorDiv.style.display = 'none';
    },

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    },

    destroy() {
        console.log("InmateManagement destroyed");
        // Clean up any event listeners or resources
    }
};