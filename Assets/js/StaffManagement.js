window.StaffManagement = {
    init(container) {
        console.log("StaffManagement initialized");
        
        this.container = container;
        this.staff = [];
        this.currentStaffId = null;
        this.isEditMode = false;
        
        // API endpoint
        this.API_ENDPOINT = "../StaffManagement/api.php";
        
        this.setupEventListeners();
        this.initializeExistingStaff();
        this.setupTableEventListeners();
    },

    setupEventListeners() {
        // Add staff button
        const addStaffBtn = document.getElementById('add-staff-btn');
        if (addStaffBtn) {
            addStaffBtn.addEventListener('click', () => this.openAddStaffModal());
        }

        // Staff form submission
        const staffForm = document.getElementById('staff-form');
        if (staffForm) {
            staffForm.addEventListener('submit', (e) => this.handleStaffSubmit(e));
        }

        // Modal close button logic
        const closeBtn = document.querySelector('#staff-modal .close-btn');
        if (closeBtn) {
            closeBtn.onclick = () => this.closeStaffModal();
        }
        // Prevent closing the staff modal when clicking outside; only the X button should close it

        // Search functionality
        const searchInput = document.getElementById('staff-search');
        if (searchInput) {
            searchInput.addEventListener('input', () => this.filterStaff());
        }

        // Department filter
        const deptFilter = document.getElementById('department-filter');
        if (deptFilter) {
            deptFilter.addEventListener('change', () => this.filterStaff());
        }

        // Status filter
        const statusFilter = document.getElementById('status-filter');
        if (statusFilter) {
            statusFilter.addEventListener('change', () => this.filterStaff());
        }
    },

    initializeExistingStaff() {
        // Get existing staff from the static table that's already rendered
        const tableRows = document.querySelectorAll('#staff-table-body tr');
        this.staff = [];
        
        tableRows.forEach((row, index) => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 1) {
                this.staff.push({
                    staff_id: cells[1].textContent.trim(), // Badge Number
                    full_name: cells[2].textContent.trim(),
                    position: cells[3].textContent.trim(),
                    department: cells[4].textContent.trim(),
                    email: cells[5].textContent.trim(),
                    phone: cells[6].textContent.trim(),
                    status: cells[7].textContent.trim().toLowerCase(),
                    hire_date: cells[8].textContent.trim()
                });
            }
        });
        
        // Attach event listeners to existing buttons
        this.setupTableEventListeners();
    },

    setupTableEventListeners() {
        // Remove previous listeners to prevent double firing
        document.querySelectorAll('#staff-table-body .view-staff-btn').forEach(btn => {
            btn.replaceWith(btn.cloneNode(true));
        });
        document.querySelectorAll('#staff-table-body .edit-staff-btn').forEach(btn => {
            btn.replaceWith(btn.cloneNode(true));
        });
        document.querySelectorAll('#staff-table-body .archive-staff-btn').forEach(btn => {
            btn.replaceWith(btn.cloneNode(true));
        });
        // Re-attach listeners
        document.querySelectorAll('#staff-table-body .view-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewStaff(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .edit-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.editStaff(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .archive-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.archiveStaff(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .role-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.openAssignRoleModal(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .schedule-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.openScheduleModal(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .incident-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.openIncidentModal(e.currentTarget.dataset.id));
        });
        document.querySelectorAll('#staff-table-body .message-staff-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.openMessageModal(e.currentTarget.dataset.id));
        });
    },

    loadStaff() {
        console.log("Loading staff...");
        
        // Placeholder data
        const staff = [
            {
                id: 1,
                firstName: "John",
                lastName: "Doe",
                position: "Officer",
                department: "Security",
                badgeNumber: "001",
                email: "john.doe@jail.com",
                phone: "09123456789",
                status: "Active",
                hireDate: "2023-01-15"
            },
            {
                id: 2,
                firstName: "Jane",
                lastName: "Smith",
                position: "Nurse",
                department: "Medical",
                badgeNumber: "002",
                email: "jane.smith@jail.com",
                phone: "09123456790",
                status: "Active",
                hireDate: "2023-02-20"
            }
        ];

        this.renderStaff(staff);
    },

    renderStaff(staff) {
        const staffTable = document.getElementById('staff-table-body');
        if (!staffTable) return;

        staffTable.innerHTML = '';

        staff.forEach(member => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${member.badgeNumber}</td>
                <td>${member.firstName} ${member.lastName}</td>
                <td>${member.position}</td>
                <td>${member.department}</td>
                <td>${member.email}</td>
                <td>${member.phone}</td>
                <td><span class="status ${member.status.toLowerCase()}">${member.status}</span></td>
                <td>${member.hireDate}</td>
                <td>
                    <button class="edit-staff-btn" data-id="${member.id}">Edit</button>
                    <button class="view-staff-btn" data-id="${member.id}">View</button>
                    <button class="deactivate-staff-btn" data-id="${member.id}">Deactivate</button>
                </td>
            `;

            staffTable.appendChild(row);
        });

        this.attachStaffEventListeners();
    },

    attachStaffEventListeners() {
        const editButtons = document.querySelectorAll('.edit-staff-btn');
        editButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.editStaff(e.currentTarget.dataset.id));
        });

        const viewButtons = document.querySelectorAll('.view-staff-btn');
        viewButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.viewStaff(e.currentTarget.dataset.id));
        });

        const deactivateButtons = document.querySelectorAll('.deactivate-staff-btn');
        deactivateButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.deactivateStaff(e.currentTarget.dataset.id));
        });
    },

    openAddStaffModal() {
        const modal = document.getElementById('staff-modal');
        const title = document.getElementById('modal-title');
        const form = document.getElementById('staff-form');
        
        if (modal) {
            modal.style.display = 'flex';
            title.textContent = 'Add New Staff';
            form.reset();
            document.getElementById('staff-id').value = '';
            this.isEditMode = false;
            this.currentStaffId = null;
        }
    },

    async handleStaffSubmit(e) {
        e.preventDefault();
        const staffId = document.getElementById('staff-id').value;
        const fullName = document.getElementById('full-name').value.trim();
        const badgeNumber = document.getElementById('badge-number').value.trim();
        const position = document.getElementById('position').value;
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();

        // Basic validation
        if (!fullName || !badgeNumber || !position) {
            this.showMessage('Please fill in all required fields.', 'error');
            return;
        }

        // Split full name into first and last name
        const nameParts = fullName.trim().split(' ', 2);
        const firstName = nameParts[0];
        const lastName = nameParts.length > 1 ? nameParts[1] : '';

        // Determine department based on position
        let department = 'Administration';
        if (position.includes('Police')) {
            department = 'Security';
        }

        const formData = new FormData();
        formData.append('action', 'save_staff');
        formData.append('first_name', firstName);
        formData.append('last_name', lastName);
        formData.append('position', position);
        formData.append('department', department);
        formData.append('badge_number', badgeNumber);
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('status', 'Active');
        if (staffId) {
            formData.append('staff_id', staffId);
        }

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                this.showMessage(result.message, 'success');
                this.closeStaffModal();
                location.reload();
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error: ' + error.message, 'error');
        }
    },

    editStaff(staffId) {
    // ...existing code...
    },

    viewStaff(staffId) {
    // ...existing code...
    },

    archiveStaff(staffId) {
        if (confirm('Are you sure you want to archive this staff member?')) {
            // Use an async IIFE to allow await
            (async () => {
                try {
                    const formData = new FormData();
                    formData.append('action', 'archive_staff');
                    formData.append('staff_id', staffId);
                    const response = await fetch(this.API_ENDPOINT, {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    if (result.success) {
                        this.showMessage(result.message, 'success');
                        location.reload();
                    } else {
                        this.showMessage('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    this.showMessage('Error archiving staff: ' + error.message, 'error');
                }
            })();
        }
    },

    filterStaff() {
        const searchTerm = document.getElementById('staff-search')?.value.toLowerCase() || '';
        const deptFilter = document.getElementById('department-filter')?.value || '';
        const statusFilter = document.getElementById('status-filter')?.value || '';
        const staffTable = document.getElementById('staff-table-body');
        if (!staffTable) return;

        // Get all rows
        const rows = staffTable.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 9) return;
            const fullName = cells[2].textContent.toLowerCase();
            const department = cells[4].textContent;
            const status = cells[7].textContent;
            // Filter logic
            let show = true;
            if (searchTerm && !fullName.includes(searchTerm)) show = false;
            if (deptFilter && department !== deptFilter) show = false;
            if (statusFilter && status !== statusFilter) show = false;
            row.style.display = show ? '' : 'none';
        });
    },

    async viewStaff(staffId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_staff&staff_id=${staffId}`);
            const result = await response.json();
            
            if (result.success) {
                const staff = result.data;
                let detailsHtml = `
                    <div style="padding: 20px;">
                        <h2>Staff Details</h2>
                        <p><strong>Staff ID:</strong> ${staff.staff_id}</p>
                        <p><strong>Name:</strong> ${staff.full_name}</p>
                        <p><strong>Position:</strong> ${staff.position}</p>
                        <p><strong>Department:</strong> ${staff.department}</p>
                        <p><strong>Badge Number:</strong> ${staff.badge_number}</p>
                        <p><strong>Email:</strong> ${staff.email}</p>
                        <p><strong>Phone:</strong> ${staff.phone}</p>
                        <p><strong>Status:</strong> <span class="status ${staff.status}">${staff.status}</span></p>
                        <p><strong>Hire Date:</strong> ${staff.hire_date}</p>
                    </div>
                `;
                this.showModal(detailsHtml);
            } else {
                this.showMessage('Error loading staff details: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading staff details: ' + error.message, 'error');
        }
    },

    async editStaff(staffId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_staff&staff_id=${staffId}`);
            const result = await response.json();
            
            if (result.success) {
                const staff = result.data;
                
                // Fill form with staff data
                document.getElementById('staff-id').value = staff.staff_id;
                
                // Combine first and last name into full name
                const fullName = `${staff.first_name || ''} ${staff.last_name || ''}`.trim();
                document.getElementById('full-name').value = fullName;
                
                document.getElementById('badge-number').value = staff.badge_number || '';
                document.getElementById('position').value = staff.position || '';
                document.getElementById('email').value = staff.email || '';
                document.getElementById('phone').value = staff.phone || '';
                
                // Show modal in edit mode
                const modal = document.getElementById('staff-modal');
                const title = document.getElementById('modal-title');
                
                modal.style.display = 'flex';
                title.textContent = 'Edit Staff';
                this.isEditMode = true;
                this.currentStaffId = staffId;
            } else {
                this.showMessage('Error loading staff: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading staff: ' + error.message, 'error');
        }
    },


    openAddStaffModal() {
        const modal = document.getElementById('staff-modal');
        const title = document.getElementById('modal-title');
        const form = document.getElementById('staff-form');
        
        if (modal) {
            modal.style.display = 'flex';
            title.textContent = 'Add New Staff';
            form.reset();
            document.getElementById('staff-id').value = '';
            this.isEditMode = false;
            this.currentStaffId = null;
        }
    },

    closeStaffModal() {
        const modal = document.getElementById('staff-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    filterStaff() {
        const searchTerm = document.getElementById('staff-search')?.value.toLowerCase() || '';
        const deptFilter = document.getElementById('department-filter')?.value || '';
        const statusFilter = document.getElementById('status-filter')?.value || '';
        const staffTable = document.getElementById('staff-table-body');
        if (!staffTable) return;

        // Get all rows
        const rows = staffTable.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 9) return;
            const fullName = cells[2].textContent.toLowerCase();
            const department = cells[4].textContent;
            const status = cells[7].textContent;
            // Filter logic
            let show = true;
            if (searchTerm && !fullName.includes(searchTerm)) show = false;
            if (deptFilter && department !== deptFilter) show = false;
            if (statusFilter && status !== statusFilter) show = false;
            row.style.display = show ? '' : 'none';
        });
    },

    showMessage(message, type) { this.showToast(message, type); },

    showToast(message, type = 'success') {
        try {
            let c = document.getElementById('staff-toast-container');
            if (!c) { c = document.createElement('div'); c.id = 'staff-toast-container'; c.style.cssText = 'position:fixed; top:16px; right:16px; z-index:10001; display:flex; flex-direction:column; gap:8px;'; document.body.appendChild(c); }
            const t = document.createElement('div');
            t.style.cssText = 'min-width:260px; max-width:420px; padding:12px 14px; border-radius:8px; color:#0f5132; background:#d1e7dd; border:1px solid #badbcc; box-shadow:0 4px 14px rgba(0,0,0,0.12); font-family:Arial;';
            if (type === 'error') { t.style.background = '#f8d7da'; t.style.color = '#842029'; t.style.borderColor = '#f5c2c7'; }
            t.textContent = message;
            c.appendChild(t);
            setTimeout(()=>{ t.style.opacity='0'; t.style.transform='translateY(-6px)'; setTimeout(()=>t.remove(),250); }, 2000);
        } catch (_) { try { alert(message); } catch (_) {} }
    },

    openAssignRoleModal(staffId) {
        const modal = document.createElement('div'); modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div'); box.style.cssText = 'background:#fff;border-radius:10px;max-width:520px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Assign Role</h3>
            <label>Role
                <select id="sr-role" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                    <option value="Admin">Admin</option>
                    <option value="Officer">Officer</option>
                    <option value="Clerk">Clerk</option>
                    <option value="Nurse">Nurse</option>
                </select>
            </label>
            <label style="margin-top:8px;">Permissions (JSON, optional)
                <textarea id="sr-perm" rows="3" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></textarea>
            </label>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="sr-save" class="btn-primary">Save</button>
                <button id="sr-cancel" class="btn-secondary">Cancel</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove(); modal.addEventListener('click', e=>{ if(e.target===modal) close(); }); box.querySelector('#sr-cancel').onclick=close;
        box.querySelector('#sr-save').onclick = async ()=>{
            const role = box.querySelector('#sr-role').value; const perm = box.querySelector('#sr-perm').value.trim()||null;
            const body = new URLSearchParams({ action:'save_role', staff_id:String(staffId), role, permissions: perm });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json(); if (j.success) { this.showToast('Role assigned'); close(); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    openScheduleModal(staffId) {
        const modal = document.createElement('div'); modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div'); box.style.cssText = 'background:#fff;border-radius:10px;max-width:560px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Add Schedule</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label>Shift Date<input id="ss-date" type="date" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></label>
                <label>Start Time<input id="ss-start" type="time" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></label>
                <label>End Time<input id="ss-end" type="time" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></label>
                <label style="grid-column:span 2;">Location<input id="ss-loc" type="text" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></label>
                <label style="grid-column:span 2;">Notes<textarea id="ss-notes" rows="2" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></textarea></label>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="ss-save" class="btn-primary">Save</button>
                <button id="ss-cancel" class="btn-secondary">Cancel</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove(); modal.addEventListener('click', e=>{ if(e.target===modal) close(); }); box.querySelector('#ss-cancel').onclick=close;
        box.querySelector('#ss-save').onclick = async ()=>{
            const body = new URLSearchParams({ action:'save_schedule', staff_id:String(staffId), shift_date: box.querySelector('#ss-date').value, start_time: box.querySelector('#ss-start').value, end_time: box.querySelector('#ss-end').value, location: box.querySelector('#ss-loc').value, notes: box.querySelector('#ss-notes').value });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json(); if (j.success) { this.showToast('Schedule saved'); close(); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    openIncidentModal(staffId) {
        const modal = document.createElement('div'); modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div'); box.style.cssText = 'background:#fff;border-radius:10px;max-width:560px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Log Incident/Performance</h3>
            <label>Type
                <select id="si-type" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                    <option>Performance</option>
                    <option>Incident</option>
                    <option>Commendation</option>
                </select>
            </label>
            <label style="margin-top:8px;">Details
                <textarea id="si-details" rows="3" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></textarea>
            </label>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="si-save" class="btn-primary">Save</button>
                <button id="si-cancel" class="btn-secondary">Cancel</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove(); modal.addEventListener('click', e=>{ if(e.target===modal) close(); }); box.querySelector('#si-cancel').onclick=close;
        box.querySelector('#si-save').onclick = async ()=>{
            const body = new URLSearchParams({ action:'log_incident', staff_id:String(staffId), type: box.querySelector('#si-type').value, details: box.querySelector('#si-details').value });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json(); if (j.success) { this.showToast('Incident logged'); close(); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    openMessageModal(staffId) {
        const modal = document.createElement('div'); modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div'); box.style.cssText = 'background:#fff;border-radius:10px;max-width:520px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Send Message</h3>
            <label>Title<input id="sm-title" type="text" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></label>
            <label style="margin-top:8px;">Message<textarea id="sm-msg" rows="3" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"></textarea></label>
            <label style="margin-top:8px;">Level<select id="sm-level" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;"><option>info</option><option>warning</option><option>urgent</option></select></label>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="sm-send" class="btn-primary">Send</button>
                <button id="sm-cancel" class="btn-secondary">Cancel</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove(); modal.addEventListener('click', e=>{ if(e.target===modal) close(); }); box.querySelector('#sm-cancel').onclick=close;
        box.querySelector('#sm-send').onclick = async ()=>{
            const body = new URLSearchParams({ action:'send_message', staff_id:String(staffId), title: box.querySelector('#sm-title').value, message: box.querySelector('#sm-msg').value, level: box.querySelector('#sm-level').value });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json(); if (j.success) { this.showToast('Message sent'); close(); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    showModal(content) {
        // Create a simple modal for viewing staff details
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 10000; display: flex; 
            justify-content: center; align-items: center;
        `;
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white; padding: 0; border-radius: 8px; 
            max-width: 500px; width: 90%; max-height: 80%; overflow-y: auto;
        `;
        modalContent.innerHTML = `
            <div style="border-bottom: 1px solid #eee; padding: 15px 20px; position:relative;">
                <h3 style="margin: 0;">Staff Details</h3>
                <button id="view-modal-close-btn" style="position:absolute;top:10px;right:15px;background:none;border:none;font-size:24px;cursor:pointer;">&times;</button>
            </div>
            <div style="padding: 20px;">${content}</div>
        `;
        modal.className = 'modal-overlay';
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        // Prevent outside-click close for the view details modal
        // Close modal on close button
        modalContent.querySelector('#view-modal-close-btn').onclick = () => {
            modal.remove();
        };
    },

    destroy() {
        console.log("StaffManagement destroyed");
    }
};

