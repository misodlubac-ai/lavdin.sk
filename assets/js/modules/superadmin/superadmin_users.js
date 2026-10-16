var SuperAdminUsers = {
    currentPage: 1,
    limit: 30,
    searchTimer: null,
    
    init() {
        if (!document.getElementById('usersSearch')) return;
        
        // Move bulk actions to body to escape CSS transforms that break position: fixed
        const panel = document.getElementById('usersBulkActions');
        if (panel && panel.parentNode !== document.body) {
            document.body.appendChild(panel);
        }

        this.bindEvents();
        this.loadData();
    },
    
    bindEvents() {
        const searchInput = document.getElementById('usersSearch');
        if (searchInput) {
            searchInput.addEventListener('keyup', () => this.debounceSearch());
        }

        const roleFilter = document.getElementById('roleFilter');
        if (roleFilter) {
            roleFilter.addEventListener('change', () => this.loadData());
        }

        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', () => this.loadData());
        }

        const selectAll = document.getElementById('selectAllUsers');
        if (selectAll) {
            selectAll.addEventListener('change', (e) => this.toggleSelectAll(e.target));
        }

        const btnCreate = document.getElementById('btnCreateUser');
        if (btnCreate) {
            btnCreate.addEventListener('click', () => this.showCreateModal());
        }

        const btnSave = document.getElementById('btnSaveUser');
        if (btnSave) {
            btnSave.addEventListener('click', () => this.saveUser());
        }

        const btnBulkDelete = document.getElementById('btnBulkDelete');
        if (btnBulkDelete) {
            btnBulkDelete.addEventListener('click', () => this.bulkAction('delete'));
        }

        const btnBulkSuspend = document.getElementById('btnBulkSuspend');
        if (btnBulkSuspend) {
            btnBulkSuspend.addEventListener('click', () => this.bulkAction('suspend'));
        }

        const tbody = document.getElementById('usersTableBody');
        if (tbody) {
            tbody.addEventListener('change', (e) => {
                if (e.target.classList.contains('row-checkbox')) {
                    this.updateBulkActions();
                }
            });
            tbody.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.user-edit-btn');
                if (editBtn) {
                    this.editUser(editBtn.dataset.id);
                }
                const deleteBtn = e.target.closest('.user-delete-btn');
                if (deleteBtn) {
                    this.deleteUser(deleteBtn.dataset.id);
                }
            });
        }

        const pag = document.getElementById('usersPagination');
        if (pag) {
            pag.addEventListener('click', (e) => {
                const link = e.target.closest('.page-link');
                if (link && link.dataset.page) {
                    e.preventDefault();
                    this.goToPage(parseInt(link.dataset.page));
                }
            });
        }
    },

    debounceSearch() {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => {
            this.currentPage = 1;
            this.loadData();
        }, 500);
    },
    
    loadData() {
        const searchInput = document.getElementById('usersSearch');
        const roleFilter = document.getElementById('roleFilter');
        const statusFilter = document.getElementById('statusFilter');
        
        if (!searchInput) return;
        
        const search = searchInput.value;
        const role = roleFilter ? roleFilter.value : '';
        const status = statusFilter ? statusFilter.value : '';
        
        const tbody = document.getElementById('usersTableBody');
        if (!tbody) return;
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div> Načítavam...</td></tr>`;
        
        const fd = new FormData();
        fd.append('action', 'search');
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');
        fd.append('search', search);
        fd.append('role', role);
        fd.append('status', status);
        fd.append('page', this.currentPage);
        fd.append('limit', this.limit);
        
        fetch('/api/superadmin/users-action', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    this.renderTable(res.data);
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Nepodarilo sa načítať užívateľov');
                }
            })
            .catch(err => {
                console.error(err);
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Nastala chyba pri spojení so serverom');
            });
    },
    
    renderTable(data) {
        const tbody = document.getElementById('usersTableBody');
        const info = document.getElementById('usersPaginationInfo');
        const pag = document.getElementById('usersPagination');
        
        if (!tbody || !info || !pag) return;
        
        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-muted">Žiadni užívatelia nenašli</td></tr>`;
            info.innerHTML = '';
            pag.innerHTML = '';
            return;
        }
        
        let html = '';
        data.data.forEach(u => {
            let badgeColor = 'secondary';
            if (u.role === 'superadmin') badgeColor = 'danger';
            else if (u.role === 'company_admin') badgeColor = 'primary';
            else if (u.role === 'employee') badgeColor = 'success';
            
            const avatar = u.avatar_url ? `<img src="${u.avatar_url}" class="rounded-circle me-3" width="40" height="40" style="object-fit:cover">` : 
                                          `<div class="rounded-circle  d-flex align-items-center justify-content-center me-3 text-muted fw-bold" style="width:40px;height:40px;">${u.username.substring(0,2).toUpperCase()}</div>`;
            
            const statusBadge = u.is_active ? 
                `<span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i>Aktívny</span>` : 
                `<span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-ban me-1"></i>Pozastavený</span>`;
                
            const verifIcon = u.is_verified ? 
                `<i class="fas fa-check-circle text-success" title="Email overený"></i>` : 
                `<i class="fas fa-exclamation-circle text-warning" title="Email neoverený"></i>`;
                
            html += `
            <tr>
                <td class="ps-4">
                    <div class="form-check m-0">
                        <input class="form-check-input row-checkbox" type="checkbox" value="${u.id}">
                    </div>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        ${avatar}
                        <div>
                            <div class="fw-bold text-dark">${u.username} ${verifIcon}</div>
                            <div class="small text-muted">${u.firstname || ''} ${u.lastname || ''}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="mb-1"><span class="badge bg-${badgeColor}">${u.role}</span></div>
                    <div class="small text-muted"><i class="fas fa-envelope me-1"></i> ${u.email}</div>
                </td>
                <td>
                    ${u.company_id ? `<div class="small fw-semibold text-dark">ID: ${u.company_id}</div><div class="small text-muted">${u.company_name || ''}</div>` : '<span class="text-muted small">-</span>'}
                </td>
                <td>${statusBadge}</td>
                <td class="text-end pe-4">
                    <button class="btn btn-sm btn-light border me-1 user-edit-btn" data-id="${u.id}" title="Upraviť"><i class="fas fa-pen"></i></button>
                    <button class="btn btn-sm btn-light border text-danger user-delete-btn" data-id="${u.id}" title="Zmazať"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
        });
        
        tbody.innerHTML = html;
        
        info.innerHTML = `Zobrazujem ${(data.current_page - 1) * this.limit + 1} až ${Math.min(data.current_page * this.limit, data.total_records)} z ${data.total_records}`;
        
        let pagHtml = '';
        if (data.total_pages > 1) {
            pagHtml += `<li class="page-item ${data.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${data.current_page - 1}">Predchádzajúca</a></li>`;
            
            let startP = Math.max(1, data.current_page - 2);
            let endP = Math.min(data.total_pages, data.current_page + 2);
            
            for(let i=startP; i<=endP; i++){
                pagHtml += `<li class="page-item ${i === data.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }
            
            pagHtml += `<li class="page-item ${data.current_page === data.total_pages ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${data.current_page + 1}">Ďalšia</a></li>`;
        }
        pag.innerHTML = pagHtml;
        
        this.updateBulkActions();
    },
    
    goToPage(p) {
        this.currentPage = p;
        this.loadData();
    },
    
    toggleSelectAll(el) {
        const cbs = document.querySelectorAll('.row-checkbox');
        cbs.forEach(cb => cb.checked = el.checked);
        this.updateBulkActions();
    },
    
    updateBulkActions() {
        const selected = document.querySelectorAll('.row-checkbox:checked').length;
        const panel = document.getElementById('usersBulkActions');
        if (selected > 0) {
            panel.style.display = 'block';
        } else {
            panel.style.display = 'none';
        }
    },
    
    showCreateModal() {
        document.getElementById('userForm').reset();
        document.getElementById('userId').value = '';
        document.getElementById('passwordGroup').style.display = 'block';
        document.getElementById('userModalTitle').innerText = 'Pridať užívateľa';
        
        const btnImpersonate = document.getElementById('btnImpersonateModal');
        if (btnImpersonate) btnImpersonate.style.display = 'none';
        
        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    },
    
    editUser(id) {
        const fd = new FormData();
        fd.append('action', 'get_detail');
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');
        fd.append('user_id', id);
        
        fetch('/api/superadmin/users-action', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    document.getElementById('userForm').reset();
                    document.getElementById('userId').value = res.data.id;
                    document.getElementById('userUsername').value = res.data.username;
                    document.getElementById('userRole').value = res.data.role;
                    document.getElementById('userEmail').value = res.data.email;
                    document.getElementById('userFirstname').value = res.data.firstname || '';
                    document.getElementById('userLastname').value = res.data.lastname || '';
                    document.getElementById('passwordGroup').style.display = 'none';
                    document.getElementById('userModalTitle').innerText = 'Upraviť užívateľa';
                    
                    const btnImpersonate = document.getElementById('btnImpersonateModal');
                    if (btnImpersonate) {
                        btnImpersonate.style.display = 'inline-block';
                        btnImpersonate.onclick = function(e) {
                            e.preventDefault();
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = '/superadmin/impersonate';
                            form.innerHTML = '<input type="hidden" name="csrf_token" value="' + (window.LAVDIN_CSRF || '') + '">' +
                                           '<input type="hidden" name="user_id" value="' + res.data.id + '">';
                            document.body.appendChild(form);
                            form.submit();
                        };
                    }

                    const modal = new bootstrap.Modal(document.getElementById('userModal'));
                    modal.show();
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Nepodarilo sa načítať detaily');
                }
            });
    },
    
    saveUser() {
        const id = document.getElementById('userId').value;
        const action = id ? 'update_user' : 'create';
        
        const btn = document.getElementById('btnSaveUser');
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ukladám...';
        btn.disabled = true;

        const fd = new FormData(document.getElementById('userForm'));
        fd.append('action', action);
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');
        
        fetch('/api/superadmin/users-action', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Uložené');
                    bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
                    this.loadData();
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.error || 'Nastala chyba pri ukladaní');
                }
            })
            .catch(err => {
                console.error(err);
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Chyba spojenia');
            })
            .finally(() => {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            });
    },
    
    deleteUser(id) {
        if (!confirm('Naozaj chcete zmazať tohto užívateľa? Táto akcia je nezvratná.')) return;
        
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');
        fd.append('user_id', id);
        
        fetch('/api/superadmin/users-action', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Užívateľ zmazaný');
                    this.loadData();
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.error || 'Nepodarilo sa zmazať užívateľa');
                }
            });
    },
    
    bulkAction(action) {
        const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) return;
        
        let msg = action === 'delete' ? 'Naozaj chcete zmazať vybraných užívateľov?' : 'Naozaj chcete pozastaviť vybraných užívateľov?';
        if (!confirm(msg)) return;
        
        const fd = new FormData();
        fd.append('action', action === 'delete' ? 'bulk_delete' : 'bulk_suspend');
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');
        fd.append('user_ids', JSON.stringify(selected));
        
        fetch('/api/superadmin/users-action', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Hromadná akcia úspešná');
                    document.getElementById('selectAllUsers').checked = false;
                    this.loadData();
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Chyba pri vykonávaní hromadnej akcie');
                }
            });
    }
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
        SuperAdminUsers.init();
    });
} else {
    SuperAdminUsers.init();
}

window.addEventListener('lavdin:pageLoaded', function() {
    if (!document.getElementById('usersSearch')) {
        const panel = document.getElementById('usersBulkActions');
        if (panel && panel.parentNode) panel.remove();
        
        // Remove any duplicates
        document.querySelectorAll('#usersBulkActions').forEach(p => p.remove());
    } else {
        SuperAdminUsers.init();
    }
});
