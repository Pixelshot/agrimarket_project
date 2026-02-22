/**
 * cart.js — AgriMarket Solutions
 * AJAX cart operations: add, update qty, remove, badge refresh
 */

'use strict';

/* ── Add to Cart (product page & shop cards) ─────────────── */
document.addEventListener('DOMContentLoaded', function () {

    // Delegate: any button with data-add-cart
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add-cart]');
        if (!btn) return;

        e.preventDefault();
        var productId = btn.dataset.addCart;
        var qtyInput = document.getElementById('qty-input');
        var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;

        // Client-side stock check
        if (qtyInput && qtyInput.max) {
            var maxStock = parseInt(qtyInput.max, 10);
            if (qty > maxStock) {
                alert('Only ' + maxStock + ' available in stock.');
                qtyInput.value = maxStock;
                return;
            }
        }

        btn.disabled = true;
        btn.textContent = 'Adding…';

        fetch(BASE_URL + '/api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=add&product_id=' + productId + '&quantity=' + qty
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    updateCartBadge(data.cart_count);
                    showCartToast(data.message);
                    btn.textContent = '✅ Added!';
                    setTimeout(function () {
                        btn.textContent = '🛒 Add to Cart';
                        btn.disabled = false;
                    }, 1500);
                } else {
                    if (data.redirect) {
                        showCartToast(data.message);
                        setTimeout(function () { window.location.href = data.redirect; }, 1500);
                    } else {
                        alert(data.message || 'Could not add to cart.');
                    }
                    btn.textContent = '🛒 Add to Cart';
                    btn.disabled = false;
                }
            })
            .catch(function () {
                alert('Network error. Please try again.');
                btn.textContent = '🛒 Add to Cart';
                btn.disabled = false;
            });
    });

    /* ── Cart page: stepper buttons (event delegation) ─────── */
    document.addEventListener('click', function (e) {
        // Decrement button
        var decBtn = e.target.closest('.qty-dec');
        if (decBtn) {
            var pid = decBtn.dataset.productId;
            var input = document.querySelector('.qty-input[data-product-id="' + pid + '"]');
            if (!input) return;
            var current = parseInt(input.value, 10) || 1;
            var newQty = Math.max(1, current - 1);
            if (newQty !== current) {
                updateCart(pid, newQty);
            }
            return;
        }

        // Increment button
        var incBtn = e.target.closest('.qty-inc');
        if (incBtn) {
            var pid2 = incBtn.dataset.productId;
            var input2 = document.querySelector('.qty-input[data-product-id="' + pid2 + '"]');
            if (!input2) return;
            var current2 = parseInt(input2.value, 10) || 1;
            var max2 = parseInt(input2.max, 10) || 9999;
            var newQty2 = Math.min(max2, current2 + 1);
            if (newQty2 !== current2) {
                updateCart(pid2, newQty2);
            }
            return;
        }

        // Remove button
        var removeBtn = e.target.closest('.remove-item');
        if (removeBtn) {
            var rpid = removeBtn.dataset.productId;
            var rowId = removeBtn.dataset.rowId;
            if (rpid) removeFromCart(rpid, rowId);
            return;
        }
    });

    /* ── Cart page: qty input change ──────────────────────── */
    document.addEventListener('change', function (e) {
        if (!e.target.classList.contains('qty-input')) return;
        var pid = e.target.dataset.productId;
        var qty = parseInt(e.target.value, 10);
        var max = parseInt(e.target.max, 10) || 9999;
        if (qty > max) { qty = max; e.target.value = qty; }
        if (qty < 1) { qty = 1; e.target.value = qty; }
        if (pid && qty > 0) updateCart(pid, qty);
    });

});

/* ── Update Cart Quantity ─────────────────────────────────── */
function updateCart(productId, qty) {
    qty = parseInt(qty, 10);
    if (isNaN(qty) || qty < 1) return;

    fetch(BASE_URL + '/api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=update&product_id=' + productId + '&quantity=' + qty
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                updateCartBadge(data.cart_count);
                // Sync line subtotal
                var lineEl = document.getElementById('line-' + productId);
                if (lineEl && data.line_total) lineEl.textContent = data.line_total;
                // Sync qty input value
                var inputEl = document.querySelector('.qty-input[data-product-id="' + productId + '"]');
                if (inputEl) inputEl.value = qty;
                // Update +/- button disabled state
                updateStepperState(productId, qty);
                // Refresh summary panel
                updateCartSummary(data);
            } else {
                alert(data.message || 'Could not update cart.');
            }
        })
        .catch(function () { alert('Network error. Please try again.'); });
}

/* Backward compat alias */
function updateCartQty(productId, qty) { updateCart(productId, qty); }

/* ── Update stepper button disabled states ────────────────── */
function updateStepperState(productId, qty) {
    var input = document.querySelector('.qty-input[data-product-id="' + productId + '"]');
    if (!input) return;
    var max = parseInt(input.max, 10) || 9999;

    var decBtn = input.parentElement.querySelector('.qty-dec');
    var incBtn = input.parentElement.querySelector('.qty-inc');

    if (decBtn) decBtn.disabled = (qty <= 1);
    if (incBtn) incBtn.disabled = (qty >= max);
}

/* ── Refresh all order summary fields from API response ──── */
function updateCartSummary(data) {
    var s = function (id, val) {
        var el = document.getElementById(id);
        if (el && val !== undefined) el.textContent = val;
    };
    s('cart-subtotal', data.subtotal);
    s('cart-tax', data.tax);
    s('cart-total', data.total);

    var shEl = document.getElementById('cart-shipping');
    if (shEl && data.shipping) {
        if (data.shipping === 'FREE') {
            shEl.innerHTML = '<span class="free-shipping">FREE</span>';
        } else {
            shEl.textContent = data.shipping;
        }
    }

    var noteEl = document.getElementById('shipping-note');
    if (noteEl) {
        if (data.shipping_note) {
            noteEl.textContent = data.shipping_note;
            noteEl.style.display = '';
        } else {
            noteEl.style.display = 'none';
        }
    }
}

/* ── Remove Item from Cart ────────────────────────────────── */
function removeFromCart(productId, rowId) {
    if (!confirm('Remove this item from your cart?')) return;

    fetch(BASE_URL + '/api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=remove&product_id=' + productId
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                updateCartBadge(data.cart_count);
                var row = document.getElementById(rowId);
                if (row) row.remove();
                updateCartSummary(data);
                if (data.cart_count === 0) {
                    location.reload(); // Show empty cart view
                }
            }
        });
}

/* ── Cart Badge Update ────────────────────────────────────── */
function updateCartBadge(count) {
    var badge = document.getElementById('cart-badge');
    if (!badge) return;
    badge.textContent = count;
    badge.style.display = count > 0 ? 'inline' : 'none';
}

/* ── Toast Notification ───────────────────────────────────── */
function showCartToast(message) {
    var toast = document.getElementById('cart-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'cart-toast';
        toast.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;background:#2e7d32;color:#fff;padding:.75rem 1.25rem;border-radius:8px;z-index:3000;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.2);transition:opacity .4s';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.opacity = '1';
    clearTimeout(toast._timer);
    toast._timer = setTimeout(function () {
        toast.style.opacity = '0';
    }, 2500);
}
