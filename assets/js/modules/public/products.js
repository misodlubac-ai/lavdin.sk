;(function () {
  if (window.lavdinProductsInitialized) return
  window.lavdinProductsInitialized = true

  let tenantCart = []

  function loadCart () {
    try {
      const stored = localStorage.getItem('lavdin_tenant_cart')
      if (stored) {
        tenantCart = JSON.parse(stored)
      }
    } catch (e) {
      tenantCart = []
    }
    renderCart()
  }

  function saveCart () {
    localStorage.setItem('lavdin_tenant_cart', JSON.stringify(tenantCart))
    renderCart()
  }

  function addToCart (productId, name, price) {
    if (!window.LAVDIN || !window.LAVDIN.IS_LOGGED_IN) {
      if (typeof LavdinToast !== 'undefined')
        LavdinToast.error('Pre pridanie do košíka sa prosím prihláste.')
      else alert('Pre pridanie do košíka sa prosím prihláste.')
      return
    }

    productId = parseInt(productId, 10)
    price = parseFloat(price)

    const existing = tenantCart.find(item => item.product_id === productId)
    if (existing) {
      existing.quantity += 1
    } else {
      tenantCart.push({
        product_id: productId,
        name: name,
        price: price,
        quantity: 1
      })
    }

    saveCart()

    if (typeof LavdinToast !== 'undefined') {
      LavdinToast.success(name + ' bol pridaný do košíka.')
    }

    // Optionally open offcanvas automatically
    const offcanvasEl = document.getElementById('cartOffcanvas')
    if (offcanvasEl) {
      const bsOffcanvas =
        bootstrap.Offcanvas.getInstance(offcanvasEl) ||
        new bootstrap.Offcanvas(offcanvasEl)
      bsOffcanvas.show()
    }
  }

  function updateCartQty (productId, delta) {
    const item = tenantCart.find(i => i.product_id === productId)
    if (item) {
      item.quantity += delta
      if (item.quantity <= 0) {
        tenantCart = tenantCart.filter(i => i.product_id !== productId)
      }
      saveCart()
    }
  }

  function removeFromCart (productId) {
    tenantCart = tenantCart.filter(i => i.product_id !== productId)
    saveCart()
  }

  function renderCart () {
    const countBadge = document.getElementById('cartItemCount')
    const emptyState = document.getElementById('cartEmptyState')
    const itemsContainer = document.getElementById('cartItemsContainer')
    const cartFooter = document.getElementById('cartFooter')
    const totalAmount = document.getElementById('cartTotalAmount')

    if (!countBadge || !itemsContainer) return

    let totalQty = 0
    let totalPrice = 0
    let html = ''

    tenantCart.forEach(item => {
      totalQty += item.quantity
      totalPrice += item.price * item.quantity

      html += `
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom border-light border-opacity-10">
                <div>
                    <h6 class="mb-1 fw-bold">${item.name}</h6>
                    <div class="text-primary fw-bold">${item.price.toFixed(
                      2
                    )} €</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-light px-2 cart-qty-btn" data-product-id="${
                      item.product_id
                    }" data-delta="-1">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="fw-bold" style="min-width:20px;text-align:center;">${
                      item.quantity
                    }</span>
                    <button class="btn btn-sm btn-outline-light px-2 cart-qty-btn" data-product-id="${
                      item.product_id
                    }" data-delta="1">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button class="btn btn-sm btn-danger ms-2 px-2 cart-remove-btn" data-product-id="${
                      item.product_id
                    }" title="Odstrániť">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `
    })

    if (totalQty > 0) {
      countBadge.textContent = totalQty
      countBadge.style.display = 'block'
      emptyState.style.display = 'none'
      itemsContainer.innerHTML = html
      itemsContainer.style.display = 'block'
      cartFooter.style.display = 'block'
      totalAmount.textContent = totalPrice.toFixed(2) + ' €'
    } else {
      countBadge.style.display = 'none'
      emptyState.style.display = 'block'
      itemsContainer.style.display = 'none'
      cartFooter.style.display = 'none'
    }
  }

  window.checkoutCart = function () {
    if (tenantCart.length === 0) return

    fetch('/api/customer/order-product', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: tenantCart })
    })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          tenantCart = []
          saveCart()

          const offcanvasEl = document.getElementById('cartOffcanvas')
          if (offcanvasEl) {
            const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl)
            if (bsOffcanvas) bsOffcanvas.hide()
          }

          if (typeof Swal !== 'undefined') {
            Swal.fire(
              'Úspech',
              'Vaša objednávka bola úspešne vytvorená!',
              'success'
            )
          } else {
            alert('Vaša objednávka bola úspešne vytvorená!')
          }
        } else {
          if (typeof Swal !== 'undefined') {
            Swal.fire(
              'Chyba',
              res.message || 'Nepodarilo sa vytvoriť objednávku.',
              'error'
            )
          } else {
            alert(res.message || 'Nepodarilo sa vytvoriť objednávku.')
          }
        }
      })
      .catch(err => {
        console.error(err)
        if (typeof Swal !== 'undefined') {
          Swal.fire('Chyba', 'Chyba pri spracovaní objednávky.', 'error')
        } else {
          alert('Chyba pri spracovaní objednávky.')
        }
      })
  }

  window.addEventListener('lavdin:pageLoaded', () => {
    loadCart()
  })

  document.addEventListener('DOMContentLoaded', () => {
    loadCart()
  })

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.add-to-cart-btn')
    if (btn) {
      e.preventDefault()
      addToCart(
        btn.dataset.productId,
        btn.dataset.productName,
        btn.dataset.productPrice
      )
    }

    const qtyBtn = e.target.closest('.cart-qty-btn')
    if (qtyBtn) {
      e.preventDefault()
      updateCartQty(
        parseInt(qtyBtn.dataset.productId),
        parseInt(qtyBtn.dataset.delta)
      )
    }

    const removeBtn = e.target.closest('.cart-remove-btn')
    if (removeBtn) {
      e.preventDefault()
      removeFromCart(parseInt(removeBtn.dataset.productId))
    }

    const checkoutBtn = e.target.closest('.checkout-cart-btn')
    if (checkoutBtn) {
      e.preventDefault()
      if (typeof window.checkoutCart === 'function') {
        window.checkoutCart()
      }
    }
  })
})()
