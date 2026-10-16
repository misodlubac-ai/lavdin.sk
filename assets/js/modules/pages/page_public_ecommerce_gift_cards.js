document.querySelectorAll('.value-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        document.querySelectorAll('.value-btn').forEach(b => b.classList.remove('active'));
        e.target.classList.add('active');
        const val = e.target.dataset.value;
        const input = document.getElementById('customValueInput');
        if (val === 'custom') {
            input.value = '';
            input.focus();
        } else {
            input.value = val;
        }
    });
});

document.getElementById('purchaseGiftCardForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnPurchase');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Spracovávam...';

    const formData = new FormData(this);

    fetch('/api/gift-cards/purchase', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.checkout_url) {
                window.location.href = data.checkout_url;
            } else {
                if (typeof Swal !== 'undefined') Swal.fire('Chyba', data.error ||
                    'Chyba pri vytvorení platby.', 'error');
                else alert(data.error || 'Chyba pri vytvorení platby.');
                btn.disabled = false;
                btn.innerHTML = 'Prejsť k platbe <i class="fas fa-arrow-right ms-2"></i>';
            }
        })
        .catch(err => {
            if (typeof Swal !== 'undefined') Swal.fire('Chyba', 'Nepodarilo sa spojiť so serverom.',
                'error');
            else alert('Nepodarilo sa spojiť so serverom.');
            btn.disabled = false;
            btn.innerHTML = 'Prejsť k platbe <i class="fas fa-arrow-right ms-2"></i>';
        });
});
