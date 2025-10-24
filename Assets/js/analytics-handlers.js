// Mobile menu handlers
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.analytics-sidebar');
    const toggleButton = document.getElementById('sidebarToggle');
    const closeButton = document.getElementById('closeSidebar');
    const mainContent = document.querySelector('.analytics-main');

    // Helper to attach an event only once per element (idempotent)
    function attachOnce(el, evt, handler, marker) {
        if (!el) return;
        // Use dataset marker to avoid attaching the same handler multiple times
        if (marker && el.dataset && el.dataset[marker]) return;
        el.addEventListener(evt, handler);
        if (marker && el.dataset) el.dataset[marker] = '1';
    }

    // Toggle sidebar on mobile (add class)
    attachOnce(toggleButton, 'click', () => {
        if (!sidebar) return;
        sidebar.classList.add('active');
    }, 'analytics-sidebar-toggle');

    // Close sidebar
    attachOnce(closeButton, 'click', () => {
        if (!sidebar) return;
        sidebar.classList.remove('active');
    }, 'analytics-sidebar-close');

    // Close sidebar when clicking outside (only on small screens)
    attachOnce(mainContent, 'click', (e) => {
        if (!sidebar) return;
        if (window.innerWidth <= 1024 && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    }, 'analytics-main-click');

    // Update layout on resize (no double-binding risk since window is global)
    window.addEventListener('resize', () => {
        if (!sidebar) return;
        if (window.innerWidth > 1024) {
            sidebar.classList.remove('active');
        }
    });
});