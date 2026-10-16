(function () {
    "use strict";

    function initLavdinAdminMarketing() {
        const dashboard = document.getElementById('marketingDashboard');
        if (!dashboard) return;
        if (dashboard.dataset.initialized) return;
        dashboard.dataset.initialized = 'true';

        function loadSettings() {
            fetch('/api/marketing/settings')
                .then(r => r.json())
                .then(data => {
                    if (!data.success) return;
                    const s = data.data && data.data.settings ? data.data.settings : (data.settings || {});
                    if (!s) return;
                    if (document.getElementById('reminder_enabled') && s.reminder_enabled !== undefined) {
                        document.getElementById('reminder_enabled').checked = parseInt(s.reminder_enabled) === 1;
                    }
                    if (document.getElementById('reminder_hours_before') && s.reminder_hours_before !== undefined) {
                        document.getElementById('reminder_hours_before').value = s.reminder_hours_before;
                    }

                    if (document.getElementById('followup_enabled') && s.followup_enabled !== undefined) {
                        document.getElementById('followup_enabled').checked = parseInt(s.followup_enabled) === 1;
                    }
                    if (document.getElementById('followup_hours_after') && s.followup_hours_after !== undefined) {
                        document.getElementById('followup_hours_after').value = s.followup_hours_after;
                    }
                    if (document.getElementById('followup_coupon_code')) {
                        document.getElementById('followup_coupon_code').value = s.followup_coupon_code || '';
                    }

                    if (document.getElementById('winback_enabled') && s.winback_enabled !== undefined) {
                        document.getElementById('winback_enabled').checked = parseInt(s.winback_enabled) === 1;
                    }
                    if (document.getElementById('winback_days_threshold') && s.winback_days_threshold !== undefined) {
                        document.getElementById('winback_days_threshold').value = s.winback_days_threshold;
                    }
                    if (document.getElementById('winback_coupon_code')) {
                        document.getElementById('winback_coupon_code').value = s.winback_coupon_code || '';
                    }

                    if (document.getElementById('birthday_enabled') && s.birthday_enabled !== undefined) {
                        document.getElementById('birthday_enabled').checked = parseInt(s.birthday_enabled) === 1;
                    }
                    if (document.getElementById('birthday_coupon_code')) {
                        document.getElementById('birthday_coupon_code').value = s.birthday_coupon_code || '';
                    }
                });
        }

        const saveBtn = document.getElementById('saveMarketingSettingsBtn');
        if (saveBtn) {
            saveBtn.addEventListener('click', function (e) {
                e.preventDefault();
                const btn = this;
                const origText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';
                btn.disabled = true;

                const form = document.getElementById('marketingSettingsForm');
                const formData = new FormData(form);

                fetch('/api/marketing/update-settings', {
                    method: 'POST',
                    body: formData
                })
                    .then(r => r.json())
                    .then(data => {
                        btn.innerHTML = origText;
                        btn.disabled = false;
                        if (data.success) {
                            if (typeof showToast === 'function') {
                                showToast('Nastavenia úspešne uložené', 'success');
                            } else {
                                alert('Nastavenia úspešne uložené');
                            }
                        } else {
                            if (typeof showToast === 'function') {
                                showToast(data.error || 'Nastala chyba', 'error');
                            } else {
                                alert(data.error || 'Nastala chyba');
                            }
                        }
                    })
                    .catch(() => {
                        btn.innerHTML = origText;
                        btn.disabled = false;
                        if (typeof showToast === 'function') {
                            showToast('Chyba pripojenia', 'error');
                        } else {
                            alert('Chyba pripojenia');
                        }
                    });
            });
        }

        function loadStats() {
            fetch('/api/marketing/stats')
                .then(r => r.json())
                .then(data => {
                    if (!data.success) return;

                    document.getElementById('totalSentCount').textContent = data.total_sent || 0;

                    const s = data.summary || {};
                    document.getElementById('statReminder').textContent = (s.reminder?.sent || 0);
                    document.getElementById('statFollowup').textContent = (s.followup?.sent || 0);
                    document.getElementById('statWinback').textContent = (s.winback?.sent || 0);
                    document.getElementById('statBirthday').textContent = (s.birthday?.sent || 0);

                    const recent = data.recent || [];
                    const logEl = document.getElementById('activityLog');
                    if (recent.length === 0) {
                        logEl.innerHTML = '<div class="text-center text-muted py-4"><div style="font-size: 2rem; margin-bottom: 0.5rem;">📭</div><p>Zatiaľ žiadna aktivita.</p></div>';
                        return;
                    }

                    const typeLabels = {
                        reminder: { icon: 'fas fa-bell', color: '#10b981', label: 'Pripomenutie' },
                        followup: { icon: 'fas fa-star', color: '#8b5cf6', label: 'Hodnotenie' },
                        winback: { icon: 'fas fa-undo', color: '#f59e0b', label: 'Win-back' },
                        birthday: { icon: 'fas fa-birthday-cake', color: '#ec4899', label: 'Narodeniny' },
                        activation: { icon: 'fas fa-user-check', color: '#3b82f6', label: 'Aktivácia' },
                        custom: { icon: 'fas fa-envelope', color: '#64748b', label: 'Vlastný' }
                    };

                    const statusBadge = (status) => {
                        if (status === 'sent') return '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1" style="font-size: 0.7rem;">✓ Odoslané</span>';
                        if (status === 'failed') return '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1" style="font-size: 0.7rem;">✗ Zlyhalo</span>';
                        return '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1" style="font-size: 0.7rem;">— Preskočené</span>';
                    };

                    let html = '<div class="table-responsive"><table class="table table-borderless table-hover align-middle mb-0" style="--bs-table-bg: transparent;"><thead><tr style="border-bottom: 2px solid rgba(0,0,0,0.05);"><th class="text-muted text-uppercase fw-bolder" style="font-size: 0.7rem; letter-spacing: 1px;">Typ</th><th class="text-muted text-uppercase fw-bolder" style="font-size: 0.7rem; letter-spacing: 1px;">Príjemca</th><th class="text-muted text-uppercase fw-bolder" style="font-size: 0.7rem; letter-spacing: 1px;">Predmet</th><th class="text-muted text-uppercase fw-bolder text-center" style="font-size: 0.7rem; letter-spacing: 1px;">Stav</th><th class="text-muted text-uppercase fw-bolder text-end" style="font-size: 0.7rem; letter-spacing: 1px;">Dátum</th></tr></thead><tbody>';

                    recent.forEach(r => {
                        const t = typeLabels[r.campaign_type] || typeLabels.custom;
                        const d = new Date(r.created_at);
                        const dateStr = d.toLocaleDateString('sk-SK') + ' ' + d.toLocaleTimeString('sk-SK', { hour: '2-digit', minute: '2-digit' });
                        const email = r.recipient_email || '';
                        const name = r.recipient_name || (email.includes('@') ? email.split('@')[0] : (email || 'Zákazník'));

                        html += `<tr style="border-bottom: 1px solid rgba(0,0,0,0.03);">
                        <td><span style="display: inline-flex; align-items: center; gap: 6px;"><i class="${t.icon}" style="color: ${t.color}; font-size: 0.85rem;"></i> <span class="fw-medium small">${t.label}</span></span></td>
                        <td><span class="fw-medium small">${name}</span><br><span class="text-muted" style="font-size: 0.75rem;">${email || '—'}</span></td>
                        <td class="text-truncate small" style="max-width: 250px;">${r.subject || '—'}</td>
                        <td class="text-center">${statusBadge(r.status)}</td>
                        <td class="text-end text-muted small">${dateStr}</td>
                    </tr>`;
                    });

                    html += '</tbody></table></div>';
                    logEl.innerHTML = html;
                })
                .catch(() => {
                    document.getElementById('activityLog').innerHTML = '<div class="text-center text-muted py-4">Nepodarilo sa načítať údaje.</div>';
                });
        }

        loadStats();
        loadSettings();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLavdinAdminMarketing);
    } else {
        initLavdinAdminMarketing();
    }
    window.addEventListener('lavdin:pageLoaded', initLavdinAdminMarketing);
})();
