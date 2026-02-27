/**
 * compare.js — AgriMarket Solutions
 * Product comparison: add, remove, clear, render modal table
 */

'use strict';

/* ── Add to Compare ───────────────────────────────────────── */
function addToCompare(productId) {
    fetch(BASE_URL + '/api/compare.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=add&product_id=' + productId
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                updateCompareBar(data.count, data.ids);
            } else {
                alert(data.message || 'Cannot add to compare.');
            }
        });
}

/* ── Remove from Compare ──────────────────────────────────── */
function removeFromCompare(productId) {
    fetch(BASE_URL + '/api/compare.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=remove&product_id=' + productId
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            updateCompareBar(data.count, data.ids);
            if (data.count === 0) closeModal('compare-modal');
        });
}

/* ── Clear All ────────────────────────────────────────────── */
function clearCompareList() {
    fetch(BASE_URL + '/api/compare.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=clear'
    })
        .then(function (r) { return r.json(); })
        .then(function () {
            updateCompareBar(0, []);
            closeModal('compare-modal');
        });
}

/* ── Update Compare Side Panel UI ─────────────────────────── */
function updateCompareBar(count, ids) {
    const panel = document.getElementById('compare-bar');
    const countSpan = document.getElementById('compare-count');
    if (!panel) return;

    if (countSpan) countSpan.textContent = count;

    if (count > 0) {
        panel.classList.add('open');
        const tabIcon = document.getElementById('compare-tab-icon');
        if (tabIcon) tabIcon.textContent = '▶';
        refreshPanelItems(ids);
    } else {
        const body = document.getElementById('compare-panel-body');
        if (body) body.innerHTML = '<p class="compare-empty-msg">Add at least 2 products to make a comparison.</p>';
    }

    document.querySelectorAll('[data-compare-btn]').forEach(function (btn) {
        const pid = parseInt(btn.dataset.compareBtn, 10);
        if (ids.includes(pid)) {
            btn.textContent = '✅ In Comparison';
            btn.disabled = true;
        } else {
            btn.textContent = '⚖️ Compare';
            btn.disabled = false;
        }
    });
}

function refreshPanelItems(ids) {
    fetch(BASE_URL + '/api/compare.php?action=details')
        .then(function (r) { return r.json(); })
        .then(function (data) {
            const body = document.getElementById('compare-panel-body');
            if (!body || !data.products) return;
            if (data.products.length === 0) {
                body.innerHTML = '<p class="compare-empty-msg">Add products to compare.</p>';
                return;
            }
            body.innerHTML = data.products.map(function (p) {
                return '<div class="compare-panel-item">' +
                    '<span>' + p.name + '</span>' +
                    '<button onclick="removeFromCompare(' + p.product_id + ')" title="Remove">✕</button>' +
                    '</div>';
            }).join('');
        });
}

/* ── Toggle panel minimise ────────────────────────────────── */
function toggleComparePanel() {
    const panel = document.getElementById('compare-bar');
    const tabIcon = document.getElementById('compare-tab-icon');
    if (!panel) return;

    panel.classList.toggle('open');
    const isOpen = panel.classList.contains('open');
    if (tabIcon) {
        tabIcon.textContent = isOpen ? '▶' : '◀';
    }
}

/* ── Open Compare Modal (fetch product data & render table) ── */
function openCompareModal() {
    const modal = document.getElementById('compare-modal');
    const content = document.getElementById('compare-modal-body');
    if (!modal || !content) return;

    content.innerHTML = '<p style="text-align:center;padding:2rem;">Loading…</p>';
    modal.style.display = 'flex';

    fetch(BASE_URL + '/api/compare.php?action=details')
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.products || data.products.length === 0) {
                content.innerHTML = '<p style="padding:1rem">No products to compare.</p>';
                return;
            }
            const ps = data.products;
            const fields = [
                ['Category', function (p) { return p.category_name; }],
                ['Vendor', function (p) { return p.vendor_name; }],
                ['Price', function (p) { return 'RM' + parseFloat(p.price).toFixed(2) + ' / ' + p.unit; }],
                ['Stock', function (p) { return p.stock_qty + ' ' + p.unit; }],
                ['Rating', function (p) { return p.review_count > 0 ? parseFloat(p.avg_rating).toFixed(1) + '★ (' + p.review_count + ')' : 'No reviews'; }],
            ];
            let html = '<table style="width:100%;border-collapse:collapse;font-size:.9rem">';
            // Header row
            html += '<thead><tr><th style="text-align:left;padding:.6rem .75rem;background:#f5f5f5;width:110px">Field</th>';
            ps.forEach(function (p) {
                html += '<th style="padding:.6rem .75rem;background:#f5f5f5;text-align:left">' + p.name + '</th>';
            });
            html += '</tr></thead><tbody>';
            fields.forEach(function (f, i) {
                const bg = i % 2 === 0 ? '#fff' : '#fafafa';
                html += '<tr style="background:' + bg + '">';
                html += '<td style="padding:.55rem .75rem;font-weight:600;color:#555">' + f[0] + '</td>';
                ps.forEach(function (p) {
                    html += '<td style="padding:.55rem .75rem">' + f[1](p) + '</td>';
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            content.innerHTML = html;
        });
}

/* ── Init: set compare bar state on page load ─────────────── */
document.addEventListener('DOMContentLoaded', function () {
    // Wire up all "Add to Compare" buttons
    document.querySelectorAll('.add-to-compare').forEach(function (btn) {
        btn.addEventListener('click', function () {
            addToCompare(this.dataset.id);
        });
    });

    fetch(BASE_URL + '/api/compare.php')
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.count > 0) updateCompareBar(data.count, data.ids);
        })
        .catch(function () { });
});
