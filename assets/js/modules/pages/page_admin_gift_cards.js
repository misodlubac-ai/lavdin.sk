document.addEventListener('click', function(e) {
    if (e.target && e.target.closest) {
        const cancelBtn = e.target.closest('.btn-cancel-gift-card');
        if (cancelBtn) {
            const id = cancelBtn.getAttribute('data-gc-id');
            if (confirm('Naozaj chcete zrušiť túto poukážku?')) {
                const formData = new FormData();
                formData.append('id', id);
                fetch('/api/gift-cards/cancel', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert(data.error || 'Chyba');
                    }
                });
            }
        }
    }
});

document.getElementById('generateGiftCardForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('/api/gift-cards/generate', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.error || 'Chyba');
        }
    });
});
