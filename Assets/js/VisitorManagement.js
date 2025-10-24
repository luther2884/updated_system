window.VisitorManagement = {
    init(container) {
        console.log("VisitorManagement initialized");
        
        // Wait for DOM elements to be available
        setTimeout(() => {
            this.initializeElements();
            this.setupEventListeners();
            // Ensure required QR libraries are available when module is loaded dynamically
            this.preloadDependencies();
            this.loadVisitors();
        }, 100);
    },

    async preloadDependencies() {
        try {
            await this.ensureScriptLoaded('../Assets/js/qrious.min.js', 'QRious');
            await this.ensureScriptLoaded('../Assets/js/html5-qrcode.min.js', 'Html5Qrcode');
        } catch (e) {
            console.warn('VisitorManagement dependency load warning:', e);
        }
    },

    ensureScriptLoaded(src, globalSymbol) {
        return new Promise((resolve, reject) => {
            try {
                if (globalSymbol && window[globalSymbol]) return resolve();
                // If a script with same src is already being loaded, wait for it
                const existing = Array.from(document.getElementsByTagName('script'))
                    .find(s => (s.getAttribute('src') || '').split('?')[0] === src);
                if (existing) {
                    existing.addEventListener('load', () => resolve());
                    existing.addEventListener('error', () => reject(new Error('Failed to load ' + src)));
                    return;
                }
                const script = document.createElement('script');
                script.src = src + '?v=' + Date.now();
                script.async = true;
                script.onload = () => resolve();
                script.onerror = () => reject(new Error('Failed to load ' + src));
                document.head.appendChild(script);
            } catch (err) {
                reject(err);
            }
        });
    },

    initializeElements() {
        this.tableBody = document.getElementById('visitors-table-body');
        this.addVisitorBtn = document.getElementById('add-visitor-btn');
        this.visitorModal = document.getElementById('visitor-modal');
        this.modalTitle = document.getElementById('modal-title');
        this.closeModalBtn = document.querySelector('.close-btn');
        this.visitorForm = document.getElementById('visitor-form');
        this.searchInput = document.getElementById('visitor-search');
        this.statusFilter = document.getElementById('status-filter');
        this.saveVisitorBtn = document.getElementById('save-visitor-btn');
        // Ensure no Scan QR button remains in header per requirements
        try {
            const titleEl = document.querySelector('.title');
            if (titleEl) {
                Array.from(titleEl.querySelectorAll('button')).forEach(b => {
                    if ((b.textContent || '').trim().toLowerCase() === 'scan qr') {
                        b.parentElement.removeChild(b);
                    }
                });
            }
        } catch (_) {}
    },

    setupEventListeners() {
        this.visitors = [];
        this.currentVisitorId = null;
        this.isEditMode = false;
        this.API_ENDPOINT = "../VisitorManagement/api.php";

        // Remove Add Visitor button if present per new requirements
        if (this.addVisitorBtn && this.addVisitorBtn.parentElement) {
            this.addVisitorBtn.parentElement.removeChild(this.addVisitorBtn);
            this.addVisitorBtn = null;
        }

        if (this.closeModalBtn) {
            this.closeModalBtn.addEventListener('click', () => this.closeVisitorModal());
        }

        if (this.visitorForm) {
            this.visitorForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }

        if (this.searchInput) {
            this.searchInput.addEventListener('input', () => this.filterVisitors());
        }

        if (this.statusFilter) {
            this.statusFilter.addEventListener('change', () => this.filterVisitorsByStatus());
        }

        // Scan QR button intentionally removed

        // Add Book Visitor button to header
        const titleBar = document.querySelector('.title');
        if (titleBar && !document.getElementById('book-visitor-btn')) {
            const btn = document.createElement('button');
            btn.id = 'book-visitor-btn';
            btn.className = 'btn-primary';
            btn.textContent = 'Book Visitor';
            btn.style.marginLeft = '8px';
            btn.addEventListener('click', () => this.openBookVisitorModal());
            titleBar.appendChild(btn);
        }
    },

    async loadVisitors() {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=visitors`);
            const result = await response.json();
            
            if (result.success) {
                this.visitors = result.data;
                // Re-apply any active filters/search so new data is searchable immediately
                this.applyCurrentFilter();
            } else {
                this.showMessage('Error loading visitors: ' + result.message, 'error');
            }
        } catch (error) {
            console.error('Error loading visitors:', error);
            this.showMessage('Error loading visitors: ' + error.message, 'error');
        }
    },

    applyCurrentFilter() {
        if (!this.tableBody) return;
        const hasSearch = this.searchInput && this.searchInput.value.trim() !== '';
        const hasStatus = this.statusFilter && this.statusFilter.value !== '';
        if (hasSearch) {
            this.filterVisitors();
        } else if (hasStatus) {
            this.filterVisitorsByStatus();
        } else {
            this.renderVisitors();
        }
    },

    initializeExistingVisitors() {
        // Get existing visitors from the static table that's already rendered
        const tableRows = document.querySelectorAll('#visitors-table-body tr');
        this.visitors = [];
        
        tableRows.forEach((row, index) => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 1) {
                this.visitors.push({
                    visitor_id: cells[1].textContent.trim(),
                    full_name: cells[2].textContent.trim(),
                    contact_number: cells[3].textContent.trim(),
                    company: cells[4].textContent.trim(),
                    purpose: cells[5].textContent.trim(),
                    person_to_visit: cells[6].textContent.trim(),
                    status: cells[7].textContent.trim().toLowerCase()
                });
            }
        });
        
        // Attach event listeners to existing buttons
        this.attachTableEventListeners();
    },

    renderVisitors() {
        const tableBody = document.getElementById('visitors-table-body');
        if (!tableBody) return;
        tableBody.innerHTML = '';
        this.visitors.forEach((visitor, index) => {
            const row = tableBody.insertRow();
            const seq = (visitor.sequential_number !== undefined && visitor.sequential_number !== null)
                ? visitor.sequential_number
                : (visitor.visitor_id !== undefined && visitor.visitor_id !== null ? visitor.visitor_id : (index + 1));
            row.innerHTML = `
                <td>${seq}</td>
                <td>${visitor.visitor_id}</td>
                <td>${visitor.full_name}</td>
                <td>${visitor.contact_number}</td>
                <td>${visitor.company || 'N/A'}</td>
                <td>${visitor.purpose}</td>
                <td>${visitor.person_to_visit}</td>
                <td><span class="status ${visitor.status}">${visitor.status.charAt(0).toUpperCase() + visitor.status.slice(1)}</span></td>
                <td>${visitor.check_in_time ? new Date(visitor.check_in_time).toLocaleString() : '-'}</td>
                <td>${visitor.check_out_time ? new Date(visitor.check_out_time).toLocaleString() : '-'}</td>
                <td>${visitor.queue_number || '-'}</td>
                <td>
                    <button class="view-visitor-btn" data-id="${visitor.visitor_id}">View</button>
                    <button class="edit-visitor-btn" data-id="${visitor.visitor_id}">Edit</button>
                    <button class="checkin-btn" data-id="${visitor.visitor_id}" ${visitor.status === 'inside' ? 'disabled' : ''}>Check In</button>
                    <button class="checkout-btn" data-id="${visitor.visitor_id}" ${visitor.status === 'out' ? 'disabled' : ''}>Check Out</button>
                    <button class="archive-visitor-btn" data-id="${visitor.visitor_id}">Archive</button>
                    <button class="print-visitor-btn" data-id="${visitor.visitor_id}">Print PDF</button>
                </td>
            `;
        });
        this.setupTableEventListeners();
    },

    attachVisitorEvents() {
        // Edit buttons
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.onclick = () => {
                const visitorId = btn.dataset.id;
                this.editVisitor(visitorId);
            };
        });

        // Delete buttons
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.onclick = () => {
                const visitorId = btn.dataset.id;
                if (confirm('Are you sure you want to delete this visitor?')) {
                    this.deleteVisitor(visitorId);
                }
            };

            // Backwards-compatible global wrapper used by dynamic loader
            if (typeof window.initVisitorManagement === 'undefined') {
                window.initVisitorManagement = function(container) {
                    if (window.VisitorManagement && typeof window.VisitorManagement.init === 'function') {
                        return window.VisitorManagement.init(container);
                    }
                    console.warn('initVisitorManagement: VisitorManagement.init not available');
                };
            }
        });
    },

    setupTableEventListeners() {
        // Add event listeners to existing table buttons
        document.querySelectorAll('#visitors-table-body .view-visitor-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.viewVisitor(e.currentTarget.dataset.id));
        });
        
        document.querySelectorAll('#visitors-table-body .edit-visitor-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.editVisitor(e.currentTarget.dataset.id));
        });
        
        document.querySelectorAll('#visitors-table-body .checkin-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.checkInVisitor(e.currentTarget.dataset.id));
        });
        
        document.querySelectorAll('#visitors-table-body .checkout-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.checkOutVisitor(e.currentTarget.dataset.id));
        });

        document.querySelectorAll('#visitors-table-body .archive-visitor-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.archiveVisitor(e.currentTarget.dataset.id));
        });

        document.querySelectorAll('#visitors-table-body .print-visitor-btn').forEach(btn => {
              btn.addEventListener('click', (e) => this.printVisitor(e.currentTarget.dataset.id));
        });
    },

    openVisitorModal() {
        const modal = document.getElementById('visitor-modal');
        const title = document.getElementById('modal-title');
        const form = document.getElementById('visitor-form');
        const visitorIdInput = document.getElementById('visitor-id');
        
        if (modal) {
            modal.style.display = 'flex';
            title.textContent = 'Add New Visitor';
            form.reset();
            visitorIdInput.value = '';
            this.isEditMode = false;
            this.currentVisitorId = null;
        }
    },

    closeVisitorModal() {
        const modal = document.getElementById('visitor-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },

    async handleFormSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData();
        const visitorId = document.getElementById('visitor-id').value;
        
        // Collect form data
        formData.append('action', 'save_visitor');
        formData.append('first_name', document.getElementById('first-name').value);
        formData.append('last_name', document.getElementById('last-name').value);
        formData.append('contact_number', document.getElementById('contact-number').value);
        formData.append('company', document.getElementById('company').value);
        formData.append('purpose', document.getElementById('purpose').value);
        formData.append('person_to_visit', document.getElementById('person-to-visit').value);
        formData.append('status', document.getElementById('status').value);
        
        if (visitorId) {
            formData.append('visitor_id', visitorId);
        }

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                this.showMessage(result.message, 'success');
                this.closeVisitorModal();
                this.loadVisitors(); // Reload the table
                // Show QR code after successful registration
                if (!visitorId && result.visitor_id) {
                    this.showQRCode(result.visitor_id);
                }
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error: ' + error.message, 'error');
        }
    },

    async showQRCode(visitorId) {
        // Ensure QRious is available
        await this.ensureScriptLoaded('../Assets/js/qrious.min.js', 'QRious').catch(() => {});
        // Create modal for QR code
        const modal = document.createElement('div');
        modal.style.cssText = `position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; justify-content: center; align-items: center;`;
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `background: white; padding: 30px; border-radius: 8px; max-width: 350px; width: 90%; text-align: center;`;
        modalContent.innerHTML = `<h3>Visitor QR Code</h3><canvas id="visitor-qr-canvas"></canvas><p style="margin-top:10px;">Scan this QR code for visitor identification.</p><button id="close-qr-btn" style="margin-top:15px;">Close</button>`;
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        // Generate QR code
        if (window.QRious) {
        const qr = new QRious({
            element: document.getElementById('visitor-qr-canvas'),
            value: visitorId,
            size: 200
        });
        } else {
            // Fallback: show ID text if library failed to load
            const canvas = document.getElementById('visitor-qr-canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = 260; canvas.height = 260;
            ctx.fillStyle = '#f5f5f5'; ctx.fillRect(0,0,260,260);
            ctx.fillStyle = '#333';
            ctx.font = '16px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('QR library unavailable', 130, 120);
            ctx.fillText('Visitor ID: ' + visitorId, 130, 145);
        }
        document.getElementById('close-qr-btn').onclick = () => modal.remove();
    },

    async editVisitor(visitorId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_visitor&visitor_id=${visitorId}`);
            const result = await response.json();
            
            if (result.success) {
                const visitor = result.data;
                
                // Fill form with visitor data
                document.getElementById('visitor-id').value = visitor.visitor_id;
                document.getElementById('first-name').value = visitor.first_name || '';
                document.getElementById('last-name').value = visitor.last_name || '';
                document.getElementById('contact-number').value = visitor.contact_number;
                document.getElementById('company').value = visitor.company || '';
                document.getElementById('purpose').value = visitor.purpose;
                document.getElementById('person-to-visit').value = visitor.person_to_visit;
                document.getElementById('status').value = visitor.status;
                
                // Show modal in edit mode
                const modal = document.getElementById('visitor-modal');
                const title = document.getElementById('modal-title');
                
                modal.style.display = 'flex';
                title.textContent = 'Edit Visitor';
                this.isEditMode = true;
                this.currentVisitorId = visitorId;
            } else {
                this.showMessage('Error loading visitor: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading visitor: ' + error.message, 'error');
        }
    },

    async deleteVisitor(visitorId) {
        try {
            const formData = new FormData();
            formData.append('action', 'delete_visitor');
            formData.append('visitor_id', visitorId);

            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                this.showMessage(result.message, 'success');
                this.loadVisitors(); // Reload the table
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error: ' + error.message, 'error');
        }
    },

    filterVisitors() {
        if (!this.tableBody) return;
        const searchValue = this.searchInput ? this.searchInput.value.trim().toLowerCase() : '';
        const filtered = this.visitors.filter(visitor => {
            const idMatch = String(visitor.visitor_id || '').toLowerCase().includes(searchValue);
            const nameMatch = (visitor.full_name || '').toLowerCase().includes(searchValue);
            const contactMatch = (visitor.contact_number || '').toLowerCase().includes(searchValue);
            const companyMatch = (visitor.company || '').toLowerCase().includes(searchValue);
            const purposeMatch = (visitor.purpose || '').toLowerCase().includes(searchValue);
            const personMatch = (visitor.person_to_visit || '').toLowerCase().includes(searchValue);
            const statusMatch = (visitor.status || '').toLowerCase().includes(searchValue);
            const queueMatch = String(visitor.queue_number || '').toLowerCase().includes(searchValue);
            return idMatch || nameMatch || contactMatch || companyMatch || purposeMatch || personMatch || statusMatch || queueMatch;
        });
        this.renderFilteredVisitors(filtered);
    },

    filterVisitorsByStatus() {
        if (!this.tableBody) return;
        const statusValue = this.statusFilter ? this.statusFilter.value : '';
        const filtered = statusValue === '' ? this.visitors : this.visitors.filter(visitor => visitor.status === statusValue);
        this.renderFilteredVisitors(filtered);
    },

    renderFilteredVisitors(filteredVisitors) {
        this.tableBody.innerHTML = '';
        filteredVisitors.forEach((visitor, index) => {
            const row = this.tableBody.insertRow();
            const seq = (visitor.sequential_number !== undefined && visitor.sequential_number !== null)
                ? visitor.sequential_number
                : (visitor.visitor_id !== undefined && visitor.visitor_id !== null ? visitor.visitor_id : (index + 1));
            row.innerHTML = `
                <td>${seq}</td>
                <td>${visitor.visitor_id}</td>
                <td>${visitor.full_name}</td>
                <td>${visitor.contact_number}</td>
                <td>${visitor.company || 'N/A'}</td>
                <td>${visitor.purpose}</td>
                <td>${visitor.person_to_visit}</td>
                <td><span class="status ${visitor.status}">${visitor.status.charAt(0).toUpperCase() + visitor.status.slice(1)}</span></td>
                <td>${visitor.check_in_time ? new Date(visitor.check_in_time).toLocaleString() : '-'}</td>
                <td>${visitor.check_out_time ? new Date(visitor.check_out_time).toLocaleString() : '-'}</td>
                <td>${visitor.queue_number || '-'}</td>
                <td>
                    <button class="view-visitor-btn" data-id="${visitor.visitor_id}">View</button>
                    <button class="edit-visitor-btn" data-id="${visitor.visitor_id}">Edit</button>
                    <button class="checkin-btn" data-id="${visitor.visitor_id}" ${visitor.status === 'inside' ? 'disabled' : ''}>Check In</button>
                    <button class="checkout-btn" data-id="${visitor.visitor_id}" ${visitor.status === 'out' ? 'disabled' : ''}>Check Out</button>
                </td>
            `;
        });
        this.setupTableEventListeners();
    },

    formatDate(dateString) {
        if (!dateString) return 'N/A';
        return new Date(dateString).toLocaleDateString();
    },

    showMessage(message, type) {
        // Toast-style inline notification
        this.showToast(message, type);
    },

    showToast(message, type = 'success') {
        try {
            let container = document.getElementById('vm-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'vm-toast-container';
                container.style.cssText = 'position:fixed; top:16px; right:16px; z-index:10001; display:flex; flex-direction:column; gap:8px;';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.style.cssText = 'min-width:260px; max-width:420px; padding:12px 14px; border-radius:8px; color:#0f5132; background:#d1e7dd; border:1px solid #badbcc; box-shadow:0 4px 14px rgba(0,0,0,0.12); font-family:Arial;';
            if (type === 'error') { toast.style.background = '#f8d7da'; toast.style.color = '#842029'; toast.style.borderColor = '#f5c2c7'; }
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-6px)';
                setTimeout(() => toast.remove(), 250);
            }, 2000);
        } catch (_) {
            // Fallback
            try { alert(message); } catch (_) {}
        }
    },

    async viewVisitor(visitorId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_visitor&visitor_id=${visitorId}`);
            const result = await response.json();
            
            if (result.success) {
                const visitor = result.data;
                let detailsHtml = `
                    <div style="padding: 20px;">
                        <h2>Visitor Details</h2>
                        <p><strong>Visitor ID:</strong> ${visitor.visitor_id}</p>
                        <p><strong>Name:</strong> ${visitor.full_name}</p>
                        <p><strong>Contact:</strong> ${visitor.contact_number}</p>
                        <p><strong>Company:</strong> ${visitor.company || 'N/A'}</p>
                        <p><strong>Purpose:</strong> ${visitor.purpose}</p>
                        <p><strong>Person to Visit:</strong> ${visitor.person_to_visit}</p>
                        <p><strong>Status:</strong> <span class="status ${visitor.status}">${visitor.status}</span></p>
                        <p><strong>Check In:</strong> ${visitor.check_in_time ? new Date(visitor.check_in_time).toLocaleString() : 'Not checked in'}</p>
                        <p><strong>Check Out:</strong> ${visitor.check_out_time ? new Date(visitor.check_out_time).toLocaleString() : 'Not checked out'}</p>
                        <p><strong>Queue #:</strong> ${visitor.queue_number || 'N/A'}</p>
                    </div>
                `;
                this.showModal(detailsHtml);
            } else {
                this.showMessage('Error loading visitor details: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error loading visitor details: ' + error.message, 'error');
        }
    },

    async checkInVisitor(visitorId) {
        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=checkin_visitor&visitor_id=${visitorId}`
            });
            const result = await response.json();
            
            if (result.success) {
                this.showMessage(result.message, 'success');
                location.reload(); // Refresh to update the table
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error checking in visitor: ' + error.message, 'error');
        }
    },

    async checkOutVisitor(visitorId) {
        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=checkout_visitor&visitor_id=${visitorId}`
            });
            const result = await response.json();
            
            if (result.success) {
                this.showMessage(result.message, 'success');
                location.reload(); // Refresh to update the table
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error checking out visitor: ' + error.message, 'error');
        }
    },

    async archiveVisitor(visitorId) {
        if (!confirm('Archive this visitor?')) return;
        try {
            const formData = new URLSearchParams();
            formData.append('action', 'archive_visitor');
            formData.append('visitor_id', visitorId);
            const response = await fetch(this.API_ENDPOINT, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: formData.toString() });
            const result = await response.json();
            if (result.success) {
                this.showMessage('Visitor archived', 'success');
                this.loadVisitors();
            } else {
                this.showMessage('Error: ' + result.message, 'error');
            }
        } catch (e) {
            this.showMessage('Error: ' + e.message, 'error');
        }
    },

    async printVisitor(visitorId) {
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=get_visitor&visitor_id=${visitorId}`);
            const j = await res.json();
            if (!j.success) return this.showMessage('Failed to load visitor', 'error');
            const v = j.data;
            const style = `<style>body{font-family:Arial;padding:20px}h2{margin:0 0 10px}.row{display:flex;gap:16px;margin:6px 0}.label{width:200px;color:#555}.value{font-weight:bold}</style>`;
            const row = (l,val)=>`<div class="row"><div class="label">${l}</div><div class="value">${val??'N/A'}</div></div>`;
            const html = `<html><head><title>Visitor #${v.visitor_id}</title>${style}</head><body>
                <h2>Visitor Details</h2>
                ${row('Visitor ID', v.visitor_id)}
                ${row('Name', v.full_name)}
                ${row('Contact', v.contact_number)}
                ${row('Company', v.company)}
                ${row('Purpose', v.purpose)}
                ${row('Person to Visit', v.person_to_visit)}
                ${row('Status', v.status)}
                ${row('Check In', v.check_in_time)}
                ${row('Check Out', v.check_out_time)}
                ${row('Queue #', v.queue_number)}
            </body></html>`;
            const win = window.open('', '_blank');
            if (!win) return;
            win.document.write(html);
            win.document.close();
            win.focus();
            win.print();
        } catch (e) {
            this.showMessage('Print failed: ' + e.message, 'error');
        }
    },

    showModal(content) {
        // Create a simple modal for viewing visitor details
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 10000; display: flex; 
            justify-content: center; align-items: center;
        `;
        
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: #f9fafb; padding: 0; border-radius: 12px; 
            max-width: 1100px; width: 92%; max-height: 85%; overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            transition: transform .15s ease-out, opacity .15s ease-out;
        `;
        
        modalContent.innerHTML = `
            <div style="border-bottom: 1px solid #dee2e6; padding: 16px 20px; background:#fff; border-top-left-radius:12px;border-top-right-radius:12px;">
                <h3 style="margin: 0; font-weight:700; font-size:1.1rem; color:#0d6efd;">Visitor Details</h3>
                <button onclick="this.closest('.modal-overlay').remove()" style="float: right; background: none; border: none; font-size: 24px; cursor: pointer; color:#666;">&times;</button>
            </div>
            <div style="padding: 20px;">${content}</div>
        `;
        
        modal.className = 'modal-overlay';
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        // Prevent outside-click close; modal can be closed via explicit buttons inside
    },

    // Booking flow with authorized visitors verification
    async openBookVisitorModal() {
        const html = `
            <div style=\"padding: 20px; max-width:1000px;\">\n                <div class='modal-title' style='font-weight:700; font-size:1.1rem; color:#0d6efd; margin-bottom:10px;'>Book Visitor</div>\n                <div style=\"display:grid;gap:12px;grid-template-columns:1fr 1fr;\">\n                    <div class='section-title' style='grid-column:span 2; font-weight:600; border-bottom:1px solid #dee2e6; padding-bottom:6px;'>Booking Request</div>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Inmate ID\n                        <input id='bv-inmate-id' type='number' placeholder='Enter Inmate ID' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <div style='grid-column:span 2; text-align:center; color:#666;'>— or —</div>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Inmate Name\n                        <input id='bv-inmate-name' type='text' placeholder='Enter Inmate Name' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <div style='grid-column:span 2; display:flex; gap:8px; margin-top:6px;'>\n                        <button id='bv-search' class='btn-primary' style='background:#0d6efd; color:#fff; border:none; padding:10px 16px; border-radius:8px;'>Find Authorized Visitors</button>\n                    </div>\n                </div>\n                <div id='bv-results' style='margin-top:15px;'></div>\n                <style>@media (max-width:640px){ .modal-overlay .modal-content div[style*=\"grid-template-columns:1fr 1fr\"]{ grid-template-columns:1fr !important; } }</style>\n            </div>`;
        this.showModal(html);

        const btn = document.getElementById('bv-search');
        const doSearch = async () => {
            const id = (document.getElementById('bv-inmate-id').value || '').trim();
            const name = (document.getElementById('bv-inmate-name').value || '').trim();
            const host = document.getElementById('bv-results');
            if (!id && !name) {
                host.innerHTML = `<div style='color:#c00; background:#fff; border:1px solid #f5c2c7; padding:10px; border-radius:8px;'>Please enter an Inmate ID or Inmate Name.</div>`;
                return;
            }
            host.innerHTML = `<div style='color:#0d6efd; background:#fff; border:1px solid #b6d4fe; padding:10px; border-radius:8px;'>Searching...</div>`;
            try {
                const qs = id ? `inmate_id=${encodeURIComponent(id)}` : `inmate_name=${encodeURIComponent(name)}`;
                const res = await fetch(`${this.API_ENDPOINT}?action=authorized_for_inmate&${qs}`);
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                let j;
                try { j = await res.json(); }
                catch (_) { throw new Error('Invalid server response'); }
                if (!j || j.success !== true) {
                    host.innerHTML = `<div style='color:#c00; background:#fff; border:1px solid #f5c2c7; padding:10px; border-radius:8px;'>${(j && j.message) || 'Failed to load authorized visitors.'}</div>`;
                    return;
                }
            const list = j.authorized_visitors || [];
            // Always show inmate info; if no authorized visitors, show a friendly notice
            host.innerHTML = `
                <div style='margin-bottom:8px; background:#fff; border:1px solid #dee2e6; border-radius:8px; padding:12px;'>
                    <div style='font-weight:600; margin-bottom:4px;'>Inmate</div>
                    <div style='display:flex; gap:16px; color:#333;'>
                        <div><strong>ID:</strong> ${j.inmate_id}</div>
                        <div><strong>Name:</strong> ${j.inmate_name || ''}</div>
                    </div>
                </div>
                <div class='section-title' style='font-weight:600; border-bottom:1px solid #dee2e6; padding-bottom:6px; margin:10px 0;'>Authorized Visitors</div>
                ${list.length === 0 ? `
                    <div style='color:#b35c00; background:#fff; border:1px solid #ffe69c; padding:12px; border-radius:8px;'>
                        No authorized visitors found for this inmate. You can add authorized visitors in Inmate Management.
                    </div>
                ` : `
                    <div style='overflow-x:visible; overflow-y:auto; border:1px solid #dee2e6; border-radius:8px; background:#fff;'>
                    <table style='width:100%; border-collapse:collapse; font-size:14px; table-layout:auto;'>
                        <thead style='background:#f8f9fa;'>
                            <tr>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Visitor Name</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Relationship</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Address</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Contact Info</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Date Added</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6; white-space:normal; word-break:break-word;'>Remarks</th>
                                <th style='text-align:left;padding:10px;border-bottom:1px solid #dee2e6;'>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map(v => `
                                <tr>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.full_name}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.relationship}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.address || ''}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.contact_info || ''}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.date_added || ''}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5; white-space:normal; word-break:break-word;'>${v.remarks || ''}</td>
                                    <td style='padding:10px;border-top:1px solid #f1f3f5;'><button class='btn-primary' style='background:#0d6efd; color:#fff; border:none; padding:8px 12px; border-radius:8px;' data-id='${v.id}' data-inmate='${j.inmate_id}' data-rel='${v.relationship}' data-contact='${v.contact_info || ''}' data-address='${v.address || ''}' data-name='${v.full_name}'>Book Visit</button></td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    </div>
                `}`;

            host.querySelectorAll('button.btn-primary').forEach(b => {
                b.onclick = () => this.openVisitDetailsModal(
                    Number(b.getAttribute('data-inmate')),
                    Number(b.getAttribute('data-id')),
                    {
                        name: b.getAttribute('data-name') || '',
                        relationship: b.getAttribute('data-rel') || '',
                        address: b.getAttribute('data-address') || '',
                        contact: b.getAttribute('data-contact') || ''
                    }
                );
            });
            } catch (e) {
                console.error('Authorized visitors lookup failed:', e);
                host.innerHTML = `<div style='color:#c00; background:#fff; border:1px solid #f5c2c7; padding:10px; border-radius:8px;'>${e.message || 'Lookup failed. Please try again.'}</div>`;
            }
        };
        btn.onclick = () => { doSearch(); };
        // Submit on Enter in either field
        const idInput = document.getElementById('bv-inmate-id');
        const nameInput = document.getElementById('bv-inmate-name');
        [idInput, nameInput].forEach(inp => inp && inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } }));
    },

    openVisitDetailsModal(inmateId, authorizedVisitorId, preset) {
        const html = `
            <div style=\"padding:20px; max-width:1000px;\">\n                <div class='modal-title' style='font-weight:700; font-size:1.1rem; color:#0d6efd; margin-bottom:10px;'>Visitor Details</div>\n                <div style=\"display:grid;gap:12px;grid-template-columns:1fr 1fr;\">\n                    <div class='section-title' style='grid-column:span 2; font-weight:600; border-bottom:1px solid #dee2e6; padding-bottom:6px;'>Visitor Information</div>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Full Name\n                        <input id='vi-name' type='text' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff' value='${(preset?.name||'').replace(/'/g, '&#39;')}'>\n                    </label>\n                    <label style='font-weight:600; font-size:14px;'>Valid ID Type\n                        <select id='vi-id-type' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                            <option value='Government ID'>Government ID</option>\n                            <option value='Passport'>Passport</option>\n                            <option value='Driver\\'s License'>Driver's License</option>\n                            <option value='Company ID'>Company ID</option>\n                            <option value='Other'>Other</option>\n                        </select>\n                    </label>\n                    <label style='font-weight:600; font-size:14px;'>Valid ID Number\n                        <input id='vi-id-number' type='text' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <label style='font-weight:600; font-size:14px;'>Relationship\n                        <input id='vi-relationship' type='text' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff' value='${(preset?.relationship||'').replace(/'/g, '&#39;')}'>\n                    </label>\n                    <label style='font-weight:600; font-size:14px;'>Contact Number\n                        <input id='vi-contact' type='text' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff' value='${(preset?.contact||'').replace(/'/g, '&#39;')}'>\n                    </label>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Address\n                        <input id='vi-address' type='text' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff' value='${(preset?.address||'').replace(/'/g, '&#39;')}'>\n                    </label>\n                    <div class='section-title' style='grid-column:span 2; font-weight:600; border-bottom:1px solid #dee2e6; padding-bottom:6px; margin-top:4px;'>Visit Details</div>\n                    <label style='font-weight:600; font-size:14px;'>Date of Visit\n                        <input id='vd-date' type='date' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <label style='font-weight:600; font-size:14px;'>Time of Visit\n                        <input id='vd-time' type='time' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Purpose of Visit\n                        <input id='vd-purpose' type='text' placeholder='Purpose' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'>\n                    </label>\n                    <label style='grid-column:span 2; font-weight:600; font-size:14px;'>Remarks / Notes\n                        <textarea id='vd-remarks' rows='2' style='width:100%; padding:10px; border:1px solid #dee2e6; border-radius:8px; background:#fff'></textarea>\n                    </label>\n                </div>\n                <div style='margin-top:14px; display:flex; gap:10px; justify-content:flex-end;'>\n                    <button id='vd-save' class='btn-primary' style='background:#0d6efd; color:#fff; border:none; padding:10px 16px; border-radius:8px;'>Save Booking</button>\n                    <button id='vd-cancel' class='btn-secondary' style='background:#e9ecef; color:#333; border:none; padding:10px 16px; border-radius:8px;'>Cancel</button>\n                </div>\n                <style>@media (max-width:640px){ .modal-overlay .modal-content div[style*=\"grid-template-columns:1fr 1fr\"]{ grid-template-columns:1fr !important; } }</style>\n            </div>`;
        this.showModal(html);
        document.getElementById('vd-cancel').onclick = () => document.querySelector('.modal-overlay')?.remove();
        document.getElementById('vd-save').onclick = async () => {
            const date = document.getElementById('vd-date').value;
            const time = document.getElementById('vd-time').value;
            const purpose = document.getElementById('vd-purpose').value;
            const remarks = document.getElementById('vd-remarks').value;
            const idType = document.getElementById('vi-id-type').value;
            const idNumber = document.getElementById('vi-id-number').value;
            const contact = document.getElementById('vi-contact').value;
            const address = document.getElementById('vi-address').value;
            const name = document.getElementById('vi-name').value;
            const relationship = document.getElementById('vi-relationship').value;
            const body = new URLSearchParams({
                action: 'book_visit',
                inmate_id: String(inmateId),
                authorized_visitor_id: String(authorizedVisitorId),
                visit_date: date,
                visit_time: time,
                purpose,
                remarks,
                id_type: idType,
                id_number: idNumber,
                contact,
                address
                ,
                // pass name and relationship so server can create authorized visitor if needed
                name: name,
                relationship: relationship
            });
            const res = await fetch(this.API_ENDPOINT, { method: 'POST', headers: { 'Content-Type':'application/x-www-form-urlencoded' }, body: body.toString() });
            const j = await res.json();
            if (j.success) {
                const slip = `
                    <div style='padding:16px; font-family:Arial;'>
                        <div style='display:flex; justify-content:space-between; align-items:center;'>
                            <h3 style='margin:0 0 10px;'>Visit Booking Confirmation</h3>
                            <button id='exit-confirmation' style='background:none; border:none; font-size:20px; cursor:pointer;' title='Exit'>&times;</button>
                        </div>
                        <div><strong>Visitor:</strong> ${name}</div>
                        <div><strong>Relationship:</strong> ${relationship}</div>
                        <div><strong>Inmate ID:</strong> ${inmateId}</div>
                        <div><strong>Date:</strong> ${date}</div>
                        <div><strong>Time:</strong> ${time || '-'} </div>
                        <div><strong>Purpose:</strong> ${purpose || '-'} </div>
                        <div><strong>Notes:</strong> ${remarks || '-'} </div>
                        <div style='margin-top:10px;'>✅ Visit booked successfully.</div>
                        <div style='margin-top:12px;'>
                            <button id='print-slip' class='btn-primary'>Print Visit Slip</button>
                        </div>
                    </div>`;
                document.querySelector('.modal-overlay .modal-content')?.remove();
                const wrapper = document.querySelector('.modal-overlay');
                if (wrapper) { wrapper.innerHTML = `<div class='modal-content'>${slip}</div>`; }
                const btn = document.getElementById('print-slip');
                if (btn) btn.onclick = () => {
                    const w = window.open('', '_blank');
                    if (!w) return;
                    w.document.write(`<html><head><title>Visit Slip</title></head><body>${slip}</body></html>`);
                    w.document.close();
                    w.focus();
                    w.print();
                };
                const exitBtn = document.getElementById('exit-confirmation');
                if (exitBtn) exitBtn.onclick = () => document.querySelector('.modal-overlay')?.remove();
                this.loadVisitors();
                // Show visual success feedback and auto-close the confirmation shortly after
                this.showToast('Visitor has been booked successfully.', 'success');
                setTimeout(() => {
                    const overlay = document.querySelector('.modal-overlay');
                    if (overlay) overlay.remove();
                }, 1500);
            } else {
                this.showMessage(j.message || 'Failed to book visit', 'error');
            }
        };
    },

    async openQrScanModal() {
        // Ensure html5-qrcode is available
        await this.ensureScriptLoaded('../Assets/js/html5-qrcode.min.js', 'Html5Qrcode').catch(() => {});
        // Create modal for QR scanning
        const modal = document.createElement('div');
        modal.style.cssText = `position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; justify-content: center; align-items: center;`;
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `background: white; padding: 30px; border-radius: 8px; max-width: 350px; width: 90%; text-align: center; position: relative;`;
        modalContent.innerHTML = `<h3>Scan Visitor QR Code</h3><div id="qr-reader" style="width: 250px; margin: 0 auto;"></div><div id="qr-result" style="margin-top: 15px;"></div><button id="close-qrscan-btn" style="margin-top:15px;">Close</button>`;
        // Add a top-right close (X) button
        const xBtn = document.createElement('button');
        xBtn.textContent = '×';
        xBtn.style.cssText = 'position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 24px; cursor: pointer;';
        modalContent.appendChild(xBtn);
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        // Start QR scanner
        if (!window.Html5Qrcode) {
            document.getElementById('qr-result').textContent = 'Scanner library failed to load.';
            const closeBtn = document.getElementById('close-qrscan-btn');
            closeBtn.onclick = () => modal.remove();
            return;
        }
        const qrReader = new Html5Qrcode("qr-reader");
        qrReader.start({ facingMode: "environment" }, { fps: 10, qrbox: 200 },
            (decodedText) => {
                qrReader.stop();
                document.getElementById('qr-result').textContent = 'Checking visitor...';
                this.validateVisitorQr(decodedText, modal);
            },
            (errorMessage) => {
                // Ignore scan errors
            }
        );
        // Fix: Both close buttons and outside click stop scanner and remove modal
        function closeModal() {
            qrReader.stop().then(() => {
                modal.remove();
            }).catch(() => {
                modal.remove();
            });
        }
        document.getElementById('close-qrscan-btn').onclick = closeModal;
        xBtn.onclick = closeModal;
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    },

    async validateVisitorQr(visitorId, modal) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_visitor&visitor_id=${visitorId}`);
            const result = await response.json();
            if (result.success && result.data) {
                document.getElementById('qr-result').innerHTML = `<span style='color:green;'>Visitor Registered:</span> <br>ID: ${result.data.visitor_id}<br>Name: ${result.data.full_name}`;
            } else {
                document.getElementById('qr-result').innerHTML = `<span style='color:red;'>Visitor not found or not registered.</span>`;
            }
        } catch (error) {
            document.getElementById('qr-result').innerHTML = `<span style='color:red;'>Error checking visitor.</span>`;
        }
    },
};
