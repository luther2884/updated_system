// Make EventManagement globally accessible
window.EventManagement = {
    init(container) {
        console.log("EventManagement initialized with container:", container);
        
        // Initialize event management functionality
        this.container = container;
        this.events = [];
        this.currentEventId = null;
        this.isEditMode = false;
        
        // API endpoint
        this.API_ENDPOINT = "../EventManagement/api.php";
        
        this.setupEventListeners();
        this.initializeExistingEvents();
        this.setupTableEventListeners();
        this.setupAutocomplete();
    },

    setupEventListeners() {
        // Add event listeners for event management
        const addEventBtn = document.getElementById('add-event-btn');
        if (addEventBtn) {
            addEventBtn.addEventListener('click', () => this.openAddEventModal());
        }

        const eventForm = document.getElementById('event-form');
        if (eventForm) {
            eventForm.addEventListener('submit', (e) => this.handleEventSubmit(e));
            // Fallback: ensure clicking the Save button triggers form submission even if type attribute is missing
            const saveBtn = document.getElementById('save-event-btn');
            if (saveBtn) {
                saveBtn.addEventListener('click', (ev) => {
                    console.log("EventManagement: Save button clicked!");
                    // If button is not of type="submit", dispatch a submit
                    if (saveBtn.type && saveBtn.type.toLowerCase() === 'submit') return; 
                    ev.preventDefault();
                    eventForm.dispatchEvent(new Event('submit', { cancelable: true }));
                });
            }
        }

        // Modal close button logic
        const closeBtn = document.querySelector('#event-modal .close-btn');
        if (closeBtn) {
            closeBtn.onclick = () => this.closeEventModal();
        }
        // Prevent closing the Add/Edit Event modal when clicking outside
        // Only the X button (close-btn) should close the modal
        // No outside-click handler here by design

        // Search and filter functionality
        const searchInput = document.getElementById('event-search');
        if (searchInput) {
            searchInput.addEventListener('input', () => this.filterEvents());
        }

        const statusFilter = document.getElementById('event-status-filter');
        if (statusFilter) {
            statusFilter.addEventListener('change', () => this.filterEvents());
        }
    },

    initializeExistingEvents() {
        // Get existing events from the static table that's already rendered
        const tableRows = document.querySelectorAll('#events-list tr');
        this.events = [];
        
        tableRows.forEach((row, index) => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 1) {
                this.events.push({
                    event_id: cells[0].textContent.trim(), // Assuming the first cell has the ID
                    title: cells[1].textContent.trim(),
                    event_date: cells[2].textContent.trim(),
                    event_time: cells[3].textContent.trim(),
                    location: cells[4].textContent.trim(),
                    event_type: cells[5].textContent.trim(),
                    status: cells[6].textContent.trim().toLowerCase(),
                    participants_count: cells[7].textContent.trim()
                });
            }
        });
        
        // Attach event listeners to existing buttons
        this.setupTableEventListeners();
    },

    setupTableEventListeners() {
        // Add event listeners to existing table buttons
        document.querySelectorAll('#events-list .view-event-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewEvent(e.currentTarget.dataset.id));
        });
        
        document.querySelectorAll('#events-list .edit-event-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.editEvent(e.currentTarget.dataset.id));
        });
        
        // Assign buttons removed per requirements

        document.querySelectorAll('#events-list .delete-event-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.deleteEvent(e.currentTarget.dataset.id));
        });
    },

    loadEvents() {
        // Load events from server or local storage
        console.log("Loading events...");
        
        // Placeholder data that you might not need since we have static data
        const events = [
            {
                id: 1,
                title: "Court Hearing",
                date: "2024-01-15",
                time: "09:00",
                location: "Court Room 1",
                status: "Scheduled",
                description: "Regular court hearing for inmate cases"
            },
            {
                id: 2,
                title: "Medical Checkup",
                date: "2024-01-16",
                time: "14:00",
                location: "Medical Wing",
                status: "Completed",
                description: "Monthly medical checkup for all inmates"
            }
        ];

        this.renderEvents(events);
    },

    renderEvents(events) {
        const eventsContainer = document.getElementById('events-list');
        if (!eventsContainer) return;

        eventsContainer.innerHTML = '';

        events.forEach(event => {
            const eventCard = document.createElement('div');
            eventCard.className = 'event-card';
            eventCard.innerHTML = `
                <div class="event-header">
                    <h3>${event.title}</h3>
                    <span class="event-status ${event.status.toLowerCase()}">${event.status}</span>
                </div>
                <div class="event-details">
                    <p><strong>Date:</strong> ${event.date}</p>
                    <p><strong>Time:</strong> ${event.time}</p>
                    <p><strong>Location:</strong> ${event.location}</p>
                    <p><strong>Description:</strong> ${event.description}</p>
                </div>
                <div class="event-actions">
                    <button class="edit-event-btn" data-id="${event.id}">Edit</button>
                    <button class="delete-event-btn" data-id="${event.id}">Delete</button>
                </div>
            `;

            eventsContainer.appendChild(eventCard);
        });

        // Attach event listeners to action buttons
        this.attachEventListeners();
    },

    attachEventListeners() {
        const editButtons = document.querySelectorAll('.edit-event-btn');
        editButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.editEvent(e.target.dataset.id));
        });

        const deleteButtons = document.querySelectorAll('.delete-event-btn');
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.deleteEvent(e.target.dataset.id));
        });
    },

    openAddEventModal() {
        const modal = document.getElementById('event-modal');
        if (modal) {
            modal.style.display = 'flex';
            const form = document.getElementById('event-form');
            if (form) {
                form.reset();
            }
        }
    },


    editEvent(eventId) {
        console.log('Edit event:', eventId);
        // Implement edit functionality
    },

    deleteEvent(eventId) {
        if (confirm('Are you sure you want to delete this event?')) {
            console.log('Delete event:', eventId);
            // Implement delete functionality
            this.loadEvents();
        }
    },

    filterEvents() {
        const searchTerm = document.getElementById('event-search')?.value.toLowerCase() || '';
        const statusFilter = document.getElementById('event-status-filter')?.value || '';

        // Implement filtering logic
        console.log('Filtering events:', { searchTerm, statusFilter });
    },

    async viewEvent(eventId) {
        try {
            // Fetch full event including assigned staff and participants
            const response = await fetch(`${this.API_ENDPOINT}?action=event_full&event_id=${eventId}`);
            const result = await response.json();
            
            if (result.success) {
                const event = result.data.event || {};
                const staff = Array.isArray(result.data.staff) ? result.data.staff : [];
                const participants = Array.isArray(result.data.participants) ? result.data.participants : [];

                const assignedStaffCount = staff.length;
                const participantsCount = event.participants_count ?? participants.length ?? 0;

                let detailsHtml = `
                    <div style="padding: 20px;">
                    <p><strong>Event ID:</strong> ${event.event_id}</p>
                    <p><strong>Title:</strong> ${event.title || ''}</p>
                    <p><strong>Date:</strong> ${event.event_date || ''}</p>
                    <p><strong>Time:</strong> ${event.event_time || ''}</p>
                    <p><strong>Location:</strong> ${event.location || ''}</p>
                    <p><strong>Type:</strong> ${event.event_type || ''}</p>
                    <p><strong>Status:</strong> <span class="status ${event.status}">${event.status || ''}</span></p>
                    <p><strong>Participants:</strong> ${participantsCount}</p>
                    <p><strong>Description:</strong> ${event.description || 'No description provided'}</p>
                    <p><strong>Resources Required:</strong> ${event.resources_required || 'None'}</p>
                    <p><strong>Security Notes:</strong> ${event.security_notes || 'None'}</p>
                    <p><strong>Assigned Staff:</strong> ${assignedStaffCount}
                        <button id="view-staffs-${eventId}" style="margin-left:8px;padding:4px 8px;border:1px solid #ddd;border-radius:6px;background:#f8f9fa;cursor:pointer;">View Staffs</button>
                    </p>
                    <p><strong>Participants:</strong> ${participantsCount}
                        <button id="view-participants-${eventId}" style="margin-left:8px;padding:4px 8px;border:1px solid #ddd;border-radius:6px;background:#f8f9fa;cursor:pointer;">View Participants</button>
                    </p>
                    </div>
                `;
                this.showModal(detailsHtml);
                
                // Attach button click handlers directly
                setTimeout(() => {
                    const staffBtn = document.getElementById(`view-staffs-${eventId}`);
                    const participantsBtn = document.getElementById(`view-participants-${eventId}`);
                    
                    if (staffBtn) {
                        staffBtn.addEventListener('click', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            this.openStaffListModal(eventId);
                        });
                    }
                    
                    if (participantsBtn) {
                        participantsBtn.addEventListener('click', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            this.openParticipantsListModal(eventId);
                        });
                    }
                }, 100);
            } else {
                this.showMessage('Error loading event details: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading event details: ' + error.message, 'error');
        }
    },

    async openStaffListModal(eventId) {
        console.log("openStaffListModal called with eventId:", eventId);
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=list_event_staff&event_id=${eventId}`);
            const j = await res.json();
            if (!j.success) { this.showMessage('Error: ' + (j.message||'Failed to load staff'), 'error'); return; }
            const rows = Array.isArray(j.data) ? j.data : [];
            const html = `
                <div style="padding:20px;max-width:1200px;width:98vw;">
                    <h3 style="margin:0 0 15px;">Assigned Staff</h3>
                    ${rows.length ? `
                        <table style="width:100%;border-collapse:collapse;font-size:14px;">
                            <thead>
                                <tr style="background:#f8f9fa;">
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Staff ID</th>
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Name</th>
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Position</th>
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rows.map(r=>`<tr>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${r.staff_id}</td>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${(r.first_name||'').trim()} ${(r.last_name||'').trim()}</td>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${r.position||''}</td>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${r.role||'Staff'}</td>
                                </tr>`).join('')}
                            </tbody>
                        </table>
                    ` : '<p style="text-align:center;color:#666;padding:20px;">No staff assigned.</p>'}
                </div>`;
            this.showModal(html);
        } catch (e) {
            this.showMessage('Error loading staff: ' + e.message, 'error');
        }
    },

    async openParticipantsListModal(eventId) {
        console.log("openParticipantsListModal called with eventId:", eventId);
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=list_event_participants&event_id=${eventId}`);
            const j = await res.json();
            if (!j.success) { this.showMessage('Error: ' + (j.message||'Failed to load participants'), 'error'); return; }
            const rows = Array.isArray(j.data) ? j.data : [];
            const html = `
                <div style="padding:20px;max-width:1200px;width:98vw;">
                    <h3 style="margin:0 0 15px;">Participants</h3>
                    ${rows.length ? `
                        <table style="width:100%;border-collapse:collapse;font-size:14px;">
                            <thead>
                                <tr style="background:#f8f9fa;">
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Inmate ID</th>
                                    <th style="text-align:left;border-bottom:2px solid #dee2e6;padding:12px 8px;font-weight:600;">Full Name</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rows.map(r=>`<tr>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${r.inmate_id||''}</td>
                                    <td style=\"padding:12px 8px;border-bottom:1px solid #f1f1f1;\">${r.full_name||''}</td>
                                </tr>`).join('')}
                            </tbody>
                        </table>
                    ` : '<p style="text-align:center;color:#666;padding:20px;">No participants listed.</p>'}
                </div>`;
            this.showModal(html);
        } catch (e) {
            this.showMessage('Error loading participants: ' + e.message, 'error');
        }
    },

    async editEvent(eventId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_event&event_id=${eventId}`);
            const result = await response.json();
            
            if (result.success) {
                const event = result.data;
                
                // Show modal first to ensure elements exist
                const modal = document.getElementById('event-modal');
                const title = document.getElementById('modal-title');
                
                modal.style.display = 'flex';
                title.textContent = 'Edit Event';
                this.isEditMode = true;
                this.currentEventId = eventId;
                
                // Wait a bit for modal to be fully rendered
                await new Promise(resolve => setTimeout(resolve, 100));
                
                // Fill form with event data
                this.setFormValue('event-id', event.event_id);
                this.setFormValue('event-title', event.title);
                this.setFormValue('event-description', event.description || '');
                this.setFormValue('event-date', event.event_date);
                this.setFormValue('event-time', event.event_time);
                this.setFormValue('event-location', event.location);
                this.setFormValue('event-type', event.event_type);
                this.setFormValue('event-status', event.status);
                this.setFormValue('participants-count', event.participants_count);
                this.setFormValue('resources-required', event.resources_required || '');
                this.setFormValue('security-notes', event.security_notes || '');
                
                // Load assigned staff and participants
                this.loadAssignedStaff(event.assigned_staff || []);
                this.loadAssignedParticipants(event.assigned_participants || []);
                
            } else {
                this.showMessage('Error loading event: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading event: ' + error.message, 'error');
        }
    },

    async deleteEvent(eventId) {
        if (confirm('Are you sure you want to delete this event?')) {
            try {
                const response = await fetch(this.API_ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete_event&event_id=${eventId}`
                });
                const result = await response.json();
                
                if (result.success) {
                    this.showMessage(result.message, 'success');
                    location.reload(); // Refresh to update the table
                } else {
                    this.showMessage('Error: ' + result.message, 'error');
                }
            } catch (error) {
                this.showMessage('Error deleting event: ' + error.message, 'error');
            }
        }
    },

    openAddEventModal() {
        const modal = document.getElementById('event-modal');
        const title = document.getElementById('modal-title');
        const form = document.getElementById('event-form');
        
        if (modal) {
            modal.style.display = 'flex';
            title.textContent = 'Add New Event';
            form.reset();
            document.getElementById('event-id').value = '';
            this.isEditMode = false;
            this.currentEventId = null;
            
            // Clear assigned staff and participants
            this.loadAssignedStaff([]);
            this.loadAssignedParticipants([]);
        }
    },

    async handleEventSubmit(e) {
        e.preventDefault();
        console.log("EventManagement: Form submit triggered!");
        
        const formData = new FormData();
        const eventId = document.getElementById('event-id').value;
        
        // Collect form data
        formData.append('action', 'save_event');
        formData.append('title', document.getElementById('event-title').value);
        formData.append('description', document.getElementById('event-description').value);
        formData.append('event_date', document.getElementById('event-date').value);
        formData.append('event_time', document.getElementById('event-time').value);
        formData.append('location', document.getElementById('event-location').value);
        formData.append('event_type', document.getElementById('event-type').value);
        formData.append('status', document.getElementById('event-status').value);
        formData.append('participants_count', document.getElementById('participants-count').value);
        formData.append('resources_required', document.getElementById('resources-required').value);
        // Note: HTML id uses a hyphen: security-notes
        formData.append('security_notes', document.getElementById('security-notes').value);
        
        // Add assigned staff and participants
        const assignedStaff = this.getAssignedStaff();
        const assignedParticipants = this.getAssignedParticipants();
        formData.append('assigned_staff', JSON.stringify(assignedStaff));
        formData.append('assigned_participants', JSON.stringify(assignedParticipants));
        
        if (eventId) {
            formData.append('event_id', eventId);
        }

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                this.showMessage(result.message || 'Event created successfully', 'success');
                this.closeEventModal();
                // Stay on Event Management and refresh only that section
                if (window.dashboardManager && typeof window.dashboardManager.loadPage === 'function') {
                    window.dashboardManager.loadPage("../EventManagement/event_content.php");
                } else {
                    // Fallback: navigate directly to Event Management page
                    window.location.href = "../Dashboard/dashboard.php"; // dashboard will load; user can re-open Events
                }
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error: ' + error.message, 'error');
        }
    },

    closeEventModal() {
        const modal = document.getElementById('event-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    showMessage(message, type) {
        this.showToast(message, type);
    },

    showToast(message, type = 'success') {
        try {
            let c = document.getElementById('evt-toast-container');
            if (!c) { c = document.createElement('div'); c.id = 'evt-toast-container'; c.style.cssText = 'position:fixed; top:16px; right:16px; z-index:10001; display:flex; flex-direction:column; gap:8px;'; document.body.appendChild(c); }
            const t = document.createElement('div');
            t.style.cssText = 'min-width:260px; max-width:420px; padding:12px 14px; border-radius:8px; color:#0f5132; background:#d1e7dd; border:1px solid #badbcc; box-shadow:0 4px 14px rgba(0,0,0,0.12); font-family:Arial;';
            if (type === 'error') { t.style.background = '#f8d7da'; t.style.color = '#842029'; t.style.borderColor = '#f5c2c7'; }
            t.textContent = message;
            c.appendChild(t);
            setTimeout(()=>{ t.style.opacity='0'; t.style.transform='translateY(-6px)'; setTimeout(()=>t.remove(),250); }, 2000);
        } catch (_) { try { alert(message); } catch (_) {} }
    },

    async openAssignStaffModal(eventId) {
        const modal = document.createElement('div');
        modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div');
        box.style.cssText = 'background:#fff;border-radius:10px;max-width:700px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Assign Staff to Event #${eventId}</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label style="grid-column:span 2;">Staff IDs (comma-separated)
                    <input id="as-staff" type="text" placeholder="e.g., 1,2,3" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                </label>
                <label style="grid-column:span 2;">Role (optional)
                    <input id="as-role" type="text" placeholder="Security, Nurse, Speaker" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                </label>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="as-save" class="btn-primary">Assign</button>
                <button id="as-cancel" class="btn-secondary">Cancel</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove();
        modal.addEventListener('click', e=>{ if(e.target===modal) close(); });
        box.querySelector('#as-cancel').onclick = close;
        box.querySelector('#as-save').onclick = async ()=>{
            const ids = box.querySelector('#as-staff').value.trim();
            const role = box.querySelector('#as-role').value.trim();
            if (!ids) { this.showToast('Enter staff IDs','error'); return; }
            const body = new URLSearchParams({ action:'assign_staff', event_id:String(eventId), staff_ids: ids, role });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json();
            if (j.success) { this.showToast('Staff assigned','success'); close(); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    async openAssignParticipantsModal(eventId) {
        const modal = document.createElement('div');
        modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
        const box = document.createElement('div');
        box.style.cssText = 'background:#fff;border-radius:10px;max-width:800px;width:92%;padding:16px;';
        box.innerHTML = `
            <h3 style="margin:0 0 10px;">Assign Participants to Event #${eventId}</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:end;">
                <label>Type
                    <select id="ap-type" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                        <option value="inmate">Inmate</option>
                        <option value="external">External</option>
                    </select>
                </label>
                <label id="ap-inmate-wrap">Inmate ID
                    <input id="ap-inmate" type="number" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                </label>
                <label style="grid-column:span 2;">Full Name (for external)
                    <input id="ap-name" type="text" placeholder="Full name" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                </label>
                <label style="grid-column:span 2;">Contact (optional)
                    <input id="ap-contact" type="text" placeholder="Email/Phone" style="width:100%;padding:8px;border:1px solid #dee2e6;border-radius:8px;">
                </label>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button id="ap-add" class="btn-primary">Add Participant</button>
                <button id="ap-cancel" class="btn-secondary">Close</button>
            </div>`;
        modal.appendChild(box); document.body.appendChild(modal);
        const close = ()=>modal.remove();
        modal.addEventListener('click', e=>{ if(e.target===modal) close(); });
        box.querySelector('#ap-cancel').onclick = close;
        const typeSel = box.querySelector('#ap-type');
        const inmateWrap = box.querySelector('#ap-inmate-wrap');
        const nameInput = box.querySelector('#ap-name');
        const toggle = ()=>{
            if (typeSel.value==='inmate') { inmateWrap.style.display='block'; nameInput.parentElement.style.display='none'; }
            else { inmateWrap.style.display='block'; nameInput.parentElement.style.display='block'; }
        };
        toggle(); typeSel.onchange = toggle;
        box.querySelector('#ap-add').onclick = async ()=>{
            const type = typeSel.value;
            const list = [];
            if (type==='inmate') {
                const id = Number(box.querySelector('#ap-inmate').value||0);
                if (!id) { this.showToast('Enter inmate id','error'); return; }
                list.push({ type:'inmate', inmate_id:id });
            } else {
                const full = nameInput.value.trim(); if (!full) { this.showToast('Enter full name','error'); return; }
                const contact = box.querySelector('#ap-contact').value.trim();
                list.push({ type:'external', full_name: full, contact });
            }
            const body = new URLSearchParams({ action:'assign_participants', event_id:String(eventId), participants: JSON.stringify(list) });
            const res = await fetch(this.API_ENDPOINT, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const j = await res.json();
            if (j.success) { this.showToast('Participant added','success'); } else { this.showToast(j.message||'Failed','error'); }
        };
    },

    showModal(content) {
        // Remove ALL existing modals first (including any nested ones)
        const existingModals = document.querySelectorAll('.event-details-modal, .modal, [style*="position: fixed"]');
        existingModals.forEach(modal => modal.remove());
        
        // Create a simple modal for viewing event details
        const modal = document.createElement('div');
        modal.className = 'event-details-modal';
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 10000; display: flex; 
            justify-content: center; align-items: center;
        `;
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white; padding: 0; border-radius: 8px; 
            max-width: 1300px; width: 95%; max-height: 90%; overflow-y: auto; position: relative;
        `;
        modalContent.innerHTML = `
            <div style="border-bottom: 1px solid #eee; padding: 15px 20px; position: relative;">
                <h3 style="margin: 0;">Event Details</h3>
            </div>
            <div style="padding: 20px;">${content}</div>
        `;
        // Add top-right X button
        const xBtn = document.createElement('button');
        xBtn.textContent = '×';
        xBtn.style.cssText = 'position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 24px; cursor: pointer; z-index: 10001;';
        xBtn.onclick = () => {
            // Remove ALL modals when X is clicked
            const allModals = document.querySelectorAll('.event-details-modal, .modal, [style*="position: fixed"]');
            allModals.forEach(m => m.remove());
        };
        modalContent.appendChild(xBtn);
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                // Remove ALL modals when clicking outside
                const allModals = document.querySelectorAll('.event-details-modal, .modal, [style*="position: fixed"]');
                allModals.forEach(m => m.remove());
            }
        });
    },

    setupAutocomplete() {
        // Staff autocomplete
        const staffInput = document.getElementById('assign-staff-input');
        const staffSuggestions = document.getElementById('staff-suggestions');
        const assignedStaffList = document.getElementById('assigned-staff-list');
        const staffError = document.getElementById('staff-error');
        
        if (staffInput) {
            this.setupStaffAutocomplete(staffInput, staffSuggestions, assignedStaffList, staffError);
        }
        
        // Participants autocomplete
        const participantsInput = document.getElementById('assign-participants-input');
        const participantsSuggestions = document.getElementById('participants-suggestions');
        const assignedParticipantsList = document.getElementById('assigned-participants-list');
        const participantsError = document.getElementById('participants-error');
        
        if (participantsInput) {
            this.setupParticipantsAutocomplete(participantsInput, participantsSuggestions, assignedParticipantsList, participantsError);
        }
    },

    setupStaffAutocomplete(input, suggestions, assignedList, errorDiv) {
        let searchTimeout;
        let selectedStaff = [];
        
        input.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                suggestions.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                this.searchStaff(query, suggestions, errorDiv);
            }, 300);
        });
        
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = e.target.value.trim();
                if (query) {
                    this.handleStaffSelection(query, selectedStaff, assignedList, input, errorDiv);
                }
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !suggestions.contains(e.target)) {
                suggestions.style.display = 'none';
            }
        });
    },

    setupParticipantsAutocomplete(input, suggestions, assignedList, errorDiv) {
        let searchTimeout;
        let selectedParticipants = [];
        
        input.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                suggestions.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                this.searchInmates(query, suggestions, errorDiv);
            }, 300);
        });
        
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = e.target.value.trim();
                if (query) {
                    this.handleParticipantSelection(query, selectedParticipants, assignedList, input, errorDiv);
                }
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !suggestions.contains(e.target)) {
                suggestions.style.display = 'none';
            }
        });
    },

    async searchStaff(query, suggestions, errorDiv) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=search_staff&search=${encodeURIComponent(query)}`);
            const result = await response.json();
            
            if (result.success) {
                this.displayStaffSuggestions(result.data, suggestions);
                errorDiv.style.display = 'none';
            } else {
                this.showError(errorDiv, 'Error searching staff: ' + result.message);
            }
        } catch (error) {
            this.showError(errorDiv, 'Error searching staff: ' + error.message);
        }
    },

    async searchInmates(query, suggestions, errorDiv) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=search_inmates&search=${encodeURIComponent(query)}`);
            const result = await response.json();
            
            if (result.success) {
                this.displayInmateSuggestions(result.data, suggestions);
                errorDiv.style.display = 'none';
            } else {
                this.showError(errorDiv, 'Error searching inmates: ' + result.message);
            }
        } catch (error) {
            this.showError(errorDiv, 'Error searching inmates: ' + error.message);
        }
    },

    displayStaffSuggestions(staff, suggestions) {
        suggestions.innerHTML = '';
        
        if (staff.length === 0) {
            suggestions.innerHTML = '<div class="suggestion-item">No staff found</div>';
        } else {
            staff.forEach(member => {
                const item = document.createElement('div');
                item.className = 'suggestion-item';
                item.innerHTML = `
                    <div class="suggestion-name">${member.name}</div>
                    <div class="suggestion-details">${member.position} | Badge: ${member.badge_number}</div>
                `;
                item.addEventListener('click', () => {
                    this.selectStaff(member, suggestions);
                });
                suggestions.appendChild(item);
            });
        }
        
        suggestions.style.display = 'block';
    },

    displayInmateSuggestions(inmates, suggestions) {
        suggestions.innerHTML = '';
        
        if (inmates.length === 0) {
            suggestions.innerHTML = '<div class="suggestion-item">No inmates found</div>';
        } else {
            inmates.forEach(inmate => {
                const item = document.createElement('div');
                item.className = 'suggestion-item';
                item.innerHTML = `
                    <div class="suggestion-name">${inmate.name}</div>
                    <div class="suggestion-details">Age: ${inmate.age} | ${inmate.gender} | Status: ${inmate.status}</div>
                `;
                item.addEventListener('click', () => {
                    this.selectInmate(inmate, suggestions);
                });
                suggestions.appendChild(item);
            });
        }
        
        suggestions.style.display = 'block';
    },

    selectStaff(staff, suggestions) {
        const assignedList = document.getElementById('assigned-staff-list');
        const input = document.getElementById('assign-staff-input');
        const errorDiv = document.getElementById('staff-error');
        
        // Check if already assigned
        const existing = assignedList.querySelector(`[data-staff-id="${staff.staff_id}"]`);
        if (existing) {
            this.showError(errorDiv, 'Staff member already assigned');
            return;
        }
        
        // Add to assigned list
        this.addStaffToAssignedList(staff, assignedList);
        
        // Clear input and hide suggestions
        input.value = '';
        suggestions.style.display = 'none';
        errorDiv.style.display = 'none';
    },

    selectInmate(inmate, suggestions) {
        const assignedList = document.getElementById('assigned-participants-list');
        const input = document.getElementById('assign-participants-input');
        const errorDiv = document.getElementById('participants-error');
        
        // Check if already assigned
        const existing = assignedList.querySelector(`[data-inmate-id="${inmate.inmate_id}"]`);
        if (existing) {
            this.showError(errorDiv, 'Inmate already assigned');
            return;
        }
        
        // Add to assigned list
        this.addInmateToAssignedList(inmate, assignedList);
        
        // Clear input and hide suggestions
        input.value = '';
        suggestions.style.display = 'none';
        errorDiv.style.display = 'none';
    },

    addStaffToAssignedList(staff, assignedList) {
        const item = document.createElement('div');
        item.className = 'assigned-item';
        item.setAttribute('data-staff-id', staff.staff_id);
        item.innerHTML = `
            <span>${staff.name}</span>
            <button class="remove-btn" onclick="this.parentElement.remove()">×</button>
        `;
        assignedList.appendChild(item);
    },

    addInmateToAssignedList(inmate, assignedList) {
        const item = document.createElement('div');
        item.className = 'assigned-item';
        item.setAttribute('data-inmate-id', inmate.inmate_id);
        item.innerHTML = `
            <span>${inmate.name}</span>
            <button class="remove-btn" onclick="this.parentElement.remove()">×</button>
        `;
        assignedList.appendChild(item);
    },

    async handleStaffSelection(query, selectedStaff, assignedList, input, errorDiv) {
        // Allow entering an ID or name then press Enter
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=search_staff&search=${encodeURIComponent(query)}`);
            const j = await res.json();
            if (j && j.success && Array.isArray(j.data) && j.data.length) {
                const num = Number(query);
                // Prefer exact ID match when numeric
                let match = (Number.isFinite(num) && num>0) ? j.data.find(s => Number(s.staff_id) === num) : null;
                if (!match) {
                    // Fallback to first result
                    match = j.data[0];
                }
                if (match) {
                    // Prevent duplicates
                    if (assignedList.querySelector(`[data-staff-id="${match.staff_id}"]`)) {
                        this.showError(errorDiv, 'Staff member already assigned');
                        return;
                    }
                    this.addStaffToAssignedList(match, assignedList);
                    input.value = '';
                    errorDiv.style.display = 'none';
                    return;
                }
            }
            this.showError(errorDiv, 'Staff not found in Staff Management records.');
        } catch (e) {
            this.showError(errorDiv, 'Error searching staff.');
        }
    },

    async handleParticipantSelection(query, selectedParticipants, assignedList, input, errorDiv) {
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=search_inmates&search=${encodeURIComponent(query)}`);
            const j = await res.json();
            if (j && j.success && Array.isArray(j.data) && j.data.length) {
                const num = Number(query);
                let match = j.data.find(i => Number(i.inmate_id) === num);
                if (!match) { match = j.data[0]; }
                if (match) {
                    if (assignedList.querySelector(`[data-inmate-id="${match.inmate_id}"]`)) {
                        this.showError(errorDiv, 'Inmate already assigned');
                        return;
                    }
                    this.addInmateToAssignedList(match, assignedList);
                    input.value = '';
                    errorDiv.style.display = 'none';
                    return;
                }
            }
            this.showError(errorDiv, 'Inmate not found in Inmate Management records.');
        } catch (e) {
            this.showError(errorDiv, 'Error searching inmates.');
        }
    },

    showError(errorDiv, message) {
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        setTimeout(() => {
            errorDiv.style.display = 'none';
        }, 5000);
    },

    getAssignedStaff() {
        const assignedList = document.getElementById('assigned-staff-list');
        const staffIds = [];
        assignedList.querySelectorAll('[data-staff-id]').forEach(item => {
            staffIds.push(parseInt(item.getAttribute('data-staff-id')));
        });
        return staffIds;
    },

    getAssignedParticipants() {
        const assignedList = document.getElementById('assigned-participants-list');
        const participantIds = [];
        assignedList.querySelectorAll('[data-inmate-id]').forEach(item => {
            participantIds.push(parseInt(item.getAttribute('data-inmate-id')));
        });
        return participantIds;
    },

    // Helper function to safely set form values
    setFormValue(elementId, value) {
        const element = document.getElementById(elementId);
        if (element) {
            element.value = value || '';
        } else {
            console.warn(`Element with ID '${elementId}' not found`);
        }
    },

    // Load assigned staff into the form
    loadAssignedStaff(assignedStaff) {
        const assignedList = document.getElementById('assigned-staff-list');
        if (!assignedList) {
            console.warn('assigned-staff-list element not found');
            return;
        }
        
        // Clear existing assigned staff
        assignedList.innerHTML = '';
        
        // Add each assigned staff member
        assignedStaff.forEach(staff => {
            const staffItem = document.createElement('div');
            staffItem.className = 'assigned-item';
            staffItem.setAttribute('data-staff-id', staff.staff_id);
            staffItem.innerHTML = `
                <span>${staff.name}</span>
                <button type="button" class="remove-btn" onclick="EventManagement.removeAssignedStaff(${staff.staff_id})">×</button>
            `;
            assignedList.appendChild(staffItem);
        });
    },

    // Load assigned participants into the form
    loadAssignedParticipants(assignedParticipants) {
        const assignedList = document.getElementById('assigned-participants-list');
        if (!assignedList) {
            console.warn('assigned-participants-list element not found');
            return;
        }
        
        // Clear existing assigned participants
        assignedList.innerHTML = '';
        
        // Add each assigned participant
        assignedParticipants.forEach(participant => {
            const participantItem = document.createElement('div');
            participantItem.className = 'assigned-item';
            participantItem.setAttribute('data-inmate-id', participant.inmate_id);
            participantItem.innerHTML = `
                <span>${participant.name}</span>
                <button type="button" class="remove-btn" onclick="EventManagement.removeAssignedParticipant(${participant.inmate_id})">×</button>
            `;
            assignedList.appendChild(participantItem);
        });
    },

    // Remove assigned staff member
    removeAssignedStaff(staffId) {
        const staffItem = document.querySelector(`[data-staff-id="${staffId}"]`);
        if (staffItem) {
            staffItem.remove();
        }
    },

    // Remove assigned participant
    removeAssignedParticipant(inmateId) {
        const participantItem = document.querySelector(`[data-inmate-id="${inmateId}"]`);
        if (participantItem) {
            participantItem.remove();
        }
    },


    destroy() {
        console.log("EventManagement destroyed");
    }
};

