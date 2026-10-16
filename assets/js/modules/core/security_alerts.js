document.addEventListener('DOMContentLoaded', function () {
    const modalOverlay = document.getElementById('securityAlertsModal');
    const dismissBtn = document.getElementById('dismissSecurityAlertsBtn');
    const container = document.getElementById('securityAlertsContainer');

    if (!modalOverlay || !container) return;

    // Check for alerts
    fetch('/api/security/alerts', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.data && data.data.has_alerts && data.data.alerts.length > 0) {
                let html = '<p class="mb-3 text-muted">Zaznamenali sme prihlásenia do vášho účtu z nových zariadení alebo prehliadačov. Ak ste to neboli vy, odporúčame okamžite zmeniť heslo.</p>';

                data.data.alerts.forEach(alert => {
                    let icon = 'fa-desktop';
                    if (alert.device_type === 'mobile') icon = 'fa-mobile-alt';
                    else if (alert.device_type === 'tablet') icon = 'fa-tablet-alt';

                    html += `
            <div class="security-alert-item">
                <div class="d-flex align-items-start gap-3">
                    <div class="security_alerts_modal-st-1"><i class="fas ${icon}"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">${alert.title}</h6>
                        <p class="mb-1 small text-muted">${alert.message}</p>
                        <div class="small fw-bold mt-2 security_alerts_modal-st-2">
                            <i class="fas fa-map-marker-alt me-1 text-primary"></i> ${alert.ip_address} &nbsp;&bull;&nbsp; 
                            <i class="far fa-clock me-1 text-primary"></i> ${alert.date}
                        </div>
                    </div>
                </div>
            </div>`;
                });

                container.innerHTML = html;
                modalOverlay.classList.add('show');

                // Fix the link to point to correct settings depending on role
                // but for now we'll route to /profile or /settings based on role via JS
                const secureBtn = document.getElementById('secureAccountBtn');
                const currentPath = window.location.pathname;
                if (currentPath.includes('/superadmin/')) {
                    secureBtn.href = '/superadmin/personal';
                } else if (currentPath.includes('/admin/')) {
                    secureBtn.href = '/admin/settings?view=personal';
                } else if (currentPath.includes('/user/')) {
                    secureBtn.href = '/profile';
                }
            }
        })
        .catch(err => console.error('Error fetching security alerts:', err));

    // Dismiss alerts
    if (dismissBtn) {
        dismissBtn.addEventListener('click', function () {
            modalOverlay.classList.remove('show');

            const fd = new FormData();
            // optionally append CSRF token if needed
            fetch('/api/security/dismiss-alerts', {
                method: 'POST',
                body: fd
            }).catch(err => console.error('Error dismissing alerts:', err));
        });
    }
});

/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 51-51 ---
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 52-52.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
*/
