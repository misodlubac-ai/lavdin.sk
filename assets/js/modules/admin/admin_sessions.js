const AdminSessions = {
    init: function(container) {
        if (!container || container.dataset.adminSessionsInited) return;
        container.dataset.adminSessionsInited = "true";
        this.csrfToken = container.getAttribute('data-csrf-token') || '';
        this.apiBase = '/api';
        this.container = container;
        this.loadSessions();
        this.bindEvents();
    },

    renderSessions: function(data) {
        const container = document.getElementById('sessionsList');
        const loader = document.getElementById('sessionsListLoader');
        const actions = document.getElementById('sessionActions');
        const revokeAllBtn = document.getElementById('revokeAllSessionsBtn');
        const badge = document.getElementById('sessionCountBadge');

        if (!container) return;

        if (loader) loader.style.display = 'none';
        container.style.display = 'block';

        this.sessionsData = Array.isArray(data) ? data : (data && Array.isArray(data.sessions) ? data.sessions : []);

        if (badge) {
            const count = data && data.total_count !== undefined ? data.total_count : this.sessionsData.length;
            badge.innerHTML = count + ' ' + (count === 1 ? 'relácia' : (count < 5 && count > 0 ? 'relácie' : 'relácií'));
        }

        if (this.sessionsData.length === 0) {
            container.innerHTML = '<div class="session-single-ok"><i class="fas fa-shield-alt"></i><p>Žiadne aktívne relácie.</p></div>';
            if (actions) actions.style.display = 'none';
            return;
        }

        if (this.sessionsData.length === 1) {
            container.innerHTML = '<div class="session-single-ok"><i class="fas fa-check-circle"></i><p class="fw-bold">Ste prihlásený len na tomto zariadení</p></div>';
            if (actions) actions.style.display = 'none';
            return;
        }

        let html = '';
        this.sessionsData.forEach(s => {
            const isCurrent = s.is_current_session || false;
            
            let iconClass = 'fas fa-desktop';
            if (s.device_type === 'mobile') iconClass = 'fas fa-mobile-alt';
            else if (s.device_type === 'tablet') iconClass = 'fas fa-tablet-alt';

            html += '<div class="session-item"' + (isCurrent ? ' is-current' : '') + ' data-session-id="' + s.id + '">';
            html += '  <div class="session-icon ' + (s.device_type || 'desktop') + '"><i class="' + iconClass + '"></i></div>';
            html += '  <div class="session-info">';
            html += '    <div class="session-title">';
            if (s.is_online) html += '<span class="session-badge-online"></span>';
            html += (s.browser || 'Neznámy prehliadač') + ' · ' + (s.os || 'Neznámy OS');
            if (isCurrent) html += ' <span class="session-badge-current">Toto zariadenie</span>';
            html += '</div>';
            html += '    <div class="session-meta">';
            html += '      <span><i class="fas fa-map-marker-alt me-1"></i>' + (s.ip_address || '—') + '</span>';
            html += '      <span><i class="far fa-clock me-1"></i>' + (s.last_active_relative || '—') + '</span>';
            html += '      <span><i class="far fa-calendar me-1"></i>' + (s.created_at_formatted || '—') + '</span>';
            html += '    </div>';
            html += '  </div>';
            if (!isCurrent) {
                html += '  <button type="button" class="btn btn-outline-danger btn-revoke" data-revoke-session="' + s.id + '"><i class="fas fa-times me-1"></i>Odhlásiť</button>';
            }
            html += '</div>';
        });
        container.innerHTML = html;

        if (this.sessionsData.length > 1) {
            if (actions) actions.style.display = '';
            if (revokeAllBtn) revokeAllBtn.style.display = '';
        } else {
            if (actions) actions.style.display = 'none';
        }
    },

    loadSessions: function() {
        const loader = document.getElementById('sessionsListLoader');
        const sessionsList = document.getElementById('sessionsList');
        if (!loader || !sessionsList) return;

        loader.style.display = '';
        sessionsList.style.display = 'none';

        fetch('/api/auth/sessions', {
                headers: {
                    'X-Lavdin-Ajax': 'true'
                }
            })
            .then(r => r.json())
            .then(res => {
                if (res.success || res.status === 'success') {
                    this.renderSessions(res.data || res);
                } else {
                    const el = document.getElementById('sessionsListLoader');
                    if (el) el.innerHTML = '<p class="text-danger small">Nepodarilo sa načítať relácie.</p>';
                }
            })
            .catch(() => {
                const el = document.getElementById('sessionsListLoader');
                if (el) el.innerHTML = '<p class="text-danger small">Chyba pri komunikácii so serverom.</p>';
            });
    },

    bindEvents: function() {
        const list = document.getElementById('sessionsList');
        if (list && !list.dataset.eventsBound) {
            list.dataset.eventsBound = "true";
            list.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-revoke-session]');
                if (!btn) return;
                const sessionId = parseInt(btn.getAttribute('data-revoke-session'), 10);
                if (!sessionId) return;

                if (!confirm('Naozaj chcete odhlásiť toto zariadenie?')) return;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                const fd = new FormData();
                fd.append('action', 'revoke_one');
                fd.append('session_id', sessionId);
                fd.append('csrf_token', this.csrfToken);

                fetch(this.apiBase + '/auth/revoke-session', {
                        method: 'POST',
                        headers: {
                            'X-Lavdin-Ajax': 'true'
                        },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success || res.status === 'success') {
                            const item = document.querySelector('.session-item[data-session-id="' + sessionId + '"]');
                            if (item) {
                                item.style.opacity = '0';
                                item.style.transform = 'translateX(20px)';
                                item.style.transition = 'all 0.3s ease';
                                setTimeout(() => {
                                    item.remove();
                                    this.loadSessions();
                                }, 300);
                            } else {
                                this.loadSessions();
                            }
                        } else {
                            alert(res.error || res.message || 'Chyba');
                            btn.disabled = false;
                            btn.innerHTML = '<i class="fas fa-times me-1"></i>Odhlásiť';
                        }
                    })
                    .catch(() => {
                        alert('Chyba pri komunikácii so serverom.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-times me-1"></i>Odhlásiť';
                    });
            });
        }

        const revokeAllBtn = document.getElementById('revokeAllSessionsBtn');
        if (revokeAllBtn && !revokeAllBtn.dataset.eventsBound) {
            revokeAllBtn.dataset.eventsBound = "true";
            revokeAllBtn.addEventListener('click', (e) => {
                const btn = e.currentTarget;
                if (!confirm('Naozaj chcete odhlásiť všetky ostatné zariadenia?')) return;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Odhlasovanie...';

                const fd = new FormData();
                fd.append('action', 'revoke_all');
                fd.append('csrf_token', this.csrfToken);

                fetch(this.apiBase + '/auth/revoke-session', {
                        method: 'POST',
                        headers: {
                            'X-Lavdin-Ajax': 'true'
                        },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success || res.status === 'success') {
                            this.loadSessions();
                        } else {
                            alert(res.error || res.message || 'Chyba');
                        }
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-sign-out-alt me-1"></i> Odhlásiť všetky ostatné zariadenia';
                    })
                    .catch(() => {
                        alert('Chyba pri komunikácii so serverom.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-sign-out-alt me-1"></i> Odhlásiť všetky ostatné zariadenia';
                    });
            });
        }

        const loginConfirmToggle = document.getElementById('loginConfirmationToggle');
        if (loginConfirmToggle && !loginConfirmToggle.dataset.eventsBound) {
            loginConfirmToggle.dataset.eventsBound = "true";
            loginConfirmToggle.addEventListener('change', async (e) => {
                const toggle = e.currentTarget;
                const isEnabled = toggle.checked ? 1 : 0;
                toggle.disabled = true;

                try {
                    const res = await fetch(this.apiBase + '/user/update-account', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            action: 'toggle_login_confirmation',
                            enabled: isEnabled,
                            csrf_token: this.csrfToken
                        })
                    });
                    const result = await res.json();

                    if (result.success) {
                        alert(isEnabled ? 'Potvrdenie prihlásenia bolo zapnuté.' : 'Potvrdenie prihlásenia bolo vypnuté.');
                    } else {
                        alert(result.error || 'Nastala chyba pri zmene nastavenia.');
                        toggle.checked = !isEnabled;
                    }
                } catch (err) {
                    alert('Chyba pri komunikácii so serverom.');
                    toggle.checked = !isEnabled;
                } finally {
                    toggle.disabled = false;
                }
            });
        }
    }
};

window.addEventListener('lavdin:pageLoaded', () => {
    const el = document.querySelector('[data-controller="active-sessions"]');
    if (el) AdminSessions.init(el);
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.querySelector('[data-controller="active-sessions"]');
        if (el) AdminSessions.init(el);
    });
} else {
    const el = document.querySelector('[data-controller="active-sessions"]');
    if (el) AdminSessions.init(el);
}
