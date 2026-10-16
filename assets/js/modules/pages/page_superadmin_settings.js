if (!window._superadminSettingsEventsBound) {
    window._superadminSettingsEventsBound = true;
    document.addEventListener('click', function(e) {
        if (e.target.closest('.js-confirm-action')) {
            const btn = e.target.closest('.js-confirm-action');
            const msg = btn.dataset.confirmMsg;
            if (msg && !confirm(msg)) {
                e.preventDefault();
            }
        }
    });
}
