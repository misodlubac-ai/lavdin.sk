window.posApp = {
        inventory: {
            services: [],
            products: []
        },
        cart: [],
        tip: 0,
        eventsBound: false,

        updateTip() {
            let val = parseFloat(document.getElementById('cartTipInput').value);
            if (isNaN(val) || val < 0) val = 0;
            this.tip = val;
            this.renderCart();
        },

        init() {
            this.fetchInventory();
            this.bindEvents();
        },
        
        bindEvents() {
            const container = document.getElementById('posMainContainer');
            if (!container) return;
            
            // Prevent duplicate bindings if re-initialized
            if (this.eventsBound) return;
            this.eventsBound = true;
            
            container.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-action]');
                if (!btn) return;
                
                const action = btn.getAttribute('data-action');
                
                if (action === 'checkout') {
                    if (btn.hasAttribute('disabled')) return;
                    this.checkout(btn.getAttribute('data-method'));
                } else if (action === 'add-to-cart') {
                    this.addToCart(btn.getAttribute('data-type'), btn.getAttribute('data-id'));
                } else if (action === 'update-quantity') {
                    this.updateQuantity(parseInt(btn.getAttribute('data-index')), parseInt(btn.getAttribute('data-delta')));
                }
            });
            
            container.addEventListener('input', (e) => {
                if (e.target.id === 'cartTipInput') {
                    this.updateTip();
                }
            });
            
            container.addEventListener('change', (e) => {
                if (e.target.id === 'cartTipInput') {
                    this.updateTip();
                }
            });
        },

        async fetchInventory() {
            try {
                const res = await fetch('/api/pos/inventory');
                const data = await res.json();
                if (data.success) {
                    this.inventory = data.data;
                    this.renderInventory();
                } else {
                    alert('Chyba pri načítaní inventára.');
                }
            } catch (e) {
                console.error(e);
            }
        },

        renderInventory() {
            const sGrid = document.getElementById('servicesGrid');
            if (sGrid) {
                sGrid.innerHTML = '';
                if (this.inventory.services.length === 0) {
                    sGrid.innerHTML = '<div class="col-12 text-center text-muted py-4">Žiadne aktívne služby.</div>';
                } else {
                    this.inventory.services.forEach(item => {
                        const col = document.createElement('div');
                        col.className = 'col-md-4 col-sm-6';
                        col.innerHTML = `
                        <div class="card h-100 border-0 shadow-sm pos-item-card" data-action="add-to-cart" data-type="service" data-id="${item.id}" style="cursor:pointer; transition: transform 0.2s;">
                            <div class="card-body text-center p-4">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-spa fs-5"></i>
                                </div>
                                <h6 class="fw-bold mb-1">${this.escapeHTML(item.name)}</h6>
                                <span class="badge bg-light text-dark mb-2">${item.duration} min</span>
                                <div class="fw-bold text-primary fs-5">${this.formatPrice(item.price)}</div>
                            </div>
                        </div>
                    `;
                        sGrid.appendChild(col);
                    });
                }
            }

            const pGrid = document.getElementById('productsGrid');
            if (pGrid) {
                pGrid.innerHTML = '';
                if (this.inventory.products.length === 0) {
                    pGrid.innerHTML = '<div class="col-12 text-center text-muted py-4">Žiadne aktívne predajné produkty.</div>';
                } else {
                    this.inventory.products.forEach(item => {
                        const stockLabel = item.stock_quantity == -1 ? '<span class="badge bg-info">Neobmedzené</span>' : `<span class="badge bg-secondary">${item.stock_quantity} ks</span>`;
                        const col = document.createElement('div');
                        col.className = 'col-md-4 col-sm-6';
                        col.innerHTML = `
                        <div class="card h-100 border-0 shadow-sm pos-item-card" data-action="add-to-cart" data-type="product" data-id="${item.id}" style="cursor:pointer; transition: transform 0.2s;">
                            <div class="card-body text-center p-4">
                                <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-box fs-5"></i>
                                </div>
                                <h6 class="fw-bold mb-1">${this.escapeHTML(item.name)}</h6>
                                <div class="mb-2">${stockLabel}</div>
                                <div class="fw-bold text-primary fs-5">${this.formatPrice(item.price)}</div>
                            </div>
                        </div>
                    `;
                        pGrid.appendChild(col);
                    });
                }
            }
        },

        addToCart(type, id) {
            let itemData = null;
            if (type === 'service') itemData = this.inventory.services.find(s => s.id == id);
            if (type === 'product') itemData = this.inventory.products.find(p => p.id == id);
            if (!itemData) return;

            const existing = this.cart.find(c => c.type === type && c.id == id);
            if (existing) {
                if (type === 'product' && itemData.stock_quantity !== -1 && existing.quantity >= itemData.stock_quantity) {
                    alert('Nedostatok na sklade!');
                    return;
                }
                existing.quantity++;
            } else {
                if (type === 'product' && itemData.stock_quantity !== -1 && itemData.stock_quantity < 1) {
                    alert('Nedostatok na sklade!');
                    return;
                }
                this.cart.push({
                    type: type,
                    id: itemData.id,
                    name: itemData.name,
                    price: parseFloat(itemData.price),
                    quantity: 1
                });
            }
            this.renderCart();
        },

        removeFromCart(index) {
            this.cart.splice(index, 1);
            this.renderCart();
        },

        updateQuantity(index, delta) {
            const item = this.cart[index];
            let maxStock = -1;
            if (item.type === 'product') {
                const p = this.inventory.products.find(x => x.id == item.id);
                if (p) maxStock = p.stock_quantity;
            }

            const newQ = item.quantity + delta;
            if (newQ <= 0) {
                this.removeFromCart(index);
                return;
            }
            if (maxStock !== -1 && newQ > maxStock) {
                alert('Nedostatok na sklade!');
                return;
            }
            item.quantity = newQ;
            this.renderCart();
        },

        renderCart() {
            const container = document.getElementById('cartItemsContainer');
            const btnCash = document.getElementById('btnCheckoutCash');
            const btnCard = document.getElementById('btnCheckoutCard');
            if (!container || !btnCash || !btnCard) return;

            if (this.cart.length === 0) {
                container.innerHTML = `
                <div class="text-center text-muted p-5 mt-5">
                    <i class="fas fa-shopping-basket fa-3x mb-3 opacity-50"></i>
                    <p>Košík je prázdny.<br>Vyberte položky zo zoznamu vpravo.</p>
                </div>`;
                document.getElementById('cartSubtotal').textContent = '0,00 €';
                document.getElementById('cartTotal').textContent = '0,00 €';
                btnCash.disabled = true;
                btnCard.disabled = true;
                return;
            }

            let html = '<ul class="list-group list-group-flush">';
            let total = 0;
            this.cart.forEach((item, idx) => {
                const lineTotal = item.price * item.quantity;
                total += lineTotal;
                const icon = item.type === 'service' ? 'fa-spa text-primary' : 'fa-box text-success';

                html += `
                <li class="list-group-item py-3 px-4 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="fw-bold"><i class="fas ${icon} me-2"></i> ${this.escapeHTML(item.name)}</div>
                        <div class="fw-bold">${this.formatPrice(lineTotal)}</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">${this.formatPrice(item.price)} / ks</div>
                        <div class="btn-group btn-group-sm bg-light rounded-pill border">
                            <button class="btn btn-link text-dark text-decoration-none px-3" data-action="update-quantity" data-index="${idx}" data-delta="-1"><i class="fas fa-minus"></i></button>
                            <span class="px-3 d-flex align-items-center fw-bold bg-white">${item.quantity}</span>
                            <button class="btn btn-link text-dark text-decoration-none px-3" data-action="update-quantity" data-index="${idx}" data-delta="1"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                </li>
            `;
            });
            html += '</ul>';
            container.innerHTML = html;

            document.getElementById('cartSubtotal').textContent = this.formatPrice(total);
            const finalTotal = total + this.tip;
            document.getElementById('cartTotal').textContent = this.formatPrice(finalTotal);
            btnCash.disabled = false;
            btnCard.disabled = false;
        },

        async checkout(method) {
            if (this.cart.length === 0) return;
            // UPDATE 3 [UX-POS-PAYMENT]: name the actual payment-recording mode explicitly.
            /* OLD CODE (Update 3)
            if (!confirm(`Potvrdiť úhradu platby (${method === 'cash' ? 'Hotovosť' : 'Karta'})?`)) return;
            DÔVOD: „Karta“ nehovorila, že ide iba o evidenciu externej terminálovej platby.
            KEDY VRÁTIŤ: Až po reálnom Stripe/online POS prepojení.
            */
            const methodLabel = method === 'cash' ? 'Hotovosť' : 'Karta – externý terminál';
            if (!confirm(`Potvrdiť evidenciu úhrady (${methodLabel})?`)) return;

            const btnCash = document.getElementById('btnCheckoutCash');
            const btnCard = document.getElementById('btnCheckoutCard');
            if (btnCash) btnCash.disabled = true;
            if (btnCard) btnCard.disabled = true;
            if (btnCash) btnCash.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            if (btnCard) btnCard.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            try {
                const res = await fetch('/api/pos/checkout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        cart: this.cart,
                        payment_method: method,
                        tip_amount: this.tip
                    })
                });
                const data = await res.json();

                if (data.success) {
                    // UPDATE 3 [UX-POS-PAYMENT]: show transaction id, authoritative amount, method and backend status after success.
                    /* OLD CODE (Update 3)
                    alert('Platba bola úspešne spracovaná!');
                    DÔVOD: Samotné vyprázdnenie košíka + všeobecný alert nebolo dostatočné potvrdenie úspešnej POS evidencie.
                    KEDY VRÁTIŤ: Nie je potrebné; detailnejšie potvrdenie je bezpečnejšie aj po budúcej zmene UI.
                    */
                    const receiptAmount = this.formatPrice(data.total_price ?? 0);
                    const receiptMethod = data.payment_method === 'cash' ? 'Hotovosť' : (data.payment_method === 'card' ? 'Karta – externý terminál' : data.payment_method);
                    alert(`Transakcia bola zaevidovaná.\nČíslo: #${data.transaction_id}\nSuma: ${receiptAmount}\nSpôsob: ${receiptMethod}\nStav: ${data.status || 'completed'}`);
                    this.cart = [];
                    this.tip = 0;
                    document.getElementById('cartTipInput').value = '0.00';
                    this.renderCart();
                    this.fetchInventory(); // Refresh stock
                } else {
                    alert(data.error || 'Chyba pri platbe.');
                }
            } catch (e) {
                alert('Nastala chyba pri spojení so serverom.');
            } finally {
                if (btnCash) btnCash.innerHTML = '<i class="fas fa-money-bill-wave d-block mb-1 fs-5"></i> HOTOVOSŤ';
                // UPDATE 3 [UX-POS-PAYMENT]: keep external-terminal wording after async reset.
                /* OLD CODE (Update 3)
                if (btnCard) btnCard.innerHTML = '<i class="fas fa-credit-card d-block mb-1 fs-5"></i> KARTA';
                DÔVOD: Pôvodný reset vracal nejednoznačný názov tlačidla.
                */
                if (btnCard) btnCard.innerHTML = '<i class="fas fa-credit-card d-block mb-1 fs-5"></i> KARTA / TERMINÁL';
                this.renderCart();
            }
        },

        formatPrice(num) {
            return Number(num).toFixed(2).replace('.', ',') + ' €';
        },

        escapeHTML(str) {
            if (!str) return '';
            return str.replace(/[&<>'"]/g, tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            } [tag]));
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => window.posApp.init());
    } else {
        window.posApp.init();
    }
