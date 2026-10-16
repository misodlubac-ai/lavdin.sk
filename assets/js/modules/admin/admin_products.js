if (!window._adminProductsEventsAttached) {
    window._adminProductsEventsAttached = true;
    document.addEventListener('click', function(e) {
    const saveBtn = e.target.closest('#saveProductBtn');
    if (saveBtn) {
        const form = document.getElementById('createProductForm');
        if (form) {
            if(!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            data.price = parseFloat(data.price);
            data.stock = parseInt(data.stock);
            data.company_id = parseInt(data.company_id);

            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

            fetch('/api/products/create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Produkt bol úspešne pridaný.');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.message || 'Nepodarilo sa uložiť produkt.');
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť Produkt';
                }
            })
            .catch(err => {
                console.error(err);
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Nastala chyba pri komunikácii so serverom.');
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť Produkt';
            });
        }
    }

    const updateBtn = e.target.closest('#updateProductBtn');
    if (updateBtn) {
        const editForm = document.getElementById('editProductForm');
        if (editForm) {
            if(!editForm.checkValidity()) {
                editForm.reportValidity();
                return;
            }

            const formData = new FormData(editForm);
            const data = Object.fromEntries(formData.entries());
            data.price = parseFloat(data.price);
            data.stock = parseInt(data.stock);
            data.company_id = parseInt(data.company_id);

            updateBtn.disabled = true;
            updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

            fetch('/api/products/update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Produkt bol úspešne upravený.');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.message || 'Nepodarilo sa upraviť produkt.');
                    updateBtn.disabled = false;
                    updateBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť Zmeny';
                }
            })
            .catch(err => {
                console.error(err);
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error('Chyba servera.');
                updateBtn.disabled = false;
                updateBtn.innerHTML = '<i class="fas fa-save me-1"></i> Uložiť Zmeny';
            });
        }
    }

    const editBtn = e.target.closest('.btn-edit-product');
    if (editBtn) {
        e.preventDefault();
        try {
            const product = JSON.parse(editBtn.dataset.product);
            window.editProduct(product);
        } catch(err) {
            console.error("Error parsing product data", err);
        }
    }

    const delBtn = e.target.closest('.btn-delete-product');
    if (delBtn) {
        e.preventDefault();
        const id = delBtn.dataset.id;
        window.deleteProduct(id);
    }
    });
}

window.editProduct = function(product) {
    document.getElementById('editProductId').value = product.id;
    document.getElementById('editProductName').value = product.name;
    document.getElementById('editProductDesc').value = product.description || '';
    document.getElementById('editProductPrice').value = product.price;
    // UPDATE 2 [PROD-EDIT-001]: API/DB exposes stock_quantity and slug; using product.stock left the edit form with wrong values.
    document.getElementById('editProductStock').value = product.stock_quantity ?? product.stock ?? -1;
    document.getElementById('editProductSlug').value = product.slug || '';
    document.getElementById('editProductStatus').value = product.status || (product.is_active ? 'active' : 'paused');
    
    var editModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('editProductModal'));
    editModal.show();
};

window.deleteProduct = function(productId) {
    if(confirm('Naozaj chcete vymazať tento produkt? Táto akcia je nevratná.')) {
        const companyId = document.querySelector('input[name="company_id"]').value;
        fetch('/api/products/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: productId, company_id: companyId })
        })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.success('Produkt bol vymazaný.');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                if(typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(res.message || 'Nepodarilo sa vymazať produkt.');
                else alert(res.message);
            }
        })
        .catch(err => console.error(err));
    }
};

/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 117-117 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [PROD-EDIT-001]: API/DB exposes stock_quantity and slug; using product.stock left the edit form with wrong values.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 113-113.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
    document.getElementById('editProductStock').value = product.stock;
----- END ORIGINAL CODE -----

*/
