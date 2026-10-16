window.LavdinDOMReady(() => {
    const msg = document.getElementById('message');

    // Request Link Logic
    const forgotForm = document.getElementById('forgotPasswordForm');
    if (forgotForm) {
        forgotForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = forgotForm.querySelector('button');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...';

            fetch('/api/auth/forgot-password', {
                method: 'POST',
                body: new FormData(forgotForm)
            })
                .then(res => res.json())
                .then(data => {
                    msg.classList.remove('d-none');
                    if (data.success) {
                        msg.className = 'alert alert-success small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-check-circle me-1"></i> Odkaz bol odoslaný na váš e-mail.';
                        forgotForm.reset();
                    } else {
                        msg.className = 'alert alert-danger small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> ' + (data.error || 'Nastala chyba.');
                    }
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = 'Odoslať odkaz na obnovu <i class="fas fa-paper-plane ms-2"></i>';
                });
        });
    }

    // New Password Logic
    const resetForm = document.getElementById('newPasswordForm');
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = resetForm.querySelector('button');
            const pwd = resetForm.querySelector('input[name="newPassword"]').value;
            const confirm = resetForm.querySelector('input[name="confirm_password"]').value;

            if (pwd !== confirm) {
                msg.className = 'alert alert-danger small py-3 mb-4 rounded-4 border-0';
                msg.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Heslá sa nezhodujú.';
                msg.classList.remove('d-none');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';

            fetch('/api/auth/reset-password', {
                method: 'POST',
                body: new FormData(resetForm)
            })
                .then(res => res.json())
                .then(data => {
                    msg.classList.remove('d-none');
                    if (data.success) {
                        msg.className = 'alert alert-success small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-check-circle me-1"></i> ' + (data.message || 'Heslo bolo úspešne zmenené.');
                        resetForm.reset();
                        setTimeout(() => {
                            window.location.href = '/login';
                        }, 3000);
                    } else {
                        msg.className = 'alert alert-danger small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> ' + (data.error || 'Nastala chyba.');
                    }
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = 'Uložiť nové heslo <i class="fas fa-save ms-2"></i>';
                });
        });
    }

    // Settings Password Logic
    const settingsForm = document.getElementById('settingsPasswordForm');
    if (settingsForm) {
        settingsForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = settingsForm.querySelector('button');
            const pwd = settingsForm.querySelector('input[name="new_password"]').value;
            const confirm = settingsForm.querySelector('input[name="confirm_password"]').value;

            if (pwd !== confirm) {
                msg.className = 'alert alert-danger small py-3 mb-4 rounded-4 border-0';
                msg.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Heslá sa nezhodujú.';
                msg.classList.remove('d-none');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Mám to...';

            const formData = new FormData(settingsForm);
            formData.append('action', 'update_password');

            fetch('/api/user/update-account', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    msg.classList.remove('d-none');
                    if (data.success) {
                        msg.className = 'alert alert-success small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-check-circle me-1"></i> ' + (data.message || 'Heslo bolo zmenené.');
                        settingsForm.reset();
                    } else {
                        msg.className = 'alert alert-danger small py-3 mb-4 rounded-4 border-0';
                        msg.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> ' + (data.error || 'Nastala chyba.');
                    }
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = 'Zmeniť heslo <i class="fas fa-shield-alt ms-2"></i>';
                });
        });
    }
});
