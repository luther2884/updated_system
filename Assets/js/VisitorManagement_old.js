window.VisitorManagement = {
    init(container) {
        console.log("VisitorManagement initialized");
        
        this.visitors = [];
        this.currentVisitorId = null;
        this.isEditMode = false;

        // API endpoint
        this.API_ENDPOINT = "../VisitorManagement/api.php";

        this.setupEventListeners();
        this.loadVisitors();
    },

    assignQueueNumber(visitor) {
        visitor.queueNumber = this.currentQueueNumber;
        this.currentQueueNumber++;
        localStorage.setItem('queueNumber', this.currentQueueNumber);
    },

    setupEventListeners() {
        // Dashboard stats
        const statTotal = document.getElementById('statTotal');
        const statInside = document.getElementById('statInside');
        const statOut = document.getElementById('statOut');

        if (statTotal && statInside && statOut) {
            const total = this.visitors.length;
            const inside = this.visitors.filter(v => v.status === 'inside').length;
            const out = this.visitors.filter(v => v.status === 'out').length;

            statTotal.textContent = total;
            statInside.textContent = inside;
            statOut.textContent = out;
        }

        // Registration form
        const regForm = document.getElementById('visitorForm');
        const feedback = document.getElementById('feedback');

        if (regForm && feedback) {
            regForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const newVisitor = {
                    id: this.visitors.length + 1,
                    name: document.getElementById('fullName').value,
                    contact: document.getElementById('contactNumber').value,
                    company: document.getElementById('company').value,
                    purpose: document.getElementById('purpose').value,
                    person: document.getElementById('personToVisit').value,
                    status: "inside",
                    checkInTime: new Date().toISOString().slice(0, 19).replace('T',' '),
                    checkOutTime: ""
                };
                this.assignQueueNumber(newVisitor);
                this.visitors.push(newVisitor);
                feedback.textContent = 'Visitor registered successfully!';
                feedback.classList.add('success');
                regForm.reset();
            });
        }

        // Visitor List
        const tableBody = document.querySelector('#visitorTable tbody');
        const searchName = document.getElementById('searchName');
        const filterStatus = document.getElementById('filterStatus');
        const filterBtn = document.getElementById('filterBtn');

        if (tableBody) {
            this.renderTable(this.visitors);

            if (filterBtn) {
                filterBtn.addEventListener('click', () => {
                    const nameVal = searchName ? searchName.value.trim().toLowerCase() : '';
                    const statusVal = filterStatus ? filterStatus.value : '';

                    let filtered = this.visitors;

                    if (nameVal) {
                        filtered = filtered.filter(v => v.name.toLowerCase().includes(nameVal));
                    }
                    if (statusVal) {
                        filtered = filtered.filter(v => v.status === statusVal);
                    }
                    this.renderTable(filtered);
                });
            }
        }

        // Profile page
        const profileVisitor = JSON.parse(localStorage.getItem('profileVisitor'));
        if (profileVisitor) {
            const profileId = document.getElementById('profileId');
            const profileName = document.getElementById('profileName');
            const profileContact = document.getElementById('profileContact');
            const profileCompany = document.getElementById('profileCompany');
            const profilePurpose = document.getElementById('profilePurpose');
            const profilePerson = document.getElementById('profilePerson');
            const profileStatus = document.getElementById('profileStatus');
            const profileIn = document.getElementById('profileIn');
            const profileOut = document.getElementById('profileOut');

            if (profileId) profileId.textContent = profileVisitor.id;
            if (profileName) profileName.textContent = profileVisitor.name;
            if (profileContact) profileContact.textContent = profileVisitor.contact;
            if (profileCompany) profileCompany.textContent = profileVisitor.company;
            if (profilePurpose) profilePurpose.textContent = profileVisitor.purpose;
            if (profilePerson) profilePerson.textContent = profileVisitor.person;
            if (profileStatus) profileStatus.textContent = profileVisitor.status;
            if (profileIn) profileIn.textContent = profileVisitor.checkInTime;
            if (profileOut) profileOut.textContent = profileVisitor.checkOutTime || "-";
        }

        // Badge preview
        const visitorForm = document.getElementById('visitorForm');
        if (visitorForm) {
            visitorForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const name = document.getElementById('fullName')?.value;
                const purpose = document.getElementById('purpose')?.value;
                const badgePreview = document.getElementById('badgePreview');
                
                if (badgePreview && name && purpose) {
                    badgePreview.innerHTML = `
                        <strong>Visitor:</strong> ${name}<br>
                        <strong>Purpose:</strong> ${purpose}<br>
                        <strong>Queue #:</strong> ${this.currentQueueNumber}
                    `;
                }
            });
        }
    },

    renderTable(data) {
        const tableBody = document.querySelector('#visitorTable tbody');
        if (!tableBody) return;

        tableBody.innerHTML = '';
        data.forEach(v => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${v.id}</td>
                <td>${v.name}</td>
                <td>${v.contact}</td>
                <td>${v.status}</td>
                <td>${v.checkInTime}</td>
                <td>${v.checkOutTime || '-'}</td>
            `;
            tr.addEventListener('click', () => {
                // go to profile page with this visitor
                localStorage.setItem('profileVisitor', JSON.stringify(v));
                // Note: In a real implementation, you might want to trigger a page change
                // instead of using window.location.href
            });
            tableBody.appendChild(tr);
        });
    },

    initializeWebcam() {
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const snap = document.getElementById('snap');

        if (video && canvas && snap) {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(stream => video.srcObject = stream)
                .catch(err => console.error("Camera error:", err));

            snap.addEventListener('click', () => {
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            });
        }
    },

    showPage(pageId) {
        document.querySelectorAll("section.page").forEach(sec => sec.classList.remove("active"));
        const targetPage = document.getElementById(pageId);
        if (targetPage) {
            targetPage.classList.add("active");
        }

        const titles = {
            dashboardPage: "Dashboard",
            registerPage: "Register Visitor",
            listPage: "Visitor List",
            profilePage: "Visitor Profile"
        };
        
        const pageTitle = document.getElementById("pageTitle");
        if (pageTitle) {
            pageTitle.innerText = titles[pageId] || "Unknown Page";
        }
        
        const backBtn = document.getElementById("backBtn");
        if (backBtn) {
            backBtn.style.display = pageId === "dashboardPage" ? "none" : "inline-block";
            backBtn.onclick = () => this.showPage("dashboardPage");
        }
    },

    destroy() {
        console.log("VisitorManagement destroyed");
        // Clean up any event listeners or resources
    }
};