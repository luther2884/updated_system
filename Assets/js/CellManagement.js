window.CellManagement = {
    init(container) {
        console.log("CellManagement initialized");

        // Wait for DOM elements to be available
        setTimeout(() => {
            try {
                this.initializeElements();
                this.setupEventListeners();

                // Responsive setup
                try { this.computeResponsiveLayout(); } catch (e) { console.warn('computeResponsiveLayout init error', e); }
                this._resizeHandler = () => this.computeResponsiveLayout();
                window.addEventListener('resize', this._resizeHandler);

                this.loadCells();
                console.log("✅ CellManagement fully initialized");
            } catch (error) {
                console.error("❌ CellManagement initialization error:", error);
            }
        }, 100);
    },

    // Grid and pagination properties
    currentPage: 1,
    allCells: [],
    filteredCells: [],

    computeResponsiveLayout() {
        // Adjust cellsPerPage based on available width for the grid
        try {
            const width = window.innerWidth || document.documentElement.clientWidth;
            if (width < 600) this.cellsPerPage = 4;
            else if (width < 900) this.cellsPerPage = 6;
            else this.cellsPerPage = 8;
            // Re-render grid if already loaded
            if (Array.isArray(this.filteredCells) && this.filteredCells.length) {
                this.renderGrid();
                this.updatePagination();
            }
        } catch (e) {
            console.warn('computeResponsiveLayout error', e);
        }
    },

    initializeElements() {
        // Grid elements
        this.cellsGrid = document.getElementById('cellsGrid');
        // Table body for legacy table rendering
        this.tableBody = document.querySelector('#cellsTable tbody') || document.getElementById('cellsTableBody') || null;
        this.paginationControls = document.getElementById('paginationControls');
        this.prevPageBtn = document.getElementById('prevPageBtn');
        this.nextPageBtn = document.getElementById('nextPageBtn');
        this.pageInfo = document.getElementById('pageInfo');
        
        // Original elements
        this.addCellBtn = document.getElementById('add-cell-btn');
        this.cellModal = document.getElementById('cell-modal');
        this.modalTitle = document.getElementById('modal-title');
        // Close buttons in each modal
        this.cellModalCloseBtn = this.cellModal ? this.cellModal.querySelector('.close-btn') : null;
        this.cellDetailsModal = document.getElementById('cell-details-modal');
        this.cellDetailsCloseBtn = this.cellDetailsModal ? this.cellDetailsModal.querySelector('.close-btn') : null;
        this.assignDetaineeModal = document.getElementById('assign-detainee-modal');
        this.assignModalCloseBtn = this.assignDetaineeModal ? this.assignDetaineeModal.querySelector('.close-btn') : null;
        this.cellForm = document.getElementById('cell-form');
        this.searchInput = document.getElementById('search-input');
        this.cellTypeFilter = document.getElementById('cell-type-filter');
        this.statusFilter = document.getElementById('status-filter');
        this.saveCellBtn = document.getElementById('save-cell-btn');
        
        // Cell details modal elements (already set above)
        this.assignDetaineeBtn = document.getElementById('assign-detainee-btn');
        this.detaineeSearch = document.getElementById('detainee-search');
        this.detaineeResults = document.getElementById('detainee-results');
        this.selectedDetainee = document.getElementById('selected-detainee');
        this.assignCancelBtn = document.getElementById('assign-cancel-btn');
        this.assignActionBtn = document.getElementById('assign-action-btn');
        this.detaineesList = document.getElementById('detainees-list');
        
        this.currentCellId = null;
        this.selectedInmateId = null;
        this.selectedInmateName = null;
    },

    setupEventListeners() {
        this.API_ENDPOINT = "../CellManagement/api.php";
        this.cells = [];
        this.currentCellId = null;
        this.isEditMode = false;

        if (this.addCellBtn) {
            this.addCellBtn.addEventListener('click', () => this.openAddModal());
        }

        if (this.cellModalCloseBtn) {
            this.cellModalCloseBtn.addEventListener('click', () => this.closeModal());
        }
        if (this.cellDetailsCloseBtn) {
            this.cellDetailsCloseBtn.addEventListener('click', () => this.closeSpecificModal(this.cellDetailsModal));
        }
        if (this.assignModalCloseBtn) {
            this.assignModalCloseBtn.addEventListener('click', () => this.closeSpecificModal(this.assignDetaineeModal));
        }

        if (this.cellForm) {
            this.cellForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }

        if (this.searchInput) {
            this.searchInput.addEventListener('input', () => this.filterCells());
        }

        if (this.cellTypeFilter) {
            this.cellTypeFilter.addEventListener('change', () => this.filterCells());
        }

        if (this.statusFilter) {
            this.statusFilter.addEventListener('change', () => this.filterCells());
        }

        // Add capacity validation on input
        const capacityInput = document.getElementById('capacity');
        if (capacityInput) {
            capacityInput.addEventListener('input', () => this.validateCapacityInput());
        }

        // Grid event listeners
        if (this.prevPageBtn) {
            this.prevPageBtn.addEventListener('click', () => this.previousPage());
        }

        if (this.nextPageBtn) {
            this.nextPageBtn.addEventListener('click', () => this.nextPage());
        }

        // Cell details modal event listeners
        if (this.assignDetaineeBtn) {
            this.assignDetaineeBtn.addEventListener('click', () => this.openAssignDetaineeModal());
        }

        if (this.detaineeSearch) {
            this.detaineeSearch.addEventListener('input', () => this.searchDetainees());
        }

        if (this.assignCancelBtn) {
            this.assignCancelBtn.addEventListener('click', () => this.closeSpecificModal(this.assignDetaineeModal));
        }
        if (this.assignActionBtn) {
            this.assignActionBtn.addEventListener('click', () => this.assignDetainee());
        }

        // Prevent closing when clicking outside any modal; only explicit close buttons should close
    },

    async loadCells() {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=cells`);
            const result = await response.json();
            
            if (result.success) {
                this.allCells = result.data;
                this.filteredCells = [...this.allCells];
                this.renderGrid();
                this.updatePagination();
            } else {
                this.showMessage('Error loading cells: ' + result.message);
            }
        } catch (error) {
            console.error('Error loading cells:', error);
            this.showMessage('Error loading cells: ' + error.message);
        }
    },

    renderCells() {
        if (!this.tableBody) return;
        this.tableBody.innerHTML = '';
        this.cells.forEach((cell) => {
            const row = this.tableBody.insertRow();
            row.innerHTML = `
                <td colspan="9" style="padding:0; border:none;">
                    <div class="cell-card" style="display:flex; gap:16px; align-items:flex-start; padding:12px; border:1px solid #e5e5e5; border-radius:10px; margin:6px 0; background:#fff;">
                        <div style="min-width:56px; height:56px; border-radius:8px; background:#eef8ff; display:flex; align-items:center; justify-content:center; font-weight:bold; color:#2c3e50;">${cell.cell_number}</div>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; gap:12px;">
                                <div style="font-weight:600; font-size:15px;">${cell.cell_type} • ${cell.gender}</div>
                                <div><span class="status ${cell.status.toLowerCase().replace(' ', '-')}">${cell.status}</span></div>
                            </div>
                            <div style="display:grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap:8px; margin-top:6px; font-size:12px; color:#555;">
                                <div><strong>Capacity:</strong> ${cell.capacity}</div>
                                <div><strong>Occupancy:</strong> ${cell.actual_occupancy}/${cell.capacity}</div>
                                <div><strong>Condition:</strong> ${cell.cell_condition}</div>
                                <div><strong>Cell ID:</strong> ${cell.cell_id}</div>
                            </div>
                            <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                <button class="view-cell-btn" data-id="${cell.cell_id}">View</button>
                                <button class="edit-cell-btn" data-id="${cell.cell_id}">Edit</button>
                                <button class="assign-inmate-btn" data-id="${cell.cell_id}">Assign</button>
                                <button class="archive-cell-btn" data-id="${cell.cell_id}">Archive</button>
                                <button class="print-cell-btn" data-id="${cell.cell_id}">Print PDF</button>
                            </div>
                        </div>
                    </div>
                </td>`;
        });
        this.attachTableEventListeners();
    },

    attachTableEventListeners() {
        if (!this.tableBody) return;

        this.tableBody.querySelectorAll('.view-cell-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewCell(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.edit-cell-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.editCell(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.assign-inmate-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.assignInmate(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.archive-cell-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.archiveCell(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.print-cell-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.printCell(e.currentTarget.dataset.id));
        });
    },

    async viewCell(cellId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_cell&cell_id=${cellId}`);
            const result = await response.json();
            
            if (result.success) {
                const cell = result.data;
                let detailsHtml = `
                    <div style="padding: 20px;">
                        <h2>Cell Details</h2>
                        <p><strong>Cell ID:</strong> ${cell.cell_id}</p>
                        <p><strong>Cell Number:</strong> ${cell.cell_number}</p>
                        <p><strong>Type:</strong> ${cell.cell_type}</p>
                        <p><strong>Capacity:</strong> ${cell.capacity}</p>
                        <p><strong>Current Occupancy:</strong> ${cell.current_occupancy}</p>
                        <p><strong>Gender:</strong> ${cell.gender}</p>
                        <p><strong>Status:</strong> <span class="status ${cell.status.toLowerCase()}">${cell.status}</span></p>
                        <p><strong>Condition:</strong> ${cell.cell_condition}</p>
                    </div>
                `;
                this.showModal(detailsHtml);
            } else {
                this.showMessage('Error loading cell details: ' + result.message);
            }
        } catch (error) {
            this.showMessage('Error loading cell details: ' + error.message);
        }
    },

    async editCell(cellId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_cell&cell_id=${cellId}`);
        const result = await response.json();
        
        if (result.success) {
          const cell = result.data;
          
          // Fill form with cell data
                document.getElementById('cell-id').value = cell.cell_id;
                document.getElementById('cell-number').value = cell.cell_number;
                document.getElementById('cell-type').value = cell.cell_type;
                document.getElementById('capacity').value = cell.capacity;
                document.getElementById('gender').value = cell.gender;
                document.getElementById('status').value = cell.status;
                document.getElementById('cell-condition').value = cell.cell_condition;
          
          // Show modal in edit mode
                this.modalTitle.textContent = 'Edit Cell';
                this.cellModal.style.display = 'flex';
                this.isEditMode = true;
                this.currentCellId = cellId;
        } else {
                this.showMessage('Error loading cell: ' + result.message);
        }
      } catch (error) {
            this.showMessage('Error loading cell: ' + error.message);
        }
    },

    assignInmate(cellId) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = `
            <h3>Assign Inmate to Cell</h3>
            <div style="margin:8px 0;">Cell ID: <strong>${cellId}</strong></div>
            <label>Select Inmate ID</label>
            <input id="assign-inmate-id" type="number" placeholder="Enter inmate ID" style="width:100%; padding:8px; margin:6px 0;">
            <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:10px;">
                <button id="assign-cancel">Cancel</button>
                <button id="assign-confirm">Assign</button>
            </div>
        `;
        this.showModal(wrapper.outerHTML);
        const overlay = document.querySelector('.modal-overlay');
        if (!overlay) return;
        overlay.querySelector('#assign-cancel').onclick = () => overlay.remove();
        overlay.querySelector('#assign-confirm').onclick = async () => {
            const inmateId = parseInt(overlay.querySelector('#assign-inmate-id').value, 10);
            if (!inmateId) { this.showMessage('Please enter a valid inmate ID', 'error'); return; }
            try {
                const fd = new FormData();
                fd.append('action', 'assign_inmate');
                fd.append('cell_id', cellId);
                fd.append('inmate_id', inmateId);
                const res = await fetch(this.API_ENDPOINT, { method: 'POST', body: fd });
                const j = await res.json();
                this.showMessage(j.message || (j.success ? 'Assigned' : 'Failed'), j.success ? 'success' : 'error');
                if (j.success) { overlay.remove(); this.loadCells(); }
            } catch (e) {
                this.showMessage('Error assigning inmate: ' + e.message, 'error');
            }
        };
    },

    async archiveCell(cellId) {
        if (!confirm('Archive this cell?')) return;
        try {
            const fd = new FormData();
            fd.append('action', 'archive_cell');
            fd.append('cell_id', cellId);
            const res = await fetch(this.API_ENDPOINT, { method: 'POST', body: fd });
            const j = await res.json();
            this.showMessage(j.message || (j.success ? 'Archived' : 'Failed'), j.success ? 'success' : 'error');
            if (j.success) this.loadCells();
        } catch (e) {
            this.showMessage('Error archiving cell: ' + e.message, 'error');
        }
    },

    async printCell(cellId) {
        try {
            const res = await fetch(`${this.API_ENDPOINT}?action=get_cell&cell_id=${cellId}`);
            const j = await res.json();
            if (!j.success) return this.showMessage('Failed to load cell', 'error');
            const c = j.data;
            const style = `<style>body{font-family:Arial;padding:20px}h2{margin:0 0 10px}.row{display:flex;gap:16px;margin:6px 0}.label{width:200px;color:#555}.value{font-weight:bold}</style>`;
            const row = (l,v)=>`<div class="row"><div class="label">${l}</div><div class="value">${v??'N/A'}</div></div>`;
            const html = `<html><head><title>Cell #${c.cell_number}</title>${style}</head><body>
                <h2>Cell Details</h2>
                ${row('Cell ID', c.cell_id)}
                ${row('Cell Number', c.cell_number)}
                ${row('Type', c.cell_type)}
                ${row('Capacity', c.capacity)}
                ${row('Current Occupancy', c.current_occupancy)}
                ${row('Gender', c.gender)}
                ${row('Status', c.status)}
                ${row('Condition', c.cell_condition)}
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

    openAddModal() {
        this.modalTitle.textContent = 'Add New Cell';
        this.cellForm.reset();
        document.getElementById('cell-id').value = '';
        this.isEditMode = false;
        this.currentCellId = null;
        this.cellModal.style.display = 'flex';
    },

    closeModal() {
        this.cellModal.style.display = 'none';
    },

    validateCapacityInput() {
        const capacityInput = document.getElementById('capacity');
        if (!capacityInput) return;
        
        const capacity = parseInt(capacityInput.value);
        const capacityContainer = capacityInput.parentElement;
        
        // Remove existing validation message
        const existingMessage = capacityContainer.querySelector('.validation-message');
        if (existingMessage) {
            existingMessage.remove();
        }
        
        // Remove error styling
        capacityInput.style.borderColor = '';
        
        // Validate range - check for NaN and valid range
        if (capacityInput.value && (isNaN(capacity) || capacity < 1 || capacity > 100)) {
            capacityInput.style.borderColor = '#e74c3c';
            
            const message = document.createElement('div');
            message.className = 'validation-message';
            message.style.cssText = 'color: #e74c3c; font-size: 0.8em; margin-top: 4px;';
            message.textContent = 'Capacity must be between 1 and 100.';
            capacityContainer.appendChild(message);
        }
    },

    async handleFormSubmit(e) {
        e.preventDefault();
        
        // Get form values
        const capacity = parseInt(document.getElementById('capacity').value);
        const gender = document.getElementById('gender').value;
        
        // Validate capacity range - check for NaN and valid range
        if (isNaN(capacity) || capacity < 1 || capacity > 100) {
            this.showMessage('Capacity must be between 1 and 100.', 'error');
            return;
        }
        
        // Validate gender - only allow Male or Female
        if (!['Male', 'Female'].includes(gender)) {
            this.showMessage('Gender must be either Male or Female.', 'error');
            return;
        }
        
        const formData = new FormData(this.cellForm);
        formData.append('action', 'save_cell');
        
        if (this.currentCellId) {
            formData.append('cell_id', this.currentCellId);
        }

      try {
            const response = await fetch(this.API_ENDPOINT, {
          method: 'POST',
          body: formData
        });

        const result = await response.json();
        
        if (result.success) {
                this.showMessage(result.message, 'success');
                this.closeModal();
                this.loadCells();
        } else {
                this.showMessage(result.message, 'error');
        }
      } catch (error) {
            this.showMessage('Error saving cell: ' + error.message, 'error');
        }
    },

    filterCells() {
        if (!this.tableBody) return;
        const searchValue = this.searchInput ? this.searchInput.value.trim().toLowerCase() : '';
        const typeValue = this.cellTypeFilter ? this.cellTypeFilter.value : '';
        const statusValue = this.statusFilter ? this.statusFilter.value : '';

        // Filter cells array
        const filteredCells = this.cells.filter(cell => {
            const matchesSearch = searchValue === '' || (cell.cell_number && cell.cell_number.toLowerCase().includes(searchValue)) || (cell.cell_type && cell.cell_type.toLowerCase().includes(searchValue));
            const matchesType = typeValue === '' || cell.cell_type === typeValue;
            const matchesStatus = statusValue === '' || cell.status === statusValue;
            return matchesSearch && matchesType && matchesStatus;
        });

        // Render filtered cells
        this.tableBody.innerHTML = '';
        filteredCells.forEach((cell, index) => {
            const row = this.tableBody.insertRow();
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${cell.cell_number || '<span style="color:red">N/A</span>'}</td>
                <td>${cell.cell_type || '<span style="color:red">N/A</span>'}</td>
                <td>${cell.capacity}</td>
                <td>
                    <span class="occupancy ${cell.actual_occupancy >= cell.capacity ? 'full' : 'available'}">
                        ${cell.actual_occupancy}/${cell.capacity}
                    </span>
                </td>
                <td>${cell.gender}</td>
                <td><span class="status ${cell.status.toLowerCase().replace(' ', '-')}">${cell.status}</span></td>
                <td>${cell.cell_condition}</td>
                <td>
                    <button class="view-cell-btn" data-id="${cell.cell_id}">View</button>
                    <button class="edit-cell-btn" data-id="${cell.cell_id}">Edit</button>
                    <button class="assign-inmate-btn" data-id="${cell.cell_id}">Assign</button>
                </td>
            `;
        });
        this.attachTableEventListeners();
    },

    showMessage(message, type = 'info') {
        // Create a styled notification
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed; top: 20px; right: 20px; z-index: 10001;
            padding: 15px 20px; border-radius: 4px; color: white;
            font-weight: 500; max-width: 400px; word-wrap: break-word;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transform: translateX(100%); transition: transform 0.3s ease;
        `;
        
        // Set background color based on type
        switch(type) {
            case 'success':
                notification.style.background = '#27ae60';
                break;
            case 'error':
                notification.style.background = '#e74c3c';
                break;
            case 'warning':
                notification.style.background = '#f39c12';
                break;
            default:
                notification.style.background = '#3498db';
        }
        
        notification.textContent = message;
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 5000);
        
        // Click to dismiss
        notification.addEventListener('click', () => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        });
    },

    showModal(content) {
        // Create a simple modal for viewing cell details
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
            <div style="border-bottom: 1px solid #eee; padding: 15px 20px;">
                <h3 style="margin: 0;">Cell Details</h3>
                <button onclick="this.closest('.modal-overlay').remove()" style="float: right; background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 20px;">${content}</div>
        `;
        
        modal.className = 'modal-overlay';
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
  },

    // New Grid Methods
    renderGrid() {
        if (!this.cellsGrid) return;

        const startIndex = (this.currentPage - 1) * this.cellsPerPage;
        const endIndex = startIndex + this.cellsPerPage;
        const cellsToShow = this.filteredCells.slice(startIndex, endIndex);

        this.cellsGrid.innerHTML = cellsToShow.map(cell => this.createCellBox(cell)).join('');
        
        // Add click listeners to cell boxes
        this.cellsGrid.querySelectorAll('.cell-box').forEach(box => {
            box.addEventListener('click', (e) => {
                const cellId = e.currentTarget.dataset.cellId;
                this.showCellDetails(cellId);
            });
        });
    },

    createCellBox(cell) {
        const occupancyPercentage = (cell.actual_occupancy / cell.capacity) * 100;
        const statusClass = cell.status.toLowerCase().replace(' ', '-');
        
        return `
            <div class="cell-box ${statusClass}" data-cell-id="${cell.cell_id}">
                <div class="cell-header">
                    <div class="cell-number">${cell.cell_number}</div>
                    <div class="cell-status ${statusClass}">${cell.status}</div>
                </div>
                
                <div class="cell-info">
                    <div class="cell-info-item">
                        <span class="cell-info-label">Type:</span>
                        <span class="cell-info-value">${cell.cell_type}</span>
                    </div>
                    <div class="cell-info-item">
                        <span class="cell-info-label">Gender:</span>
                        <span class="cell-info-value">${cell.gender}</span>
                    </div>
                    <div class="cell-info-item">
                        <span class="cell-info-label">Condition:</span>
                        <span class="cell-info-value">${cell.cell_condition}</span>
                    </div>
                </div>
                
                <div class="cell-occupancy">
                    <div class="occupancy-bar">
                        <div class="occupancy-fill ${cell.actual_occupancy >= cell.capacity ? 'full' : 'available'}" 
                             style="width: ${occupancyPercentage}%"></div>
                    </div>
                    <div class="occupancy-text">${cell.actual_occupancy}/${cell.capacity}</div>
                </div>
                
                <div class="cell-actions">
                    <button class="remove-cell-btn" data-cell-id="${cell.cell_id}" onclick="event.stopPropagation(); CellManagement.removeCell(${cell.cell_id})">
                        <i class="fa-solid fa-trash"></i> Remove Cell
                    </button>
                </div>
            </div>
        `;
    },

    showCellDetails(cellId) {
        const cell = this.allCells.find(c => c.cell_id == cellId);
        if (!cell) return;

        // Populate cell details
        document.getElementById('detail-cell-number').textContent = cell.cell_number;
        document.getElementById('detail-cell-type').textContent = cell.cell_type;
        document.getElementById('detail-gender').textContent = cell.gender;
        document.getElementById('detail-capacity').textContent = cell.capacity;
        document.getElementById('detail-occupancy').textContent = `${cell.actual_occupancy}/${cell.capacity}`;
        document.getElementById('detail-status').textContent = cell.status;
        document.getElementById('detail-condition').textContent = cell.cell_condition;

        this.currentCellId = cellId;
        this.loadCellDetainees(cellId);
        this.openModal(this.cellDetailsModal);
    },

    async loadCellDetainees(cellId) {
        try {
            // This would need to be implemented in the API
            const response = await fetch(`${this.API_ENDPOINT}?action=get_cell_detainees&cell_id=${cellId}`);
            const data = await response.json();
            
            if (data.success) {
                this.renderDetaineesList(data.detainees || []);
            } else {
                this.renderDetaineesList([]);
            }
        } catch (error) {
            console.error('Error loading detainees:', error);
            this.renderDetaineesList([]);
        }
    },

    renderDetaineesList(detainees) {
        if (!this.detaineesList) return;

        if (detainees.length === 0) {
            this.detaineesList.innerHTML = '<div class="no-detainees">No detainees assigned to this cell.</div>';
            return;
        }

        this.detaineesList.innerHTML = detainees.map(detainee => `
            <div class="detainee-item">
                <div class="detainee-info">
                    <div class="detainee-name">${detainee.full_name}</div>
                    <div class="detainee-id">Inmate ID: ${detainee.inmate_id}</div>
                </div>
                <div class="detainee-actions">
                    <button class="transfer-btn" onclick="CellManagement.showTransferModal(${detainee.inmate_id}, '${detainee.full_name}', '${detainee.gender || 'Male'}')">
                        Transfer
                    </button>
                <button class="unassign-btn" onclick="CellManagement.unassignDetainee(${detainee.inmate_id})">
                    Unassign
                </button>
                </div>
            </div>
        `).join('');
    },

    openAssignDetaineeModal() {
        this.detaineeSearch.value = '';
        this.detaineeResults.innerHTML = '';
        this.selectedDetainee.style.display = 'none';
        this.selectedInmateId = null;
        this.selectedInmateName = null;
        if (this.assignActionBtn) this.assignActionBtn.disabled = true;
        this.openModal(this.assignDetaineeModal);
    },

    async searchDetainees() {
        const searchTerm = this.detaineeSearch.value.trim();
        // Allow single-digit numeric searches (e.g., inmate ID "5")
        const isNumeric = /^\d+$/.test(searchTerm);
        if (searchTerm.length < 2 && !isNumeric) {
            this.detaineeResults.innerHTML = '';
            return;
        }

        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=search_detainees&search=${encodeURIComponent(searchTerm)}`);
            const data = await response.json();
            
            if (data.success) {
                this.renderDetaineeResults(data.detainees || []);
            }
        } catch (error) {
            console.error('Error searching detainees:', error);
        }
    },

    renderDetaineeResults(detainees) {
        if (!this.detaineeResults) return;

        if (detainees.length === 0) {
            this.detaineeResults.innerHTML = '<div class="no-results">No inmates found.</div>';
            return;
        }

        this.detaineeResults.innerHTML = detainees.map(detainee => {
            const safeName = (detainee.full_name || '').replace(/"/g, '&quot;').replace(/'/g, "&#39;");
            const assigned = detainee.cell_id && Number(detainee.cell_id) > 0;
            return `
            <div class="detainee-result-item ${assigned ? 'assigned' : ''}" onclick="${assigned ? '' : `CellManagement.selectDetainee(${detainee.inmate_id}, '${safeName}')`}">
                <div class="detainee-name">${safeName}</div>
                <div class="detainee-id">Inmate ID: ${detainee.inmate_id}${assigned ? ' • Already in a cell' : ''}</div>
            </div>`;
        }).join('');
    },

    selectDetainee(inmateId, inmateName) {
        this.selectedInmateId = inmateId;
        this.selectedInmateName = inmateName;
        document.getElementById('selected-detainee-info').innerHTML = `
            <div class="detainee-name">${inmateName}</div>
            <div class="detainee-id">Inmate ID: ${inmateId}</div>
        `;
        this.selectedDetainee.style.display = 'block';
        if (this.assignActionBtn) this.assignActionBtn.disabled = false;
    },

    async assignDetainee() {
        if (!this.selectedInmateId || !this.currentCellId) return;

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=assign_inmate&cell_id=${this.currentCellId}&inmate_id=${this.selectedInmateId}`
            });

            const data = await response.json();
            
            if (data.success) {
                // Update occupancy and detainee list in-place
                if (typeof data.occupancy !== 'undefined' && typeof data.capacity !== 'undefined') {
                    document.getElementById('detail-occupancy').textContent = `${data.occupancy}/${data.capacity}`;
                }
                if (Array.isArray(data.detainees)) {
                    this.renderDetaineesList(data.detainees);
                }
                
                // Show success notification
                const inmateName = this.selectedInmateName || `Inmate ID ${this.selectedInmateId}`;
                this.showMessage(`✅ ${inmateName} has been successfully assigned to the cell.`, 'success');
                
                this.closeSpecificModal(this.assignDetaineeModal);
                // Also refresh grid numbers quietly
                this.loadCells();
            } else {
                this.detaineeResults.innerHTML = `<div class="no-results">${data.message || 'Invalid detainee ID.'}</div>`;
            }
        } catch (error) {
            console.error('Error assigning detainee:', error);
            this.detaineeResults.innerHTML = '<div class="no-results">Error assigning detainee</div>';
        }
    },

    async unassignDetainee(inmateId) {
        if (!confirm('Are you sure you want to unassign this detainee?')) return;

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=unassign_inmate&inmate_id=${inmateId}`
            });

            const data = await response.json();
            
            if (data.success) {
                this.showMessage('Detainee unassigned successfully!', 'success');
                this.loadCellDetainees(this.currentCellId); // Refresh detainees list
                this.loadCells(); // Refresh the grid
            } else {
                this.showMessage('Error: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error unassigning detainee:', error);
            this.showMessage('Error unassigning detainee', 'error');
        }
    },

    async removeCell(cellId) {
        const cell = this.allCells.find(c => c.cell_id == cellId);
        if (!cell) return;

        // Check if cell has inmates
        if (cell.actual_occupancy > 0) {
            this.showMessage('All inmates should be transferred first before removing this cell.', 'error');
            return;
        }

        // Show confirmation modal
        this.showDeleteConfirmation(cellId, cell.cell_number);
    },

    showDeleteConfirmation(cellId, cellNumber) {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 10000; display: flex; 
            justify-content: center; align-items: center;
        `;
        
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white; padding: 30px; border-radius: 8px; 
            max-width: 400px; width: 90%; text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        `;
        
        modalContent.innerHTML = `
            <div style="margin-bottom: 20px;">
                <i class="fa-solid fa-exclamation-triangle" style="font-size: 48px; color: #f39c12; margin-bottom: 15px;"></i>
                <h3 style="margin: 0 0 10px; color: #2c3e50;">Confirm Cell Deletion</h3>
                <p style="margin: 0; color: #666;">Are you sure you want to delete cell <strong>${cellNumber}</strong>?</p>
            </div>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button id="cancel-delete" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Cancel
                </button>
                <button id="confirm-delete" style="padding: 10px 20px; background: #e74c3c; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Delete Cell
                </button>
            </div>
        `;
        
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        // Event listeners
        modal.querySelector('#cancel-delete').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('#confirm-delete').addEventListener('click', () => {
            this.confirmDeleteCell(cellId);
            modal.remove();
        });
        
        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    },

    async confirmDeleteCell(cellId) {
        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_cell&cell_id=${cellId}`
            });

            const data = await response.json();
            
            if (data.success) {
                this.showMessage('Cell deleted successfully!', 'success');
                this.loadCells(); // Refresh the grid
            } else {
                this.showMessage(data.message || 'Error deleting cell', 'error');
            }
        } catch (error) {
            console.error('Error deleting cell:', error);
            this.showMessage('Error deleting cell', 'error');
        }
    },

    async showTransferModal(inmateId, inmateName, inmateGender) {
        try {
            // Get available cells for this inmate's gender
            const response = await fetch(`${this.API_ENDPOINT}?action=get_available_cells&gender=${encodeURIComponent(inmateGender)}&current_cell_id=${this.currentCellId}`);
            const data = await response.json();
            
            if (!data.success) {
                this.showMessage(data.message || 'Error loading available cells', 'error');
                return;
            }
            
            if (data.cells.length === 0) {
                this.showMessage('No available cells for this inmate\'s gender', 'warning');
                return;
            }
            
            this.createTransferModal(inmateId, inmateName, inmateGender, data.cells);
            
        } catch (error) {
            console.error('Error loading available cells:', error);
            this.showMessage('Error loading available cells', 'error');
        }
    },

    createTransferModal(inmateId, inmateName, inmateGender, availableCells) {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 10000; display: flex; 
            justify-content: center; align-items: center;
        `;
        
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white; padding: 30px; border-radius: 8px; 
            max-width: 500px; width: 90%; max-height: 80%; overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        `;
        
        const cellsList = availableCells.map(cell => `
            <div class="cell-option" onclick="CellManagement.selectTransferCell(${cell.cell_id}, '${cell.cell_number}', ${cell.capacity}, ${cell.current_occupancy})">
                <div class="cell-option-header">
                    <span class="cell-number">Cell ${cell.cell_number}</span>
                    <span class="cell-type">${cell.cell_type}</span>
                </div>
                <div class="cell-option-info">
                    <span>Capacity: ${cell.current_occupancy}/${cell.capacity}</span>
                    <span class="availability ${cell.current_occupancy < cell.capacity ? 'available' : 'full'}">
                        ${cell.current_occupancy < cell.capacity ? 'Available' : 'Full'}
                    </span>
                </div>
            </div>
        `).join('');
        
        modalContent.innerHTML = `
            <div style="margin-bottom: 20px;">
                <h3 style="margin: 0 0 10px; color: #2c3e50;">Transfer Inmate</h3>
                <p style="margin: 0; color: #666;">Transfer <strong>${inmateName}</strong> to a new cell</p>
                <p style="margin: 5px 0 0; color: #888; font-size: 0.9em;">Available cells for ${inmateGender} inmates:</p>
            </div>
            
            <div class="available-cells-list" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px; padding: 10px;">
                ${cellsList}
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button id="cancel-transfer" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Cancel
                </button>
            </div>
        `;
        
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        // Store inmate info for transfer
        this.transferInmateId = inmateId;
        this.transferInmateName = inmateName;
        this.transferInmateGender = inmateGender;
        
        // Event listeners
        modal.querySelector('#cancel-transfer').addEventListener('click', () => {
            modal.remove();
        });
        
        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    },

    selectTransferCell(cellId, cellNumber, capacity, currentOccupancy) {
        if (currentOccupancy >= capacity) {
            this.showMessage('This cell is full', 'error');
            return;
        }
        
        if (confirm(`Transfer ${this.transferInmateName} to Cell ${cellNumber}?`)) {
            this.confirmTransfer(this.transferInmateId, cellId);
        }
    },

    async confirmTransfer(inmateId, newCellId) {
        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=transfer_inmate&inmate_id=${inmateId}&new_cell_id=${newCellId}&current_cell_id=${this.currentCellId}`
            });

            const data = await response.json();
            
            if (data.success) {
                this.showMessage('Inmate transferred successfully!', 'success');
                // Close any open modals
                document.querySelectorAll('.modal-overlay').forEach(modal => modal.remove());
                // Refresh detainees list and grid
                this.loadCellDetainees(this.currentCellId);
                this.loadCells();
            } else {
                this.showMessage(data.message || 'Error transferring inmate', 'error');
            }
        } catch (error) {
            console.error('Error transferring inmate:', error);
            this.showMessage('Error transferring inmate', 'error');
        }
    },

    filterCells() {
        const searchTerm = this.searchInput?.value.toLowerCase() || '';
        const typeFilter = this.cellTypeFilter?.value || '';
        const statusFilter = this.statusFilter?.value || '';

        this.filteredCells = this.allCells.filter(cell => {
            const matchesSearch = cell.cell_number.toLowerCase().includes(searchTerm) ||
                                 cell.cell_type.toLowerCase().includes(searchTerm);
            const matchesType = !typeFilter || cell.cell_type === typeFilter;
            const matchesStatus = !statusFilter || cell.status === statusFilter;

            return matchesSearch && matchesType && matchesStatus;
        });

        this.currentPage = 1;
        this.renderGrid();
        this.updatePagination();
    },

    updatePagination() {
        const totalPages = Math.ceil(this.filteredCells.length / this.cellsPerPage);
        
        if (totalPages <= 1) {
            this.paginationControls.style.display = 'none';
            return;
        }

        this.paginationControls.style.display = 'flex';
        this.pageInfo.textContent = `Page ${this.currentPage} of ${totalPages}`;
        
        this.prevPageBtn.disabled = this.currentPage === 1;
        this.nextPageBtn.disabled = this.currentPage === totalPages;
    },

    previousPage() {
        if (this.currentPage > 1) {
            this.currentPage--;
            this.renderGrid();
            this.updatePagination();
        }
    },

    nextPage() {
        const totalPages = Math.ceil(this.filteredCells.length / this.cellsPerPage);
        if (this.currentPage < totalPages) {
            this.currentPage++;
            this.renderGrid();
            this.updatePagination();
        }
    },

    openModal(modal) {
        if (modal) {
            modal.style.display = 'block';
        }
    },

    closeAllModals() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => modal.style.display = 'none');
    },

    closeSpecificModal(modal) {
        if (modal) {
            modal.style.display = 'none';
            
            // Reset assign detainee modal data when closing
            if (modal === this.assignDetaineeModal) {
                this.selectedInmateId = null;
                this.selectedInmateName = null;
                if (this.assignActionBtn) this.assignActionBtn.disabled = true;
            }
        }
    },

  destroy() {
        console.log("CellManagement destroyed");
        if (this._resizeHandler) {
            window.removeEventListener('resize', this._resizeHandler);
            this._resizeHandler = null;
        }
  }
};

// Backwards-compatible global wrapper used by dynamic loader
if (typeof window.initCellManagement === 'undefined') {
    window.initCellManagement = function(container) {
        if (window.CellManagement && typeof window.CellManagement.init === 'function') {
            return window.CellManagement.init(container);
        }
        console.warn('initCellManagement: CellManagement.init not available');
    };
}