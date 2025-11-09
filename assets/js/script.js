// Helper to open/close modals and keep body scroll locked
(function() {
  const qs = (s) => document.querySelector(s);
  const cartModal = qs('#easyCartModal');
  const checkoutModal = qs('#easyCheckoutModal');
  const globalLoader = qs('#easyGlobalLoader');

  function showLoader() {
    if (globalLoader) {
      globalLoader.classList.add('is-visible');
      document.body.style.overflow = 'hidden';
    }
  }

  function hideLoader() {
    if (globalLoader) {
      globalLoader.classList.remove('is-visible');
      document.body.style.overflow = '';
    }
  }

  function setBtnLoading(btn, on) {
    if (!btn) return;
    if (on) {
      btn.classList.add('is-loading');
      btn.disabled = true;
    } else {
      btn.classList.remove('is-loading');
      btn.disabled = false;
    }
  }

  function openModal(el) {
    if (!el) return;
    el.classList.add('is-open');
    el.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(el) {
    if (!el) return;
    el.classList.remove('is-open');
    el.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  // Close buttons
  document.addEventListener('click', (e) => {
    const closeBtn = e.target.closest('[data-close]');
    if (closeBtn) {
      closeModal(closeBtn.closest('.overlay'));
    }
  });

  // Close when clicking on backdrop
  document.querySelectorAll('.overlay').forEach((overlay) => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeModal(overlay);
    });
  });

  // Open cart from header shortcode
  document.addEventListener('click', (e) => {
    // Support both legacy and new ar-specific selectors
    const btn = e.target.closest('#easyOpenCart, #easyOpenCartAr, .easy-cart-icon-ar');
    if (btn) {
      e.preventDefault();
      setBtnLoading(btn, true);
      refreshCart().then(() => openModal(cartModal)).finally(() => setBtnLoading(btn, false));
    }
  });

  // Go to checkout from cart modal
  const gotoCheckout = qs('#easyGoToCheckout');
  if (gotoCheckout) {
    gotoCheckout.addEventListener('click', (e) => {
      e.preventDefault();
      setBtnLoading(gotoCheckout, true);
      const body = new URLSearchParams();
      body.append('action', 'elihamid_get_checkout');
      body.append('nonce', window.easyLoginIhamid.nonce);
      fetch(window.easyLoginIhamid.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString(),
      })
        .then((r) => r.json())
        .then((resp) => {
          if (resp.success && resp.data && typeof resp.data.html === 'string') {
            const wrap = document.querySelector('#easyCheckoutFormWrap');
            if (wrap) { wrap.innerHTML = resp.data.html; }
            if (window.jQuery) {
              window.jQuery(document.body).trigger('init_checkout');
              window.jQuery(document.body).trigger('update_checkout');
            }
          }
          openModal(checkoutModal);
        })
        .catch(() => { openModal(checkoutModal); })
        .finally(() => setBtnLoading(gotoCheckout, false));
    });
  }
  // Back to cart from checkout modal
  const backBtn = qs('#easyBackToCart');
  if (backBtn) {
    backBtn.addEventListener('click', (e) => {
      e.preventDefault();
      // Prevent aria-hidden on focused element warning
      if (document.activeElement && typeof document.activeElement.blur === 'function') {
        document.activeElement.blur();
      }
      closeModal(checkoutModal);
      openModal(cartModal);
    });
  }

  // Pay now: process payment via AJAX and redirect directly to gateway
  document.addEventListener('click', (e) => {
    const payBtn = e.target.closest('#easyPayNow');
    if (!payBtn) return;
    e.preventDefault();
    setBtnLoading(payBtn, true);
    const form = document.querySelector('#easyCheckoutBody form.checkout');
    const params = new URLSearchParams();
    params.append('action', 'elihamid_pay_now');
    params.append('nonce', window.easyLoginIhamid.nonce);
    const useWallet = !!document.querySelector('#easyUseWallet:checked');
    params.append('use_wallet', useWallet ? '1' : '0');
    // Collect minimal billing fields if present
    const getVal = (n) => (form && form.querySelector(`[name="${n}"]`) ? form.querySelector(`[name="${n}"]`).value.trim() : '');
    params.append('billing_first_name', getVal('billing_first_name'));
    params.append('billing_last_name', getVal('billing_last_name'));
    params.append('billing_phone', getVal('billing_phone'));
    params.append('billing_email', getVal('billing_email'));
    // Selected payment method (e.g., zibal)
    const chosen = form ? form.querySelector('input[name="payment_method"]:checked') : null;
    if (chosen && chosen.value) {
      params.append('payment_method', chosen.value);
    }
    fetch(window.easyLoginIhamid.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params.toString(),
    })
      .then((r) => r.json())
      .then((resp) => {
        if (resp.success) {
          if (resp.data && resp.data.redirect_url) {
            window.location.href = resp.data.redirect_url;
          } else if (resp.data && resp.data.completed) {
            // Wallet covered fully – show order received
            if (resp.data.redirect_url) {
              window.location.href = resp.data.redirect_url;
            } else {
              closeModal(checkoutModal);
            }
          }
        } else {
          console.warn('Payment failed', resp);
        }
      })
      .catch((err) => {
        console.error('Payment error', err);
      })
      .finally(() => {
        setBtnLoading(payBtn, false);
      });
  });

  // Add to cart intercept for Elementor loop buttons
  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('button[name="add-to-cart"]');
    if (!addBtn) return;
    // Only intercept on archive/loop where AJAX is desired
    e.preventDefault();
    const productId = addBtn.value || addBtn.getAttribute('value');
    const form = addBtn.closest('form');
    const data = new FormData(form || document.createElement('form'));
    data.append('product_id', productId);

    const endpoint = (window.easyLoginIhamid && window.easyLoginIhamid.wc_add_to_cart)
      ? window.easyLoginIhamid.wc_add_to_cart
      : (window.location.origin + '/?wc-ajax=add_to_cart');

    setBtnLoading(addBtn, true);
    fetch(endpoint, {
      method: 'POST',
      body: data,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Cache-Control': 'no-cache',
      },
    })
      .then(async (r) => {
        const text = await r.text();
        try {
          return JSON.parse(text);
        } catch (e) {
          console.warn('Add to cart returned non-JSON, falling back');
          return { error: true, message: 'non_json', raw: text };
        }
      })
      .then((resp) => {
        if (resp && !resp.error) {
          refreshCart().then(() => { setBtnLoading(addBtn, false); openModal(cartModal); });
          updateHeaderCount(resp.cart_hash);
        } else {
          console.warn('Add to cart failed', resp);
          // Attempt to refresh anyway in case operation succeeded
          refreshCart().then(() => setBtnLoading(addBtn, false));
        }
      })
      .catch((err) => {
        console.error('Add to cart error', err);
        try { refreshCart().then(() => setBtnLoading(addBtn, false)); } catch (_) { setBtnLoading(addBtn, false); }
      });
  });

  // Remove cart item via AJAX
  document.addEventListener('click', (e) => {
    const removeBtn = e.target.closest('.cart-item__remove');
    if (!removeBtn) return;
    const key = removeBtn.getAttribute('data-cart-key');
    if (!key) return;
    const card = removeBtn.closest('.cart-item');
    if (card) { card.classList.add('is-removing'); }
    const body = new URLSearchParams();
    body.append('action', 'elihamid_remove_item');
    body.append('key', key);
    body.append('nonce', window.easyLoginIhamid.nonce);
    fetch(window.easyLoginIhamid.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
    })
      .then((r) => r.json())
      .then((resp) => {
        if (resp.success) {
          refreshCart();
        }
      });
  });

  // Apply coupon
  document.addEventListener('click', (e) => {
    const applyBtn = e.target.closest('#easyApplyCoupon');
    if (!applyBtn) return;
    const code = (document.querySelector('#easyCouponInput') || { value: '' }).value.trim();
    const body = new URLSearchParams();
    body.append('action', 'elihamid_apply_coupon');
    body.append('code', code);
    body.append('nonce', window.easyLoginIhamid.nonce);
    fetch(window.easyLoginIhamid.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
    })
      .then((r) => r.json())
      .then((resp) => {
        refreshCart();
      });
  });

  function refreshCart() {
    const body = new URLSearchParams();
    body.append('action', 'elihamid_get_cart');
    body.append('nonce', window.easyLoginIhamid.nonce);
    return fetch(window.easyLoginIhamid.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
    })
      .then((r) => r.json())
      .then((resp) => {
        if (!resp.success) return;
        const bodyEl = qs('#easyCartBody');
        const totalEl = qs('#easyCartSummaryTotal');
        // Support both legacy and new ar-specific selectors
        const countEl = document.querySelector('.easy-cart-count') || document.querySelector('.easy-cart-count-ar');
        const headerBtn = document.querySelector('#easyOpenCart') || document.querySelector('#easyOpenCartAr');
        if (bodyEl) bodyEl.innerHTML = resp.data.html;
        if (totalEl) totalEl.innerHTML = resp.data.total;
        if (countEl) countEl.textContent = resp.data.count;
        if (headerBtn) {
          const isEmpty = (parseInt(resp.data.count, 10) || 0) === 0;
          headerBtn.disabled = isEmpty;
          headerBtn.setAttribute('aria-disabled', isEmpty ? 'true' : 'false');
        }
      });
  }

  function updateHeaderCount() {
    // We rely on refreshCart to update count; kept for future use
  }
})();