/**
 * main.js — AgriMarket Solutions
 * Modal open/close, tab switching, UI helpers, live search
 */

'use strict';

/* ── Modal Helpers ────────────────────────────────────────── */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.add('open');
        el.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.remove('open');
        el.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal when clicking the backdrop
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.open').forEach(function (m) {
            m.classList.remove('open');
        });
        document.body.style.overflow = '';
    }
});

/* ── Tab Switching (JS-driven tabs on same page) ──────────── */
function switchTab(e, tabId) {
    const btn = e.currentTarget;
    // Deactivate all sibling buttons
    btn.closest('.tab-nav').querySelectorAll('.tab-btn').forEach(function (b) {
        b.classList.remove('active');
    });
    btn.classList.add('active');
    // Hide all panels inside product-tabs
    btn.closest('.product-tabs').querySelectorAll('.tab-panel').forEach(function (panel) {
        panel.style.display = 'none';
    });
    // Show target
    const target = document.getElementById(tabId);
    if (target) target.style.display = 'block';
}

/* ── Toggle Password Visibility ───────────────────────────── */
function togglePassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    if (field.type === 'password') {
        field.type = 'text';
        if (btn) btn.textContent = '🙈';
    } else {
        field.type = 'password';
        if (btn) btn.textContent = '👁';
    }
}

/* ── Flash Message Auto-dismiss ───────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.flash').forEach(function (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity .5s';
            flash.style.opacity = '0';
            setTimeout(function () { flash.remove(); }, 600);
        }, 5000);
    });
});

/* ── Live Search Suggestions ──────────────────────────────── */
(function () {
    const input = document.getElementById('nav-search-input');
    const box   = document.getElementById('search-suggestions');
    if (!input || !box) return;

    let debounceTimer;

    input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const q = input.value.trim();
        if (q.length < 2) { box.style.display = 'none'; return; }

        debounceTimer = setTimeout(function () {
            fetch(BASE_URL + '/api/search.php?q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (results) {
                    if (!results.length) { box.style.display = 'none'; return; }
                    box.innerHTML = results.map(function (p) {
                        return '<a class="suggestion-item" href="' + BASE_URL + '/pages/product.php?slug=' + p.slug + '">' +
                            (p.image ? '<img class="suggestion-img" src="' + p.image + '" alt="">' : '<span class="suggestion-img" style="background:#e8f5e9;display:flex;align-items:center;justify-content:center">🌿</span>') +
                            '<div><strong>' + p.name + '</strong><br><small>' + p.category + ' — ' + p.price + '</small></div>' +
                        '</a>';
                    }).join('');
                    box.style.display = 'block';
                });
        }, 280);
    });

    document.addEventListener('click', function (e) {
        if (!box.contains(e.target) && e.target !== input) {
            box.style.display = 'none';
        }
    });
})();

/* ── Notification Badge Refresh ───────────────────────────── */
function refreshNotifBadge() {
    if (typeof LOGGED_IN === 'undefined' || !LOGGED_IN) return;
    fetch(BASE_URL + '/api/notifications.php?action=get_count')
        .then(function (r) { return r.json(); })
        .then(function (data) {
            const badge = document.getElementById('notif-badge');
            if (!badge) return;
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.style.display = 'inline';
            } else {
                badge.style.display = 'none';
            }
        }).catch(function () {});
}
// Poll every 60 seconds
setInterval(refreshNotifBadge, 60000);

/* ── Mark Notification Read (profile page) ────────────────── */
function markNotifRead(notifId, el) {
    fetch(BASE_URL + '/api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&notification_id=' + notifId
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            const item = el.closest('.notification-item');
            if (item) item.classList.remove('unread');
            const badge = document.getElementById('notif-badge');
            if (badge) {
                badge.textContent = data.unread_count;
                if (data.unread_count === 0) badge.style.display = 'none';
            }
        }
    });
}

function markAllNotifRead() {
    fetch(BASE_URL + '/api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_all_read'
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            document.querySelectorAll('.notification-item.unread').forEach(function (el) {
                el.classList.remove('unread');
            });
            const badge = document.getElementById('notif-badge');
            if (badge) badge.style.display = 'none';
        }
    });
}

/* ── Order Tracking Modal ─────────────────────────────────── */
function openOrderTracking(orderId) {
    const modal   = document.getElementById('tracking-modal');
    const content = document.getElementById('tracking-modal-body');
    if (!modal || !content) return;

    content.innerHTML = '<p style="text-align:center;padding:2rem;">Loading…</p>';
    openModal('tracking-modal');

    fetch(BASE_URL + '/api/notifications.php?action=order_detail&id=' + orderId)
        .then(function (r) { return r.json(); })
        .then(function (data) {
            content.innerHTML = data.success ? data.html : '<p class="flash flash-error">Error loading order details.</p>';
        })
        .catch(function () {
            content.innerHTML = '<p class="flash flash-error">Network error.</p>';
        });
}

/* ── Confirm Delete Helper ────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });
});
