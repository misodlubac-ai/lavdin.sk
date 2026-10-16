(function() {
    var isInitialized = false;
    var initSubscription = function() {
        if (isInitialized) return;
        isInitialized = true;
        document.body.addEventListener('click', function(e) {
            var cancelBtn = e.target.closest('.cancel-sub-btn');
            if (cancelBtn) {
                e.preventDefault();
                var modalEl = document.getElementById('cancelSubscriptionModal');
                if (modalEl) {
                    var modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
                return;
            }

            var confirmBtn = e.target.closest('#confirmCancelSubscription');
            if (confirmBtn) {
                e.preventDefault();
                var modalEl = document.getElementById('cancelSubscriptionModal');
                var spinner = document.getElementById('cancelSubscriptionSpinner');
                var errorDiv = document.getElementById('cancelSubscriptionError');

                confirmBtn.disabled = true;
                if (spinner) spinner.classList.remove('d-none');
                if (errorDiv) errorDiv.classList.add('d-none');

                fetch('/api/company/downgrade', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Lavdin-Ajax': 'true',
                            'X-CSRF-Token': window.LAVDIN_CSRF || ''
                        },
                        body: JSON.stringify({
                            csrf_token: window.LAVDIN_CSRF || ''
                        })
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(data) {
                        if (spinner) spinner.classList.add('d-none');
                        if (data.success || data.status === 'success') {
                            var msg = (data.data && data.data.message) ? data.data.message : 'Predplatné bolo úspešne zrušené.';
                            var redirect = (data.data && data.data.redirect) ? data.data.redirect : '/admin/settings?view=subscription&group=system';

                            if (modalEl) {
                                var modalBody = modalEl.querySelector('.modal-body');
                                if (modalBody) {
                                    modalBody.innerHTML = '<div class="p-4 text-center">' +
                                        '<div style="width:70px;height:70px;margin:0 auto 20px;background:#f0fdf4;border-radius:50%;display:flex;align-items:center;justify-content:center;">' +
                                        '<i class="fas fa-check-circle text-success" style="font-size:1.75rem;"></i></div>' +
                                        '<h4 class="fw-bold mb-3">Predplatné zrušené</h4>' +
                                        '<p class="text-muted mb-4">' + msg + '</p>' +
                                        '<a href="' + redirect + '" class="btn btn-modern rounded-pill px-4 py-2 fw-bold">Pokračovať</a></div>';
                                }
                            }
                        } else {
                            var errMsg = data.message || data.error || 'Nastala neočakávaná chyba. Skúste to znova.';
                            if (errorDiv) {
                                errorDiv.textContent = errMsg;
                                errorDiv.classList.remove('d-none');
                            }
                            confirmBtn.disabled = false;
                        }
                    })
                    .catch(function(err) {
                        if (spinner) spinner.classList.add('d-none');
                        if (errorDiv) {
                            errorDiv.textContent = 'Chyba pripojenia. Skontrolujte internetové pripojenie a skúste znova.';
                            errorDiv.classList.remove('d-none');
                        }
                        confirmBtn.disabled = false;
                    });
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSubscription);
    } else {
        initSubscription();
    }
    
    window.addEventListener('lavdin:pageLoaded', initSubscription);
})();
