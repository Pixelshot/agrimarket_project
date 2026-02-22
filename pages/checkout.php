<?php
/**
 * Checkout + Payment + Order Confirmation — AgriMarket Solutions (Page 7 of 13)
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Cart.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/Payment.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Notification.php';

require_role('customer');

$db = Database::getInstance();
$cartObj = new Cart($db);
$uid = current_user_id();
$totals = $cartObj->getTotal($uid);

// If cart is empty and no confirmed order, redirect
$confirmedOrder = $_SESSION['confirmed_order'] ?? null;
if (empty($totals['items']) && !$confirmedOrder) {
    setFlash('error', 'Your cart is empty.');
    redirect(BASE_URL . '/pages/cart.php');
}

// Current checkout step: 1=address, 2=payment, 3=confirmation
$step = (int) ($_SESSION['checkout_step'] ?? 1);
$errors = [];

// ── Step 1: Shipping Address ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1_submit'])) {
    $addr = trim($_POST['shipping_addr'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (strlen($addr) < 10) {
        $errors[] = 'Please enter a complete shipping address.';
    } else {
        $_SESSION['checkout_addr'] = $addr;
        $_SESSION['checkout_notes'] = $notes;
        $_SESSION['checkout_step'] = 2;
        redirect(BASE_URL . '/pages/checkout.php');
    }
}

// ── Step 2: Payment ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2_submit'])) {
    $method = $_POST['payment_method'] ?? '';
    if (!array_key_exists($method, PAYMENT_METHODS)) {
        $errors[] = 'Please select a valid payment method.';
    } else {
        // Create the order
        $orderObj = new Order($db);
        $paymentObj = new Payment($db);
        $productObj = new Product($db);
        $notifObj = new Notification($db);

        $orderId = $orderObj->create(
            $uid,
            $totals['items'],
            $totals['total'],
            $_SESSION['checkout_addr'],
            $_SESSION['checkout_notes'] ?? ''
        );

        // Decrease stock for each item
        foreach ($totals['items'] as $item) {
            $productObj->decreaseStock($item['product_id'], $item['quantity']);
            // Check for low stock after deduction
            if ($productObj->isLowStock($item['product_id'])) {
                $notifObj->sendLowStockAlerts();
            }
        }

        // Create and mock-process payment
        $paymentId = $paymentObj->create($orderId, $method, $totals['total']);
        $payOk = $paymentObj->mockProcess($paymentId, $method);

        if ($payOk) {
            $orderObj->updateStatus($orderId, 'processing', 'Payment confirmed', $uid);
        } else {
            $orderObj->updateStatus($orderId, 'cancelled', 'Payment failed', $uid);
        }

        // Notify customer
        $notifObj->create(
            $uid,
            'order_update',
            $payOk ? 'Order Placed Successfully' : 'Payment Failed',
            $payOk ? "Your order #$orderId has been placed and is being processed."
            : "Payment failed for order #$orderId. Please try again.",
            BASE_URL . '/pages/orders.php'
        );

        // Clear cart and session
        $cartObj->clear($uid);
        $_SESSION['confirmed_order'] = [
            'order_id' => $orderId,
            'success' => $payOk,
            'total' => $totals['total'],
            'method' => $method,
            'ref' => $paymentObj->getByOrderId($orderId)['transaction_ref'] ?? '',
        ];
        unset($_SESSION['checkout_step'], $_SESSION['checkout_addr'], $_SESSION['checkout_notes']);
        $_SESSION['checkout_step'] = 3;
        redirect(BASE_URL . '/pages/checkout.php');
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/../includes/header.php';

$step = (int) ($_SESSION['checkout_step'] ?? 1);
?>

<section class="checkout-section">
    <!-- Step Indicator -->
    <div class="checkout-steps">
        <div class="step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'done' : '' ?>">
            <span class="step-number">1</span> Shipping
        </div>
        <div class="step-line"></div>
        <div class="step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'done' : '' ?>">
            <span class="step-number">2</span> Payment
        </div>
        <div class="step-line"></div>
        <div class="step <?= $step >= 3 ? 'active' : '' ?>">
            <span class="step-number">3</span> Confirmation
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span class="banner-icon">✕</span>
            <span class="banner-body"><?php foreach ($errors as $e): ?>
                    <p><?= sanitize($e) ?></p><?php endforeach; ?>
            </span>
        </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <!-- ── Step 1: Shipping Address ── -->
        <div class="checkout-card">
            <h2>Shipping Details</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="shipping_addr">Delivery Address <span class="required">*</span></label>
                    <textarea id="shipping_addr" name="shipping_addr" rows="3" required
                        placeholder="Street Address, City, State, ZIP Code, Country"><?= sanitize($_SESSION['checkout_addr'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="notes">Order Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="2"
                        placeholder="Special delivery instructions..."><?= sanitize($_SESSION['checkout_notes'] ?? '') ?></textarea>
                </div>

                <!-- Order Summary Preview -->
                <div class="order-preview">
                    <h4>Order Summary</h4>
                    <?php foreach ($totals['items'] as $item): ?>
                        <div class="preview-item">
                            <span><?= sanitize($item['name']) ?> × <?= $item['quantity'] ?></span>
                            <span><?= formatCurrency($item['line_total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="preview-total">
                        <strong>Total: <?= formatCurrency($totals['total']) ?></strong>
                    </div>
                </div>

                <div class="checkout-nav">
                    <a href="<?= BASE_URL ?>/pages/cart.php" class="btn btn-outline">← Back to Cart</a>
                    <button type="submit" name="step1_submit" class="btn btn-primary">Continue to Payment →</button>
                </div>
            </form>
        </div>

    <?php elseif ($step === 2): ?>
        <!-- ── Step 2: Payment ── -->
        <div class="checkout-card">
            <h2>Payment Method</h2>
            <form method="POST" id="paymentForm">
                <div class="payment-methods">
                    <?php foreach (PAYMENT_METHODS as $key => $label): ?>
                        <label class="payment-option" id="pay-<?= $key ?>">
                            <input type="radio" name="payment_method" value="<?= $key ?>" required
                                onchange="showPaymentForm('<?= $key ?>')">
                            <span class="payment-icon">
                                <?php
                                $icons = [
                                    'credit_card' => '💳',
                                    'debit_card' => '🏦',
                                    'mobile_payment' => '📱',
                                    'bank_transfer' => '🏛️',
                                    'cash_on_delivery' => '💵',
                                ];
                                echo $icons[$key] ?? '💳';
                                ?>
                            </span>
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <!-- Card fields (shown for credit/debit) -->
                <div id="card-fields" class="payment-form-section" style="display:none">
                    <h4>Card Details <span class="mock-badge">🔒 Simulated</span></h4>
                    <div class="form-group">
                        <label>Card Number</label>
                        <input type="text" placeholder="1234 5678 9012 3456" maxlength="19"
                            oninput="formatCardNumber(this)">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Expiry</label>
                            <input type="text" placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="form-group">
                            <label>CVV</label>
                            <input type="text" placeholder="123" maxlength="4">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Name on Card</label>
                        <input type="text" placeholder="John Smith">
                    </div>
                </div>

                <!-- Mobile payment fields -->
                <div id="mobile-fields" class="payment-form-section" style="display:none">
                    <h4>Mobile Payment <span class="mock-badge">📱 Simulated</span></h4>
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="tel" placeholder="+60 12-345 6789">
                    </div>
                </div>

                <!-- Bank transfer info -->
                <div id="bank-fields" class="payment-form-section" style="display:none">
                    <h4>Bank Transfer <span class="mock-badge">🏛️ Simulated</span></h4>
                    <div class="bank-details">
                        <p><strong>Bank:</strong> AgriMarket National Bank</p>
                        <p><strong>Account:</strong> 1234-5678-9012</p>
                        <p><strong>Reference:</strong> Your Order ID (provided after confirmation)</p>
                    </div>
                </div>

                <!-- Summary -->
                <div class="payment-summary">
                    <strong>Amount to pay: <?= formatCurrency($totals['total']) ?></strong>
                    <small>
                        Subtotal: <?= formatCurrency($totals['subtotal']) ?> |
                        Tax: <?= formatCurrency($totals['tax']) ?> |
                        Shipping: <?= $totals['shipping'] === 0.0 ? 'Free' : formatCurrency($totals['shipping']) ?>
                    </small>
                </div>

                <div class="checkout-nav">
                    <a href="<?= BASE_URL . '/pages/checkout.php?back=1' ?>" class="btn btn-outline"
                        onclick="<?php $_SESSION['checkout_step'] = 1; ?>">← Back</a>
                    <button type="submit" name="step2_submit" class="btn btn-primary btn-lg">
                        Pay <?= formatCurrency($totals['total']) ?> →
                    </button>
                </div>
            </form>
        </div>

    <?php elseif ($step === 3 && $confirmedOrder): ?>
        <!-- ── Step 3: Confirmation ── -->
        <?php $order = $confirmedOrder; ?>
        <div class="confirmation-card <?= $order['success'] ? 'success' : 'failed' ?>">
            <?php if ($order['success']): ?>
                <div class="confirmation-icon">✅</div>
                <h2>Order Confirmed!</h2>
                <p>Thank you! Your order has been placed successfully.</p>
            <?php else: ?>
                <div class="confirmation-icon">❌</div>
                <h2>Payment Failed</h2>
                <p>Unfortunately your payment could not be processed. Your order has been cancelled.</p>
            <?php endif; ?>

            <div class="confirmation-details">
                <div class="detail-row"><span>Order Number</span><strong>#<?= $order['order_id'] ?></strong></div>
                <div class="detail-row"><span>Amount</span><strong><?= formatCurrency($order['total']) ?></strong></div>
                <div class="detail-row"><span>Payment
                        Method</span><strong><?= PAYMENT_METHODS[$order['method']] ?? $order['method'] ?></strong></div>
                <?php if ($order['ref']): ?>
                    <div class="detail-row"><span>Transaction Ref</span><strong><?= sanitize($order['ref']) ?></strong></div>
                <?php endif; ?>
            </div>

            <div class="confirmation-actions">
                <?php if ($order['success']): ?>
                    <a href="<?= BASE_URL ?>/pages/orders.php" class="btn btn-primary">View My Orders</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/pages/cart.php" class="btn btn-primary">Back to Cart</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline">Continue Shopping</a>
            </div>
        </div>
        <?php unset($_SESSION['confirmed_order'], $_SESSION['checkout_step']); ?>

    <?php endif; ?>
</section>

<script>
    function showPaymentForm(method) {
        ['card-fields', 'mobile-fields', 'bank-fields'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });
        const map = {
            credit_card: 'card-fields',
            debit_card: 'card-fields',
            mobile_payment: 'mobile-fields',
            bank_transfer: 'bank-fields',
        };
        if (map[method]) document.getElementById(map[method]).style.display = 'block';
    }
    function formatCardNumber(input) {
        input.value = input.value.replace(/\D/g, '').replace(/(.{4})/g, '$1 ').trim();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>