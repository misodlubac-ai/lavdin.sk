(function() {
    "use strict";

    document.addEventListener('DOMContentLoaded', function() {
        const cartBtns = document.querySelectorAll('.js-add-to-cart');
        cartBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.dataset.id;
                const type = this.dataset.type;
                
                const btnIcon = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;

                fetch('/api/cart/add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ item_id: id, type: type, quantity: 1 })
                })
                .then(res => res.json())
                .then(data => {
                    this.innerHTML = btnIcon;
                    this.disabled = false;
                    
                    if (data.success) {
                        if (typeof window.LavdinToast !== 'undefined') {
                            window.LavdinToast.success('Produkt bol pridaný do košíka.');
                        } else {
                            alert('Produkt bol pridaný do košíka.');
                        }
                        // Update cart icon counter if exists
                        const cartCounter = document.querySelector('.cart-counter');
                        if (cartCounter) {
                            cartCounter.textContent = data.cart_count;
                            cartCounter.style.display = 'inline-block';
                        }
                    } else {
                        if (typeof window.LavdinToast !== 'undefined') window.LavdinToast.error(data.message || data.error || 'Chyba');
                    }
                })
                .catch(err => {
                    console.error(err);
                    this.innerHTML = btnIcon;
                    this.disabled = false;
                });
            });
        });
    });
})();
