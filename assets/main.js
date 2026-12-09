(function () {
  'use strict';
  const CART_KEY = 'karigar_loom_cart_v2';
  const LEGACY_CART_KEY = 'karigar_loom_cart_v1';

  const mobileToggle = document.getElementById('mobile-menu-toggle');
  const mobileDrawer = document.getElementById('mobile-drawer');
  if (mobileToggle && mobileDrawer) {
    mobileToggle.addEventListener('click', () => {
      const isHidden = mobileDrawer.hasAttribute('hidden');
      if (isHidden) {
        mobileDrawer.removeAttribute('hidden');
        mobileToggle.setAttribute('aria-expanded', 'true');
      } else {
        mobileDrawer.setAttribute('hidden', '');
        mobileToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  const sliderEl = document.getElementById('hero-slider');
  if (sliderEl) {
    const slides = Array.from(sliderEl.querySelectorAll('.hero-slide'));
    const dots = Array.from(sliderEl.querySelectorAll('.slider-dot'));
    let current = 0;
    let paused = false;

    const showSlide = (idx) => {
      current = (idx + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('is-active', i === current));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === current));
    };

    document.getElementById('slider-prev')?.addEventListener('click', () => showSlide(current - 1));
    document.getElementById('slider-next')?.addEventListener('click', () => showSlide(current + 1));
    dots.forEach((dot, idx) => dot.addEventListener('click', () => showSlide(idx)));
    sliderEl.addEventListener('mouseenter', () => { paused = true; });
    sliderEl.addEventListener('mouseleave', () => { paused = false; });

    window.setInterval(() => {
      if (!paused && slides.length > 1) showSlide(current + 1);
    }, 5500);
  }

  function makeVariantKey(pid, color, size) {
    return `${Number(pid)}::${String(color || 'Standard').trim().toLowerCase()}::${String(size || 'M').trim().toLowerCase()}`;
  }

  function loadCart() {
    try {
      let raw = localStorage.getItem(CART_KEY);
      if (!raw && localStorage.getItem(LEGACY_CART_KEY)) {
        raw = localStorage.getItem(LEGACY_CART_KEY);
        localStorage.removeItem(LEGACY_CART_KEY);
      }
      const parsed = JSON.parse(raw || '[]');
      if (!Array.isArray(parsed)) return [];
      const byVariant = new Map();
      const totalByPid = new Map();

      for (const item of parsed) {
        const pid = Number(item?.product_id || 0);
        const qty = Number(item?.quantity || 0);
        if (pid <= 0 || qty <= 0) continue;
        const stock = Number(item?.stock || 99);
        const color = String(item?.color || 'Standard').trim() || 'Standard';
        const size  = String(item?.size || 'M').trim() || 'M';
        const alreadyForPid = totalByPid.get(pid) || 0;
        const allowedAdd = Math.max(0, Math.min(qty, stock - alreadyForPid));
        if (allowedAdd <= 0) continue;

        const vKey = makeVariantKey(pid, color, size);
        if (byVariant.has(vKey)) {
          byVariant.get(vKey).quantity += allowedAdd;
        } else {
          byVariant.set(vKey, {
            variant_key: vKey,
            product_id: pid,
            name: String(item.name || ''),
            color: color,
            size: size,
            price: Number(item.price || 0),
            image: String(item.image || ''),
            stock: stock,
            quantity: allowedAdd,
          });
        }
        totalByPid.set(pid, alreadyForPid + allowedAdd);
      }
      return Array.from(byVariant.values());
    } catch {
      return [];
    }
  }

  function saveCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    renderCart();
  }

  function totalQuantityForProduct(cart, pid) {
    return cart.reduce((sum, item) => (item.product_id === pid ? sum + item.quantity : sum), 0);
  }

  function formatPKR(n) {
    return 'Rs. ' + Number(n || 0).toLocaleString('en-PK');
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderCart() {
    const cart = loadCart();
    const count = cart.reduce((s, i) => s + i.quantity, 0);
    const subtotal = cart.reduce((s, i) => s + i.price * i.quantity, 0);
    const shipping = subtotal === 0 ? 0 : (subtotal >= 10000 ? 0 : 350);
    const total = subtotal + shipping;

    const countEl = document.getElementById('nav-cart-count');
    if (countEl) countEl.textContent = String(count);

    const drawerBody = document.getElementById('cart-drawer-items');
    if (drawerBody) {
      drawerBody.innerHTML = cart.length === 0
        ? '<p class="muted-text">Your shopping bag is currently empty. Explore our 500gsm hoodies in the Shop.</p>'
        : cart.map((i) => `
          <div class="cart-item-row">
            <img src="${escapeHtml(i.image)}" alt="${escapeHtml(i.name)}" class="cart-item-thumb">
            <div style="flex:1;">
              <strong style="font-size:0.9rem;">${escapeHtml(i.name)}</strong>
              <div class="cart-item-variant">Color: <strong>${escapeHtml(i.color)}</strong> &middot; Size: <strong>${escapeHtml(i.size)}</strong></div>
              <div class="mono tabular-nums" style="font-size:0.82rem;color:#57554E;">
                ${formatPKR(i.price)} &times; ${i.quantity} = <strong>${formatPKR(i.price * i.quantity)}</strong>
              </div>
              <div class="qty-controls">
                <button type="button" class="qty-btn" data-qty-dec="${escapeHtml(i.variant_key)}" aria-label="Decrease">&minus;</button>
                <span class="mono tabular-nums" style="min-width:1.4rem;text-align:center;">${i.quantity}</span>
                <button type="button" class="qty-btn" data-qty-inc="${escapeHtml(i.variant_key)}" aria-label="Increase">+</button>
                <button type="button" class="btn btn-outline btn-sm" style="margin-left:0.45rem;padding:0.2rem 0.55rem;" data-remove-item="${escapeHtml(i.variant_key)}">Remove</button>
              </div>
            </div>
          </div>`).join('');
    }

    if (document.getElementById('drawer-subtotal')) document.getElementById('drawer-subtotal').textContent = formatPKR(subtotal);
    if (document.getElementById('drawer-shipping')) document.getElementById('drawer-shipping').textContent = formatPKR(shipping);
    if (document.getElementById('drawer-total')) document.getElementById('drawer-total').textContent = formatPKR(total);

    const checkoutJson = document.getElementById('checkout-cart-json');
    if (checkoutJson) checkoutJson.value = JSON.stringify(cart);
    if (document.getElementById('checkout-subtotal')) document.getElementById('checkout-subtotal').textContent = formatPKR(subtotal);
    if (document.getElementById('checkout-shipping')) document.getElementById('checkout-shipping').textContent = formatPKR(shipping);
    if (document.getElementById('checkout-total')) document.getElementById('checkout-total').textContent = formatPKR(total);

    const checkoutSummary = document.getElementById('checkout-items-summary');
    if (checkoutSummary) {
      checkoutSummary.innerHTML = cart.length === 0
        ? '<p class="muted-text">Add at least one hoodie to your bag before placing an order.</p>'
        : cart.map((i) => `<div class="summary-row"><span>${escapeHtml(i.name)} <span class="cart-item-variant">(${escapeHtml(i.color)}, Size ${escapeHtml(i.size)})</span> &times; ${i.quantity}</span><strong class="mono tabular-nums">${formatPKR(i.price * i.quantity)}</strong></div>`).join('');
    }
  }

  const drawer = document.getElementById('cart-drawer');
  const backdrop = document.getElementById('cart-backdrop');
  function openDrawer() { drawer?.removeAttribute('hidden'); backdrop?.removeAttribute('hidden'); }
  function closeDrawer() { drawer?.setAttribute('hidden', ''); backdrop?.setAttribute('hidden', ''); }

  document.getElementById('open-cart-btn')?.addEventListener('click', openDrawer);
  document.getElementById('close-cart-btn')?.addEventListener('click', closeDrawer);
  backdrop?.addEventListener('click', closeDrawer);

  document.getElementById('drawer-checkout-link')?.addEventListener('click', (e) => {
    const cart = loadCart();
    if (cart.length === 0) {
      e.preventDefault();
      const drawerBody = document.getElementById('cart-drawer-items');
      if (drawerBody) {
        drawerBody.innerHTML = '<p class="muted-text" style="color:var(--accent-terracotta);font-weight:500;">Your shopping bag is empty. Add at least one hoodie before checking out.</p>';
      }
      return;
    }
    closeDrawer();
  });

  // Product detail page quantity stepper
  const productDetailEl = document.getElementById('product-detail');
  if (productDetailEl) {
    const maxStock = Math.max(1, Number(productDetailEl.getAttribute('data-stock') || 1));
    const qtyDisplay = document.getElementById('pd-qty');
    const addBtn = productDetailEl.querySelector('[data-add-to-cart]');
    let selectedQty = 1;

    const syncQty = (nextQty) => {
      selectedQty = Math.min(maxStock, Math.max(1, nextQty));
      if (qtyDisplay) qtyDisplay.textContent = String(selectedQty);
      if (addBtn) addBtn.setAttribute('data-qty', String(selectedQty));
    };

    document.getElementById('pd-qty-dec')?.addEventListener('click', () => syncQty(selectedQty - 1));
    document.getElementById('pd-qty-inc')?.addEventListener('click', () => syncQty(selectedQty + 1));
  }

  // Cross-fade the product photo when a different color is picked
  function swapProductPhoto(imgEl, src) {
    if (!imgEl) return;
    imgEl.dataset.pendingSrc = src;                       // the latest pick always wins
    if (imgEl.getAttribute('src') === src) {
      imgEl.classList.remove('is-swapping');
      return;
    }
    const loader = new Image();
    loader.onload = () => {
      if (imgEl.dataset.pendingSrc !== src) return;
      imgEl.classList.add('is-swapping');
      window.setTimeout(() => {
        if (imgEl.dataset.pendingSrc !== src) return;
        imgEl.setAttribute('src', src);
        imgEl.classList.remove('is-swapping');
      }, 140);
    };
    loader.onerror = () => { /* keep showing the current photo if this one cannot load */ };
    loader.src = src;
  }

  // Warm the browser cache so the first color switch is instant
  const detailRoot = document.querySelector('[data-product-detail]');
  if (detailRoot) {
    try {
      Object.values(JSON.parse(detailRoot.getAttribute('data-color-images') || '{}')).forEach((src) => {
        const pre = new Image();
        pre.src = src;
      });
    } catch { /* ignore malformed data */ }
  }

  document.addEventListener('click', (e) => {
    // Handle Color selection pill click on product detail or product cards
    const colorBtn = e.target.closest('[data-select-color]');
    if (colorBtn) {
      const container = colorBtn.closest('[data-product-detail], [data-product-card]');
      const chosenColor = colorBtn.getAttribute('data-select-color') || 'Standard';
      if (container) {
        container.querySelectorAll('[data-select-color]').forEach((b) => {
          const active = b === colorBtn;
          b.classList.toggle('is-selected', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        const label = container.querySelector('[data-selected-color-label]');
        if (label) label.textContent = chosenColor;
        const addBtn = container.querySelector('[data-add-to-cart]');
        if (addBtn) addBtn.setAttribute('data-selected-color', chosenColor);

        // Show the photo for this color (product page only) and use it for the bag thumbnail
        if (container.hasAttribute('data-product-detail')) {
          let photos = {};
          try { photos = JSON.parse(container.getAttribute('data-color-images') || '{}'); } catch { photos = {}; }
          const photoEl = container.querySelector('[data-product-image]');
          const nextSrc = photos[chosenColor];
          if (photoEl && nextSrc) {
            swapProductPhoto(photoEl, nextSrc);
            photoEl.setAttribute('alt', (photoEl.getAttribute('data-base-alt') || '') + ' \u2014 ' + chosenColor);
            if (addBtn) addBtn.setAttribute('data-image', nextSrc);
          }
        }
      }
      return;
    }

    // Handle Size selection pill click on product detail or product cards
    const sizeBtn = e.target.closest('[data-select-size]');
    if (sizeBtn) {
      const container = sizeBtn.closest('[data-product-detail], [data-product-card]');
      const chosenSize = sizeBtn.getAttribute('data-select-size') || 'M';
      if (container) {
        container.querySelectorAll('[data-select-size]').forEach((b) => {
          const active = b === sizeBtn;
          b.classList.toggle('is-selected', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        const label = container.querySelector('[data-selected-size-label]');
        if (label) label.textContent = chosenSize;
        const addBtn = container.querySelector('[data-add-to-cart]');
        if (addBtn) addBtn.setAttribute('data-selected-size', chosenSize);
      }
      return;
    }

    // Handle Add to Cart / Add to Bag with selected color, size & quantity
    const addBtn = e.target.closest('[data-add-to-cart]');
    if (addBtn) {
      const cart = loadCart();
      const pid = Number(addBtn.getAttribute('data-id'));
      const stock = Number(addBtn.getAttribute('data-stock') || 99);
      const color = (addBtn.getAttribute('data-selected-color') || 'Standard').trim();
      const size  = (addBtn.getAttribute('data-selected-size') || 'M').trim();
      const qtyToAdd = Math.max(1, Number(addBtn.getAttribute('data-qty') || 1));
      const vKey  = makeVariantKey(pid, color, size);
      const totalForPid = totalQuantityForProduct(cart, pid);

      if (totalForPid + qtyToAdd > stock) {
        const remaining = Math.max(0, stock - totalForPid);
        alert(remaining === 0
          ? 'Maximum available stock (' + stock + ') reached for this hoodie.'
          : 'Only ' + remaining + ' more available for this hoodie.');
        return;
      }

      const existing = cart.find((c) => c.variant_key === vKey);
      if (existing) {
        existing.quantity += qtyToAdd;
      } else {
        cart.push({
          variant_key: vKey,
          product_id: pid,
          name: addBtn.getAttribute('data-name'),
          color: color,
          size: size,
          price: Number(addBtn.getAttribute('data-price')),
          image: addBtn.getAttribute('data-image'),
          stock: stock,
          quantity: qtyToAdd,
        });
      }
      saveCart(cart);
      openDrawer();
      return;
    }

    const dec = e.target.closest('[data-qty-dec]');
    if (dec) {
      const vKey = dec.getAttribute('data-qty-dec');
      const cart = loadCart();
      const idx = cart.findIndex((c) => c.variant_key === vKey);
      if (idx !== -1) {
        cart[idx].quantity -= 1;
        if (cart[idx].quantity <= 0) cart.splice(idx, 1);
        saveCart(cart);
      }
      return;
    }

    const inc = e.target.closest('[data-qty-inc]');
    if (inc) {
      const vKey = inc.getAttribute('data-qty-inc');
      const cart = loadCart();
      const item = cart.find((c) => c.variant_key === vKey);
      if (item) {
        const totalForPid = totalQuantityForProduct(cart, item.product_id);
        if (totalForPid < item.stock) {
          item.quantity += 1;
          saveCart(cart);
        } else {
          alert('Maximum available stock (' + item.stock + ') reached for this hoodie.');
        }
      }
      return;
    }

    const rem = e.target.closest('[data-remove-item]');
    if (rem) {
      const vKey = rem.getAttribute('data-remove-item');
      saveCart(loadCart().filter((c) => c.variant_key !== vKey));
    }
  });

  if (window.CLEAR_KARIGAR_CART === true) {
    localStorage.removeItem(CART_KEY);
    localStorage.removeItem(LEGACY_CART_KEY);
  }
  renderCart();

  if (window.location.hash === '#checkout-section') {
    const checkoutEl = document.getElementById('checkout-section');
    if (checkoutEl) {
      window.requestAnimationFrame(() => {
        checkoutEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }
  }

  const shopGrid = document.getElementById('shop-products-grid');
  if (shopGrid) {
    const pills = Array.from(document.querySelectorAll('[data-category-filter]'));
    const searchInput = document.getElementById('shop-search-input');
    const sortSelect = document.getElementById('shop-sort-select');
    const countLabel = document.getElementById('shop-visible-count');
    let selectedCat = 'all';

    const filterShop = () => {
      const q = (searchInput?.value || '').trim().toLowerCase();
      const mode = sortSelect?.value || 'featured';
      const cards = Array.from(shopGrid.querySelectorAll('.product-card'));
      cards.sort((a, b) => {
        const pa = Number(a.getAttribute('data-price')), pb = Number(b.getAttribute('data-price'));
        const fa = Number(a.getAttribute('data-featured')), fb = Number(b.getAttribute('data-featured'));
        const ida = Number(a.getAttribute('data-id')), idb = Number(b.getAttribute('data-id'));
        if (mode === 'price-asc') return pa - pb;
        if (mode === 'price-desc') return pb - pa;
        return (fb - fa) || (ida - idb);
      });
      cards.forEach((c) => shopGrid.appendChild(c));

      let visible = 0;
      cards.forEach((c) => {
        const matchCat = selectedCat === 'all' || c.getAttribute('data-category') === selectedCat;
        const matchQ = !q || (c.getAttribute('data-search') || '').toLowerCase().includes(q);
        c.style.display = (matchCat && matchQ) ? '' : 'none';
        if (matchCat && matchQ) visible++;
      });
      if (countLabel) countLabel.textContent = String(visible);
    };

    pills.forEach((btn) => btn.addEventListener('click', () => {
      selectedCat = btn.getAttribute('data-category-filter');
      pills.forEach((b) => b.classList.toggle('is-active', b === btn));
      filterShop();
    }));
    searchInput?.addEventListener('input', filterShop);
    sortSelect?.addEventListener('change', filterShop);
  }

  const postModal = document.getElementById('post-lightbox-modal');
  if (postModal) {
    const triggers = Array.from(document.querySelectorAll('[data-open-post]'));
    let idx = 0;
    const openAt = (i) => {
      idx = (i + triggers.length) % triggers.length;
      const t = triggers[idx];
      document.getElementById('lightbox-image').src = t.getAttribute('data-post-image');
      document.getElementById('lightbox-image').alt = t.getAttribute('data-post-title');
      document.getElementById('lightbox-date').textContent = t.getAttribute('data-post-date');
      document.getElementById('lightbox-title').textContent = t.getAttribute('data-post-title');
      document.getElementById('lightbox-desc').textContent = t.getAttribute('data-post-desc');
      postModal.removeAttribute('hidden');
    };
    triggers.forEach((t, i) => t.addEventListener('click', () => openAt(i)));
    document.getElementById('lightbox-close')?.addEventListener('click', () => postModal.setAttribute('hidden', ''));
    document.getElementById('lightbox-prev')?.addEventListener('click', () => openAt(idx - 1));
    document.getElementById('lightbox-next')?.addEventListener('click', () => openAt(idx + 1));
    postModal.addEventListener('click', (e) => {
      if (e.target === postModal) postModal.setAttribute('hidden', '');
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !postModal.hasAttribute('hidden')) {
        postModal.setAttribute('hidden', '');
      }
    });
  }

  const contactForm = document.getElementById('contact-form');
  contactForm?.addEventListener('submit', (e) => {
    let ok = true;
    const setErr = (id, msg) => {
      const el = document.getElementById(id);
      if (el) el.textContent = msg;
      if (msg) ok = false;
    };
    setErr('err-name', contactForm.name.value.trim().length < 2 ? 'Please enter your full name (at least 2 characters).' : '');
    setErr('err-email', !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(contactForm.email.value.trim()) ? 'Please enter a valid email address.' : '');
    setErr('err-phone', !/^[+0-9\s-]{7,20}$/.test(contactForm.phone.value.trim()) ? 'Please enter a valid phone number.' : '');
    setErr('err-subject', contactForm.subject.value.trim().length < 3 ? 'Please enter a subject.' : '');
    setErr('err-message', contactForm.message.value.trim().length < 10 ? 'Please write at least 10 characters.' : '');
    if (!ok) e.preventDefault();
  });

  const checkoutForm = document.getElementById('checkout-form');
  if (checkoutForm) {
    const paymentRadios = Array.from(checkoutForm.querySelectorAll('input[name="payment_method"]'));
    const paymentCards = Array.from(checkoutForm.querySelectorAll('.payment-option'));
    const cardFieldsPanel = document.getElementById('card-payment-fields');
    const paymentSummaryLabel = document.getElementById('checkout-payment-label');
    const submitBtn = document.getElementById('checkout-submit-btn');
    const cardNumberInput = document.getElementById('card-number');
    const cardExpiryInput = document.getElementById('card-expiry');
    const cardCvvInput = document.getElementById('card-cvv');

    const syncPaymentUI = () => {
      const selected = checkoutForm.querySelector('input[name="payment_method"]:checked')?.value || 'cod';
      const isCard = selected === 'card';
      paymentCards.forEach((lbl) => {
        const radio = lbl.querySelector('input[type="radio"]');
        lbl.classList.toggle('is-selected', Boolean(radio && radio.checked));
      });
      if (cardFieldsPanel) {
        if (isCard) cardFieldsPanel.removeAttribute('hidden');
        else cardFieldsPanel.setAttribute('hidden', '');
      }
      if (paymentSummaryLabel) {
        paymentSummaryLabel.textContent = isCard ? 'Credit / Debit Card' : 'Cash on Delivery';
      }
      if (submitBtn) {
        submitBtn.textContent = isCard ? 'Pay & Place Order' : 'Confirm & Place Order';
      }
    };

    paymentRadios.forEach((r) => r.addEventListener('change', syncPaymentUI));
    syncPaymentUI();

    cardNumberInput?.addEventListener('input', () => {
      const digits = cardNumberInput.value.replace(/\D+/g, '').slice(0, 16);
      cardNumberInput.value = digits.replace(/(.{4})/g, '$1 ').trim();
    });

    cardExpiryInput?.addEventListener('input', () => {
      const digits = cardExpiryInput.value.replace(/\D+/g, '').slice(0, 4);
      cardExpiryInput.value = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
    });

    cardCvvInput?.addEventListener('input', () => {
      cardCvvInput.value = cardCvvInput.value.replace(/\D+/g, '').slice(0, 4);
    });

    checkoutForm.addEventListener('submit', (e) => {
      const cart = loadCart();
      const errEl = document.getElementById('err-checkout');
      const addr = checkoutForm.querySelector('[name="address"]').value.trim();
      const selectedMethod = checkoutForm.querySelector('input[name="payment_method"]:checked')?.value || 'cod';

      if (cart.length === 0) {
        e.preventDefault();
        if (errEl) errEl.textContent = 'Your shopping bag is empty. Add a hoodie before checking out.';
        return;
      }
      if (addr.length < 8) {
        e.preventDefault();
        if (errEl) errEl.textContent = 'Please enter a complete delivery address (at least 8 characters).';
        return;
      }
      if (selectedMethod === 'card') {
        const cName = (document.getElementById('card-name')?.value || '').trim();
        const cDigits = (cardNumberInput?.value || '').replace(/\D+/g, '');
        const cExp = (cardExpiryInput?.value || '').trim();
        const cCvv = (cardCvvInput?.value || '').replace(/\D+/g, '');
        if (cName.length < 2) {
          e.preventDefault();
          if (errEl) errEl.textContent = 'Please enter the cardholder name.';
          return;
        }
        if (cDigits.length < 13 || cDigits.length > 19) {
          e.preventDefault();
          if (errEl) errEl.textContent = 'Please enter a valid 13 to 19 digit card number.';
          return;
        }
        if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(cExp)) {
          e.preventDefault();
          if (errEl) errEl.textContent = 'Please enter a valid expiry date in MM/YY format.';
          return;
        }
        if (cCvv.length < 3 || cCvv.length > 4) {
          e.preventDefault();
          if (errEl) errEl.textContent = 'Please enter a valid 3 or 4 digit CVV code.';
          return;
        }
      }
      if (errEl) errEl.textContent = '';
      document.getElementById('checkout-cart-json').value = JSON.stringify(cart);
    });
  }

  const loginForm = document.getElementById('login-form');
  loginForm?.addEventListener('submit', (e) => {
    let ok = true;
    const emailErr = document.getElementById('err-login-email');
    const passErr = document.getElementById('err-login-pass');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(loginForm.email.value.trim())) {
      if (emailErr) emailErr.textContent = 'Please enter a valid email address.';
      ok = false;
    } else if (emailErr) {
      emailErr.textContent = '';
    }
    if (loginForm.password.value.length < 4) {
      if (passErr) passErr.textContent = 'Please enter your password.';
      ok = false;
    } else if (passErr) {
      passErr.textContent = '';
    }
    if (!ok) e.preventDefault();
  });

  const registerForm = document.getElementById('register-form');
  registerForm?.addEventListener('submit', (e) => {
    const errEl = document.getElementById('err-register');
    const name = registerForm.name.value.trim();
    const email = registerForm.email.value.trim();
    const phone = registerForm.phone.value.trim();
    const address = registerForm.address.value.trim();
    const pass = registerForm.password.value;
    let msg = '';
    if (name.length < 2) msg = 'Please enter your full name (at least 2 characters).';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) msg = 'Please enter a valid email address.';
    else if (!/^[+0-9\s-]{7,20}$/.test(phone)) msg = 'Please enter a valid phone number.';
    else if (address.length < 5) msg = 'Please enter your complete shipping address.';
    else if (pass.length < 6) msg = 'Password must be at least 6 characters long.';
    if (msg) {
      e.preventDefault();
      if (errEl) errEl.textContent = msg;
    } else if (errEl) {
      errEl.textContent = '';
    }
  });
})();
