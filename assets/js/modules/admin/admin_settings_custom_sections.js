function initAdminSettingsCustomSections() {
    if (window._adminCustomSectionsBound) return;
    window._adminCustomSectionsBound = true;

    document.body.addEventListener('click', function(e) {
        const addBtn = e.target.closest('.js-add-custom-section');
        if (addBtn) {
            addCustomSection(addBtn);
            return;
        }

        const updateBtn = e.target.closest('.js-update-custom-section');
        if (updateBtn) {
            updateCustomSection(updateBtn.dataset.id, updateBtn);
            return;
        }

        const deleteBtn = e.target.closest('.js-delete-custom-section');
        if (deleteBtn) {
            deleteCustomSection(deleteBtn.dataset.id, deleteBtn);
            return;
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminSettingsCustomSections);
} else {
    initAdminSettingsCustomSections();
}
window.addEventListener('lavdin:pageLoaded', initAdminSettingsCustomSections);

function getCsrfToken() {
    return (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function refreshCustomSectionsUI() {
    const url = window.location.pathname + '?group=web&view=page-custom-sections';
    fetch(url)
        .then(res => res.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.getElementById('v-pills-page-custom-sections');
            const currentContent = document.getElementById('v-pills-page-custom-sections');
            
            if (newContent && currentContent) {
                currentContent.innerHTML = newContent.innerHTML;
                
                // Hide open modals and clean up backdrop
                document.querySelectorAll('.modal.show').forEach(modalEl => {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                });
                
                const backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) backdrop.remove();
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            } else {
                window.location.href = url;
            }
        })
        .catch(err => {
            window.location.href = url;
        });
}

function addCustomSection(btn) {
    const title = document.getElementById('new_cs_title').value; 
    const content = document.getElementById('new_cs_content').value;
    const sort_order = document.getElementById('new_cs_sort_order').value; 
    const is_active = document.getElementById('new_cs_is_active').checked ? 1 : 0; 
    
    let formData = new FormData();
    formData.append('csrf_token', getCsrfToken()); 
    formData.append('action', 'add_custom_section');
    formData.append('section_title', title); 
    formData.append('section_content', content);
    formData.append('section_sort_order', sort_order); 
    if (is_active) formData.append('section_is_active', '1');
    
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

    fetch('settings_post_handler?ajax=1', {
        method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(res => res.json())
        .then(data => {
            if (data.success) {
                refreshCustomSectionsUI();
            } else {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                alert(data.error || 'Nastala chyba pri pridávaní sekcie.');
            }
        }).catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Chyba siete. Skúste znova.');
        });
}

function updateCustomSection(id, btn) {
    const title = document.getElementById('cs_title_' + id).value;
    const content = document.getElementById('cs_content_' + id).value;
    const sort_order = document.getElementById('cs_sort_order_' + id).value;
    const is_active = document.getElementById('cs_is_active_' + id).checked ? 1 : 0;

    let formData = new FormData();
    formData.append('csrf_token', getCsrfToken());
    formData.append('action', 'update_custom_section');
    formData.append('section_id', id);
    formData.append('section_title', title);
    formData.append('section_content', content);
    formData.append('section_sort_order', sort_order);
    if (is_active) formData.append('section_is_active', '1');

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

    fetch('settings_post_handler?ajax=1', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                refreshCustomSectionsUI();
            } else {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                alert(data.error || 'Nastala chyba pri úprave sekcie.');
            }
        }).catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Chyba siete. Skúste znova.');
        });
}

function deleteCustomSection(id, btn) {
    if (!confirm('Naozaj chcete odstrániť túto sekciu?')) return;

    let formData = new FormData();
    formData.append('csrf_token', getCsrfToken());
    formData.append('action', 'delete_custom_section');
    formData.append('section_id', id);

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    fetch('settings_post_handler?ajax=1', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                refreshCustomSectionsUI();
            } else {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                alert(data.error || 'Nastala chyba pri odstraňovaní sekcie.');
            }
        }).catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Chyba siete. Skúste znova.');
        });
}
