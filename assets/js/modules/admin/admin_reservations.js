(function() {
    "use strict";

    function initLavdinReservations() {
        // Prevent double initialization
        if (window._reservationsListenerAdded) return;

        // Check if we are actually on the reservations page
        if (!document.querySelector('.res-table-wrap') && !document.querySelector('.res-mobile-wrap') && !document.querySelector('.res-topbar')) return;

        void('Lavdin Reservations Logic Initialized');

        const statusMap = {
            'pending': {
                class: 'badge-pending',
                icon: 'fa-hourglass-start',
                text: 'Čaká'
            },
            'confirmed': {
                class: 'badge-confirmed',
                icon: 'fa-check',
                text: 'Potvrdené'
            },
            'paid': {
                class: 'badge-paid',
                icon: 'fa-check-double',
                text: 'Zaplatené'
            },
            'cancelled': {
                class: 'badge-cancelled',
                icon: 'fa-times',
                text: 'Zrušené'
            }
        };

        const updateStats = (oldStatus, newStatus) => {
            if (oldStatus && oldStatus !== newStatus) {
                const oldStat = document.querySelector(`[data-stat-key="${oldStatus}"]`);
                if (oldStat) oldStat.textContent = Math.max(0, parseInt(oldStat.textContent) - 1);
                const oldPill = document.querySelector(`[data-stat-pill="${oldStatus}"]`);
                if (oldPill) oldPill.textContent = Math.max(0, parseInt(oldPill.textContent) - 1);
            }
            if (newStatus) {
                const newStat = document.querySelector(`[data-stat-key="${newStatus}"]`);
                if (newStat) newStat.textContent = parseInt(newStat.textContent) + 1;
                const newPill = document.querySelector(`[data-stat-pill="${newStatus}"]`);
                if (newPill) newPill.textContent = parseInt(newPill.textContent) + 1;
            }
        };

        const renderButtons = (id, status) => {
            let html = '';
            const btnClass = 'res-btn-icon';

            if (status === 'pending') {
                html += `<button type="button" class="${btnClass} success action-btn" data-action="confirm" data-id="${id}" data-confirm="Naozaj chcete potvrdiť túto rezerváciu?" title="Potvrdiť"><i class="fas fa-check"></i></button> `;
            }

            if (status === 'confirmed' || status === 'pending') {
                html += `<button type="button" class="${btnClass} action-btn" data-action="pay" data-id="${id}" data-confirm="Naozaj chcete označiť túto rezerváciu ako ZAPLATENÚ?" title="Zaplatené" style="color: #3b82f6; background: rgba(59, 130, 246, 0.1);"><i class="fas fa-credit-card"></i></button> `;
            }

            if (status !== 'cancelled') {
                html += `<button type="button" class="${btnClass} danger-outline action-btn" data-action="cancel" data-id="${id}" data-confirm="Naozaj chcete zrušiť túto rezerváciu?" title="Zrušiť"><i class="fas fa-times"></i></button> `;
            }

            html += `<button type="button" class="${btnClass} danger action-btn" data-action="delete" data-id="${id}" data-confirm="Naozaj chcete VYMAZAŤ túto rezerváciu? Táto akcia je nevratná." title="Vymazať"><i class="fas fa-trash-alt"></i></button>`;

            return html;
        };

        const handleAction = async (action, orderId, btn) => {
            const originalHtml = btn.innerHTML;
            const csrfToken = (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';

            let url = '/api/update_reservation_status';
            let status = '';
            let isWaitlistAction = false;

            if (action === 'confirm') status = 'confirmed';
            else if (action === 'pay') status = 'paid';
            else if (action === 'cancel') status = 'cancelled';
            else if (action === 'delete') url = '/api/delete_reservation';
            else if (action === 'notify-waitlist') {
                url = '/api/reservation/notify-waitlist';
                isWaitlistAction = true;
            } else if (action === 'delete-waitlist') {
                url = '/api/reservation/delete-waitlist';
                isWaitlistAction = true;
            }

            try {
                const formData = new URLSearchParams();
                if (isWaitlistAction) {
                    formData.append('waitlist_id', orderId);
                } else {
                    formData.append('order_id', orderId);
                }
                formData.append('csrf_token', csrfToken);
                if (status) formData.append('status', status);

                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    if (action === 'delete' || action === 'delete-waitlist') {
                        const elements = document.querySelectorAll(`[data-row-id="${orderId}"]`);
                        elements.forEach(el => {
                            el.classList.add('removing');
                            setTimeout(() => el.remove(), 300);
                        });
                        if (action === 'delete-waitlist') {
                            const oldPill = document.querySelector(`[data-stat-pill="waitlist"]`);
                            if (oldPill) oldPill.textContent = Math.max(0, parseInt(oldPill.textContent) - 1);
                        } else {
                            const badge = document.querySelector(`[data-status-label="${orderId}"]`);
                            if (badge) {
                                const currentStatus = Object.keys(statusMap).find(k => badge.classList.contains(statusMap[k].class));
                                updateStats(currentStatus, null);
                            }
                        }
                    } else if (action === 'notify-waitlist') {
                        const badges = document.querySelectorAll(`[data-status-label="${orderId}"]`);
                        badges.forEach(b => {
                            b.className = 'badge-premium badge-confirmed';
                            const isMobile = b.getAttribute('style') !== null;
                            b.innerHTML = `<i class="fas fa-envelope"></i> ${isMobile ? '' : 'Oboznámený'}`;
                        });
                        if (typeof showToast === 'function') {
                            showToast(result.message || 'Zákazník bol úspešne informovaný.', 'success');
                        } else {
                            alert(result.message || 'Zákazník bol úspešne informovaný.');
                        }
                    } else {
                        const badges = document.querySelectorAll(`[data-status-label="${orderId}"]`);
                        const actionGroups = document.querySelectorAll(`[data-action-group="${orderId}"]`);
                        const cfg = statusMap[status];

                        let oldStatus = null;
                        if (badges.length > 0) {
                            oldStatus = Object.keys(statusMap).find(k => badges[0].classList.contains(statusMap[k].class));
                        }

                        badges.forEach(b => {
                            b.className = `badge-premium ${cfg.class}`;
                            const isMobile = b.getAttribute('style') !== null;
                            b.innerHTML = `<i class="fas ${cfg.icon}"></i> ${isMobile ? '' : cfg.text}`;
                        });

                        actionGroups.forEach(ag => {
                            const existingNoteBtn = ag.querySelector('.open-reservation-note');
                            ag.innerHTML = renderButtons(orderId, status);
                            if (existingNoteBtn) {
                                ag.appendChild(existingNoteBtn);
                            }
                        });

                        updateStats(oldStatus, status);
                    }
                } else {
                    alert('Chyba: ' + (result.error || 'Neznáma chyba'));
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            } catch (error) {
                console.error('Reservation Error:', error);
                alert('Chyba pri komunikácii so serverom.');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        };

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.action-btn');
            if (btn && !btn.disabled) {
                handleAction(btn.dataset.action, btn.dataset.id, btn);
            }
            
            const noteBtn = e.target.closest('.open-reservation-note');
            if (noteBtn) {
                e.preventDefault();
                const orderIdInput = document.getElementById('reservationNoteOrderId');
                const resNoteInput = document.getElementById('reservationNoteText');
                
                const noteVal = noteBtn.getAttribute('data-note') || '';
                
                if (orderIdInput) orderIdInput.value = noteBtn.getAttribute('data-id');
                if (resNoteInput) resNoteInput.value = noteVal;
                
                // Toggle Create vs View Mode
                const createMode = document.getElementById('noteCreateMode');
                const viewMode = document.getElementById('noteViewMode');
                const displayEl = document.getElementById('reservationNoteDisplay');
                const saveBtnEl = document.getElementById('saveReservationNoteBtn');
                const deleteBtnEl = document.getElementById('deleteReservationNoteBtn');
                
                if (noteVal.trim() !== '') {
                    // View Mode
                    if (createMode) createMode.style.display = 'none';
                    if (viewMode) viewMode.style.display = 'block';
                    if (displayEl) displayEl.textContent = noteVal;
                    if (saveBtnEl) saveBtnEl.style.display = 'none';
                    if (deleteBtnEl) deleteBtnEl.style.display = 'inline-block';
                } else {
                    // Create Mode
                    if (createMode) createMode.style.display = 'block';
                    if (viewMode) viewMode.style.display = 'none';
                    if (saveBtnEl) saveBtnEl.style.display = 'inline-block';
                    if (deleteBtnEl) deleteBtnEl.style.display = 'none';
                }
                
                const modalEl = document.getElementById('reservationNoteModal');
                if (modalEl) {
                    try {
                        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.show();
                    } catch(e) {
                        console.error('LAVDIN: Failed to show modal via JS', e);
                    }
                }
            }

            // Save Note
            const saveBtn = e.target.closest('#saveReservationNoteBtn');
            if (saveBtn) {
                e.preventDefault();
                const formEl = document.getElementById('reservationNoteForm');
                if (!formEl) return;
                
                const formData = new FormData(formEl);
                const originalText = saveBtn.innerHTML;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladá sa...';
                saveBtn.disabled = true;

                fetch('/api/reservation/update-note', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    const orderIdInput = document.getElementById('reservationNoteOrderId');
                    const resNoteInput = document.getElementById('reservationNoteText');
                    
                    if(data.success) {
                        const triggerBtns = document.querySelectorAll(`.open-reservation-note[data-id="${orderIdInput.value}"]`);
                        triggerBtns.forEach(triggerBtn => {
                            triggerBtn.setAttribute('data-note', resNoteInput.value);
                            if(resNoteInput.value.trim() !== '') {
                                triggerBtn.style.setProperty('color', '#10b981', 'important');
                                triggerBtn.style.setProperty('background', 'rgba(16, 185, 129, 0.1)', 'important');
                            } else {
                                triggerBtn.style.setProperty('color', '#f59e0b', 'important');
                                triggerBtn.style.setProperty('background', 'rgba(245, 158, 11, 0.1)', 'important');
                            }
                        });
                        
                        const modalEl = document.getElementById('reservationNoteModal');
                        if (modalEl) {
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }
                        
                        let msg = (data.data && data.data.message) ? data.data.message : 'Poznámka bola uložená';
                        if(typeof showToast === 'function') {
                            showToast(msg, 'success');
                        } else {
                            alert(msg);
                        }
                    } else {
                        alert(data.error || 'Chyba pri ukladaní poznámky');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Nastala chyba pri komunikácii so serverom.');
                })
                .finally(() => {
                    saveBtn.innerHTML = originalText;
                    saveBtn.disabled = false;
                });
            }

            // Delete Note
            const deleteBtn = e.target.closest('#deleteReservationNoteBtn');
            if (deleteBtn) {
                e.preventDefault();
                if(!confirm('Naozaj chcete vymazať túto poznámku?')) return;
                
                const orderIdInput = document.getElementById('reservationNoteOrderId');
                const formEl = document.getElementById('reservationNoteForm');
                if (!formEl || !orderIdInput) return;

                const formData = new FormData(formEl);
                formData.set('note', ''); // Send empty note to delete

                const originalText = deleteBtn.innerHTML;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Vymazáva sa...';
                deleteBtn.disabled = true;

                fetch('/api/reservation/update-note', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const triggerBtns = document.querySelectorAll(`.open-reservation-note[data-id="${orderIdInput.value}"]`);
                        triggerBtns.forEach(triggerBtn => {
                            triggerBtn.setAttribute('data-note', '');
                            triggerBtn.style.setProperty('color', '#f59e0b', 'important');
                            triggerBtn.style.setProperty('background', 'rgba(245, 158, 11, 0.1)', 'important');
                        });

                        const modalEl = document.getElementById('reservationNoteModal');
                        if (modalEl) {
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }

                        if(typeof showToast === 'function') showToast('Poznámka bola vymazaná', 'success');
                        else alert('Poznámka bola vymazaná');
                    } else {
                        alert(data.error || 'Chyba pri vymazávaní poznámky');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Nastala chyba pri komunikácii so serverom.');
                })
                .finally(() => {
                    deleteBtn.innerHTML = originalText;
                    deleteBtn.disabled = false;
                });
            }
        });
        window._reservationsListenerAdded = true;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLavdinReservations);
    } else {
        initLavdinReservations();
    }
    window.addEventListener('lavdin:pageLoaded', initLavdinReservations);
})();
