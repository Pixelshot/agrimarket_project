/**
 * cart.js — AgriMarket Solutions
 * AJAX cart operations: add, update qty, remove, badge refresh
 */

'use strict';

/* ── Add to Cart ──────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {

    // Delegate: any button with data-add-cart
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-add-cart]');
        if (!btn) return;

        e.preventDefault();
        const productId = btn.dataset.addCart;
        const qtyInput  = document.getElementById('qty-input');
        const qty       = qtyInput ? parseInt(qtyInput.value, 10) : 1;

        btn.disabled = true;
        btn.textContent = 'Adding…';

        fetch(BASE_URL + '/api/cart.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    'action=add&product_id=' + productId + '&quantity=' + qty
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
                alert(data.message || 'Could not add to cart.');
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
});

/* ── Update Cart Quantity (cart.php inline) ───────────────── */
function updateCartQty(productId, qty) {
    fetch(BASE_URL + '/api/cart.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=update&product_id=' + productId + '&quantity=' + qty
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            updateCartBadge(data.cart_count);
            // Update summary display if present
            const subEl  = document.getElementById('cart-subtotal');
            const totEl  = document.getElementById('cart-total');
            if (subEl) subEl.textContent = data.subtotal;
            if (totEl) totEl.textContent = data.total;
        }
    });
}

/* ── Remove Item from Cart ────────────────────────────────── */
function removeCartItem(productId, rowId) {
    if (!confirm('Remove this item from your cart?')) return;

    fetch(BASE_URL + '/api/cart.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'action=remove&product_id=' + productId
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            updateCartBadge(data.cart_count);
            const row = document.getElementById(rowId);
            if (row) row.remove();
            const subEl = document.getElementById('cart-subtotal');
            const totEl = document.getElementById('cart-total');
            if (subEl) subEl.textContent = data.subtotal;
            if (totEl) totEl.textContent = data.total;
            if (data.cart_count === 0) {
                const tbody = document.querySelector('.cart-table tbody');
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Your cart is empty. <a href="' + BASE_URL + '/pages/shop.php">Browse products</a></td></tr>';
                }
            }
        }
    });
}

/* ── Cart Badge Update ────────────────────────────────────── */
function updateCartBadge(count) {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;
    badge.textContent = count;
    badge.style.display = count > 0 ? 'inline' : 'none';
}

/* ── Toast Notification ───────────────────────────────────── */
function showCartToast(message) {
    let toast = document.getElementById('cart-toast');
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

/* ── Qty Input: update on blur/enter ──────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.cart-qty-input').forEach(function (input) {
        input.addEventListener('change', function () {
            const pid = input.dataset.productId;
            const qty = parseInt(input.value, 10);
            if (pid && qty > 0) updateCartQty(pid, qty);
        });
    });
});
