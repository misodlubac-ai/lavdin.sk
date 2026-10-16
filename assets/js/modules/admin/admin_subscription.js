(function () {
    var initSubscription = function () {
        var cancelBtn = document.getElementById('cancelSubscriptionBtn');
        var confirmBtn = document.getElementById('confirmCancelSubscription');
        var modalEl = document.getElementById('cancelSubscriptionModal');

        if (cancelBtn && modalEl) {
            // Remove existing listener to prevent duplicates if initialized multiple times
            var newCancelBtn = cancelBtn.cloneNode(true);
            cancelBtn.parentNode.replaceChild(newCancelBtn, cancelBtn);

            newCancelBtn.addEventListener('click', function () {
                var modal = new bootstrap.Modal(modalEl);
                modal.show();
            });
        }

        if (confirmBtn) {
            var newConfirmBtn = confirmBtn.cloneNode(true);
            confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

            newConfirmBtn.addEventListener('click', function () {
                var spinner = document.getElementById('cancelSubscriptionSpinner');
                var errorDiv = document.getElementById('cancelSubscriptionError');

                newConfirmBtn.disabled = true;
                spinner.classList.remove('d-none');
                errorDiv.classList.add('d-none');

                fetch('/api/company/downgrade', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Lavdin-Ajax': 'true',
                        'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')?.content || '') || ''
                    },
                    body: JSON.stringify({
                        csrf_token: (document.querySelector('meta[name="csrf-token"]')?.content || '') || ''
                    })
                })
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        spinner.classList.add('d-none');
                        if (data.success || data.status === 'success') {
                            var msg = (data.data && data.data.message) ? data.data.message : 'Predplatné bolo úspešne zrušené.';
                            var redirect = (data.data && data.data.redirect) ? data.data.redirect : '/admin/settings?view=subscription&group=system';

                            var modalBody = modalEl.querySelector('.modal-body');
                            modalBody.innerHTML = '<div class="p-4 text-center">' +
                                '<div style="width:70px;height:70px;margin:0 auto 20px;background:#f0fdf4;border-radius:50%;display:flex;align-items:center;justify-content:center;">' +
                                '<i class="fas fa-check-circle text-success" style="font-size:1.75rem;"></i></div>' +
                                '<h4 class="fw-bold mb-3">Predplatné zrušené</h4>' +
                                '<p class="text-muted mb-4">' + msg + '</p>' +
                                '<a href="' + redirect + '" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">Pokračovať</a></div>';
                        } else {
                            var errMsg = data.message || data.error || 'Nastala neočakávaná chyba. Skúste to znova.';
                            errorDiv.textContent = errMsg;
                            errorDiv.classList.remove('d-none');
                            newConfirmBtn.disabled = false;
                        }
                    })
                    .catch(function (err) {
                        spinner.classList.add('d-none');
                        errorDiv.textContent = 'Chyba pripojenia. Skontrolujte internetové pripojenie a skúste znova.';
                        errorDiv.classList.remove('d-none');
                        newConfirmBtn.disabled = false;
                    });
            });
        }
    };

    window.LavdinDOMReady(initSubscription);
})();
