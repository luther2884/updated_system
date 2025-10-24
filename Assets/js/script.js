//////// new changes
// Sidebar and dropdown logic (no changes needed)
const openBtn = document.getElementById('openBtn');
const modalBox = document.getElementById('modalBox');
// Delegated modal close handler (works for AJAX-injected content)
document.addEventListener('click', function(e) {
    const btn = e.target.closest('button[aria-label="Close"]');
    if (!btn) return;
    const modal = btn.closest('.modal');
    if (modal) {
        // Hide via class so BookingUI's logic remains consistent
        modal.classList.add('hidden');
        if (modal.dataset && modal.dataset.allowed) delete modal.dataset.allowed;
        modal.classList.remove('show', 'active', 'visible');
    }
});

// Escape key closes any open modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
        document.querySelectorAll('.modal').forEach(m => {
            if (!m.classList.contains('hidden')) {
                m.classList.add('hidden');
                if (m.dataset && m.dataset.allowed) delete m.dataset.allowed;
                m.classList.remove('show', 'active', 'visible');
            }
        });
    }
});

// Observe mutations under main document to prevent unintended modals from appearing.
// Any modal that becomes visible without being marked `data-allowed="1"` will be hidden.
const modalObserver = new MutationObserver((mutations) => {
    mutations.forEach(m => {
        m.addedNodes && m.addedNodes.forEach(node => {
            if (!(node instanceof HTMLElement)) return;
            // Ignore modals added inside the main content container (they are managed by modules)
            if (node.closest && node.closest('.main-content-container')) return;
            if (node.classList && node.classList.contains('modal')) {
                // If modal is visible but not allowed, hide it
                const isVisible = !(node.classList && node.classList.contains('hidden'));
                if (isVisible && node.dataset && node.dataset.allowed !== '1') {
                    node.classList.add('hidden');
                    if (node.dataset && node.dataset.allowed) delete node.dataset.allowed;
                    node.classList.remove('show', 'active', 'visible');
                }
            }
            // Also check descendants
            if (node.querySelectorAll) {
                    node.querySelectorAll('.modal').forEach(mn => {
                        const isVisible = !(mn.classList && mn.classList.contains('hidden'));
                        if (isVisible && mn.dataset && mn.dataset.allowed !== '1') {
                            mn.classList.add('hidden');
                            if (mn.dataset && mn.dataset.allowed) delete mn.dataset.allowed;
                            mn.classList.remove('show', 'active', 'visible');
                        }
                    });
            }
        });
    });
});
modalObserver.observe(document.body, { childList: true, subtree: true });
openBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    modalBox.classList.toggle('show');
});
document.addEventListener('click', (e) => {
    if (!modalBox.contains(e.target) && !openBtn.contains(e.target)) {
        modalBox.classList.remove('show');
    }
});
const openSide = document.getElementById('sidebarToggle');
const sidebarContent = document.getElementById('contentSideBtn');
const closeBtn = document.getElementById('closeSideBtn');

openSide && openSide.addEventListener('click', (e) => {
    // Prefer EnhancedSidebar API when available
    if (window.enhancedSidebar && typeof window.enhancedSidebar.toggleSidebar === 'function') {
        window.enhancedSidebar.toggleSidebar();
        return;
    }
    // Fallback: use show class for mobile
    sidebarContent && sidebarContent.classList.add('show');
    const backdrop = document.getElementById('sidebarBackdrop');
    backdrop && backdrop.classList.add('show');
});

closeBtn && closeBtn.addEventListener('click', (e) => {
    if (window.enhancedSidebar && typeof window.enhancedSidebar.closeSidebar === 'function') {
        window.enhancedSidebar.closeSidebar();
        return;
    }
    sidebarContent && sidebarContent.classList.remove('show');
    const backdrop = document.getElementById('sidebarBackdrop');
    backdrop && backdrop.classList.remove('show');
});

document.addEventListener('click', (e) => {
    if (!sidebarContent) return;
    if (!sidebarContent.contains(e.target) && openSide && !openSide.contains(e.target)) {
        if (window.enhancedSidebar && typeof window.enhancedSidebar.closeSidebar === 'function') {
            // Close via API
            window.enhancedSidebar.closeSidebar();
        } else {
            sidebarContent.classList.remove('show');
            const backdrop = document.getElementById('sidebarBackdrop');
            backdrop && backdrop.classList.remove('show');
        }
    }
});
// Google Charts setup
google.charts.load('current', {
    packages: ['corechart', 'bar']
});

// FIXED: Use querySelector to select the main content container by its class
const mainContentContainer = document.querySelector('.main-content-container');
// A function to load content from a specific URL
const loadContent = (url) => {
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Failed to load page: ${response.statusText}`);
            }
            return response.text();
        })
        .then(html => {
            // Extract only <body> content if a full page was returned
            const match = html.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
            const content = match ? match[1] : html;
            // If loading the booking page via AJAX, sanitize the fragment first
            if (url === '../Booking/Booking.php') {
                try {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(content, 'text/html');
                    // Ensure any modal in the fetched fragment is explicitly hidden
                    const fragmentModals = doc.querySelectorAll('.modal');
                    fragmentModals.forEach(m => {
                        m.removeAttribute('style');
                        m.style.display = 'none';
                        m.classList.remove('show', 'active', 'visible');
                    });
                    mainContentContainer.innerHTML = doc.body ? doc.body.innerHTML : content;
                } catch (e) {
                    console.warn('Failed to sanitize booking fragment, falling back:', e);
                    mainContentContainer.innerHTML = content;
                }
            } else {
                mainContentContainer.innerHTML = content;
            }

            // Post-load check: Log if key elements are present (for debugging)
            setTimeout(() => {
                console.log('Post-load: Modals in container:', mainContentContainer.querySelectorAll('.modal').length);
                console.log('Post-load: Main elements ready');
            }, 50);

            // Only call drawCharts if the loaded page is the dashboard
            if (url === 'dashboard.php') {
                google.charts.setOnLoadCallback(drawCharts);
                // Refresh dashboard booking stats (today's bookings)
                try { loadBookingStats(); } catch (e) { console.debug('loadBookingStats error', e); }
            }

            // Handle Booking page initialization
            if (url === '../Booking/Booking.php') {
                // Clean up any existing BookingUI instance
                if (window.BookingUI) {
                    // Hide and cleanup any open modals
                    const modals = document.querySelectorAll('.modal');
                    modals.forEach(modal => {
                        // Force remove any inline styles that might be stuck
                        modal.style.cssText = '';
                        modal.style.display = 'none';
                        // Remove any possible classes that might keep it visible
                        modal.classList.remove('show', 'active', 'visible');
                    });
                    // Clean up main content
                    mainContentContainer.querySelectorAll('.modal').forEach(modal => {
                        modal.classList.add('hidden');
                        if (modal.dataset && modal.dataset.allowed) delete modal.dataset.allowed;
                        modal.classList.remove('show', 'active', 'visible');
                    });
                    // Reset the initialization flag
                    window.isBookingUIInitialized = false;
                    delete window.BookingUI;
                }

                // Remove any existing booking.js script
                const existingScript = document.querySelector('script[src*="Booking.js"]');
                if (existingScript) {
                    existingScript.remove();
                }

                // Clean up any visible modals in the injected content before loading booking.js
                // (This prevents pre-rendered inline styles or classes from showing a modal)
                try {
                    const injectedDetailsModal = mainContentContainer.querySelector('#detailsModal');
                    const injectedBookingModal = mainContentContainer.querySelector('#bookingModal');
                    [injectedDetailsModal, injectedBookingModal].forEach(m => {
                        if (m) {
                            m.classList.add('hidden');
                            if (m.dataset && m.dataset.allowed) delete m.dataset.allowed;
                            m.classList.remove('show', 'active', 'visible');
                        }
                    });
                } catch (e) { console.warn('Error cleaning injected booking modals', e); }

                // Temporarily hide all modals (guard against flashes from injected HTML)
                const tempStyle = document.createElement('style');
                tempStyle.id = 'temp-hide-modals';
                tempStyle.textContent = '.modal { display: none !important; }';
                document.head.appendChild(tempStyle);

                // Create and load a fresh booking.js script
                const script = document.createElement('script');
                script.src = '../Assets/js/Booking.js';
                script.onload = () => {
                    console.log('✅ Booking.js loaded successfully');
                    if (typeof window.initializeBookingUI === 'function') {
                        setTimeout(() => {
                            window.initializeBookingUI(mainContentContainer);
                            console.log('✅ BookingUI initialized with container');
                            // Double-check event bindings after a delay
                            setTimeout(() => {
                                const closeButtons = mainContentContainer.querySelectorAll('#closeModalBtn, #closeDetailsBtn');
                                closeButtons.forEach(btn => {
                                    if (btn) {
                                        // Remove existing handlers
                                        const clone = btn.cloneNode(true);
                                        btn.parentNode.replaceChild(clone, btn);
                                        // Add fresh handler
                                        clone.addEventListener('click', () => {
                                            const modal = clone.closest('.modal');
                                            if (modal) {
                                                modal.classList.add('hidden');
                                                if (modal.dataset && modal.dataset.allowed) delete modal.dataset.allowed;
                                                modal.classList.remove('show', 'active', 'visible');
                                            }
                                        });
                                    }
                                });
                            }, 200);
                            // remove the temporary hide after a short delay to allow BookingUI to open allowed modals
                            setTimeout(() => {
                                const ts = document.getElementById('temp-hide-modals');
                                if (ts) ts.remove();
                            }, 600);
                        }, 100);
                    } else if (window.BookingUI && typeof window.BookingUI.init === 'function') {
                        window.BookingUI.init(mainContentContainer);
                        console.log('✅ BookingUI.init called with container');
                    } else {
                        console.warn('❌ Booking init function not found in Booking.js');
                    }
                };
                script.onerror = () => console.error('❌ Failed to load Booking.js');
                document.body.appendChild(script);
            }

            // Initialize inmate management if inmate.php is loaded
            if (url === '../InmateManagement/inmatemanagement.php') {
                // Remove old script if any
                const existingScript = document.querySelector('script[src*="inmateManagement.js"]');
                if (existingScript) existingScript.remove();

                // Load the Inmate Management JS
                const script = document.createElement('script');
                script.src = '../Assets/js/inmatemanagement.js';
                script.onload = () => {
                    console.log('✅ inmatemanagement.js loaded successfully');
                    if (typeof window.InmateManagement !== 'undefined') {
                        setTimeout(() => {
                            window.InmateManagement.init(mainContentContainer);
                            console.log('✅ Inmate management initialized with container');
                        }, 100);
                    } else {
                        console.warn('❌ InmateManagement object not found in inmatemanagement.js');
                    }
                };
                script.onerror = () => console.error('❌ Failed to load inmatemanagement.js');
                document.body.appendChild(script);
            }

            // Inside loadContent function
            if (url === '../CellManagement/Cell_Management.html' || url.includes('CellManagement')) {
                // Remove old script if any (look for either legacy or current naming)
                const existingScript = document.querySelector('script[src*="Cell_Management.js"], script[src*="CellManagement.js"]');
                if (existingScript) existingScript.remove();

                // Load the canonical Cell Management JS from Assets
                const script = document.createElement('script');
                script.src = '../Assets/js/CellManagement.js';
                script.onload = () => {
                    console.log('✅ CellManagement.js loaded successfully');
                    // Prefer the modern Window API used by the module
                    if (window.CellManagement && typeof window.CellManagement.init === 'function') {
                        setTimeout(() => {
                            window.CellManagement.init(mainContentContainer);
                            console.log('✅ CellManagement.init called with container');
                        }, 100);
                    } else if (typeof window.initCellManagement === 'function') {
                        setTimeout(() => {
                            window.initCellManagement(mainContentContainer);
                            console.log('✅ initCellManagement called with container');
                        }, 100);
                    } else {
                        console.warn('❌ Cell management init function not found in CellManagement.js');
                    }
                };
                script.onerror = () => console.error('❌ Failed to load CellManagement.js');
                document.body.appendChild(script);
            }

            if (url === '../VisitorManagement/VisitorManagement.html') {
                // Remove old script if any
                const existingScript = document.querySelector('script[src*="VisitorManagement.js"]');
                if (existingScript) existingScript.remove();

                // Load the Visitor Management JS
                const script = document.createElement('script');
                script.src = '../VisitorManagement/VisitorManagement.js';
                script.onload = () => {
                    console.log('✅ VisitorManagement.js loaded successfully');
                    if (typeof window.initVisitorManagement === 'function') {
                        setTimeout(() => {
                            window.initVisitorManagement(mainContentContainer);
                            console.log('✅ Visitor management initialized with container');
                        }, 100);
                    } else {
                        console.warn('❌ initVisitorManagement() not found in VisitorManagement.js');
                    }
                };
                script.onerror = () => console.error('❌ Failed to load VisitorManagement.js');
                document.body.appendChild(script);
            }            

            if (url === '../SentenceTracking/SentenceTracking.html') {
                // Remove old script if any
                const existingScript = document.querySelector('script[src*="SentenceTracking.js"]');
                if (existingScript) existingScript.remove();

                // Load the Sentence Tracking JS
                const script = document.createElement('script');
                script.src = '../SentenceTracking/SentenceTracking.js';
                script.onload = () => {
                    console.log('✅ SentenceTracking.js loaded successfully');
                    if (typeof window.initSentenceTracking === 'function') {
                        setTimeout(() => {
                            window.initSentenceTracking(mainContentContainer);
                            console.log('✅ Sentence tracking initialized with container');
                        }, 100);
                    } else {
                        console.warn('❌ initSentenceTracking() not found in SentenceTracking.js');
                    }
                };
                script.onerror = () => console.error('❌ Failed to load SentenceTracking.js');
                document.body.appendChild(script);
            }

        })
        .catch(error => {
            console.error('Error loading content:', error);
            mainContentContainer.innerHTML = '<p>Sorry, the content could not be loaded.</p>';
        });
};

// Chart functions (unchanged)
function drawCharts() {
    drawLineChart();
    drawPieChart();
    drawBarChart();
}

function drawLineChart() {
    const el = document.getElementById('chart_div');
    if (!el) { console.warn('drawLineChart: chart_div not found, skipping'); return; }
    try {
    var data1 = google.visualization.arrayToDataTable([
        ['Month', '2025', '2024'],
        ['June', 19, 8],
        ['July', 6, 9],
        ['August', 9, 12],
        ['Sept', 17, 24]
    ]);
    var options1 = {
        title: 'Total Visitors in the last 4 months',
        hAxis: {
            title: 'Year',
            titleTextStyle: {
                color: '#333'
            }
        },
        vAxis: {
            minValue: 0
        }
    };
    var chart1 = new google.visualization.AreaChart(el);
    chart1.draw(data1, options1);
    } catch (err) { console.error('drawLineChart error', err); }
}

function drawPieChart() {
    const el = document.getElementById('piechart');
    if (!el) { console.warn('drawPieChart: piechart not found, skipping'); return; }
    try {
    var data = google.visualization.arrayToDataTable([
        ['Crime Type', 'Number of Inmates'],
        ['Assault', 20],
        ['Drug Offenses', 50],
        ['Theft', 12],
        ['Homicide', 8],
        ['Burglary', 7],
    ]);
    var options = {
        title: 'Top 5 Crimes Committed by Inmates'
    };
    var chart = new google.visualization.PieChart(el);
    chart.draw(data, options);
    } catch (err) { console.error('drawPieChart error', err); }
}
function drawBarChart() {
    const el = document.getElementById('barchart_values');
    if (!el) { console.warn('drawBarChart: barchart_values not found, skipping'); return; }
    try {
   
    var data = google.visualization.arrayToDataTable([
        ["Gender", "Population", {
            role: "style"
        }],
        ["Male", 23, "#3c49d2ff"],
        ["Female", 14, "red"],
        ["Other", 5, "gold"],
    ]);

    var view = new google.visualization.DataView(data);
    view.setColumns([0, 1, {
            calc: "stringify",
            sourceColumn: 1,
            type: "string",
            role: "annotation"
        }, 2]);
    var options = {
        title: "Inmate Population by Gender",
        bar: {
            groupWidth: "95%"
        },
        legend: {
            position: "none"
        },
    };
    var chart = new google.visualization.BarChart(el);
    chart.draw(view, options);
    } catch (err) { console.error('drawBarChart error', err); }
}

// Load booking statistics for display on dashboard
function loadBookingStats() {
    // Try to fetch the Booking list API and count records where bookingDateTime is today
    fetch('../Booking/api/list.php')
        .then(r => r.json())
        .then(data => {
            if (!data || !Array.isArray(data.records)) return;
            const today = new Date();
            const todayStr = today.toISOString().slice(0,10); // YYYY-MM-DD
            let count = 0;
            data.records.forEach(rec => {
                if (!rec.bookingDateTime) return;
                const dt = rec.bookingDateTime.slice(0,10);
                if (dt === todayStr) count++;
            });
            const el = document.getElementById('stat-bookings');
            if (el) el.textContent = String(count);
        })
        .catch(err => { console.error('loadBookingStats error', err); });
}
window.addEventListener('resize', drawCharts);

// Event listener for all links
document.addEventListener('click', (e) => {
    const targetLink = e.target.closest('a[data-page]');
    if (targetLink) {
        e.preventDefault();
        const pageToLoad = targetLink.getAttribute('data-page');
        loadContent(pageToLoad);
    }
});
// Load the initial dashboard content when the page first loads
document.addEventListener('DOMContentLoaded', () => {
    loadContent('dashboard.php');
});
// Booking modal initialization function
function initBookingModal() {
    const bookingModal = document.getElementById('bookingModal');
    const addBookingBtn = document.getElementById('booking-btn-open').querySelector('button');
    const closeBookingModalBtn = document.getElementById('closeBookingModal');
    const prevPageBtn = document.getElementById('prevPageBtn');
    const nextPageBtn = document.getElementById('nextPageBtn');
    const modalPages = [
        document.getElementById('modalPage1'),
        document.getElementById('modalPage2'),
        document.getElementById('modalPage3'),
    ];
    let currentModalPage = 0;
    function showModalPage(index) {
        modalPages.forEach((page, i) => {
            page.classList.toggle('hidden', i !== index);
            page.style.display = i === index ? 'flex' : 'none';
        });
        prevPageBtn.disabled = index === 0;
        nextPageBtn.textContent = index === modalPages.length - 1 ? 'Submit' : 'Next';
    }
    addBookingBtn.addEventListener('click', () => {
        bookingModal.classList.remove('hidden');
        bookingModal.style.display = 'flex';
        currentModalPage = 0;
        showModalPage(currentModalPage);
    });

    closeBookingModalBtn.addEventListener('click', () => {
        bookingModal.classList.add('hidden');
        if (bookingModal.dataset && bookingModal.dataset.allowed) delete bookingModal.dataset.allowed;
        bookingModal.style.display = 'none';
    });
    prevPageBtn.addEventListener('click', () => {
        if (currentModalPage > 0) {
            currentModalPage--;
            showModalPage(currentModalPage);
        }
    });
    nextPageBtn.addEventListener('click', () => {
        if (currentModalPage < modalPages.length - 1) {
            currentModalPage++;
            showModalPage(currentModalPage);
        } else {
            // On Submit: close modal for now
            bookingModal.style.display = 'none';
        }
    });

    bookingModal.addEventListener('click', (e) => {
        if (e.target === bookingModal) {
            bookingModal.classList.add('hidden');
            if (bookingModal.dataset && bookingModal.dataset.allowed) delete bookingModal.dataset.allowed;
            bookingModal.style.display = 'none';
        }
    });
}




// Initialize inmate management system when loaded via AJAX
function initInmateManagement() {
    // Only initialize if we're on the inmates page
    if (!window.location.pathname.includes('inmate.php')) {
        return;
    }

    console.log('=== INITIALIZING INMATE MANAGEMENT ===');

    // Wait a bit for the DOM to be fully loaded
    setTimeout(() => {
        console.log('Checking for inmate management elements...');

        // Check if the inmate management elements exist
        const addBtn = document.getElementById('add-inmate-btn');
        const modal = document.getElementById('inmateModal');
        const testBtn = document.getElementById('test-modal-btn');

        console.log('Add button found:', addBtn);
        console.log('Modal found:', modal);
        console.log('Test button found:', testBtn);

        if (addBtn && modal) {
            console.log('Inmate management elements found, initializing...');

            // Add direct event listeners as backup
            addBtn.addEventListener('click', function(e) {
                console.log('Add button clicked directly!');
                e.preventDefault();
                console.log('Modal current display:', modal.style.display);

                // Force modal to be visible with multiple methods
                modal.style.setProperty('display', 'block', 'important');
                modal.style.setProperty('visibility', 'visible', 'important');
                modal.style.setProperty('opacity', '1', 'important');
                modal.style.setProperty('z-index', '9999', 'important');
                modal.style.setProperty('position', 'fixed', 'important');
                modal.style.setProperty('top', '0', 'important');
                modal.style.setProperty('left', '0', 'important');
                modal.style.setProperty('width', '100%', 'important');
                modal.style.setProperty('height', '100%', 'important');

                console.log('Modal display set to block');
                console.log('Modal computed style:', window.getComputedStyle(modal).display);
                console.log('Modal position:', modal.offsetTop, modal.offsetLeft);
                console.log('Modal dimensions:', modal.offsetWidth, modal.offsetHeight);
                console.log('Modal background color:', window.getComputedStyle(modal).backgroundColor);

                // Also try to scroll to modal
                modal.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            if (testBtn) {
                testBtn.addEventListener('click', function(e) {
                    console.log('Test button clicked directly!');
                    e.preventDefault();
                    console.log('Modal current display:', modal.style.display);

                    // Force modal to be visible with multiple methods
                    modal.style.setProperty('display', 'block', 'important');
                    modal.style.setProperty('visibility', 'visible', 'important');
                    modal.style.setProperty('opacity', '1', 'important');
                    modal.style.setProperty('z-index', '9999', 'important');
                    modal.style.setProperty('position', 'fixed', 'important');
                    modal.style.setProperty('top', '0', 'important');
                    modal.style.setProperty('left', '0', 'important');
                    modal.style.setProperty('width', '100%', 'important');
                    modal.style.setProperty('height', '100%', 'important');

                    console.log('Modal display set to block');
                    console.log('Modal computed style:', window.getComputedStyle(modal).display);
                    console.log('Modal position:', modal.offsetTop, modal.offsetLeft);
                    console.log('Modal dimensions:', modal.offsetWidth, modal.offsetHeight);
                    console.log('Modal background color:', window.getComputedStyle(modal).backgroundColor);

                    // Also try to scroll to modal
                    modal.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    // If modal still not visible, create a simple test modal
                    setTimeout(() => {
                        if (window.getComputedStyle(modal).display === 'none') {
                            console.log('Modal still not visible, creating test modal...');
                            const testModal = document.createElement('div');
                            testModal.id = 'test-modal';
                            testModal.style.cssText = `
                                position: fixed !important;
                                top: 0 !important;
                                left: 0 !important;
                                width: 100% !important;
                                height: 100% !important;
                                background: rgba(0,0,0,0.5) !important;
                                z-index: 99999 !important;
                                display: flex !important;
                                align-items: center !important;
                                justify-content: center !important;
                            `;
                            testModal.innerHTML = `
                                <div style="background: white; padding: 20px; border-radius: 8px; max-width: 500px;">
                                    <h3>Test Modal</h3>
                                    <p>This is a test modal to verify the system is working.</p>
                                    <button onclick="this.parentElement.parentElement.remove()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Close</button>
                                </div>
                            `;
                            document.body.appendChild(testModal);
                        }
                    }, 100);
                });
            }

            // Initialize the InmateManagement object
            if (typeof window.InmateManagement !== 'undefined') {
                console.log('InmateManagement object found, initializing...');
                window.InmateManagement.init(mainContentContainer);
                console.log('Inmate management initialized successfully');
            } else {
                console.log('InmateManagement object not found, using direct event handlers...');
                // The direct event handlers above should handle the basic functionality

                // Add form submission handler
                const form = document.getElementById('inmate-form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        console.log('Form submitted!');

                        const formData = new FormData(form);
                        console.log('Form data:', Object.fromEntries(formData));

                        // Show loading
                        const submitBtn = form.querySelector('#submit-btn');
                        const originalText = submitBtn.textContent;
                        submitBtn.textContent = 'Saving...';
                        submitBtn.disabled = true;

                        // Submit to backend
                        fetch('inmate_handlers.php?action=add_inmate', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            console.log('Response status:', response.status);
                            console.log('Response headers:', response.headers);

                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }

                            return response.text().then(text => {
                                console.log('Raw response:', text);

                                // Try to extract JSON from response (in case there are HTML warnings)
                                const jsonMatch = text.match(/\{.*\}/s);
                                if (jsonMatch) {
                                    try {
                                        return JSON.parse(jsonMatch[0]);
                                    } catch (e) {
                                        console.error('JSON parse error on extracted JSON:', e);
                                        console.error('Extracted JSON:', jsonMatch[0]);
                                    }
                                }

                                // Fallback: try to parse the whole response
                                try {
                                    return JSON.parse(text);
                                } catch (e) {
                                    console.error('JSON parse error:', e);
                                    console.error('Response text:', text);
                                    throw new Error('Invalid JSON response: ' + text);
                                }
                            });
                        })
                        .then(data => {
                            console.log('Parsed response:', data);

                            if (data.success) {
                                alert('Inmate added successfully!');

                                // Close modal
                                modal.style.display = 'none';

                                // Reset form
                                form.reset();

                                // Refresh the table
                                loadInmateTable();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            console.error('Error details:', error.message);
                            alert('An error occurred while saving the inmate. Check console for details.');
                        })
                        .finally(() => {
                            // Reset button
                            submitBtn.textContent = originalText;
                            submitBtn.disabled = false;
                        });
                    });
                }

                // Add close button handlers
                const closeBtns = document.querySelectorAll('.close-btn');
                closeBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        modal.style.display = 'none';
                    });
                });

                // Close modal when clicking outside
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        modal.style.display = 'none';
                    }
                });

                // Load initial data
                loadInmateTable();
                loadInmateStats();
            }
        } else {
            console.error('Inmate management elements not found');
            console.log('Add button:', addBtn);
            console.log('Modal:', modal);
        }
    }, 500); // Increased timeout
}

// Function to load inmate table data
function loadInmateTable() {
    console.log('Loading inmate table...');

    fetch('inmate_handlers.php?action=get_inmates&page=1&limit=10')
        .then(response => response.json())
        .then(data => {
            console.log('Inmate data loaded:', data);

            if (data.success) {
                displayInmateTable(data.inmates);
            } else {
                console.error('Error loading inmates:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading inmate table:', error);
        });
}

// Function to display inmates in the table
function displayInmateTable(inmates) {
    const tbody = document.getElementById('inmate-table-body');
    if (!tbody) {
        console.error('Table body not found');
        return;
    }

    tbody.innerHTML = '';

    if (inmates.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="no-data">No inmates found</td></tr>';
        return;
    }

    inmates.forEach(inmate => {
        const row = document.createElement('tr');
        const age = inmate.date_of_birth ? calculateAge(inmate.date_of_birth) : 'N/A';

        row.innerHTML = `
            <td>${inmate.inmate_id}</td>
            <td class="photo-cell">
                <img src="${inmate.mugshot_path || '../Assets/mugshots/'}"
                     alt="Mugshot" class="mugshot-thumb">
            </td>
            <td>${inmate.first_name} ${inmate.middle_name || ''} ${inmate.last_name}</td>
            <td>${inmate.gender}</td>
            <td>${age}</td>
            <td>${formatDate(inmate.booking_date)}</td>
            <td class="crime-cell">${inmate.crime_committed}</td>
            <td>${inmate.cell_number || 'N/A'}</td>
            <td><span class="status-badge status-${inmate.status.toLowerCase()}">${inmate.status}</span></td>
            <td class="actions-cell">
                <button class="btn btn-sm btn-view" onclick="viewInmate(${inmate.inmate_id})" title="View Details">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-edit" onclick="editInmate(${inmate.inmate_id})" title="Edit">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-delete" onclick="deleteInmate(${inmate.inmate_id})" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// Function to load inmate statistics
function loadInmateStats() {
    // Check if we're on the inmates page and elements exist
    if (!document.getElementById('total-inmates')) {
        console.log('Inmate stats elements not found, skipping stats load');
        return;
    }

    console.log('Loading inmate stats...');

    fetch('inmate_handlers.php?action=get_stats')
        .then(response => response.json())
        .then(data => {
            console.log('Stats loaded:', data);

            if (data.success) {
                document.getElementById('total-inmates').textContent = data.stats.total_inmates;
                document.getElementById('active-inmates').textContent = data.stats.active_inmates;
                document.getElementById('released-inmates').textContent = data.stats.released_inmates;
                document.getElementById('available-cells').textContent = data.stats.available_cells;
            }
        })
        .catch(error => {
            console.error('Error loading stats:', error);
        });
}

// Helper functions
function calculateAge(dateOfBirth) {
    const today = new Date();
    const birthDate = new Date(dateOfBirth);
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }

    return age;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString();
}

// Placeholder functions for actions
function viewInmate(id) {
    console.log('View inmate:', id);
    alert('View inmate functionality will be implemented');
}

function editInmate(id) {
    console.log('Edit inmate:', id);
    alert('Edit inmate functionality will be implemented');
}

function deleteInmate(id) {
    console.log('Delete inmate:', id);
    if (confirm('Are you sure you want to delete this inmate?')) {
        fetch('inmate_handlers.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_inmate',
                inmate_id: id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Inmate deleted successfully!');
                loadInmateTable();
                loadInmateStats();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the inmate.');
        });
    }
}

function populateBookingPicker() {
    const picker = document.getElementById('booking_picker');
    if (!picker) return;
    fetch('inmate_handlers.php?action=get_bookings')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            picker.innerHTML = '<option value="">-- Select existing booking --</option>';
            data.bookings.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.bookingNumber;
                opt.textContent = `${b.bookingNumber} - ${b.fullName || ''}`;
                opt.dataset.fullName = b.fullName || '';
                opt.dataset.gender = b.gender || '';
                opt.dataset.age = b.age || '';
                picker.appendChild(opt);
            });
        })
        .catch(console.error);

    picker.addEventListener('change', () => {
        const sel = picker.options[picker.selectedIndex];
        if (!sel || !sel.value) return;
        // Fetch full details for richer prefill
        fetch(`../Booking/api/details.php?bookingNumber=${encodeURIComponent(sel.value)}`)
            .then(r => r.json())
            .then(data => {
                const d = data.record || {};
                const set = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
                const [first, ...rest] = (d.fullName || '').split(' ');
                const last = rest.length ? rest[rest.length - 1] : '';
                const middle = rest.length > 1 ? rest.slice(0, -1).join(' ') : '';
                set('first_name', first);
                set('last_name', last);
                set('middle_name', middle);
                set('gender', d.gender);
                set('date_of_birth', d.dob);
                set('crime_committed', d.charges);
                set('address', '');
                set('phone_number', d.emergencyPhone);
            })
            .catch(console.error);
    });
}

// Hook into init of inmate management
// Find and modify InmateManager.init call to populate booking picker after DOM ready
// We'll call it after load of inmate.php

// Enhance loadContent to call populateBookingPicker after inmate.php loads
// (already defined above) modify where it checks url === 'inmate.php'