(function() {
    "use strict";

    if (window._lavdinLectionAbortController) {
        window._lavdinLectionAbortController.abort();
    }
    window._lavdinLectionAbortController = new AbortController();
    const { signal } = window._lavdinLectionAbortController;

    document.addEventListener('click', function(e) {
        const saveBtn = e.target.closest('#saveLectionBtn');
        if (saveBtn) {
            const form = document.getElementById('createLectionForm');
            if (form) {
                if(!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                const formData = new FormData(form);
                const data = Object.fromEntries(formData.entries());
                data.knowledge_id = parseInt(data.knowledge_id);
                data.duration_minutes = parseInt(data.duration_minutes);

                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

                fetch('/api/knowledges/create-lection', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                })
                .then(res => res.json())
                .then(res => {
                    if(res.success) {
                        if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Uložené');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.message);
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť';
                    }
                })
                .catch(err => console.error(err));
            }
        }
        const deleteLectionBtn = e.target.closest('.js-delete-lection');
        if (deleteLectionBtn) {
            const id = deleteLectionBtn.dataset.lectionId;
            if(!confirm('Naozaj chcete vymazať túto lekciu?')) return;
            
            fetch('/api/knowledges/delete-lection', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ lection_id: id })
            })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Zmazané');
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.message);
                }
            });
        }
    }, { signal });
})();
