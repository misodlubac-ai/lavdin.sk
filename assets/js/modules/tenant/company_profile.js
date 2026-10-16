(function () {
    function initCompanyProfile() {
    const API_URL = '/api/user/update-account';
    const getCSRF = () => (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '';

    // Hover effect for avatar
    const wrap = document.getElementById('empAvatarWrap');
    if (wrap) {
        wrap.addEventListener('mouseenter', () => { wrap.querySelector('.avatar-upload-overlay').style.opacity = '1'; });
        wrap.addEventListener('mouseleave', () => { wrap.querySelector('.avatar-upload-overlay').style.opacity = '0'; });
    }

    const { showAlert, clearErrors, showFieldErrors, setBtnLoading } = window.LavdinHelpers;
    const apiCall = (action, data) => window.LavdinHelpers.apiCall(API_URL, action, data);

    const profileForm = document.getElementById('empProfileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors(profileForm);
            const btn = document.getElementById('empProfileSaveBtn');
            setBtnLoading(btn, true);
            try {
                const result = await apiCall('update_profile', {
                    firstname: document.getElementById('emp_firstname').value,
                    lastname: document.getElementById('emp_lastname').value,
                    email: document.getElementById('emp_email').value,
                    phone: document.getElementById('emp_phone').value
                });
                setBtnLoading(btn, false);
                if (result.success) {
                    showAlert('empProfileAlert', 'Osobné údaje úspešne uložené.', 'success');
                    const nameEl = document.getElementById('empDisplayName');
                    if (nameEl) nameEl.textContent = result.data.display_name;
                } else {
                    if (result.field_errors) showFieldErrors(result.field_errors, 'emp_');
                    showAlert('empProfileAlert', result.error || 'Chyba pri ukladaní.', 'danger');
                }
            } catch (err) {
                setBtnLoading(btn, false);
                showAlert('empProfileAlert', 'Chyba pri komunikácii so serverom.', 'danger');
            }
        });
    }

    const passwordForm = document.getElementById('empPasswordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors(passwordForm);
            const btn = document.getElementById('empPasswordSaveBtn');
            setBtnLoading(btn, true);
            try {
                const result = await apiCall('update_password', {
                    current_password: document.getElementById('emp_pw_current').value,
                    new_password: document.getElementById('emp_pw_new').value,
                    confirm_password: document.getElementById('emp_pw_confirm').value
                });
                setBtnLoading(btn, false);
                if (result.success) {
                    showAlert('empPasswordAlert', 'Heslo bolo úspešne zmenené.', 'success');
                    passwordForm.reset();
                } else {
                    if (result.field_errors) showFieldErrors(result.field_errors, 'emp_');
                    showAlert('empPasswordAlert', result.error || 'Chyba pri zmene hesla.', 'danger');
                }
            } catch (err) {
                setBtnLoading(btn, false);
                showAlert('empPasswordAlert', 'Chyba pri komunikácii so serverom.', 'danger');
            }
        });
    }

    const input = document.getElementById('empAvatarFileInput');
    const img = document.getElementById('empAvatarImg');
    const initials = document.getElementById('empAvatarInitials');

    if (wrap && input) {
        wrap.addEventListener('click', () => input.click());
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('image', file);
            formData.append('type', 'user');
            formData.append('csrf_token', getCSRF());

            wrap.style.opacity = '0.7';
            wrap.style.pointerEvents = 'none';

            fetch('/api/user/upload-avatar', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    wrap.style.opacity = '1';
                    wrap.style.pointerEvents = 'auto';
                    if (data.success) {
                        img.src = data.data.path + '?t=' + Date.now();
                        img.style.display = 'block';
                        if (initials) initials.style.display = 'none';
                    } else {
                        alert(data.error || 'Chyba pri nahrávaní.');
                    }
                })
                .catch(() => {
                    wrap.style.opacity = '1';
                    wrap.style.pointerEvents = 'auto';
                    alert('Chyba spojenia.');
                });
        });
    }

    document.querySelectorAll('#empProfileForm input, #empPasswordForm input').forEach(input => {
        input.addEventListener('input', function () {
            this.style.borderColor = '';
            const errEl = this.parentElement.querySelector('.invalid-feedback');
            if (errEl) {
                errEl.textContent = '';
                errEl.style.display = 'none';
            }
        });
    });

    // ── Active Devices ──────────────────────────────────────────
    const sessionsList = document.getElementById('sessionsList');
    const revokeAllBtn = document.getElementById('revokeAllSessionsBtn');

    async function loadSessions() {
        if (!sessionsList) return;
        try {
            const res = await fetch('/api/auth/sessions', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await res.json();

            if (result.success && result.data && result.data.sessions) {
                renderSessions(result.data.sessions, result.data.is_multi_device);
            } else {
                sessionsList.innerHTML = `<div class="text-muted small">Nepodarilo sa načítať relácie.</div>`;
            }
        } catch (e) {
            sessionsList.innerHTML = `<div class="text-danger small">Chyba pri načítaní.</div>`;
        }
    }

    function renderSessions(sessions, isMultiDevice) {
        if (sessions.length === 0) {
            sessionsList.innerHTML = `<div class="text-muted small">Žiadne aktívne relácie.</div>`;
            return;
        }

        if (isMultiDevice) {
            revokeAllBtn.classList.remove('d-none');
        } else {
            revokeAllBtn.classList.add('d-none');
        }

        sessionsList.innerHTML = sessions.map(s => {
            let icon = 'fa-desktop';
            if (s.device_type === 'mobile') icon = 'fa-mobile-alt';
            if (s.device_type === 'tablet') icon = 'fa-tablet-alt';

            let badge = s.is_current ? `<span class="badge bg-success ms-2" style="font-size:0.65rem;">Súčasné zariadenie</span>` : '';
            let btn = s.is_current ? '' : `<button type="button" class="btn btn-light btn-sm fw-bold text-danger ms-auto js-revoke-session" data-session-id="${s.id}" style="border-radius:3px;" title="Odhlásiť"><i class="fas fa-sign-out-alt"></i></button>`;

            return `
            <div class="d-flex align-items-center gap-3 p-3" style="border:1px solid var(--color-border, #e2e8f0); border-radius:3px; background: ${s.is_current ? 'rgba(59,130,246,0.03)' : 'transparent'};">
                <div style="font-size: 1.5rem; color: var(--color-text-muted, #64748b); width: 30px; text-align: center;">
                    <i class="fas ${icon}"></i>
                </div>
                <div>
                    <div class="fw-bold" style="color:var(--color-text-main, #0f172a); font-size: 0.95rem; display:flex; align-items:center;">
                        ${window.LavdinHelpers.escapeHtml(s.os)} &middot; ${window.LavdinHelpers.escapeHtml(s.browser)}
                        ${badge}
                    </div>
                    <div style="font-size: 0.85rem; color: var(--color-text-muted, #64748b); margin-top:2px;">
                        <i class="fas fa-map-marker-alt me-1" style="opacity:0.6"></i> ${window.LavdinHelpers.escapeHtml(s.ip_address)} 
                        <span class="mx-1">&middot;</span> 
                        <i class="fas fa-clock me-1" style="opacity:0.6"></i> ${s.is_online ? '<span class="text-success fw-bold">Online</span>' : window.LavdinHelpers.escapeHtml(s.last_active_relative)}
                    </div>
                </div>
                ${btn}
            </div>`;
        }).join('');
    }

    if (!window._vendorProfileEventsBound) {
        window._vendorProfileEventsBound = true;
        document.body.addEventListener('click', function (e) {
            const revokeBtn = e.target.closest('.js-revoke-session');
            if (revokeBtn) {
                const sessionId = revokeBtn.getAttribute('data-session-id');
                revokeOneSession(sessionId, revokeBtn);
            }
        });
    }

    window.revokeOneSession = async function (sessionId, btnNode = null) {
        if (!confirm("Naozaj chcete odhlásiť toto zariadenie?")) return;
        const btn = btnNode || document.querySelector(`.js-revoke-session[data-session-id="${sessionId}"]`);
        if (btn) { btn.disabled = true; btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i>`; }

        const body = { action: 'revoke_one', session_id: sessionId, csrf_token: getCSRF() };
        try {
            const res = await fetch('/api/auth/revoke-session', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(body)
            });
            const result = await res.json();
            if (result.success) {
                showAlert('empPasswordAlert', 'Zariadenie bolo odhlásené.', 'success');
                loadSessions();
            } else {
                showAlert('empPasswordAlert', result.error || 'Chyba', 'danger');
                if (btn) { btn.disabled = false; btn.innerHTML = `<i class="fas fa-sign-out-alt"></i>`; }
            }
        } catch (e) {
            showAlert('empPasswordAlert', 'Chyba servera', 'danger');
            if (btn) { btn.disabled = false; btn.innerHTML = `<i class="fas fa-sign-out-alt"></i>`; }
        }
    };

    if (revokeAllBtn) {
        revokeAllBtn.addEventListener('click', async () => {
            if (!confirm('Naozaj chcete odhlásiť všetky ostatné zariadenia?')) return;
            setBtnLoading(revokeAllBtn, true);
            const body = { action: 'revoke_all', csrf_token: getCSRF() };
            try {
                const res = await fetch('/api/auth/revoke-session', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(body)
                });
                const result = await res.json();
                if (result.success) {
                    showAlert('empPasswordAlert', 'Všetky ostatné zariadenia boli odhlásené.', 'success');
                    loadSessions();
                } else {
                    showAlert('empPasswordAlert', result.error || 'Chyba', 'danger');
                }
            } catch (e) {
                showAlert('empPasswordAlert', 'Chyba servera', 'danger');
            }
            setBtnLoading(revokeAllBtn, false);
        });
    }

    // Load sessions on init
    loadSessions();

    const loginConfirmToggle = document.getElementById('loginConfirmationToggle');
    if (loginConfirmToggle) {
        loginConfirmToggle.addEventListener('change', async function () {
            const isEnabled = this.checked ? 1 : 0;
            this.disabled = true;

            try {
                const res = await fetch('/api/user/update-account', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ action: 'toggle_login_confirmation', enabled: isEnabled, csrf_token: getCSRF() })
                });
                const result = await res.json();

                if (result.success) {
                    showAlert('empPasswordAlert', isEnabled ? 'Potvrdenie prihlásenia bolo zapnuté.' : 'Potvrdenie prihlásenia bolo vypnuté.', 'success');
                } else {
                    showAlert('empPasswordAlert', result.error || 'Nastala chyba pri zmene nastavenia.', 'danger');
                    this.checked = !isEnabled;
                }
            } catch (e) {
                showAlert('empPasswordAlert', 'Chyba pri komunikácii so serverom.', 'danger');
                this.checked = !isEnabled;
            } finally {
                this.disabled = false;
            }
        });
    }

    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCompanyProfile);
    } else {
        initCompanyProfile();
    }
    window.addEventListener('lavdin:pageLoaded', initCompanyProfile);
})();
