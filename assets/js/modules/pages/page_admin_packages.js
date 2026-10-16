document.addEventListener('click', async function(e) {
    if (e.target && e.target.closest) {
        // Handle addServiceRow
        const addBtn = e.target.closest('.btn-add-service-row');
        if (addBtn) {
            const tpl = document.getElementById('serviceRowTemplate');
            const clone = tpl.content.cloneNode(true);
            document.getElementById('packageServicesContainer').appendChild(clone);
            return;
        }

        // Handle deletePackage
        const delBtn = e.target.closest('.btn-delete-package');
        if (delBtn) {
            const id = delBtn.getAttribute('data-package-id');
            if (!confirm('Naozaj chcete vymazať tento balíček? (Zakúpené balíčky klientov ostanú aktívne)')) return;

            try {
                const formData = new FormData();
                formData.append('id', id);

                const res = await fetch('/api/packages/delete', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.error || 'Chyba pri mazaní.');
                }
            } catch (err) {
                alert('Chyba siete.');
            }
            return;
        }
    }
});

document.getElementById('createPackageForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSavePackage');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

    try {
        const formData = new FormData(this);
        const res = await fetch('/api/packages/create', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            window.location.reload();
        } else {
            alert(data.error || 'Chyba pri ukladaní balíčka.');
            btn.disabled = false;
            btn.innerHTML = 'Uložiť balíček';
        }
    } catch (err) {
        alert('Chyba siete.');
        btn.disabled = false;
        btn.innerHTML = 'Uložiť balíček';
    }
});
