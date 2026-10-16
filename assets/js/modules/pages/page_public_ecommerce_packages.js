document.addEventListener('submit', async function(e) {
    if (e.target && e.target.classList && e.target.classList.contains('form-purchase-package')) {
        e.preventDefault();
        const pkgId = e.target.getAttribute('data-package-id');
        const btn = document.getElementById('btnPurchase_' + pkgId);
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Pripravujem...';
        }

        const formData = new FormData(e.target);

        try {
            const res = await fetch('/api/packages/purchase', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success && data.checkout_url) {
                window.location.href = data.checkout_url;
            } else {
                alert(data.error || 'Chyba pri vytváraní platby.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = 'Kúpiť balíček <i class="fas fa-shopping-cart ms-1"></i>';
                }
            }
        } catch (err) {
            alert('Chyba siete.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = 'Kúpiť balíček <i class="fas fa-shopping-cart ms-1"></i>';
            }
        }
    }
});
