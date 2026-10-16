if (!window._employeeDashboardEventsBound) {
    window._employeeDashboardEventsBound = true;
    document.addEventListener('click', function(e) {
        const updateStatusBtn = e.target.closest('.js-update-status');
        if (updateStatusBtn) {
            e.preventDefault();
            const orderId = updateStatusBtn.dataset.orderId;
            const status = updateStatusBtn.dataset.status;

            if (!confirm('Naozaj chcete zmeniť stav tejto rezervácie?')) return;

            const formData = new FormData();
            formData.append('order_id', orderId);
            formData.append('status', status);
            formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (window.LAVDIN && window.LAVDIN.CSRF_TOKEN) || '');

            fetch('/api/update_reservation_status', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        if (typeof window.loadPage === 'function') {
                            window.loadPage(window.location.href, false);
                        } else {
                            window.location.reload();
                        }
                    } else {
                        alert(data.error || 'Chyba pri zmene stavu.');
                    }
                })
                .catch(() => alert('Chyba spojenia so serverom.'));
        }
    });
}
