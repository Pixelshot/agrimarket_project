<?php
/**
 * Shopping Cart Page — AgriMarket Solutions (Page 6 of 13)
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Cart.php';
require_once __DIR__ . '/../classes/Product.php';

require_role('customer');

$db = Database::getInstance();
$cartObj = new Cart($db);
$uid = current_user_id();
$totals = $cartObj->getTotal($uid);

// Comparison products
$compareList = getCompareList();
$compareProducts = [];
if (!empty($compareList)) {
    require_once __DIR__ . '/../classes/Product.php';
    $productObj = new Product($db);
    $compareProducts = $productObj->getByIds($compareList);
}

$pageTitle = 'My Cart';
$extraJs = ['cart.js', 'compare.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="cart-section">
    <h1>Your Shopping Cart</h1>

    <?php if (empty($totals['items'])): ?>
        <div class="empty-cart">
            <p>🛒 Your cart is empty.</p>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>

        <div class="cart-layout">
            <!-- Cart Items -->
            <div class="cart-items">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($totals['items'] as $item): ?>
                            <tr id="cart-row-<?= $item['product_id'] ?>">
                                <td class="cart-product-cell">
                                    <?php if ($item['image']): ?>
                                        <img src="<?= sanitize($item['image']) ?>" alt="<?= sanitize($item['name']) ?>"
                                            class="cart-thumb">
                                    <?php else: ?>
                                        <div class="cart-thumb-placeholder">📦</div>
                                    <?php endif; ?>
                                    <div>
                                        <a href="<?= BASE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>">
                                            <?= sanitize($item['name']) ?>
                                        </a>
                                        <small>by <?= sanitize($item['vendor_name']) ?></small>
                                        <?php if ($item['packaging']): ?>
                                            <small><?= sanitize($item['packaging']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= formatCurrency($item['price']) ?>/<?= sanitize($item['unit']) ?></td>
                                <td>
                                    <div class="qty-stepper">
                                        <button type="button" class="qty-btn qty-dec"
                                            data-product-id="<?= $item['product_id'] ?>"
                                            <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>−</button>
                                        <input type="number" value="<?= $item['quantity'] ?>" min="1"
                                            max="<?= $item['stock_qty'] ?>"
                                            class="qty-input"
                                            data-product-id="<?= $item['product_id'] ?>">
                                        <button type="button" class="qty-btn qty-inc"
                                            data-product-id="<?= $item['product_id'] ?>"
                                            data-max="<?= $item['stock_qty'] ?>"
                                            <?= $item['quantity'] >= $item['stock_qty'] ? 'disabled' : '' ?>>+</button>
                                    </div>
                                </td>
                                <td class="line-total" id="line-<?= $item['product_id'] ?>">
                                    <?= formatCurrency($item['line_total']) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger remove-item"
                                        data-product-id="<?= $item['product_id'] ?>"
                                        data-row-id="cart-row-<?= $item['product_id'] ?>">✕</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-actions">
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline">← Continue Shopping</a>
                    <button onclick="compareItems()" class="btn btn-outline" <?= empty($compareList) ? 'disabled' : '' ?>>
                        ⚖️ Compare (<?= count($compareList) ?>)
                    </button>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="cart-subtotal"><?= formatCurrency($totals['subtotal']) ?></span>
                </div>
                <div class="summary-row">
                    <span>Tax (<?= TAX_RATE * 100 ?>%)</span>
                    <span id="cart-tax"><?= formatCurrency($totals['tax']) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span id="cart-shipping">
                        <?= $totals['shipping'] === 0.0
                            ? '<span class="free-shipping">FREE</span>'
                            : formatCurrency($totals['shipping']) ?>
                    </span>
                </div>
                <?php if ($totals['shipping'] > 0): ?>
                    <p class="free-shipping-note" id="shipping-note">
                        Add <?= formatCurrency(FREE_SHIPPING_OVER - $totals['subtotal']) ?> more for free shipping!
                    </p>
                <?php else: ?>
                    <p class="free-shipping-note" id="shipping-note" style="display:none"></p>
                <?php endif; ?>
                <hr>
                <div class="summary-row summary-total">
                    <span>Total</span>
                    <span id="cart-total"><?= formatCurrency($totals['total']) ?></span>
                </div>
                <a href="<?= BASE_URL ?>/pages/checkout.php" class="btn btn-primary btn-full btn-lg" id="checkout-btn">
                    Proceed to Checkout →
                </a>
            </div>
        </div>

    <?php endif; ?>
</section>

<!-- Comparison Modal -->
<?php if (!empty($compareProducts)): ?>
    <div id="compareModal" class="modal" style="display:none">
        <div class="modal-overlay" onclick="closeModal('compareModal')"></div>
        <div class="modal-content modal-wide">
            <div class="modal-header">
                <h2>Product Comparison</h2>
                <button onclick="closeModal('compareModal')" class="modal-close">✕</button>
            </div>
            <div class="modal-body">
                <div class="compare-table-wrap">
                    <table class="compare-table">
                        <thead>
                            <tr>
                                <th>Feature</th>
                                <?php foreach ($compareProducts as $cp): ?>
                                    <th>
                                        <?= sanitize($cp['name']) ?>
                                        <br><small><?= sanitize($cp['vendor_name']) ?></small>
                                        <br>
                                        <button onclick="removeFromCompareAndRefresh(<?= $cp['product_id'] ?>)"
                                            class="btn btn-sm btn-danger">Remove</button>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $compareFields = [
                                'price' => 'Price',
                                'unit' => 'Unit',
                                'packaging' => 'Packaging',
                                'category_name' => 'Category',
                                'vendor_name' => 'Vendor',
                                'avg_rating' => 'Rating',
                                'stock_qty' => 'Stock',
                            ];
                            foreach ($compareFields as $field => $label): ?>
                                <tr>
                                    <td><strong><?= $label ?></strong></td>
                                    <?php foreach ($compareProducts as $cp): ?>
                                        <td>
                                            <?php if ($field === 'price'): ?>
                                                <?= formatCurrency($cp['price']) ?>/<?= sanitize($cp['unit']) ?>
                                            <?php elseif ($field === 'avg_rating'): ?>
                                                <?= number_format($cp['avg_rating'], 1) ?> ★
                                            <?php else: ?>
                                                <?= sanitize($cp[$field] ?? '—') ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td></td>
                                <?php foreach ($compareProducts as $cp): ?>
                                    <td>
                                        <a href="<?= BASE_URL ?>/pages/product.php?id=<?= $cp['product_id'] ?>"
                                            class="btn btn-sm btn-outline">View</a>
                                        <button class="btn btn-sm btn-primary add-to-cart"
                                            data-id="<?= $cp['product_id'] ?>">Add to Cart</button>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>