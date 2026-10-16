class OnboardingWizardManager {
    constructor() {
        this.state = {
            currentStep: 1,
            employeeMode: "solo",
            data: {
                categories: [],
                services: [],
                employees: [],
                hours: {}
            }
        };

        this.init();
    }

    generateId() {
        return Math.random().toString(36).substr(2, 9);
    }

    goToStep(stepIndex) {
        this.state.currentStep = stepIndex;
        document.querySelectorAll(".company-step").forEach(el => {
            el.style.display = el.id === "cstep-" + stepIndex ? "block" : "none";
        });
        document.querySelectorAll(".step-indicator").forEach(el => {
            el.classList.toggle("active", parseInt(el.id.replace("ci-", "")) <= stepIndex);
        });
    }

    generateTimeOptions(defaultVal) {
        let html = '<option value="">Zatvorené/Žiadna</option>';
        for (let h = 0; h < 24; h++) {
            for (let m = 0; m < 60; m += 30) {
                const timeStr = String(h).padStart(2, "0") + ":" + String(m).padStart(2, "0");
                html += `<option value="${timeStr}" ${defaultVal === timeStr ? "selected" : ""}>${timeStr}</option>`;
            }
        }
        return html;
    }

    collectHours() {
        const hours = {};
        for (let i = 0; i < 7; i++) {
            const open = document.getElementById("open-" + i)?.value;
            const close = document.getElementById("close-" + i)?.value;
            const breakStart = document.getElementById("break-start-" + i)?.value;
            const breakEnd = document.getElementById("break-end-" + i)?.value;
            
            if (open && close) {
                hours[i + 1] = {
                    open: open,
                    close: close,
                    break_start: breakStart || null,
                    break_end: breakEnd || null
                };
            }
        }
        return hours;
    }

    renderCategories() {
        const container = document.getElementById("category-list");
        if (container) {
            container.innerHTML = this.state.data.categories.map(cat => `
                <span class="ob-chip">
                    ${cat.name} <i class="fas fa-times ms-2 remove-cat-btn" data-id="${cat.temp_id}"></i>
                </span>
            `).join("");
        }
    }

    updateServiceCategorySelect() {
        const select = document.getElementById("svc-cat");
        if (select) {
            select.innerHTML = '<option value="">-- Kategória --</option>' + this.state.data.categories.map(cat => `
                <option value="${cat.temp_id}">${cat.name}</option>
            `).join("");
        }
    }

    renderServices() {
        const container = document.getElementById("service-list");
        if (!container) return;
        
        if (this.state.data.services.length) {
            container.innerHTML = this.state.data.services.map(svc => {
                const cat = this.state.data.categories.find(c => c.temp_id === svc.category_temp_id)?.name || "Bez kategórie";
                return `
                <div class="ob-service-item">
                    <div class="ob-service-info">
                        <div class="ob-service-name">${svc.name}</div>
                        <div class="ob-service-meta">${cat} • ${svc.duration} min • ${svc.price} €</div>
                    </div>
                    <div>
                        <button class="ob-btn-icon-danger remove-svc-btn" data-id="${svc.temp_id}"><i class="fas fa-trash"></i></button>
                    </div>
                </div>`;
            }).join("");
            this.renderEmployeeServiceList();
        } else {
            container.innerHTML = "";
        }
    }

    renderEmployeeServiceList() {
        const container = document.getElementById("emp-svc-list");
        if (container) {
            container.innerHTML = this.state.data.services.map(svc => `
                <label class="ob-chip" style="cursor: pointer;">
                    <input class="form-check-input me-1" type="checkbox" value="${svc.temp_id}" id="emp-svc-${svc.temp_id}" checked style="margin: 0; background-color: transparent; border: 1px solid rgba(59,130,246,0.5);">
                    ${svc.name}
                </label>
            `).join("");
        }
    }

    renderEmployees() {
        const container = document.getElementById("employee-list");
        if (container) {
            container.innerHTML = this.state.data.employees.map(emp => `
                <div class="ob-service-item">
                    <div class="ob-service-info">
                        <div class="ob-service-name">${emp.firstname} ${emp.lastname}</div>
                        <div class="ob-service-meta">${emp.services.length} priradených služieb</div>
                    </div>
                    <div>
                        <button class="ob-btn-icon-danger remove-emp-btn" data-id="${emp.temp_id}"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `).join("");
        }
    }

    async saveHours() {
        const btn = document.getElementById('btnSaveHours');
        const origBtnText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';

        try {
            const res = await fetch("/api/onboarding/step/hours", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: JSON.stringify({ hours: this.collectHours() })
            });
            const data = await res.json();
            if (data.success) {
                this.goToStep(2);
            } else {
                Swal.fire({ icon: "error", title: "Chyba", text: data.error || "Neznáma chyba" });
            }
        } catch (e) {
            Swal.fire({ icon: "error", title: "Chyba", text: "Pripojenie zlyhalo" });
        } finally {
            btn.disabled = false;
            btn.innerHTML = origBtnText;
        }
    }

    async saveServices() {
        if (this.state.data.services.length === 0) {
            return Swal.fire({ icon: "warning", title: "Upozornenie", text: "Pridajte aspoň jednu službu." });
        }

        const btn = document.getElementById('btnSaveServices');
        const origBtnText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';

        try {
            const res = await fetch("/api/onboarding/step/services", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: JSON.stringify({
                    categories: this.state.data.categories,
                    services: this.state.data.services
                })
            });
            const data = await res.json();
            if (data.success) {
                this.state.serviceMap = data.data.serviceMap;
                this.goToStep(3);
            } else {
                Swal.fire({ icon: "error", title: "Chyba", text: data.error || "Neznáma chyba" });
            }
        } catch (e) {
            Swal.fire({ icon: "error", title: "Chyba", text: "Pripojenie zlyhalo" });
        } finally {
            btn.disabled = false;
            btn.innerHTML = origBtnText;
        }
    }
    
    async completeOnboarding() {
        const btn = document.getElementById('btnCompleteOnboarding');
        const origBtnText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Dokončujem...';

        try {
            const resTeam = await fetch("/api/onboarding/step/team", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: JSON.stringify({
                    employeeMode: this.state.employeeMode,
                    employees: this.state.data.employees,
                    serviceMap: this.state.serviceMap
                })
            });
            const dataTeam = await resTeam.json();
            
            if (dataTeam.success) {
                const resComplete = await fetch("/api/onboarding/complete", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest"
                    }
                });
                const dataComplete = await resComplete.json();
                
                if (dataComplete.success) {
                    Swal.fire({ 
                        icon: "success", 
                        title: "Výborne!", 
                        text: "Systém je pripravený.",
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = dataComplete.data.redirect || "/admin/";
                    });
                } else {
                    Swal.fire({ icon: "error", title: "Chyba", text: dataComplete.error || "Neznáma chyba pri dokončovaní" });
                    btn.disabled = false;
                    btn.innerHTML = origBtnText;
                }
            } else {
                Swal.fire({ icon: "error", title: "Chyba", text: dataTeam.error || "Nepodarilo sa uložiť tím" });
                btn.disabled = false;
                btn.innerHTML = origBtnText;
            }
        } catch (e) {
            Swal.fire({ icon: "error", title: "Chyba", text: "Pripojenie zlyhalo" });
            btn.disabled = false;
            btn.innerHTML = origBtnText;
        }
    }

    initEvents() {
        const hoursContainer = document.getElementById("hours-rows");
        if (hoursContainer) {
            const days = ["Pondelok", "Utorok", "Streda", "Štvrtok", "Piatok", "Sobota", "Nedeľa"];
            hoursContainer.innerHTML = days.map((day, i) => `
                <div class="ob-hour-row">
                    <div class="ob-hour-day">${day}</div>
                    <div class="ob-hour-times">
                        <select id="open-${i}" class="ob-time-input">${this.generateTimeOptions(i < 5 ? "09:00" : "")}</select>
                        <span style="color: var(--onboarding-text-muted); font-weight: 600;">—</span>
                        <select id="close-${i}" class="ob-time-input">${this.generateTimeOptions(i < 5 ? "17:00" : "")}</select>
                    </div>
                    <div class="ob-hour-times" style="opacity: 0.8; transform: scale(0.9);">
                        <span style="color: var(--onboarding-text-muted); font-size: 0.8rem; text-transform: uppercase;">Pauza:</span>
                        <select id="break-start-${i}" class="ob-time-input" style="width: 85px;">${this.generateTimeOptions("")}</select>
                        <span style="color: var(--onboarding-text-muted);">—</span>
                        <select id="break-end-${i}" class="ob-time-input" style="width: 85px;">${this.generateTimeOptions("")}</select>
                    </div>
                </div>
            `).join("");
        }

        const wrapper = document.getElementById("onboarding-content");
        if (wrapper) {
            wrapper.addEventListener("click", e => {
                const target = e.target;
            
            if (target.closest("#btnSaveHours")) {
                this.saveHours();
            } else if (target.closest("#btnSaveServices")) {
                this.saveServices();
            } else if (target.closest("#btnCompleteOnboarding")) {
                this.completeOnboarding();
            } else if (target.closest(".c-prev")) {
                const prevStep = parseInt(target.closest(".c-prev").dataset.prev);
                this.goToStep(prevStep);
            } else if (target.closest("#btnAddCategory")) {
                e.preventDefault();
                const input = document.getElementById("new-cat-name");
                if (input.value.trim()) {
                    this.state.data.categories.push({ temp_id: this.generateId(), name: input.value.trim() });
                    input.value = "";
                    this.renderCategories();
                    this.updateServiceCategorySelect();
                    input.focus();
                }
            } else if (target.closest("#btnAddService")) {
                const name = document.getElementById("svc-name");
                const price = document.getElementById("svc-price");
                const duration = document.getElementById("svc-duration");
                const cat = document.getElementById("svc-cat");
                
                if (name.value.trim()) {
                    this.state.data.services.push({
                        temp_id: this.generateId(),
                        name: name.value.trim(),
                        price: price.value,
                        duration: duration.value,
                        category_temp_id: cat.value
                    });
                    name.value = price.value = duration.value = "";
                    this.renderServices();
                }
            } else if (target.closest("#btnAddEmployee")) {
                const fname = document.getElementById("emp-fname");
                const lname = document.getElementById("emp-lname");
                const email = document.getElementById("emp-email");
                const svcs = [];
                document.querySelectorAll("#emp-svc-list input:checked").forEach(input => svcs.push(input.value));
                
                if (fname.value.trim()) {
                    this.state.data.employees.push({
                        temp_id: this.generateId(),
                        firstname: fname.value,
                        lastname: lname.value,
                        email: email.value,
                        services: svcs
                    });
                    fname.value = lname.value = email.value = "";
                    this.renderEmployees();
                }
            } else if (target.closest(".remove-cat-btn")) {
                const id = target.closest(".remove-cat-btn").dataset.id;
                this.state.data.categories = this.state.data.categories.filter(c => c.temp_id !== id);
                this.state.data.services = this.state.data.services.filter(s => s.category_temp_id !== id);
                this.renderCategories();
                this.renderServices();
                this.updateServiceCategorySelect();
            } else if (target.closest(".remove-svc-btn")) {
                const id = target.closest(".remove-svc-btn").dataset.id;
                this.state.data.services = this.state.data.services.filter(s => s.temp_id !== id);
                this.renderServices();
            } else if (target.closest(".remove-emp-btn")) {
                const id = target.closest(".remove-emp-btn").dataset.id;
                this.state.data.employees = this.state.data.employees.filter(emp => emp.temp_id !== id);
                this.renderEmployees();
            }
            });
        }

        const soloSwitch = document.getElementById("soloSwitch");
        if (soloSwitch) {
            soloSwitch.addEventListener("change", e => {
                this.state.employeeMode = e.target.checked ? "solo" : "team";
                const panel = document.getElementById("team-builder-panel");
                if (panel) panel.style.display = e.target.checked ? "none" : "block";
            });
        }
    }

    init() {
        this.initEvents();
    }
}

function initOnboardingWizard() {
    if (document.getElementById("onboarding-content")) {
        new OnboardingWizardManager();
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initOnboardingWizard);
} else {
    initOnboardingWizard();
}

window.addEventListener("lavdin:pageLoaded", initOnboardingWizard);
