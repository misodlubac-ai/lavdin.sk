function initSubdomainOnboarding() {
    const modalEl = document.getElementById('subdomainOnboardingModal');
    if (modalEl) {
        // Prevent multiple listeners if re-initialized
        if (window._subdomainOnboardingBound) return;
        window._subdomainOnboardingBound = true;

        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        const form = document.getElementById('subdomainOnboardingForm');
        const btn = form.querySelector('button[type="submit"]');
        const errorBox = document.getElementById('subdomainError');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Overujem...';
            errorBox.style.display = 'none';

            try {
                const res = await fetch('/api/company/update-domain', {
                    method: 'POST',
                    body: new FormData(form)
                });

                const data = await res.json();
                if (data.success) {
                    window.location.href = data.redirect || '/admin/';
                } else {
                    errorBox.textContent = data.error || 'Neznáma chyba.';
                    errorBox.className = 'text-danger small fw-bold mb-4';
                    errorBox.style.display = 'block';
                    btn.disabled = false;
                    btn.innerHTML = 'Uložiť a pokračovať <i class="fas fa-arrow-right ms-2"></i>';
                }
            } catch (err) {
                errorBox.textContent = 'Chyba spojenia.';
                errorBox.className = 'text-danger small fw-bold mb-4';
                errorBox.style.display = 'block';
                btn.disabled = false;
                btn.innerHTML = 'Uložiť a pokračovať <i class="fas fa-arrow-right ms-2"></i>';
            }
        });

        const inputEl = document.getElementById('newSubdomainInput');
        let checkTimeout;
        if (inputEl) {
            inputEl.addEventListener('input', () => {
                clearTimeout(checkTimeout);
                const val = inputEl.value.trim();
                
                if (val.length < 3) {
                    errorBox.style.display = 'none';
                    btn.disabled = false;
                    return;
                }
                
                checkTimeout = setTimeout(async () => {
                    try {
                        const res = await fetch('/api/company/check-subdomain?domain=' + encodeURIComponent(val));
                        const data = await res.json();
                        
                        errorBox.style.display = 'block';
                        if (data.success) {
                            errorBox.innerHTML = '<i class="fas fa-check-circle me-1"></i> ' + (data.message || 'Doména je voľná');
                            errorBox.className = 'text-success small fw-bold mb-4';
                            btn.disabled = false;
                        } else {
                            errorBox.innerHTML = '<i class="fas fa-times-circle me-1"></i> ' + (data.error || 'Doména je obsadená');
                            errorBox.className = 'text-danger small fw-bold mb-4';
                            btn.disabled = true;
                        }
                    } catch (e) {
                        // ignore network errors on typing
                    }
                }, 500);
            });
        }
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initSubdomainOnboarding);
} else {
    initSubdomainOnboarding();
}

window.addEventListener("lavdin:pageLoaded", () => {
    window._subdomainOnboardingBound = false;
    initSubdomainOnboarding();
});
