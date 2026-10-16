if (!window._rolesEventsBound) {
        window._rolesEventsBound = true;

        document.addEventListener('click', function(e) {
            if (e.target.closest('.js-create-role-btn')) {
                document.getElementById('roleModalTitle').innerText = 'Vytvoriť rolu';
                document.getElementById('role_id').value = '';
                document.getElementById('role_name').value = '';
                document.querySelectorAll('.role-permission-cb').forEach(cb => cb.checked = false);
            }

            if (e.target.closest('.js-edit-role-btn')) {
                const btn = e.target.closest('.js-edit-role-btn');
                const role = JSON.parse(btn.dataset.role);
                document.getElementById('roleModalTitle').innerText = 'Upraviť rolu';
                document.getElementById('role_id').value = role.id;
                document.getElementById('role_name').value = role.name;

                document.querySelectorAll('.role-permission-cb').forEach(cb => {
                    cb.checked = role.permissions.includes(cb.value);
                });

                new bootstrap.Modal(document.getElementById('roleModal')).show();
            }

            if (e.target.closest('.js-delete-role-btn')) {
                const btn = e.target.closest('.js-delete-role-btn');
                const id = btn.dataset.roleId;
                if (confirm('Naozaj chcete vymazať túto rolu? Zamestnancom s touto rolou sa prístup obmedzí.')) {
                    fetch('/api/roles/delete', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                id
                            })
                        })
                        .then(res => res.json())
                        .then(res => {
                            if (res.success) {
                                window.LavdinToast?.success('Rola bola odstránená');
                                setTimeout(() => window.location.reload(), 1000);
                            } else {
                                window.LavdinToast?.error(res.message || 'Nastala chyba');
                            }
                        });
                }
            }
        });

        document.addEventListener('submit', function(e) {
            if (e.target.closest('.js-role-form')) {
                e.preventDefault();
                const btn = document.getElementById('btnSaveRole');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

                const id = document.getElementById('role_id').value;
                const name = document.getElementById('role_name').value;
                const permissions = Array.from(document.querySelectorAll('.role-permission-cb:checked')).map(cb => cb.value);

                const url = id ? '/api/roles/update' : '/api/roles/create';

                fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            id,
                            name,
                            permissions
                        })
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) {
                            window.LavdinToast?.success(res.message);
                            setTimeout(() => window.location.reload(), 1000);
                        } else {
                            window.LavdinToast?.error(res.message || 'Nastala chyba');
                            btn.disabled = false;
                            btn.innerHTML = 'Uložiť';
                        }
                    })
                    .catch(err => {
                        window.LavdinToast?.error('Chyba servera');
                        btn.disabled = false;
                        btn.innerHTML = 'Uložiť';
                    });
            }
        });
    }
