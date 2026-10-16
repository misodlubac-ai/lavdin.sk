(function () {
    function initUserProfile() {
    const API_URL = '/api/user/update-account';
    const getCSRF = () => (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '';

    // ── Helpers ──────────────────────────────────────────────
    const { showAlert, setBtnLoading } = window.LavdinHelpers;

    function clearFieldErrors(form) {
        form.querySelectorAll('.dash-input').forEach(i => {
            i.style.borderColor = '';
        });
        form.querySelectorAll('.invalid-feedback').forEach(f => {
            f.textContent = '';
            f.style.display = 'none';
        });
    }

    function showFieldErrors(errors) {
        Object.entries(errors).forEach(([field, msg]) => {
            const input = document.querySelector(`[name="${field}"]`) || document.getElementById('deletePassword');
            const errEl = document.getElementById('err_' + field) || document.getElementById('err_delete_password');
            if (input) input.style.borderColor = '#ef4444';
            if (errEl) {
                errEl.textContent = msg;
                errEl.style.display = 'block';
            }
        });
    }

    async function apiCall(action, data, btn, alertId, form) {
        clearFieldErrors(form || document);
        if (btn) setBtnLoading(btn, true);
        try {
            const result = await window.LavdinHelpers.apiCall(API_URL, action, data);
            if (btn) setBtnLoading(btn, false);
            if (result.field_errors) showFieldErrors(result.field_errors);
            return result;
        } catch (err) {
            if (btn) setBtnLoading(btn, false);
            showAlert(alertId, 'Chyba pri komunikácii so serverom.', 'danger');
            return null;
        }
    }

    function updateCompleteness() {
        const fields = ['pf_firstname', 'pf_lastname', 'pf_email', 'pf_phone'];
        let filled = 0;
        fields.forEach(id => {
            if (document.getElementById(id)?.value.trim()) filled++;
        });
        const pct = Math.round((filled / fields.length) * 100);
        const bar = document.getElementById('completenessBar');
        const label = document.getElementById('completenessLabel');
        if (bar) {
            bar.style.width = pct + '%';
            bar.style.background = pct === 100 ? 'var(--dash-success)' : 'var(--dash-primary-grad)';
        }
        if (label) label.textContent = pct + '% dokonečené';
    }

    // ── Profile Form ─────────────────────────────────────────
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('profileSaveBtn');
            const data = {
                firstname: document.getElementById('pf_firstname').value,
                lastname: document.getElementById('pf_lastname').value,
                email: document.getElementById('pf_email').value,
                phone: document.getElementById('pf_phone').value
            };
            const result = await apiCall('update_profile', data, btn, 'profileAlert', profileForm);
            if (!result) return;
            if (result.success) {
                showAlert('profileAlert', 'Osobné údaje úspešne uložené.', 'success');
                updateCompleteness();
                // Update sidebar/header name if visible
                const nameEls = document.querySelectorAll('.hub-title, .sidebar-username');
                nameEls.forEach(el => {
                    if (el) el.textContent = result.data.display_name;
                });
            } else {
                showAlert('profileAlert', result.error || 'Chyba pri ukladaní.', 'danger');
            }
        });
    }

    // ── Password Form ────────────────────────────────────────
    const passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('passwordSaveBtn');
            const data = {
                current_password: document.getElementById('pw_current').value,
                new_password: document.getElementById('pw_new').value,
                confirm_password: document.getElementById('pw_confirm').value
            };
            const result = await apiCall('update_password', data, btn, 'passwordAlert', passwordForm);
            if (!result) return;
            if (result.success) {
                showAlert('passwordAlert', 'Heslo bolo úspešne zmenené.', 'success');
                passwordForm.reset();
                document.getElementById('pwdStrengthWrap').style.display = 'none';
            } else {
                showAlert('passwordAlert', result.error || 'Chyba pri zmene hesla.', 'danger');
            }
        });
    }

    // ── Password Strength Meter ──────────────────────────────
    const newPwd = document.getElementById('pw_new');
    const confirmPwd = document.getElementById('pw_confirm');
    const strengthWrap = document.getElementById('pwdStrengthWrap');
    const strengthBar = document.getElementById('pwdStrengthBar');
    const strengthLabel = document.getElementById('pwdStrengthLabel');

    if (newPwd) {
        newPwd.addEventListener('input', function () {
            const val = this.value;
            if (!val) {
                strengthWrap.style.display = 'none';
                return;
            }
            strengthWrap.style.display = 'block';
            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            const colors = ['#ef4444', '#f97316', '#3b82f6', '#3b82f6', '#2563eb'];
            const labels = ['Veľmi slabé', 'Slabé', 'Stredné', 'Silné', 'Veľmi silné'];
            const pct = [20, 40, 60, 80, 100];
            const idx = Math.min(Math.max(score - 1, 0), 4);
            strengthBar.style.width = pct[idx] + '%';
            strengthBar.style.background = colors[idx];
            strengthLabel.textContent = labels[idx];
            strengthLabel.style.color = colors[idx];
        });
        if (confirmPwd) {
            confirmPwd.addEventListener('input', function () {
                const match = this.value === newPwd.value;
                this.style.borderColor = this.value ? (match ? '#3b82f6' : '#ef4444') : '';
            });
        }
    }

    // ── Account Deletion ─────────────────────────────────────
    const showDeleteBtn = document.getElementById('showDeleteConfirm');
    const cancelDeleteBtn = document.getElementById('cancelDelete');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const deleteSection = document.getElementById('deleteAccountSection');
    const deleteConfirm = document.getElementById('deleteConfirmSection');

    if (showDeleteBtn) {
        showDeleteBtn.addEventListener('click', () => {
            deleteSection.style.display = 'none';
            deleteConfirm.style.display = 'block';
        });
    }
    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', () => {
            deleteConfirm.style.display = 'none';
            deleteSection.style.display = 'block';
        });
    }
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', async () => {
            const password = document.getElementById('deletePassword').value;
            if (!password) {
                showFieldErrors({
                    password: 'Zadajte heslo pre potvrdenie.'
                });
                return;
            }
            const result = await apiCall('delete_account', {
                password
            }, confirmDeleteBtn, 'deleteAlert', deleteConfirm);
            if (!result) return;
            if (result.success) {
                showAlert('deleteAlert', 'Účet bol deaktivovaný. Presmerúvam...', 'success');
                setTimeout(() => {
                    window.location.href = result.data.redirect || '/';
                }, 1500);
            } else {
                showAlert('deleteAlert', result.error || 'Chyba pri deaktivácii.', 'danger');
            }
        });
    }

    // ── Live field validation reset on input ──────────────────
    document.querySelectorAll('#settings-section .dash-input').forEach(input => {
        input.addEventListener('input', function () {
            this.style.borderColor = '';
            const errEl = document.getElementById('err_' + this.name);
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
            <div class="d-flex align-items-center gap-3 p-3" style="border:1px solid var(--dash-border); border-radius:3px; background: ${s.is_current ? 'rgba(59,130,246,0.03)' : 'transparent'};">
                <div style="font-size: 1.5rem; color: var(--dash-text-muted); width: 30px; text-align: center;">
                    <i class="fas ${icon}"></i>
                </div>
                <div>
                    <div class="fw-bold" style="color:var(--dash-text); font-size: 0.95rem; display:flex; align-items:center;">
                        ${s.os} &middot; ${s.browser}
                        ${badge}
                    </div>
                    <div style="font-size: 0.85rem; color: var(--dash-text-muted); margin-top:2px;">
                        <i class="fas fa-map-marker-alt me-1" style="opacity:0.6"></i> ${s.ip_address} 
                        <span class="mx-1">&middot;</span> 
                        <i class="fas fa-clock me-1" style="opacity:0.6"></i> ${s.is_online ? '<span class="text-success fw-bold">Online</span>' : s.last_active_relative}
                    </div>
                </div>
                ${btn}
            </div>`;
        }).join('');
    }

    if (!window._userProfileEventsBound) {
        window._userProfileEventsBound = true;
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
                showAlert('sessionsAlert', 'Zariadenie bolo odhlásené.', 'success');
                loadSessions();
            } else {
                showAlert('sessionsAlert', result.error || 'Chyba', 'danger');
                if (btn) { btn.disabled = false; btn.innerHTML = `<i class="fas fa-sign-out-alt"></i>`; }
            }
        } catch (e) {
            showAlert('sessionsAlert', 'Chyba servera', 'danger');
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
                    showAlert('sessionsAlert', 'Všetky ostatné zariadenia boli odhlásené.', 'success');
                    loadSessions();
                } else {
                    showAlert('sessionsAlert', result.error || 'Chyba', 'danger');
                }
            } catch (e) {
                showAlert('sessionsAlert', 'Chyba servera', 'danger');
            }
            setBtnLoading(revokeAllBtn, false);
        });
    }

    // Load sessions on init
    loadSessions();

    const loginConfirmToggle = document.getElementById('loginConfirmationToggle');
    if (loginConfirmToggle) {
        loginConfirmToggle.addEventListener('change', async function () {
            const isEnabled = this.checked;
            this.disabled = true;
            try {
                const result = await apiCall('toggle_login_confirmation', { enabled: isEnabled ? 1 : 0 }, null, 'passwordAlert');
                if (result && result.success) {
                    showAlert('passwordAlert', 'Nastavenie potvrdenia prihlásenia bolo uložené.', 'success');
                } else {
                    showAlert('passwordAlert', result?.error || 'Chyba pri ukladaní nastavenia.', 'danger');
                    this.checked = !isEnabled;
                }
            } catch (e) {
                showAlert('passwordAlert', 'Chyba servera', 'danger');
                this.checked = !isEnabled;
            }
            this.disabled = false;
        });
    }

    // ── Completeness Checklist Actionable logic ──────────────────
    document.querySelectorAll('#completenessChecklist [data-field]').forEach(item => {
        item.style.cursor = 'pointer';
        item.addEventListener('click', function () {
            const fieldName = this.dataset.field;
            let targetInputId = null;

            if (fieldName.includes('meno')) targetInputId = 'pf_firstname';
            else if (fieldName.includes('priezvisko')) targetInputId = 'pf_lastname';
            else if (fieldName.includes('email')) targetInputId = 'pf_email';
            else if (fieldName.includes('telefón') || fieldName.includes('telefon')) targetInputId = 'pf_phone';
            // extend logic if there are more fields like password or photo

            if (targetInputId) {
                const input = document.getElementById(targetInputId);
                if (input) {
                    input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => {
                        input.focus();
                        input.style.transition = 'box-shadow 0.3s';
                        input.style.boxShadow = '0 0 0 4px rgba(37,99,235,.25)';
                        setTimeout(() => input.style.boxShadow = '', 2000);
                    }, 500);
                }
            }
        });
    });

    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initUserProfile);
    } else {
        initUserProfile();
    }
    window.addEventListener('lavdin:pageLoaded', initUserProfile);
})();
