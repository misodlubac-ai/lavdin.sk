    (function() {
        const init = function() {
            const impersonationModalEl = document.getElementById('navImpersonationModal');
            if (!impersonationModalEl) return;

            let searchTimer = null;
            let loaded = false;

            impersonationModalEl.addEventListener('show.bs.modal', function() {
                if (!loaded) {
                    loadNavUsers('');
                    loaded = true;
                }
            });

            const searchInput = document.getElementById('navUsersSearch');
            if (searchInput) {
                searchInput.addEventListener('keyup', function() {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => {
                        loadNavUsers(this.value);
                    }, 300);
                });
            }

            function loadNavUsers(searchQuery) {
                const tbody = document.getElementById('navUsersTableBody');
                tbody.innerHTML =
                    `<tr><td class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div> Hľadám...</td></tr>`;

                const fd = new FormData();
                fd.append('action', 'search');
                fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));
                fd.append('search', searchQuery);
                fd.append('role', 'all');
                fd.append('status', 'all');
                fd.append('page', 1);
                fd.append('limit', 50);

                fetch('/api/superadmin/users-action', {
                        method: 'POST',
                        body: fd
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) {
                            renderNavUsers(res.data);
                        } else {
                            tbody.innerHTML =
                                `<tr><td class="text-center py-4 text-danger">
                            Neblázni najprv sa odsimuluj, 
                            čo je toto za kombá ?
                            </td></tr>`;
                        }
                    })
                    .catch(err => {
                        tbody.innerHTML =
                            `<tr><td class="text-center py-4 text-danger">Spojenie zlyhalo</td></tr>`;
                    });
            }

            function renderNavUsers(data) {
                const tbody = document.getElementById('navUsersTableBody');
                const info = document.getElementById('navUsersPaginationInfo');

                if (!data.data || data.data.length === 0) {
                    tbody.innerHTML =
                        `<tr><td class="text-center py-4 text-muted">Žiadni užívatelia sa nenašli</td></tr>`;
                    info.innerHTML = 'Skúste iný vyhľadávací výraz';
                    return;
                }

                let html = '';
                data.data.forEach(u => {
                    let badgeColor = 'secondary';
                    if (u.role === 'superadmin') badgeColor = 'danger';
                    else if (u.role === 'company_admin') badgeColor = 'primary';
                    else if (u.role === 'employee') badgeColor = 'success';

                    const avatar = u.avatar_url ?
                        `<img src="${u.avatar_url}" class="rounded-circle me-3" width="32" height="32" style="object-fit:cover">` :
                        `<div class="rounded-circle d-flex align-items-center justify-content-center me-3 text-muted fw-bold border border-secondary border-opacity-25" style="width:32px;height:32px;font-size:12px; background: rgba(0,0,0,0.2);">${u.username.substring(0,2).toUpperCase()}</div>`;

                    html += `
                <tr>
                    <td class="px-3 border-secondary border-opacity-10">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                ${avatar}
                                <div>
                                    <div class="fw-bold text-body mb-1">${u.username} <span class="badge bg-${badgeColor} ms-1" style="font-size:10px;">${u.role}</span></div>
                                    <div class="small text-muted">${u.email} ${u.company_id ? '| ' + (u.company_name || 'Firma ID: ' + u.company_id) : ''}</div>
                                </div>
                            </div>
                            <form method="POST" action="/superadmin/impersonate" style="margin:0;display:inline">
                                <input type="hidden" name="csrf_token" value="${window.LAVDIN_CSRF || ''}">
                                <input type="hidden" name="user_id" value="${u.id}">
                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="fas fa-user-secret me-1"></i> Prihlásiť
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>`;
                });

                tbody.innerHTML = html;
                info.innerHTML =
                    `Zobrazujem ${data.data.length} z ${data.total_records} nájdených (obmedzené na 50)`;
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
