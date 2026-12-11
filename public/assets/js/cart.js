// Shop, cart and checkout behaviour.
// The cart lives in this browser's localStorage. The server decides the amount charged, not this file.
(function () {
  var KEY = 'colm-cart';
  var MAX = 20;
  var S = window.SHOP;
  var checkoutPending = false;

  function money(p) { return ((window.SHOP && SHOP.symbol) || '$') + (p / 100).toFixed(2); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function find(id) { return S.products.find(function (p) { return p.id === id; }); }
  function read() {
    try {
      return (JSON.parse(localStorage.getItem(KEY)) || []).filter(function (i) { return find(i.id); });
    } catch (e) { return []; }
  }
  function write(c) {
    try { localStorage.setItem(KEY, JSON.stringify(c)); } catch (e) { /* storage blocked: cart still works on this page */ }
  }
  function count() { return read().reduce(function (n, i) { return n + i.qty; }, 0); }
  function badge() {
    var el = document.getElementById('cartCount');
    if (el) { var n = count(); el.textContent = n > 0 ? n : ''; }
  }
  function add(id, qty) {
    var c = read();
    var it = c.find(function (i) { return i.id === id; });
    if (it) it.qty = Math.min(it.qty + qty, MAX);
    else c.push({ id: id, qty: Math.min(qty, MAX) });
    write(c); badge();
  }
  function setQty(id, qty) {
    var c = read().map(function (i) { return i.id === id ? { id: id, qty: Math.min(qty, MAX) } : i; })
                  .filter(function (i) { return i.qty > 0; });
    write(c); badge();
  }
  function subtotal() { return read().reduce(function (s, i) { return s + find(i.id).price * i.qty; }, 0); }

  // Popup shown after adding to the cart
  function showCartModal(p, qty) {
    var el = document.getElementById('cartModal');
    if (!el || !window.bootstrap) { window.location.href = 'cart.php'; return; }
    document.getElementById('cmImg').src = p.image;
    document.getElementById('cmImg').alt = p.title;
    document.getElementById('cmTitle').textContent = p.title;
    document.getElementById('cmMeta').textContent = p.format + ' · ' + qty + ' × ' + money(p.price);
    document.getElementById('cmTotal').textContent = money(subtotal());
    var n = count();
    document.getElementById('cmCount').textContent = 'You have ' + n + (n === 1 ? ' item' : ' items') + ' in your cart.';
    window.bootstrap.Modal.getOrCreateInstance(el).show();
  }

  // Shop grid: whole card opens the product, the button adds one copy straight away
  function renderShop() {
    var g = document.getElementById('shopGrid'); if (!g) return;
    g.innerHTML = S.products.map(function (p) {
      return '<div class="col-md-6 col-lg-4"><article class="product-card">' +
        '<a class="pc-link" href="product.php?id=' + esc(p.id) + '">' +
          '<img src="' + esc(p.image) + '" alt="' + esc(p.title + ' (' + p.format + ')') + '">' +
          '<div class="p-body"><p class="fmt">' + esc(p.format) + '</p><h3>' + esc(p.title) + '</h3>' +
          '<p class="price">' + money(p.price) + '</p></div>' +
        '</a>' +
        '<div class="pc-actions"><button type="button" class="btn btn-book w-100" data-add="' + esc(p.id) + '"><i class="bi bi-bag-plus me-1"></i> Add to cart</button></div>' +
      '</article></div>';
    }).join('');
    g.addEventListener('click', function (e) {
      var b = e.target.closest('[data-add]'); if (!b) return;
      var p = find(b.getAttribute('data-add')); if (!p) return;
      add(p.id, 1);
      showCartModal(p, 1);
    });
  }

  // Product page
  function renderProduct() {
    var box = document.getElementById('productBox'); if (!box) return;
    var id = new URLSearchParams(location.search).get('id');
    var p = find(id);
    if (!p) {
      box.innerHTML = '<div class="empty-cart"><p class="lead-text">Product not found.</p><a class="btn btn-book" href="shop.php">Back to shop</a></div>';
      return;
    }
    document.getElementById('pImg').src = p.image;
    document.getElementById('pImg').alt = p.title + ' (' + p.format + ')';
    document.getElementById('pFormat').textContent = p.format;
    document.getElementById('pTitle').textContent = p.title;
    document.getElementById('pPrice').textContent = money(p.price);
    document.getElementById('pDesc').textContent = p.desc;
    var qty = document.getElementById('qty');
    function setField(v) { qty.value = Math.max(1, Math.min(MAX, v)); }
    document.getElementById('qMinus').addEventListener('click', function () { setField((parseInt(qty.value, 10) || 1) - 1); });
    document.getElementById('qPlus').addEventListener('click', function () { setField((parseInt(qty.value, 10) || 1) + 1); });
    qty.addEventListener('change', function () { setField(parseInt(qty.value, 10) || 1); });
    document.getElementById('addBtn').addEventListener('click', function () {
      var q = Math.max(1, Math.min(MAX, parseInt(qty.value, 10) || 1));
      add(p.id, q);
      showCartModal(p, q);
    });
  }

  // Cart page
  function renderCart() {
    var box = document.getElementById('cartBox'); if (!box) return;
    var items = read();
    if (!items.length) {
      box.innerHTML = '<div class="empty-cart"><p class="lead-text">Your cart is empty.</p><a class="btn btn-book" href="shop.php">Go to the shop</a></div>';
      return;
    }
    var rows = items.map(function (i) {
      var p = find(i.id);
      return '<tr>' +
        '<td><div class="d-flex align-items-center gap-3"><img src="' + p.image + '" alt=""><div><strong>' + p.title + '</strong><div class="small text-muted">' + p.format + '</div></div></div></td>' +
        '<td>' + money(p.price) + '</td>' +
        '<td><div class="qty-group qty-sm">' +
          '<button class="qty-btn" data-act="dec" data-id="' + p.id + '" aria-label="Decrease quantity">−</button>' +
          '<span>' + i.qty + '</span>' +
          '<button class="qty-btn" data-act="inc" data-id="' + p.id + '" aria-label="Increase quantity">+</button>' +
        '</div></td>' +
        '<td>' + money(p.price * i.qty) + '</td>' +
        '<td><button class="btn btn-link text-danger p-0" data-act="del" data-id="' + p.id + '">Remove</button></td></tr>';
    }).join('');
    box.innerHTML =
      '<div class="table-responsive"><table class="table cart-table"><thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div>' +
      '<div class="cart-foot"><div><p class="fs-5 mb-1">Subtotal: <strong>' + money(subtotal()) + '</strong></p>' +
      '<p class="small text-muted mb-0">The eBook is delivered by email after payment is confirmed.</p></div>' +
      '<a class="btn btn-book" href="checkout.php">Checkout <i class="bi bi-arrow-right ms-1"></i></a></div>';
  }

  // Show delivery fields only when the cart includes a product that ships.
  function renderSummary() {
    var box = document.getElementById('summary'); if (!box) return;
    var items = read();
    var payBtn = document.getElementById('payBtn');
    var payLabel = document.getElementById('payLabel');
    var physical = items.some(function (i) { return find(i.id).shipping; });
    var shippingDetails = document.getElementById('shippingDetails');
    if (shippingDetails) {
      shippingDetails.hidden = !physical;
      shippingDetails.disabled = !physical;
    }
    if (!items.length) {
      box.innerHTML = '<div class="ck-empty"><p class="mb-3">Your cart is empty.</p><a class="btn btn-book" href="shop.php">Go to the shop</a></div>';
      if (payBtn) payBtn.disabled = true;
      return;
    }
    var country = document.getElementById('country');
    var shipping = 0;
    if (physical && country) shipping = country.value === 'GB' ? S.shipping.uk : S.shipping.international;
    var sub = subtotal();
    var rows = items.map(function (i) {
      var p = find(i.id);
      return '<div class="ck-item">' +
        '<img src="' + esc(p.image) + '" alt="">' +
        '<div><strong>' + esc(p.title) + '</strong><div class="small text-muted">' + esc(p.format) + '</div>' +
          '<button type="button" class="ck-remove" data-sum="del" data-id="' + esc(p.id) + '">Remove</button></div>' +
        '<div class="ck-qty"><div class="qty-group qty-sm">' +
          '<button type="button" class="qty-btn" data-sum="dec" data-id="' + esc(p.id) + '" aria-label="Decrease quantity">−</button>' +
          '<span>' + i.qty + '</span>' +
          '<button type="button" class="qty-btn" data-sum="inc" data-id="' + esc(p.id) + '" aria-label="Increase quantity">+</button>' +
        '</div><div class="ck-price">' + money(p.price * i.qty) + '</div></div>' +
      '</div>';
    }).join('');
    box.innerHTML = rows +
      '<div class="ck-line"><span>Subtotal</span><span>' + money(sub) + '</span></div>' +
      (physical ? '<div class="ck-line"><span>Shipping</span><span>' + money(shipping) + '</span></div>' : '') +
      '<div class="ck-line ck-total"><span>Total</span><span>' + money(sub + shipping) + '</span></div>' +
      '<p class="small text-muted mt-2 mb-0">Taxes are included where applicable.</p>';
    if (payBtn) payBtn.disabled = checkoutPending;
    if (payLabel) payLabel.textContent = 'Continue to Worldpay · ' + money(sub + shipping);
  }

  function bindSummary() {
    var box = document.getElementById('summary'); if (!box) return;
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-sum]'); if (!b) return;
      var id = b.getAttribute('data-id'), act = b.getAttribute('data-sum');
      var it = read().find(function (i) { return i.id === id; }); if (!it) return;
      if (act === 'inc') setQty(id, it.qty + 1);
      if (act === 'dec') setQty(id, it.qty - 1);
      if (act === 'del') setQty(id, 0);
      renderSummary();
    });
    var country = document.getElementById('country');
    if (country) country.addEventListener('change', renderSummary);
  }

  function bindCart() {
    var box = document.getElementById('cartBox'); if (!box) return;
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]'); if (!b) return;
      var id = b.getAttribute('data-id'), act = b.getAttribute('data-act');
      var it = read().find(function (i) { return i.id === id; }); if (!it) return;
      if (act === 'inc') setQty(id, it.qty + 1);
      if (act === 'dec') setQty(id, it.qty - 1);
      if (act === 'del') setQty(id, 0);
      renderCart();
    });
  }

  async function startPayment(body) {
    var response = await fetch('api/checkout.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body)
    });
    var data = await response.json().catch(function () { return {}; });
    return { ok: response.ok, status: response.status, data: data || {} };
  }

  // Checkout form: sends the cart to the server, which starts the Worldpay payment
  function bindCheckout() {
    var form = document.getElementById('checkoutForm'); if (!form) return;
    var note = document.getElementById('payNote');
    var btn = form.querySelector('button[type="submit"]');
    window.addEventListener('pageshow', function (e) {
      if (!e.persisted) return;
      checkoutPending = false;
      note.textContent = '';
      renderSummary();
    });

    var paymentOptions = document.getElementById('paymentOptions');
    var paymentHint = document.getElementById('paymentHint');
    if (paymentOptions && paymentHint) {
      paymentOptions.addEventListener('change', function (e) {
        paymentHint.textContent = e.target.value === 'wallet'
          ? 'Choose Apple Pay or Google Pay on Worldpay if the wallet is available on your device.'
          : 'Choose card on Worldpay’s secure payment page to enter your card details.';
      });
    }
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (checkoutPending) return;
      var items = read();
      if (!items.length) { note.textContent = 'Your cart is empty.'; return; }
      if (!form.reportValidity()) { form.classList.add('was-validated'); return; }
      var d = new FormData(form);
      var customer = {};
      if (d.has('password')) {
        customer.name = d.get('name');
        customer.email = d.get('email');
        customer.password = d.get('password');
      }
      if (d.has('country')) {
        customer.country = d.get('country');
        customer.address1 = d.get('address1');
        customer.city = d.get('city');
        customer.postcode = d.get('postcode');
      }
      var body = {
        csrf: d.get('csrf'),
        items: items.map(function (i) { return { id: i.id, qty: i.qty }; }),
        customer: customer
      };
      checkoutPending = true;
      btn.disabled = true;
      note.textContent = 'Connecting to Worldpay…';
      try {
        var payment = await startPayment(body);
        if (payment.status === 403 && payment.data.code === 'session_expired') {
          var response = await fetch('api/checkout.php', { cache: 'no-store' });
          if (!response.ok) throw new Error('Could not renew checkout. Please try again.');
          var session = await response.json();
          if (!session.signedIn && !d.has('password')) {
            location.reload();
            return;
          }
          body.csrf = session.csrf;
          form.elements.namedItem('csrf').value = session.csrf;
          payment = await startPayment(body);
        }
        if (!payment.ok || !payment.data.redirect) throw new Error(payment.data.error || 'Payment could not start. Try again using the payment button.');
        location.href = payment.data.redirect;
      } catch (err) {
        checkoutPending = false;
        btn.disabled = !read().length;
        note.textContent = (err && err.message && err.message !== 'Failed to fetch' && err.message.indexOf('JSON') === -1)
          ? err.message : 'Payment is not available right now. Please try again later.';
      }
    });
  }

  badge();
  renderShop();
  renderProduct();
  renderCart();
  renderSummary();
  bindCart();
  bindSummary();
  bindCheckout();
})();
