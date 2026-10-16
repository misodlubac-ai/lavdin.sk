if (!window._knowledgesEventsBound) {
    window._knowledgesEventsBound = true;
    document.addEventListener('click', function(e) {
        const alertBtn = e.target.closest('.js-trigger-alert');
        if (alertBtn) {
            e.preventDefault();
            if (typeof window.LavdinToast !== 'undefined') {
                window.LavdinToast.info(alertBtn.dataset.alert);
            } else {
                alert(alertBtn.dataset.alert);
            }
        }
    });
}
