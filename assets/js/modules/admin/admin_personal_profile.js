(function () {
    const csrfToken = window.LAVDIN ? window.LAVDIN.CSRF_TOKEN : (document.querySelector('meta[name="csrf-token"]')?.content || '');
    const apiBase = '/api';

    function initProfileLogic() {
        // ── 2FA ──────────────────────────────────────────
        if (!window._admin2FaBound) {
            window._admin2FaBound = true;
            document.addEventListener('change', async function (e) {
                if (e.target && e.target.id === 'vendor_2fa_toggle') {
                    const toggle2fa = e.target;
                    const isEnabled = toggle2fa.checked ? 1 : 0;
                    const body = { action: 'toggle_2fa', enabled: isEnabled, csrf_token: csrfToken };
                    try {
                        const res = await fetch(apiBase + '/user/update-account', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify(body)
                        });
                        const result = await res.json();
                        if (result.success) {
                            if (typeof showToast !== 'undefined') showToast('Nastavenie 2FA bolo uložené.', 'success');
                            else alert('Nastavenie 2FA bolo uložené.');
                        } else {
                            if (typeof showToast !== 'undefined') showToast(result.error || 'Chyba pri ukladaní 2FA', 'error');
                            else alert(result.error || 'Chyba pri ukladaní 2FA');
                            toggle2fa.checked = !isEnabled; // revert
                        }
                    } catch (err) {
                        if (typeof showToast !== 'undefined') showToast('Chyba servera', 'error');
                        else alert('Chyba servera');
                        toggle2fa.checked = !isEnabled; // revert
                    }
                }
            });
        }
    }
    if (document.readyState === 'loading') {
        window.LavdinDOMReady(initProfileLogic);
    } else {
        initProfileLogic();
    }
    window.addEventListener('lavdin:pageLoaded', initProfileLogic);
})();
