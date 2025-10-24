class ArchiveHub {
    constructor() {
        this.page = 1;
        this.pageSize = 25;
        this.query = '';
        this.module = '';
        this.archivedBy = '';
        this.dateFrom = '';
        this.dateTo = '';
        this.currentArchiveId = null;
        this.userRole = '<?php echo $userRole; ?>';
        this.init();
    }

    init() {
        this.tbody = document.querySelector('#archive-table-body');
        this.headers = document.querySelector('#table-headers');
        this.pager = document.getElementById('pagination-info');
        this.pagerControls = document.getElementById('pagination-controls');
        
        this.setupEventListeners();
        this.loadArchivedByOptions();
        this.load();
    }

    setupEventListeners() {
        // Tab switching
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                this.module = e.currentTarget.dataset.module;
                this.page = 1;
                this.load();
            });
        });

        // Filters
        document.getElementById('archive-search').addEventListener('input', (e) => {
            this.query = e.target.value;
            this.page = 1;
            this.loadDebounced();
        });

        document.getElementById('archive-by-filter').addEventListener('change', (e) => {
            this.archivedBy = e.target.value;
            this.page = 1;
            this.load();
        });

        document.getElementById('date-from-filter').addEventListener('change', (e) => {
            this.dateFrom = e.target.value;
            this.page = 1;
            this.load();
        });

        document.getElementById('date-to-filter').addEventListener('change', (e) => {
            this.dateTo = e.target.value;
            this.page = 1;
            this.load();
        });

        // Action buttons
        document.getElementById('archive-refresh').addEventListener('click', () => this.load());
        document.getElementById('archive-export').addEventListener('click', () => this.exportCsv());

        // Modal controls
        document.getElementById('close-view-modal').addEventListener('click', () => this.closeModal());
        document.getElementById('close-view-modal-btn').addEventListener('click', () => this.closeModal());
        document.getElementById('restore-from-modal').addEventListener('click', () => this.restoreFromModal());

        // Close modal on overlay click
        document.getElementById('view-modal').addEventListener('click', (e) => {
            if (e.target.id === 'view-modal') this.closeModal();
        });

        this._debounceTimer = null;
    }

    loadDebounced() {
        clearTimeout(this._debounceTimer);
        this._debounceTimer = setTimeout(() => this.load(), 350);
    }

    async loadArchivedByOptions() {
        try {
            const res = await fetch('./api.php?action=list&page=1&page_size=1000');
            const data = await res.json();
            if (data.success) {
                const users = [...new Set(data.rows.map(r => r.deleted_by))].filter(u => u);
                const select = document.getElementById('archive-by-filter');
                users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user;
                    option.textContent = user;
                    select.appendChild(option);
                });
            }
        } catch (e) {
            console.error('Failed to load archived by options:', e);
        }
    }

    async load() {
        try {
            const params = new URLSearchParams({
                action: 'list',
                page: this.page,
                page_size: this.pageSize,
                q: this.query,
                module: this.module,
                archived_by: this.archivedBy,
                date_from: this.dateFrom,
                date_to: this.dateTo
            });

            const res = await fetch(`./api.php?${params}`);
            const data = await res.json();
            
            if (!data.success) {
                this.showToast('Failed to load archive data', 'error');
                return;
            }

            this.renderHeaders(data.rows);
            this.renderRows(data.rows);
            this.renderPager(data.total, data.page, data.page_size);
        } catch (e) {
            console.error(e);
            this.showToast('Error loading archive data', 'error');
        }
    }

    renderHeaders(rows) {
        const moduleHeaders = {
            'InmateManagement': ['Original ID', 'Full Name', 'Case No.', 'Archived Date', 'Archived By', 'Status', 'Actions'],
            'Booking': ['Booking ID', 'Inmate Name', 'Booking Date', 'Status', 'Archived Date', 'Archived By', 'Actions'],
            'VisitorManagement': ['Visitor Name', 'Inmate Visited', 'Visit Date', 'Archived Date', 'Archived By', 'Actions'],
            'EventManagement': ['Event Title', 'Event Date', 'Location', 'Archived Date', 'Archived By', 'Actions'],
            'StaffManagement': ['Staff Name', 'Position', 'Department', 'Archived Date', 'Archived By', 'Actions'],
            'SentenceTracking': ['Inmate ID', 'Sentence Type', 'Start Date', 'Archived Date', 'Archived By', 'Actions'],
            'CellManagement': ['Cell Number', 'Cell Type', 'Capacity', 'Archived Date', 'Archived By', 'Actions'],
            'default': ['Archive ID', 'Module', 'Original ID', 'Archived Date', 'Archived By', 'Status', 'Actions']
        };

        const headers = this.module ? (moduleHeaders[this.module] || moduleHeaders['default']) : moduleHeaders['default'];
        
        this.headers.innerHTML = headers.map(h => `<th>${h}</th>`).join('');
    }

    renderRows(rows) {
        this.tbody.innerHTML = '';
        
        if (rows.length === 0) {
            const tr = document.createElement('tr');
            const colCount = this.headers.children.length;
            tr.innerHTML = `<td colspan="${colCount}" style="text-align: center; padding: 40px; color: #6c757d;">No archived records found</td>`;
            this.tbody.appendChild(tr);
            return;
        }

        rows.forEach(row => {
            const tr = document.createElement('tr');
            tr.innerHTML = this.generateRowHTML(row);
            this.tbody.appendChild(tr);
        });

        this.setupRowEventListeners();
    }

    generateRowHTML(row) {
        const data = row.parsed_data || {};
        const isRestored = row.restored_at !== null;
        const statusBadge = isRestored ? 
            '<span class="status-badge status-restored">Restored</span>' : 
            '<span class="status-badge status-archived">Archived</span>';

        if (this.module === 'InmateManagement') {
            const fullName = `${data.first_name || ''} ${data.last_name || ''}`.trim();
            return `
                <td>${row.record_id || '-'}</td>
                <td>${this.escape(fullName)}</td>
                <td>${this.escape(data.case_number || '-')}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td>${statusBadge}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'Booking') {
            const inmateName = data.inmate_name || 'Unknown Inmate';
            return `
                <td>${row.record_id || '-'}</td>
                <td>${this.escape(inmateName)}</td>
                <td>${this.formatDate(data.booked_at)}</td>
                <td>${this.escape(data.status || '-')}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'VisitorManagement') {
            const visitorName = `${data.first_name || ''} ${data.last_name || ''}`.trim();
            return `
                <td>${this.escape(visitorName)}</td>
                <td>${this.escape(data.person_to_visit || '-')}</td>
                <td>${this.formatDate(data.visit_date)}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'EventManagement') {
            return `
                <td>${this.escape(data.event_title || '-')}</td>
                <td>${this.formatDate(data.event_date)}</td>
                <td>${this.escape(data.location || '-')}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'StaffManagement') {
            const staffName = `${data.first_name || ''} ${data.last_name || ''}`.trim();
            return `
                <td>${this.escape(staffName)}</td>
                <td>${this.escape(data.position || '-')}</td>
                <td>${this.escape(data.department || '-')}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'SentenceTracking') {
            return `
                <td>${this.escape(data.inmate_id || '-')}</td>
                <td>${this.escape(data.sentence_type || '-')}</td>
                <td>${this.formatDate(data.start_date)}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else if (this.module === 'CellManagement') {
            return `
                <td>${this.escape(data.cell_number || '-')}</td>
                <td>${this.escape(data.cell_type || '-')}</td>
                <td>${this.escape(data.capacity || '-')}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        } else {
            // Default view for all modules
            return `
                <td>${row.archive_id}</td>
                <td>${this.escape(row.module_name)}</td>
                <td>${row.record_id || '-'}</td>
                <td>${this.formatDate(row.deleted_at)}</td>
                <td>${this.escape(row.deleted_by)}</td>
                <td>${statusBadge}</td>
                <td class="actions">${this.generateActionButtons(row, isRestored)}</td>
            `;
        }
    }

    generateActionButtons(row, isRestored) {
        let buttons = `
            <button class="btn-info view-btn" data-id="${row.archive_id}">
                <i class="fa-solid fa-eye"></i> View
            </button>
        `;

        if (!isRestored) {
            buttons += `
                <button class="btn-success restore-btn" data-id="${row.archive_id}">
                    <i class="fa-solid fa-undo"></i> Restore
                </button>
            `;
        }

        // Only show permanent delete for admins
        if (this.userRole === 'admin') {
            buttons += `
                <button class="btn-danger delete-btn" data-id="${row.archive_id}">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            `;
        }

        return buttons;
    }

    setupRowEventListeners() {
        this.tbody.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewRecord(e.currentTarget.dataset.id));
        });

        this.tbody.querySelectorAll('.restore-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.restoreRecord(e.currentTarget.dataset.id));
        });

        this.tbody.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.deletePermanent(e.currentTarget.dataset.id));
        });
    }

    renderPager(total, page, pageSize) {
        const pages = Math.max(1, Math.ceil(total / pageSize));
        this.pager.textContent = `Page ${page} of ${pages} — Total ${total} records`;

        this.pagerControls.innerHTML = '';
        
        const prevBtn = document.createElement('button');
        prevBtn.textContent = 'Previous';
        prevBtn.className = 'btn-secondary';
        prevBtn.disabled = page <= 1;
        prevBtn.addEventListener('click', () => {
            if (page > 1) {
                this.page--;
                this.load();
            }
        });

        const nextBtn = document.createElement('button');
        nextBtn.textContent = 'Next';
        nextBtn.className = 'btn-secondary';
        nextBtn.disabled = page >= pages;
        nextBtn.addEventListener('click', () => {
            if (page < pages) {
                this.page++;
                this.load();
            }
        });

        this.pagerControls.appendChild(prevBtn);
        this.pagerControls.appendChild(nextBtn);
    }

    async viewRecord(archiveId) {
        try {
            const res = await fetch(`./api.php?action=list&page=1&page_size=1000&q=${archiveId}`);
            const data = await res.json();
            
            if (data.success && data.rows.length > 0) {
                const record = data.rows[0];
                this.currentArchiveId = archiveId;
                this.showViewModal(record);
            } else {
                this.showToast('Record not found', 'error');
            }
        } catch (e) {
            console.error(e);
            this.showToast('Error loading record details', 'error');
        }
    }

    showViewModal(record) {
        const data = record.parsed_data || {};
        const isRestored = record.restored_at !== null;
        
        const modalBody = document.getElementById('view-modal-body');
        modalBody.innerHTML = `
            <div class="archived-badge">
                <i class="fa-solid fa-archive"></i> Archived — Read Only
            </div>
            <div style="margin-bottom: 15px;">
                <strong>Module:</strong> ${this.escape(record.module_name)}<br>
                <strong>Original ID:</strong> ${record.record_id || 'N/A'}<br>
                <strong>Archived By:</strong> ${this.escape(record.deleted_by)}<br>
                <strong>Archived At:</strong> ${this.formatDate(record.deleted_at)}<br>
                ${isRestored ? `<strong>Restored At:</strong> ${this.formatDate(record.restored_at)}<br>` : ''}
                ${isRestored ? `<strong>Restored By:</strong> ${this.escape(record.restored_by)}<br>` : ''}
            </div>
            <div>
                <strong>Record Data:</strong>
                <div class="json-viewer">${this.formatJSON(data)}</div>
            </div>
        `;

        const restoreBtn = document.getElementById('restore-from-modal');
        restoreBtn.style.display = isRestored ? 'none' : 'inline-block';
        restoreBtn.disabled = isRestored;

        document.getElementById('view-modal').style.display = 'block';
    }

    closeModal() {
        document.getElementById('view-modal').style.display = 'none';
        this.currentArchiveId = null;
    }

    async restoreFromModal() {
        if (this.currentArchiveId) {
            await this.restoreRecord(this.currentArchiveId);
            this.closeModal();
        }
    }

    async restoreRecord(archiveId) {
        const confirmed = confirm('Are you sure you want to restore this archived record?');
        if (!confirmed) return;

        try {
            this.showToast('Restoring record...', 'info');
            
            const res = await fetch('./api.php?action=restore', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `archive_id=${encodeURIComponent(archiveId)}`
            });
            
            const data = await res.json();
            
            if (data.success) {
                this.showToast('Record restored successfully', 'success');
                this.load();
            } else {
                this.showToast(`Restore failed: ${data.message || 'Unknown error'}`, 'error');
            }
        } catch (e) {
            console.error(e);
            this.showToast('Error restoring record', 'error');
        }
    }

    async deletePermanent(archiveId) {
        const confirmed = confirm('Are you sure you want to permanently delete this archived record? This action cannot be undone.');
        if (!confirmed) return;

        try {
            this.showToast('Deleting record...', 'info');
            
            const res = await fetch('./api.php?action=delete_permanent', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `archive_id=${encodeURIComponent(archiveId)}`
            });
            
            const data = await res.json();
            
            if (data.success) {
                this.showToast('Record permanently deleted', 'success');
                this.load();
            } else {
                this.showToast(`Delete failed: ${data.message || 'Unknown error'}`, 'error');
            }
        } catch (e) {
            console.error(e);
            this.showToast('Error deleting record', 'error');
        }
    }

    exportCsv() {
        const params = new URLSearchParams({
            action: 'export_csv',
            q: this.query,
            module: this.module,
            archived_by: this.archivedBy,
            date_from: this.dateFrom,
            date_to: this.dateTo
        });

        window.location = `./api.php?${params}`;
    }

    showToast(message, type = 'info') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        
        container.appendChild(toast);
        
        // Trigger animation
        setTimeout(() => toast.classList.add('show'), 100);
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => container.removeChild(toast), 300);
        }, 4000);
    }

    formatDate(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }

    formatJSON(obj) {
        return JSON.stringify(obj, null, 2);
    }

    escape(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.archiveHub = new ArchiveHub();
});