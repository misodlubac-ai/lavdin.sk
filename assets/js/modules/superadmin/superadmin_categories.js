function initSuperadminCategories() {
    const categoryForm = document.getElementById('categoryForm');
    if (!categoryForm) return;

    const modalEl = document.getElementById('categoryModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', resetForm);
    }

    const btnSave = document.getElementById('btnSave');
    if (btnSave) {
        btnSave.addEventListener('click', () => {
            if (categoryForm.reportValidity()) {
                saveCategory();
            }
        });
    }

    if (!window._superadminCategoriesGlobalBound) {
        window._superadminCategoriesGlobalBound = true;
        document.addEventListener('click', function (e) {
            const editBtn = e.target.closest('.js-edit-cat');
            if (editBtn) {
                const catData = JSON.parse(editBtn.getAttribute('data-category'));
                editCategory(catData);
            }
            const deleteBtn = e.target.closest('.js-delete-cat');
            if (deleteBtn) {
                deleteCategory(deleteBtn.dataset.id);
            }
        });
    }

    // Icon Picker logic
    const iconSearch = document.getElementById('iconSearch');
    const btnClearIcon = document.getElementById('btnClearIcon');
    if (iconSearch) iconSearch.addEventListener('input', renderIconGrid);
    if (btnClearIcon) btnClearIcon.addEventListener('click', () => setIcon(''));

    renderIconGrid();
}

function renderIconGrid() {
    const grid = document.getElementById('iconPickerGrid');
    if (!grid) return;
    
    const searchStr = (document.getElementById('iconSearch').value || '').toLowerCase();
    grid.innerHTML = '';
    
    const icons = [
        'fas fa-scissors', 'fas fa-cut', 'fas fa-spa', 'fas fa-hot-tub', 'fas fa-bath',
        'fas fa-car', 'fas fa-wrench', 'fas fa-tools', 'fas fa-cogs', 'fas fa-oil-can',
        'fas fa-dumbbell', 'fas fa-running', 'fas fa-biking', 'fas fa-swimmer', 'fas fa-futbol',
        'fas fa-stethoscope', 'fas fa-tooth', 'fas fa-pills', 'fas fa-heartbeat', 'fas fa-user-md',
        'fas fa-utensils', 'fas fa-coffee', 'fas fa-hamburger', 'fas fa-pizza-slice', 'fas fa-glass-cheers',
        'fas fa-graduation-cap', 'fas fa-book', 'fas fa-chalkboard-teacher', 'fas fa-laptop-code',
        'fas fa-paw', 'fas fa-dog', 'fas fa-cat', 'fas fa-bone',
        'fas fa-camera', 'fas fa-video', 'fas fa-music', 'fas fa-microphone', 'fas fa-palette',
        'fas fa-broom', 'fas fa-trash-alt', 'fas fa-spray-can',
        'fas fa-home', 'fas fa-building', 'fas fa-store', 'fas fa-city',
        'fas fa-plane', 'fas fa-bus', 'fas fa-taxi', 'fas fa-motorcycle',
        'fas fa-desktop', 'fas fa-mobile-alt', 'fas fa-keyboard', 'fas fa-plug',
        'fas fa-gavel', 'fas fa-balance-scale', 'fas fa-briefcase', 'fas fa-file-contract',
        'fas fa-tags', 'fas fa-tag', 'fas fa-star', 'fas fa-shopping-cart'
    ];

    const filtered = icons.filter(i => i.includes(searchStr));
    
    filtered.forEach(iconClass => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline-secondary p-2 m-1 border-0 shadow-sm';
        btn.innerHTML = `<i class="${iconClass} fa-fw fa-lg"></i>`;
        btn.title = iconClass.replace('fas fa-', '');
        btn.onclick = () => setIcon(iconClass);
        grid.appendChild(btn);
    });
}

function setIcon(iconClass) {
    document.getElementById('catIcon').value = iconClass;
    const preview = document.getElementById('iconPreview');
    if (iconClass) {
        preview.innerHTML = `<i class="${iconClass} text-primary"></i>`;
    } else {
        preview.innerHTML = `<i class="fas fa-folder text-muted"></i>`;
    }
}

function resetForm() {
    document.getElementById('catAction').value = 'create';
    document.getElementById('catId').value = '';
    document.getElementById('catName').value = '';
    document.getElementById('catSlug').value = '';
    document.getElementById('catParentId').value = '';
    document.getElementById('catSynonyms').value = '';
    setIcon('');
    document.getElementById('iconSearch').value = '';
    renderIconGrid();
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-tags text-primary"></i> Pridať kategóriu';
    document.getElementById('btnSave').innerText = 'Vytvoriť kategóriu';
    const warning = document.getElementById('slugWarning');
    if (warning) warning.style.display = 'none';
}

function editCategory(cat) {
    document.getElementById('catAction').value = 'update';
    document.getElementById('catId').value = cat.id;
    document.getElementById('catName').value = cat.name;
    document.getElementById('catSlug').value = cat.slug || '';
    document.getElementById('catParentId').value = cat.parent_id || '';
    document.getElementById('catSynonyms').value = cat.synonyms || '';
    setIcon(cat.icon || '');
    
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit text-warning"></i> Upraviť kategóriu';
    document.getElementById('btnSave').innerText = 'Uložiť zmeny';
    const warning = document.getElementById('slugWarning');
    if (warning) warning.style.display = 'block';
    
    if (typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(document.getElementById('categoryModal')).show();
    }
}

async function saveCategory() {
    const formEl = document.getElementById('categoryForm');
    const formData = new FormData(formEl);
    const data = Object.fromEntries(formData.entries());
    const action = data.action; // 'create' or 'update'
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || document.querySelector('input[name="csrf"]')?.value || '';
    
    const btnSave = document.getElementById('btnSave');
    const oldText = btnSave.innerHTML;
    btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';
    btnSave.disabled = true;

    try {
        const res = await fetch(`/api/categories/${action}`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.error || result.message || 'Chyba pri ukladaní');
            btnSave.innerHTML = oldText;
            btnSave.disabled = false;
        }
    } catch (err) {
        alert('Nastala chyba spojenia.');
        btnSave.innerHTML = oldText;
        btnSave.disabled = false;
    }
}

async function deleteCategory(id) {
    if (!confirm('Naozaj chcete zmazať túto kategóriu? Podkategórie (ak nejaké sú) budú odstránené tiež.')) return;
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || document.querySelector('input[name="csrf"]')?.value || '';

    try {
        const res = await fetch('/api/categories/delete', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ action: 'delete', id: id })
        });
        const result = await res.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.error || result.message || 'Chyba pri mazaní');
        }
    } catch (err) {
        alert('Nastala chyba spojenia.');
    }
}

if (document.readyState === 'loading') {
    window.LavdinDOMReady ? window.LavdinDOMReady(initSuperadminCategories) : document.addEventListener('DOMContentLoaded', initSuperadminCategories);
} else {
    initSuperadminCategories();
}
window.addEventListener('lavdin:pageLoaded', initSuperadminCategories);
