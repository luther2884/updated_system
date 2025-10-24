window.SentenceTracking = {
    init(container) {
        console.log("SentenceTracking initialized");
        
        const modal = document.getElementById("sentenceModal");
        const openModalBtn = document.getElementById("openModalBtn");
        const closeModalBtn = document.getElementById("closeModalBtn");
        const form = document.getElementById("sentenceForm");
        const tableBody = document.getElementById("sentenceTableBody");
        const loadingIcon = document.getElementById("loadingIcon");
        const modalTitle = document.getElementById("modalTitle");

        let editMode = false;
        let currentSentenceId = null;
        let currentAction = 'add'; // Track current action (add/edit)
        
        // Track which inmates are already added to sentence tracking
        let addedInmateIds = new Set();
        
        // API endpoint
        const API_ENDPOINT = "../SentenceTracking/api.php";

        // Load sentences on initialization
        loadSentences();
        
        // Load existing sentences first, then load inmates
        async function initializeData() {
            await loadExistingSentences();
            await loadAvailableInmates();
        }
        
        initializeData();
        
        // Handle inmate selection validation
        function validateInmateSelection() {
            const hiddenInput = document.getElementById('inmate_id');
            const inmateNameField = document.getElementById('inmate_name');
            
            if (hiddenInput && hiddenInput.value) {
                // Check for duplicate inmate in real-time (only for new records)
                if (currentAction === 'add') {
                    checkForDuplicateInmate(hiddenInput.value);
                }
            }
        }

        // Check if the selected inmate already has a sentence record
        function checkForDuplicateInmate(inmateId) {
            if (!inmateId) return false;
            const idStr = inmateId.toString();
            const hiddenInput = document.getElementById('inmate_id');
            const nameInput = document.getElementById('inmate_name');
            const searchInput = document.getElementById('inmate_search');
            const saveBtn = document.querySelector('button[type="submit"]');

            if (addedInmateIds.has(idStr)) {
                // Notify user and clear selection to avoid duplicate
                alert('This inmate already has a sentence record. To modify it, please edit the existing record.');
                if (hiddenInput) hiddenInput.value = '';
                if (nameInput) nameInput.value = '';
                if (searchInput) searchInput.value = '';
                if (saveBtn) saveBtn.disabled = true;
                // Re-focus the search input for convenience
                if (searchInput) searchInput.focus();
                return true;
            }

            // If not duplicate, ensure save button is enabled
            if (saveBtn) saveBtn.disabled = false;
            return false;
        }

        // Open modal
        if (openModalBtn) {
            openModalBtn.onclick = async () => {
                modal.style.display = "flex";
                form.reset();
                modalTitle.textContent = "Add Sentence Record";
                editMode = false;
                currentSentenceId = null;
                currentAction = 'add';
                
                // Refresh existing sentences and inmate list
                await loadExistingSentences();
                await loadAvailableInmates();
                
                // Reset inmate selection
                const searchInput = document.getElementById('inmate_search');
                const hiddenInput = document.getElementById('inmate_id');
                const inmateNameField = document.getElementById('inmate_name');
                if (searchInput) searchInput.value = '';
                if (hiddenInput) hiddenInput.value = '';
                if (inmateNameField) inmateNameField.value = '';
                hideDropdown();
            };
        }

        // Close modal
        if (closeModalBtn) {
            closeModalBtn.onclick = () => (modal.style.display = "none");
        }
        
        // Add real-time validation for sentence length fields
        const sentenceYearsField = document.getElementById('sentence_years');
        const sentenceMonthsField = document.getElementById('sentence_months');
        const sentenceDaysField = document.getElementById('sentence_days');
        
        if (sentenceYearsField) {
            sentenceYearsField.addEventListener('input', validateSentenceFields);
        }
        if (sentenceMonthsField) {
            sentenceMonthsField.addEventListener('input', validateSentenceFields);
        }
        if (sentenceDaysField) {
            sentenceDaysField.addEventListener('input', validateSentenceFields);
        }
        
        // Disable outside-click-to-close for this modal; only explicit close button should close it

        // Handle form submit
        if (form) {
            form.onsubmit = async (e) => {
                e.preventDefault();
                if (loadingIcon) loadingIcon.style.display = "inline-block";

                try {
                    // Validate sentence length inputs
                    const years = parseFloat(document.getElementById('sentence_years').value) || 0;
                    const months = parseFloat(document.getElementById('sentence_months').value) || 0;
                    const days = parseFloat(document.getElementById('sentence_days').value) || 0;
                    
                    // Check for negative numbers
                    if (years < 0 || months < 0 || days < 0) {
                        alert('Please enter valid positive numbers for years, months, and days.');
                        return;
                    }
                    
                    // Check months range (0-11)
                    if (months > 11) {
                        alert('Months must be between 0 and 11. If you need 12 months, please add 1 year instead.');
                        document.getElementById('sentence_months').focus();
                        return;
                    }
                    
                    // Check days range (0-30)
                    if (days > 30) {
                        alert('Days must be between 0 and 30. If you need more days, please add months instead.');
                        document.getElementById('sentence_days').focus();
                        return;
                    }
                    
                    // Convert to total years (months/12 + days/365)
                    const totalYears = years + (months / 12) + (days / 365);
                    
                    // Set the hidden field with total years
                    document.getElementById('sentence_length').value = totalYears.toFixed(2);

                    const formData = new FormData(form);
                    formData.append('action', 'save_sentence');
                    
                    if (editMode && currentSentenceId) {
                        formData.append('sentence_id', currentSentenceId);
                    }

                    const response = await fetch(API_ENDPOINT, {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();
                    
                    if (result.success) {
                        alert(result.message);
                        form.reset();
                        modal.style.display = "none";
                        
                        // Refresh sentences and inmate list
                        await loadExistingSentences();
                        await loadAvailableInmates();
                        loadSentences(); // Reload the table
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                } finally {
                    if (loadingIcon) loadingIcon.style.display = "none";
                }
            };
        }

        // Load sentences from API
        async function loadSentences() {
            try {
                const response = await fetch(`${API_ENDPOINT}?action=sentences`);
                const result = await response.json();
                
                if (result.success) {
                    renderSentences(result.data);
                } else {
                    console.error('Error loading sentences:', result.message);
                }
            } catch (error) {
                console.error('Error loading sentences:', error);
            }
        }

        // Render sentences in table
        function renderSentences(sentences) {
            if (!tableBody) return;
            tableBody.innerHTML = '';
            
            // Make table occupy full width and increase size
            const sentenceTrackingTable = document.querySelector('#sentenceTrackingTable');
            if (sentenceTrackingTable) {
                sentenceTrackingTable.style.width = '100%';
                sentenceTrackingTable.style.maxWidth = 'none';
                sentenceTrackingTable.style.tableLayout = 'fixed';
                sentenceTrackingTable.style.fontSize = '14px';
                sentenceTrackingTable.style.lineHeight = '1.4';
            }

            // Reduce margin of the main content area to make the table appear larger
            const mainContentArea = document.querySelector('main');
            if (mainContentArea) {
                mainContentArea.style.margin = '10px 20px'; // Reduce horizontal margins from 105px to 20px
                mainContentArea.style.maxWidth = 'none'; // Remove any max-width constraints
                mainContentArea.style.width = 'calc(100% - 40px)'; // Use almost full width
                mainContentArea.style.paddingTop = '60px'; // Ensure space for section title
            }

            // Reduce padding of the table container
            const tableContainer = document.querySelector('.main-content-container');
            if (tableContainer) {
                tableContainer.style.padding = '5px'; // Reduce padding from 10px to 5px
                tableContainer.style.maxWidth = 'none'; // Remove any max-width constraints
                tableContainer.style.paddingTop = '80px'; // Ensure space for section title and header
            }

            // Ensure section title is visible
            const sectionTitle = document.querySelector('.section-title, h1, h2, .page-title');
            if (sectionTitle) {
                sectionTitle.style.position = 'relative';
                sectionTitle.style.zIndex = '10';
                sectionTitle.style.backgroundColor = 'transparent';
                sectionTitle.style.padding = '10px 0';
                sectionTitle.style.marginTop = '0';
            }
            
            if (sentences.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="9" style="text-align: center; padding: 20px; color: #666;">No sentence records found.</td></tr>';
                return;
            }
            
            sentences.forEach((sentence, index) => {
                const row = tableBody.insertRow();
                const release = formatDate(sentence.expected_release_date);
                const arrested = formatDate(sentence.date_arrested);
                const convicted = formatDate(sentence.date_convicted);
                
                // Format sentence length to show years, months, days using individual fields
                const years = parseInt(sentence.sentence_length_years) || 0;
                const months = parseInt(sentence.sentence_length_months) || 0;
                const days = parseInt(sentence.sentence_length_days) || 0;
                
                // Show only non-zero components for clarity
                let fullSentenceDisplay = '';
                if (years > 0) fullSentenceDisplay += `${years} yr${years !== 1 ? 's' : ''}`;
                if (months > 0) fullSentenceDisplay += (fullSentenceDisplay ? ', ' : '') + `${months} mo${months !== 1 ? 's' : ''}`;
                if (days > 0) fullSentenceDisplay += (fullSentenceDisplay ? ', ' : '') + `${days} day${days !== 1 ? 's' : ''}`;
                if (!fullSentenceDisplay) fullSentenceDisplay = '0 days';
                
                // Calculate remaining time using individual fields
                const convictedDate = new Date(sentence.date_convicted);
                const today = new Date();
                const timeServed = Math.floor((today - convictedDate) / (1000 * 60 * 60 * 24)); // days served
                
                // Convert individual fields to total days
                const totalDays = (years * 365) + (months * 30) + days; // Total sentence in days
                const creditsDays = Math.floor((sentence.credits_months || 0) * 30); // Credits in days
                const remainingDays = Math.max(0, totalDays - timeServed - creditsDays);
                
                // Convert remaining days to years, months, days
                const remainingYears = Math.floor(remainingDays / 365.25);
                const remainingMonthsOnly = Math.floor((remainingDays % 365.25) / 30.44);
                const remainingDaysOnly = Math.floor((remainingDays % 365.25) % 30.44);
                
                let remainingDisplay = '';
                if (remainingYears > 0) remainingDisplay += `${remainingYears} yr${remainingYears !== 1 ? 's' : ''}`;
                if (remainingMonthsOnly > 0) remainingDisplay += (remainingDisplay ? ', ' : '') + `${remainingMonthsOnly} mo${remainingMonthsOnly !== 1 ? 's' : ''}`;
                if (remainingDaysOnly > 0) remainingDisplay += (remainingDisplay ? ', ' : '') + `${remainingDaysOnly} day${remainingDaysOnly !== 1 ? 's' : ''}`;
                if (!remainingDisplay) remainingDisplay = 'Completed';
                
                // Color coding for remaining time
                let remainingColor = '#28a745'; // Green for plenty of time
                if (remainingDays <= 30) remainingColor = '#ffc107'; // Yellow for less than 30 days
                if (remainingDays <= 7) remainingColor = '#dc3545'; // Red for less than 7 days
                
                row.innerHTML = `
                    <td style="text-align: center; font-weight: bold; padding: 12px 8px; vertical-align: middle; width: 5%; font-size: 14px;">${sentence.sequential_number}</td>
                    <td style="text-align: center; font-weight: bold; padding: 12px 8px; vertical-align: middle; width: 8%; font-size: 14px;">${sentence.inmate_id}</td>
                    <td style="text-align: left; padding: 12px 8px; vertical-align: middle; width: 16%; font-size: 14px;">${sentence.last_name}, ${sentence.first_name}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 10%; font-size: 14px;">${arrested}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 10%; font-size: 14px;">${convicted}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 8%; font-size: 14px;">${fullSentenceDisplay}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 6%; font-size: 14px;">${sentence.credits_months} mos</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 8%; font-size: 14px; color: ${remainingColor}; font-weight: bold;">${remainingDisplay}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 10%; font-size: 14px;">${release}</td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; width: 8%; font-size: 14px;">
                        <span class="status ${sentence.status.toLowerCase().replace(' ', '-')}" style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">${sentence.status}</span>
                    </td>
                    <td style="text-align: center; padding: 12px 8px; vertical-align: middle; white-space: nowrap; width: 12%;">
                        <button class="edit-btn" data-id="${sentence.sentence_id}" style="background: #28a745; color: white; border: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; margin: 0 2px;">Edit</button>
                        <button class="archive-btn" data-id="${sentence.sentence_id}" style="background: #dc3545; color: white; border: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; margin: 0 2px;">Archive</button>
                        <button class="print-btn" data-id="${sentence.sentence_id}" style="background: #6c757d; color: white; border: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; margin: 0 2px;">Print</button>
                        <button class="reduce-btn" data-id="${sentence.sentence_id}" style="background: #17a2b8; color: white; border: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; margin: 0 2px;">Reduce</button>
                    </td>`;
            });

            attachRowEvents();
        }

        // Attach event listeners to table rows
        function attachRowEvents() {
            // Edit buttons
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await loadSentenceForEdit(sentenceId);
                };
            });

            // Archive
            document.querySelectorAll('.archive-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    if (confirm('Archive this sentence record?')) {
                        const fd = new FormData();
                        fd.append('action', 'archive_sentence');
                        fd.append('sentence_id', sentenceId);
                        const res = await fetch(API_ENDPOINT, { method: 'POST', body: fd });
                        const r = await res.json();
                        alert(r.message || (r.success ? 'Archived' : 'Failed'));
                        if (r.success) loadSentences();
                    }
                };
            });

            // Print
            document.querySelectorAll('.print-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await printSentence(sentenceId);
                };
            });

            // Reductions
            document.querySelectorAll('.reduce-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await computeReductions(sentenceId);
                };
            });
            // Delete
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    if (!confirm('Delete this sentence record? This action cannot be undone.')) return;
                    const fd = new FormData();
                    fd.append('action', 'delete_sentence');
                    fd.append('sentence_id', sentenceId);
                    const res = await fetch(API_ENDPOINT, { method: 'POST', body: fd });
                    const r = await res.json();
                    alert(r.message || (r.success ? 'Deleted' : 'Failed'));
                    if (r.success) loadSentences();
                };
            });
        }

        // Load sentence for editing
        async function loadSentenceForEdit(sentenceId) {
            try {
                const response = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const result = await response.json();
                
                if (result.success) {
                    const sentence = result.data;
                    
                    // Fill form with sentence data
                    document.getElementById('sentence_id').value = sentence.sentence_id;
                    document.getElementById('inmate_id').value = sentence.inmate_id;
                    document.getElementById('inmate_name').value = `${sentence.first_name} ${sentence.last_name}`;
                    document.getElementById('date_arrested').value = sentence.date_arrested;
                    document.getElementById('date_convicted').value = sentence.date_convicted;
                    
                    // Use individual sentence length fields directly
                    document.getElementById('sentence_years').value = sentence.sentence_length_years || 0;
                    document.getElementById('sentence_months').value = sentence.sentence_length_months || 0;
                    document.getElementById('sentence_days').value = sentence.sentence_length_days || 0;
                    
                    // Calculate total years for backward compatibility
                    const totalYears = (parseInt(sentence.sentence_length_years) || 0) + 
                                     ((parseInt(sentence.sentence_length_months) || 0) / 12) + 
                                     ((parseInt(sentence.sentence_length_days) || 0) / 365);
                    document.getElementById('sentence_length').value = totalYears.toFixed(2);
                    
                    document.getElementById('credits').value = sentence.credits_months;
                    document.getElementById('status').value = sentence.status;
                    
                    // Show modal in edit mode
                    modalTitle.textContent = "Edit Sentence Record";
                    editMode = true;
                    currentSentenceId = sentenceId;
                    modal.style.display = "flex";
                } else {
                    alert('Error loading sentence: ' + result.message);
                }
            } catch (error) {
                alert('Error loading sentence: ' + error.message);
            }
        }

        // Load existing sentences to track which inmates are already added
        async function loadExistingSentences() {
            try {
                const response = await fetch(`${API_ENDPOINT}?action=sentences`);
                const result = await response.json();
                
                if (result.success && result.data) {
                    addedInmateIds.clear();
                    result.data.forEach(sentence => {
                        addedInmateIds.add(sentence.inmate_id.toString());
                    });
                    console.log('Added inmate IDs:', Array.from(addedInmateIds));
                }
            } catch (error) {
                console.error('Error loading existing sentences:', error);
            }
        }
        
        // Load available inmates for searchable dropdown
        async function loadAvailableInmates() {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=available_inmates`);
                const j = await res.json();
                if (!j.success) return;
                
                // Store inmates data globally for filtering
                window.availableInmates = j.data;
                
                // Setup searchable dropdown
                setupSearchableDropdown();
                
            } catch (e) {
                console.error('Failed to load available inmates:', e);
            }
        }
        
        // Setup searchable dropdown functionality
        function setupSearchableDropdown() {
            const searchInput = document.getElementById('inmate_search');
            const hiddenInput = document.getElementById('inmate_id');
            const nameInput = document.getElementById('inmate_name');
            const dropdown = document.getElementById('inmate_dropdown');
            const dropdownArrow = document.getElementById('dropdown_arrow');
            
            if (!searchInput || !hiddenInput || !dropdown || !dropdownArrow) return;
            
            // Show dropdown on focus
            searchInput.addEventListener('focus', () => {
                showDropdown();
            });
            
            // Handle typing
            searchInput.addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase();
                filterAndShowOptions(query, true); // true = typing mode
            });
            
            // Handle dropdown arrow click
            dropdownArrow.addEventListener('click', () => {
                if (dropdown.style.display === 'none') {
                    showDropdown();
                } else {
                    hideDropdown();
                }
            });
            
            // Handle keyboard navigation
            searchInput.addEventListener('keydown', (e) => {
                const options = dropdown.querySelectorAll('.dropdown-option:not(.disabled)');
                const selected = dropdown.querySelector('.dropdown-option.selected');
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (selected) {
                        const next = selected.nextElementSibling;
                        if (next && !next.classList.contains('disabled')) {
                            selected.classList.remove('selected');
                            next.classList.add('selected');
                        }
                    } else if (options.length > 0) {
                        options[0].classList.add('selected');
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (selected) {
                        const prev = selected.previousElementSibling;
                        if (prev && !prev.classList.contains('disabled')) {
                            selected.classList.remove('selected');
                            prev.classList.add('selected');
                        }
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (selected && !selected.classList.contains('disabled')) {
                        selectInmate(selected);
                    }
                } else if (e.key === 'Escape') {
                    hideDropdown();
                }
            });
            
            // Hide dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !dropdown.contains(e.target) && !dropdownArrow.contains(e.target)) {
                    hideDropdown();
                }
            });
        }
        
        // Show dropdown with all inmates
        function showDropdown() {
            const dropdown = document.getElementById('inmate_dropdown');
            if (!dropdown) return;
            
            const searchInput = document.getElementById('inmate_search');
            const query = searchInput ? searchInput.value.toLowerCase() : '';
            filterAndShowOptions(query, false); // false = click mode
            dropdown.style.display = 'block';
        }
        
        // Hide dropdown
        function hideDropdown() {
            const dropdown = document.getElementById('inmate_dropdown');
            if (dropdown) {
                dropdown.style.display = 'none';
            }
        }
        
        // Filter and show options based on query and mode
        function filterAndShowOptions(query = '', isTyping = false) {
            const dropdown = document.getElementById('inmate_dropdown');
            if (!dropdown) return;
            
            if (!window.availableInmates) {
                dropdown.innerHTML = '<div class="dropdown-option disabled">Loading inmates...</div>';
                return;
            }
            
            dropdown.innerHTML = '';
            
            // Filter inmates based on query
            const filteredInmates = window.availableInmates.filter(inmate => {
                const fullName = (inmate.full_name || `${inmate.last_name}, ${inmate.first_name}`).toLowerCase();
                const inmateId = inmate.inmate_id.toString();
                return fullName.includes(query) || inmateId.includes(query);
            });
            
            // Show all inmates when typing, filter when clicking
            const inmatesToShow = isTyping ? filteredInmates : filteredInmates.filter(inmate => 
                !addedInmateIds.has(inmate.inmate_id.toString())
            );
            
            if (inmatesToShow.length === 0) {
                if (query.length > 0) {
                    dropdown.innerHTML = '<div class="dropdown-option disabled">No inmates found matching "' + query + '"</div>';
                } else {
                    dropdown.innerHTML = '<div class="dropdown-option disabled">No available inmates</div>';
                }
                return;
            }
            
            inmatesToShow.forEach(inmate => {
                const option = document.createElement('div');
                option.className = 'dropdown-option';
                option.dataset.inmateId = inmate.inmate_id;
                option.dataset.inmateName = inmate.full_name || `${inmate.first_name} ${inmate.last_name}`;
                
                const isAdded = addedInmateIds.has(inmate.inmate_id.toString());
                if (isAdded) {
                    option.textContent = `🔒 ${inmate.full_name || `${inmate.last_name}, ${inmate.first_name}`} (ID: ${inmate.inmate_id}) - Already Added`;
                    option.classList.add('disabled');
                } else {
                    option.textContent = `✅ ${inmate.full_name || `${inmate.last_name}, ${inmate.first_name}`} (ID: ${inmate.inmate_id})`;
                }
                
                option.addEventListener('click', () => {
                    if (!option.classList.contains('disabled')) {
                        selectInmate(option);
                    }
                });
                
                dropdown.appendChild(option);
            });
        }
        
        // Select an inmate
        function selectInmate(option) {
            const searchInput = document.getElementById('inmate_search');
            const hiddenInput = document.getElementById('inmate_id');
            const nameInput = document.getElementById('inmate_name');
            
            if (searchInput) searchInput.value = option.textContent.replace(' - Already Added', '').replace('✅ ', '').replace('🔒 ', '');
            if (hiddenInput) hiddenInput.value = option.dataset.inmateId;
            if (nameInput) nameInput.value = option.dataset.inmateName;
            
            // Validate selection
            validateInmateSelection();
            
            hideDropdown();

            // Fetch full inmate details and pre-fill related fields (date admitted -> date_arrested, expected_release)
            (async () => {
                try {
                    const inmateId = option.dataset.inmateId;
                    if (!inmateId) return;

                    // Use InmateManagement API to get full data
                    const res = await fetch(`../InmateManagement/api.php?action=inmate_full&inmate_id=${encodeURIComponent(inmateId)}`, { credentials: 'same-origin' });
                    const data = await res.json();
                    if (!data || !data.success || !data.inmate) return;

                    const inmate = data.inmate;

                    // If inmate has date_admitted, prefill Date Arrested input
                    const dateArrestedInput = document.getElementById('date_arrested');
                    if (dateArrestedInput && inmate.date_admitted) {
                        // Ensure YYYY-MM-DD format for <input type="date">
                        const d = new Date(inmate.date_admitted);
                        if (!isNaN(d)) {
                            const iso = d.toISOString().slice(0,10);
                            dateArrestedInput.value = iso;
                        }
                    }

                    // Prefill expected release into read-only field if present
                    const expectedReleaseInput = document.getElementById('expected_release_inmate');
                    if (expectedReleaseInput && inmate.expected_release_date) {
                        const d2 = new Date(inmate.expected_release_date);
                        if (!isNaN(d2)) {
                            expectedReleaseInput.value = d2.toISOString().slice(0,10);
                        }
                    } else if (expectedReleaseInput) {
                        expectedReleaseInput.value = '';
                    }

                    // If inmate has date_convicted (or as fallback date_admitted) and expected_release_date, auto-calc sentence length
                    const convict = inmate.date_convicted || inmate.date_admitted;
                    if (convict && inmate.expected_release_date) {
                        const start = new Date(convict);
                        const end = new Date(inmate.expected_release_date);
                        if (!isNaN(start) && !isNaN(end) && end > start) {
                            // Calculate difference in years, months, days
                            let years = end.getUTCFullYear() - start.getUTCFullYear();
                            let months = end.getUTCMonth() - start.getUTCMonth();
                            let days = end.getUTCDate() - start.getUTCDate();

                            if (days < 0) {
                                months -= 1;
                                // borrow days from previous month of 'end'
                                const prevMonth = new Date(end.getUTCFullYear(), end.getUTCMonth(), 0);
                                days += prevMonth.getUTCDate();
                            }
                            if (months < 0) {
                                years -= 1;
                                months += 12;
                            }

                            years = Math.max(0, years);
                            months = Math.max(0, months);
                            days = Math.max(0, days);

                            const yearsField = document.getElementById('sentence_years');
                            const monthsField = document.getElementById('sentence_months');
                            const daysField = document.getElementById('sentence_days');
                            const totalHidden = document.getElementById('sentence_length');

                            if (yearsField) yearsField.value = years;
                            if (monthsField) monthsField.value = months;
                            if (daysField) daysField.value = days;

                            // set hidden total years (approx)
                            if (totalHidden) {
                                const totalYears = years + (months / 12) + (days / 365);
                                totalHidden.value = totalYears.toFixed(2);
                            }
                        }
                    }
                } catch (err) {
                    console.error('Failed to fetch inmate details for prefill:', err);
                }
            })();
        }

        // Delete sentence
        async function printSentence(sentenceId) {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const j = await res.json();
                if (!j.success) return alert('Failed to load sentence');
                const s = j.data;
                const style = `<style>body{font-family:Arial;padding:20px}h2{margin:0 0 10px}.row{display:flex;gap:16px;margin:6px 0}.label{width:200px;color:#555}.value{font-weight:bold}</style>`;
                const row = (l,v)=>`<div class="row"><div class="label">${l}</div><div class="value">${v??'N/A'}</div></div>`;
                const html = `<html><head><title>Sentence #${s.sentence_id}</title>${style}</head><body>
                    <h2>Sentence Record</h2>
                    ${row('Sentence ID', s.sentence_id)}
                    ${row('Inmate ID', s.inmate_id)}
                    ${row('Inmate Name', `${s.first_name} ${s.last_name}`)}
                    ${row('Date Arrested', s.date_arrested)}
                    ${row('Date Convicted', s.date_convicted)}
                    ${row('Sentence Length (Years)', s.sentence_length_years)}
                    ${row('Credits (Months)', s.credits_months)}
                    ${row('Expected Release', s.expected_release_date)}
                    ${row('Status', s.status)}
                </body></html>`;
                const win = window.open('', '_blank');
                if (!win) return;
                win.document.write(html);
                win.document.close();
                win.focus();
                win.print();
            } catch (e) {
                alert('Print failed: ' + e.message);
            }
        }

        async function computeReductions(sentenceId) {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const j = await res.json();
                if (!j.success) return alert('Failed to load sentence');
                const s = j.data;
                // Simple calculator: convert years to months, subtract credits, plus behavior reduction (10% of remaining months capped at 12 months)
                const totalMonths = Math.round((parseFloat(s.sentence_length_years)||0) * 12);
                const credits = parseInt(s.credits_months||0,10);
                const remaining = Math.max(0, totalMonths - credits);
                const behavior = Math.min(12, Math.round(remaining * 0.10));
                const reducedMonths = Math.max(0, remaining - behavior);
                alert(`Computed Reductions:\nTotal: ${totalMonths} mos\nCredits: -${credits} mos\nGood Behavior: -${behavior} mos\n= Remaining: ${reducedMonths} mos`);
            } catch (e) {
                alert('Reduction calc failed: ' + e.message);
            }
        }

        // Format date for display
        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
        
        // Validate sentence length fields in real-time
        function validateSentenceFields() {
            const yearsField = document.getElementById('sentence_years');
            const monthsField = document.getElementById('sentence_months');
            const daysField = document.getElementById('sentence_days');
            
            if (!yearsField || !monthsField || !daysField) return;
            
            const years = parseFloat(yearsField.value) || 0;
            const months = parseFloat(monthsField.value) || 0;
            const days = parseFloat(daysField.value) || 0;
            
            // Clear previous error styling
            yearsField.classList.remove('error');
            monthsField.classList.remove('error');
            daysField.classList.remove('error');
            
            // Remove existing error messages
            const existingErrors = document.querySelectorAll('.sentence-error-message');
            existingErrors.forEach(error => error.remove());
            
            let hasError = false;
            
            // Check for negative numbers
            if (years < 0) {
                yearsField.classList.add('error');
                showFieldError(yearsField, 'Years cannot be negative');
                hasError = true;
            }
            
            if (months < 0) {
                monthsField.classList.add('error');
                showFieldError(monthsField, 'Months cannot be negative');
                hasError = true;
            }
            
            if (days < 0) {
                daysField.classList.add('error');
                showFieldError(daysField, 'Days cannot be negative');
                hasError = true;
            }
            
            // Check months range (0-11)
            if (months > 11) {
                monthsField.classList.add('error');
                showFieldError(monthsField, 'Months must be 0-11. Use years for 12+ months');
                hasError = true;
            }
            
            // Check days range (0-30)
            if (days > 30) {
                daysField.classList.add('error');
                showFieldError(daysField, 'Days must be 0-30. Use months for 31+ days');
                hasError = true;
            }
            
            // Disable save button if there are errors
            const saveBtn = document.querySelector('button[type="submit"]');
            if (saveBtn) {
                saveBtn.disabled = hasError;
            }
        }
        
        // Show error message below a field
        function showFieldError(field, message) {
            const errorMessage = document.createElement('div');
            errorMessage.className = 'sentence-error-message';
            errorMessage.style.cssText = `
                color: #dc3545;
                font-size: 0.85em;
                margin-top: 4px;
                font-weight: 500;
                display: block;
            `;
            errorMessage.textContent = message;
            
            field.insertAdjacentElement('afterend', errorMessage);
        }
    },

    destroy() {
        console.log("SentenceTracking destroyed");
    }
};