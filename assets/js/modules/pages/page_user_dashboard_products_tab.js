if (!window._productsEventsBound) {
    window._productsEventsBound = true;
    document.addEventListener('click', function(e) {
        const alertBtn = e.target.closest('.js-trigger-alert');
        if (alertBtn) {
            e.preventDefault();
            if (window.LavdinToast) {
                window.LavdinToast.showInfo(alertBtn.dataset.alert);
            } else {
                alert(alertBtn.dataset.alert);
            }
        }
    });
}
