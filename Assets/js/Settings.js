// Settings.js - Handles settings persistence and UI logic


// Apply dark mode globally on every page load
document.addEventListener('DOMContentLoaded', function() {
    // Load settings from localStorage
    const settings = JSON.parse(localStorage.getItem('systemSettings')) || { dark_mode: false };
    if (settings.dark_mode) {
        document.body.classList.add('dark-mode');
    } else {
        document.body.classList.remove('dark-mode');
    }

    // If on the settings page, wire up the form and toggles
    const form = document.getElementById('settings-form');
    if (form) {
        const darkModeToggle = document.getElementById('dark-mode-toggle');
        const dashboardRefresh = document.getElementById('dashboard-refresh');
        const messageDiv = document.getElementById('settings-message');

        // Set initial toggle states
        if (darkModeToggle) darkModeToggle.checked = settings.dark_mode;
        dashboardRefresh.checked = settings.dashboard_refresh || false;

        // Listen for changes
        darkModeToggle.addEventListener('change', function() {
            // Update localStorage immediately when toggled
            const settings = JSON.parse(localStorage.getItem('systemSettings')) || {};
            settings.dark_mode = darkModeToggle.checked;
            localStorage.setItem('systemSettings', JSON.stringify(settings));
            document.body.classList.toggle('dark-mode', darkModeToggle.checked);
        });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            // Save settings to localStorage
            const newSettings = {
                dark_mode: darkModeToggle ? darkModeToggle.checked : false,
                dashboard_refresh: dashboardRefresh.checked
            };
            localStorage.setItem('systemSettings', JSON.stringify(newSettings));
            messageDiv.textContent = 'Settings saved!';
            messageDiv.className = 'success';
            // Apply dark mode immediately
            document.body.classList.toggle('dark-mode', newSettings.dark_mode);
        });
    }
});
