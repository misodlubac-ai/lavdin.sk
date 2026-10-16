function initEmployeeClientsEvents() {
    let noteModal;
    if (typeof bootstrap !== 'undefined') {
        const modalEl = document.getElementById('clientNoteModal');
        if (modalEl) noteModal = new bootstrap.Modal(modalEl);
    }

    document.querySelectorAll('.btn-edit-note').forEach(btn => {
        if (btn.dataset.listenerAttached) return;
        btn.dataset.listenerAttached = 'true';
        btn.addEventListener('click', function () {
            const key = this.getAttribute('data-key');
            const name = this.getAttribute('data-name');
            const note = this.getAttribute('data-note');

            const keyEl = document.getElementById('clientNoteKey');
            const nameEl = document.getElementById('noteClientName');
            const textEl = document.getElementById('clientNoteText');

            if (keyEl) keyEl.value = key;
            if (nameEl) nameEl.textContent = name;
            if (textEl) textEl.value = note;

            if (noteModal) noteModal.show();
        });
    });

    const saveBtn = document.getElementById('saveClientNoteBtn');
    if (saveBtn && !saveBtn.dataset.listenerAttached) {
        saveBtn.dataset.listenerAttached = 'true';
        saveBtn.addEventListener('click', function () {
            const key = document.getElementById('clientNoteKey').value;
            const note = document.getElementById('clientNoteText').value;
            const btn = this;

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Ukladám...';

            const formData = new FormData();
            formData.append('client_key', key);
            formData.append('note', note);
            const csrfToken = (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (window.LAVDIN && window.LAVDIN.CSRF_TOKEN) || '';
            if (csrfToken) {
                formData.append('csrf_token', csrfToken);
            }

            fetch('/api/crm/update-client-note', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const editBtn = document.querySelector(`.btn-edit-note[data-key="${key}"]`);
                        if (editBtn) {
                            editBtn.setAttribute('data-note', note);
                        }
                        if (noteModal) noteModal.hide();
                    } else {
                        alert(data.error || 'Chyba pri ukladaní poznámky');
                    }
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = 'Uložiť poznámku';
                });
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEmployeeClientsEvents);
} else {
    initEmployeeClientsEvents();
}
window.addEventListener('lavdin:pageLoaded', initEmployeeClientsEvents);
