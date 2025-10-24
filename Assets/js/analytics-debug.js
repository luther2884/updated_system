// Analytics Debug Handler
class AnalyticsDebug {
    static init() {
        window.onerror = function(msg, url, lineNo, columnNo, error) {
            console.error('Analytics Error:', {
                message: msg,
                url: url,
                lineNo: lineNo,
                columnNo: columnNo,
                error: error
            });
            
            // Show error to user
            const notification = document.createElement('div');
            notification.className = 'notification error';
            notification.innerHTML = `
                <i class="fas fa-exclamation-circle"></i>
                <span>Error: ${msg}</span>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.remove(), 5000);
            return false;
        };
        
        // Debug initialization check
        console.log('Analytics Debug Initialized');
        
        // Check theme variables
        const computedStyle = getComputedStyle(document.documentElement);
        console.log('Theme Variables:', {
            bgPrimary: computedStyle.getPropertyValue('--bg-primary'),
            bgSecondary: computedStyle.getPropertyValue('--bg-secondary'),
            textPrimary: computedStyle.getPropertyValue('--text-primary'),
            textSecondary: computedStyle.getPropertyValue('--text-secondary')
        });
    }
    
    static checkElement(selector) {
        const element = document.querySelector(selector);
        if (element) {
            console.log(`Element found: ${selector}`, {
                backgroundColor: getComputedStyle(element).backgroundColor,
                color: getComputedStyle(element).color,
                display: getComputedStyle(element).display,
                visibility: getComputedStyle(element).visibility,
                opacity: getComputedStyle(element).opacity
            });
        } else {
            console.error(`Element not found: ${selector}`);
        }
    }
}

// Initialize debug handler
document.addEventListener('DOMContentLoaded', function() {
    AnalyticsDebug.init();
    
    // Check critical elements
    setTimeout(() => {
        AnalyticsDebug.checkElement('.analytics-dashboard');
        AnalyticsDebug.checkElement('.analytics-main');
        AnalyticsDebug.checkElement('.analytics-sidebar');
        AnalyticsDebug.checkElement('#section-title');
    }, 1000);
});