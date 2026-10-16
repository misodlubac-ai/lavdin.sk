(function () {
    "use strict";

    // ── DashboardTour ────────────────────────────────────────────────
    class DashboardTour {
        constructor(steps) {
            this.steps = steps || [];
            this.current = 0;
            this.overlay = null;
            this.tooltip = null;
            this.backdrop = null;
        }

        start() {
            if (!this.steps.length) return;
            this.current = 0;
            this._createOverlay();
            this._showStep();
        }

        _createOverlay() {
            // Backdrop
            this.backdrop = document.createElement('div');
            this.backdrop.id = 'tourBackdrop';
            Object.assign(this.backdrop.style, {
                position: 'fixed', inset: '0', zIndex: '100000',
                background: 'rgba(15,23,42,0.65)',
                backdropFilter: 'blur(4px)', WebkitBackdropFilter: 'blur(4px)',
                transition: 'opacity .3s', opacity: '0'
            });
            document.body.appendChild(this.backdrop);
            requestAnimationFrame(() => this.backdrop.style.opacity = '1');

            // Tooltip
            this.tooltip = document.createElement('div');
            this.tooltip.id = 'tourTooltip';
            Object.assign(this.tooltip.style, {
                position: 'absolute', zIndex: '100002',
                background: '#0f172a', color: '#fff',
                border: '1px solid rgba(59,130,246,.35)',
                borderRadius: '8px', padding: '24px 22px 18px',
                maxWidth: '360px', width: 'max-content',
                boxShadow: '0 20px 60px rgba(0,0,0,.5), 0 0 0 1px rgba(59,130,246,.15)',
                fontFamily: 'Outfit, sans-serif',
                opacity: '0', transform: 'translateY(8px)',
                transition: 'opacity .35s, transform .35s'
            });
            document.body.appendChild(this.tooltip);
        }

        _showStep() {
            const step = this.steps[this.current];
            if (!step) return this.end();

            const el = document.querySelector(step.element);
            const isLast = this.current === this.steps.length - 1;
            const isFirst = this.current === 0;

            // Build tooltip content
            this.tooltip.innerHTML = `
                    <div style="font-size:1.05rem;font-weight:800;margin-bottom:8px;letter-spacing:-.3px;">${step.title}</div>
                    <div style="font-size:.88rem;color:rgba(255,255,255,.75);line-height:1.65;margin-bottom:18px;">${step.content}</div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                        <span style="font-size:.72rem;color:rgba(255,255,255,.35);font-weight:700;">${this.current + 1} / ${this.steps.length}</span>
                        <div style="display:flex;gap:8px;">
                            ${!isFirst ? '<button id="tourPrev" style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);color:#fff;padding:7px 16px;border-radius:6px;font-size:.8rem;font-weight:700;cursor:pointer;transition:.2s;">← Späť</button>' : ''}
                            ${isLast
                    ? '<button id="tourEnd" style="background:linear-gradient(135deg,#2563eb,#1d4ed8);border:none;color:#fff;padding:7px 20px;border-radius:6px;font-size:.8rem;font-weight:700;cursor:pointer;transition:.2s;box-shadow:0 4px 14px rgba(37,99,235,.4);">Hotovo ✓</button>'
                    : '<button id="tourNext" style="background:linear-gradient(135deg,#2563eb,#1d4ed8);border:none;color:#fff;padding:7px 20px;border-radius:6px;font-size:.8rem;font-weight:700;cursor:pointer;transition:.2s;box-shadow:0 4px 14px rgba(37,99,235,.4);">Ďalej →</button>'
                }
                        </div>
                    </div>
                `;

            // Close button
            const closeBtn = document.createElement('button');
            closeBtn.innerHTML = '×';
            Object.assign(closeBtn.style, {
                position: 'absolute', top: '10px', right: '12px',
                background: 'none', border: 'none', color: 'rgba(255,255,255,.4)',
                fontSize: '1.3rem', cursor: 'pointer', lineHeight: '1', padding: '0'
            });
            closeBtn.addEventListener('click', () => this.end());
            this.tooltip.prepend(closeBtn);

            // Position highlight + tooltip
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    const rect = el.getBoundingClientRect();
                    // Highlight ring
                    el.style.position = el.style.position || 'relative';
                    el.style.zIndex = '100001';
                    el.style.boxShadow = '0 0 0 4px rgba(59,130,246,.5), 0 0 30px rgba(59,130,246,.15)';
                    el.style.borderRadius = el.style.borderRadius || '8px';
                    el.style.transition = 'box-shadow .3s';
                    this._highlightedEl = el;

                    // Tooltip positioning
                    const pos = step.position || 'bottom';
                    const scrollY = window.scrollY;
                    const scrollX = window.scrollX;
                    if (pos === 'bottom') {
                        this.tooltip.style.top = (rect.bottom + scrollY + 14) + 'px';
                        this.tooltip.style.left = Math.max(12, rect.left + scrollX + (rect.width / 2) - 180) + 'px';
                    } else {
                        this.tooltip.style.top = (rect.top + scrollY - this.tooltip.offsetHeight - 14) + 'px';
                        this.tooltip.style.left = Math.max(12, rect.left + scrollX + (rect.width / 2) - 180) + 'px';
                    }

                    // Clamp to viewport
                    const ttRect = this.tooltip.getBoundingClientRect();
                    if (ttRect.right > window.innerWidth - 12) {
                        this.tooltip.style.left = (window.innerWidth - ttRect.width - 12 + scrollX) + 'px';
                    }

                    this.tooltip.style.opacity = '1';
                    this.tooltip.style.transform = 'translateY(0)';
                }, 350);
            } else {
                // Element not found – position in center
                this.tooltip.style.top = '50%';
                this.tooltip.style.left = '50%';
                this.tooltip.style.transform = 'translate(-50%, -50%)';
                this.tooltip.style.opacity = '1';
            }

            // Bind nav buttons
            setTimeout(() => {
                const next = document.getElementById('tourNext');
                const prev = document.getElementById('tourPrev');
                const end = document.getElementById('tourEnd');
                if (next) next.addEventListener('click', () => this._goTo(this.current + 1));
                if (prev) prev.addEventListener('click', () => this._goTo(this.current - 1));
                if (end) end.addEventListener('click', () => this.end());
            }, 50);

            // Close on backdrop click
            this.backdrop.onclick = () => this.end();
        }

        _goTo(idx) {
            // Clear previous highlight
            this._clearHighlight();
            this.tooltip.style.opacity = '0';
            this.tooltip.style.transform = 'translateY(8px)';
            this.current = idx;
            setTimeout(() => this._showStep(), 250);
        }

        _clearHighlight() {
            if (this._highlightedEl) {
                this._highlightedEl.style.zIndex = '';
                this._highlightedEl.style.boxShadow = '';
                this._highlightedEl = null;
            }
        }

        end() {
            this._clearHighlight();
            if (this.backdrop) {
                this.backdrop.style.opacity = '0';
                setTimeout(() => this.backdrop?.remove(), 300);
            }
            if (this.tooltip) {
                this.tooltip.style.opacity = '0';
                setTimeout(() => this.tooltip?.remove(), 300);
            }
        }
    }

    // Dashboard Singleton to handle AJAX re-initialization
    if (!window.LavdinUserDashboard) {
        window.LavdinUserDashboard = {
            initiated: false,
            activeResId: null,
            manageModal: null,

            init() {
                if (this.initiated) {
                    this.reinit();
                    return;
                }

                // 1. Global Listeners (Attach ONCE to document)
                this.attachGlobalListeners();

                this.initiated = true;
                this.reinit();
            },

            reinit() {
                // Logic that needs to run on every "page load" (AJAX or Full)
                this.initReveals();
                this.initXPProgress();

                // Initialize Bootstrap Modal instance for the new DOM
                const modalEl = document.getElementById('manageReservationModal');
                if (modalEl) {
                    this.manageModal = new bootstrap.Modal(modalEl);
                }
            },

            initReveals() {
                if (window.LavdinUI && typeof window.LavdinUI.initReveals === 'function') {
                    window.LavdinUI.initReveals();
                } else {
                    const obs = new IntersectionObserver(entries => {
                        entries.forEach(e => {
                            if (e.isIntersecting) {
                                e.target.classList.add('active');
                                obs.unobserve(e.target);
                            }
                        });
                    }, {
                        threshold: 0.06
                    });
                    document.querySelectorAll('.reveal-up').forEach(el => obs.observe(el));
                }
            },

            initXPProgress() {
                const prog = document.getElementById('hubProgress');
                if (prog) setTimeout(() => {
                    prog.style.width = prog.dataset.target + '%';
                }, 800);
            },

            attachGlobalListeners() {
                // Interactive Tour Trigger
                document.addEventListener('click', (e) => {
                    const btn = e.target.closest('#btnStartTourManual, .btnStartTourManual');
                    if (btn) {
                        if (typeof DashboardTour === 'undefined') return;
                        const steps = [{
                            element: '.hub-hero',
                            title: '👋 Vitajte vo vašom paneli!',
                            content: 'Toto je vaše zákaznícke hub. Sledujte svoje rezervácie, získavajte XP body a dosahujte vyššie partnerské úrovne!',
                            position: 'bottom'
                        },
                        {
                            element: '.d-stat-row',
                            title: '📊 Vaše štatistiky a XP body',
                            content: 'Sledujte celkový počet rezervácií, absolvované stretnutia a váš aktuálny partnerský status.',
                            position: 'bottom'
                        },
                        {
                            element: '#btnStartTourManual',
                            title: '⚡ Rýchle akcie',
                            content: 'Vyhľadajte nové salóny v katalógu, spravujte profil alebo si pozrite obľúbené salóny v jedinom kliknutí.',
                            position: 'bottom'
                        },
                        {
                            element: '#pinnedGrid',
                            title: '📌 Pripnuté salóny',
                            content: 'Tu nájdete svoje najnavštevovanejšie salóny, kde si môžete kedykoľvek okamžite rezervovať termín.',
                            position: 'top'
                        },
                        {
                            element: '.d-appt-list',
                            title: '📅 Prehľad termínov',
                            content: 'Zobrazuje detaily všetkých vašich nadchádzajúcich a minulých rezervácií. Kliknutím na \'Spravovať\' môžete zmeniť detaily alebo rezerváciu zrušiť.',
                            position: 'top'
                        }
                        ];
                        const tour = new DashboardTour(steps);
                        tour.start();
                    }
                });

                // Avatar upload
                document.addEventListener('click', (e) => {
                    const trigger = e.target.closest('#hubAvatarTrigger');
                    if (trigger) {
                        const input = document.getElementById('hubAvatarInput');
                        if (input) input.click();
                    }
                });

                document.addEventListener('change', (e) => {
                    if (e.target.id === 'hubAvatarInput') {
                        this.handleAvatarUpload(e.target);
                    }
                });

                // Manage Reservation Modal Trigger
                document.addEventListener('click', (e) => {
                    const btn = e.target.closest('.manage-res-btn');
                    if (btn) this.openManageModal(btn);
                });

                // Cancel Reservation Action (Delegated)
                document.addEventListener('click', (e) => {
                    if (e.target.id === 'confirmCancelBtn') {
                        this.handleCancelReservation(e.target);
                    }
                });

                // Pinned Companies (Delegated)
                document.addEventListener('click', (e) => {
                    const btn = e.target.closest('.pin-toggle-btn');
                    if (btn) {
                        e.preventDefault();
                        this.handleTogglePin(btn);
                    }
                });

                // Upcoming tab trigger
                document.addEventListener('click', (e) => {
                    if (e.target.id === 'triggerUpcomingTab') {
                        const tab = document.querySelector('[data-tab=upcoming]');
                        if (tab) tab.click();
                    }
                });
            },

            async handleAvatarUpload(input) {
                const file = input.files[0];
                if (!file) return;
                const fd = new FormData();
                fd.append('image', file);
                fd.append('type', 'user');
                fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (window.LAVDIN && window.LAVDIN.CSRF_TOKEN) || '');

                const trigger = document.getElementById('hubAvatarTrigger');
                if (trigger) trigger.style.opacity = '0.6';

                try {
                    const r = await fetch('/api/user/upload-avatar', {
                        method: 'POST',
                        body: fd
                    });
                    const data = await r.json();
                    if (trigger) trigger.style.opacity = '1';
                    if (data.success) {
                        const imgEl = document.getElementById('hubAvatarImg');
                        const initEl = document.getElementById('hubAvatarInit');
                        if (imgEl) {
                            imgEl.src = data.data.path + '?t=' + Date.now();
                            imgEl.style.display = 'block';
                        }
                        if (initEl) initEl.style.display = 'none';
                    }
                } catch (err) {
                    console.error('Avatar upload failed', err);
                }
            },

            openManageModal(btn) {
                this.activeResId = btn.dataset.resId;
                const d = JSON.parse(btn.dataset.resJson || '{}');
                const resBody = document.getElementById('manageResBody');
                if (!resBody) return;

                resBody.innerHTML = `
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div style="width:48px;height:48px;background:rgba(37,99,235,0.1);color:#2563eb;border-radius: 3px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0" style="color:#0f172a">${d.sluzba_name}</h6>
                                    <p class="text-muted small mb-0">${d.firma_name}</p>
                                </div>
                            </div>
                            <div class="p-3  rounded-1 d-flex justify-content-between align-items-center"><span class="small fw-bold text-muted">Celková cena:</span><span class="fw-900 fs-5 text-dark">${d.price}</span></div>
                        `;

                const cancelBtn = document.getElementById('confirmCancelBtn');
                const icsBtn = document.getElementById('downloadIcsBtn');

                if (btn.dataset.isPast === 'true') {
                    if (cancelBtn) cancelBtn.style.display = 'none';
                    if (icsBtn) icsBtn.style.display = 'none';
                } else {
                    if (cancelBtn) cancelBtn.style.display = 'block';
                    if (icsBtn && d.date_sk && d.time_range) {
                        const parts = d.date_sk.split('.');
                        const isoDate = parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : '';
                        const timeStart = d.time_range.split('–')[0]?.trim() || '';
                        icsBtn.href = `/api/reservation/download-ics?service=${encodeURIComponent(d.sluzba_name)}&date=${encodeURIComponent(isoDate)}&time=${encodeURIComponent(timeStart)}&company=${encodeURIComponent(d.firma_name)}&order_id=${this.activeResId}`;
                        icsBtn.style.display = 'inline-flex';
                    }
                }

                if (this.manageModal) this.manageModal.show();
            },

            async handleCancelReservation(btn) {
                if (!this.activeResId) return;
                if (!confirm('Naozaj chcete zrušiť túto rezerváciu?')) return;

                const oldHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Ruším...';

                try {
                    const fd = new URLSearchParams();
                    fd.append('reservation_id', this.activeResId);
                    fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (window.LAVDIN && window.LAVDIN.CSRF_TOKEN) || '');

                    const res = await fetch('/api/cancel_reservation', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: fd
                    });
                    const result = await res.json();

                    if (result.success) {
                        if (this.manageModal) this.manageModal.hide();
                        this.showToast('Rezervácia bola zrušená.', true);
                        setTimeout(() => {
                            if (typeof window.loadPage === 'function') {
                                window.loadPage(window.location.href, false);
                            } else {
                                location.reload();
                            }
                        }, 1500);
                    } else {
                        alert('Chyba: ' + (result.message || result.error || 'Nepodarilo sa zrušiť rezerváciu.'));
                        btn.disabled = false;
                        btn.innerHTML = oldHtml;
                    }
                } catch (e) {
                    alert('Chyba pri komunikácii so serverom.');
                    btn.disabled = false;
                    btn.innerHTML = oldHtml;
                }
            },

            async handleTogglePin(btn) {
                const companyId = btn.dataset.companyId;
                const card = document.getElementById('pin-' + companyId);
                btn.disabled = true;
                try {
                    const res = await fetch('/api/crm/toggle-favorite', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            company_id: parseInt(companyId, 10)
                        })
                    });
                    const data = await res.json();
                    if (data.success && data.data && data.data.status === 'removed') {
                        if (card) {
                            card.style.transform = 'scale(0.88)';
                            card.style.opacity = '0';
                            card.style.transition = 'all 0.3s ease';
                            setTimeout(() => card.remove(), 310);
                        }
                        this.showToast('Salón bol odopnutý.', true);
                    } else {
                        btn.disabled = false;
                    }
                } catch (err) {
                    btn.disabled = false;
                }
            },

            showToast(msg, ok) {
                const toastEl = document.createElement('div');
                toastEl.style.cssText = `position:fixed;top:calc(var(--header-h, 70px) + 20px);right:20px;z-index:9999999;background:linear-gradient(135deg,${ok ? '#3b82f6,#2563eb' : '#ef4444,#dc2626'});color:#fff;padding:14px 22px;border-radius: 3px;font-weight:700;font-size:.9rem;box-shadow:0 8px 24px rgba(0,0,0,.15);display:flex;align-items:center;gap:10px;opacity:0;transition:opacity .4s;`;
                toastEl.innerHTML = `<i class="fas ${ok ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${msg}`;
                document.body.appendChild(toastEl);
                setTimeout(() => toastEl.style.opacity = '1', 10);
                setTimeout(() => {
                    toastEl.style.opacity = '0';
                    setTimeout(() => toastEl.remove(), 400);
                }, 3000);
            }
        };
    }

    // Execute Init
    function runInit() {
        if (typeof bootstrap === 'undefined') {
            const waitBoot = setInterval(() => {
                if (typeof bootstrap !== 'undefined') {
                    clearInterval(waitBoot);
                    window.LavdinUserDashboard.init();
                }
            }, 50);
        } else {
            window.LavdinUserDashboard.init();
        }
    }

    if (!window._lavdinUserDashboardEventsBound) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runInit);
        } else {
            runInit();
        }
        
        window.addEventListener('lavdin:pageLoaded', function() {
            if (window.LavdinUserDashboard) {
                window.LavdinUserDashboard.reinit();
            }
        });
        window._lavdinUserDashboardEventsBound = true;
    }
})();
