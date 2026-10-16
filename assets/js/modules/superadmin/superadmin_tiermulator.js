document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.simulate-tier-btn');
    if (!btn) return;

    e.preventDefault();
    e.stopPropagation();
    const tier = btn.dataset.tier;
    
    if (window.LavdinLoader && window.LavdinLoader.full) {
        window.LavdinLoader.full.show('Simulujem plán...');
    } else if (window.LavdinLoader) {
        window.LavdinLoader.show('Simulujem plán...');
    }

    try {
        const fd = new FormData();
        fd.append('tier', tier);
        if (window.LAVDIN_CSRF) {
            fd.append('csrf_token', window.LAVDIN_CSRF);
        } else {
            const metaCsrf = document.querySelector('meta[name="csrf-token"]');
            if (metaCsrf) {
                fd.append('csrf_token', metaCsrf.getAttribute('content'));
            }
        }

        const response = await fetch('/api/superadmin/simulate-tier', {
            method: 'POST',
            body: fd
        });

        if (response.ok) {
            if (window.LavdinLoader && window.LavdinLoader.full) window.LavdinLoader.full.hide();
            else if (window.LavdinLoader) window.LavdinLoader.hide();

            window.location.reload();
        } else {
            if (window.LavdinLoader && window.LavdinLoader.full) window.LavdinLoader.full.hide();
            else if (window.LavdinLoader) window.LavdinLoader.hide();
            alert('Chyba pri simulácii plánu');
        }
    } catch (err) {
        console.error(err);
        if (window.LavdinLoader && window.LavdinLoader.full) window.LavdinLoader.full.hide();
        else if (window.LavdinLoader) window.LavdinLoader.hide();
        alert('Chyba pri simulácii plánu');
    }
}, true);
