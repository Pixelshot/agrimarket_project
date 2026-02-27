<?php
/**
 * Checkout Page
 * This page handles the full checkout process in 3 steps:
 * Step 1: Enter shipping address
 * Step 2: Pick a payment method and pay
 * Step 3: Show the order confirmation
 *
 * Good examples of: if/elseif conditional flow, foreach loops, and form handling.
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Cart.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/Payment.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Notification.php';

// Only logged in customers can access checkout
require_role('customer');

$db = Database::getInstance();
$cartObj = new Cart($db);
$uid = current_user_id();
$totals = $cartObj->getTotal($uid);

// If the cart is empty and there's no confirmed order, send them back to the cart page
$confirmedOrder = $_SESSION['confirmed_order'] ?? null;
if (empty($totals['items']) && !$confirmedOrder) {
    setFlash('error', 'Your cart is empty.');
    redirect(BASE_URL . '/pages/cart.php');
}

// Figure out which step the user is on (defaults to step 1)
$step = (int) ($_SESSION['checkout_step'] ?? 1);
$errors = [];

// ── Step 1: Handle Shipping Address Form ─────────────────────
// When the user submits step 1, we validate the address and move to step 2
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1_submit'])) {
    $addr = trim($_POST['shipping_addr'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Make sure the address is at least 10 characters long
    if (strlen($addr) < 10) {
        $errors[] = 'Please enter a complete shipping address.';
    } else {
        // Save the address in the session and move to the next step
        $_SESSION['checkout_addr'] = $addr;
        $_SESSION['checkout_notes'] = $notes;
        $_SESSION['checkout_step'] = 2;
        redirect(BASE_URL . '/pages/checkout.php');
    }
}

// ── Step 2: Handle Payment Form ──────────────────────────────
// When the user submits step 2, we process the payment and create the order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2_submit'])) {
    $method = $_POST['payment_method'] ?? '';

    // Check if the selected payment method is valid by looking it up in our constants
    if (!array_key_exists($method, PAYMENT_METHODS)) {
        $errors[] = 'Please select a valid payment method.';
    } else {
        // Set up all the objects we need for order processing
        $orderObj = new Order($db);
        $paymentObj = new Payment($db);
        $productObj = new Product($db);
        $notifObj = new Notification($db);

        // Create the order in the database
        $orderId = $orderObj->create(
            $uid,
            $totals['items'],
            $totals['total'],
            $_SESSION['checkout_addr'],
            $_SESSION['checkout_notes'] ?? ''
        );

        // Loop through each cart item and decrease the stock
        foreach ($totals['items'] as $item) {
            $productObj->decreaseStock($item['product_id'], $item['quantity']);

            // If stock is running low after deduction, send an alert to the vendor
            if ($productObj->isLowStock($item['product_id'])) {
                $notifObj->sendLowStockAlerts();
            }
        }

        // Create a payment record and simulate processing it
        $paymentId = $paymentObj->create($orderId, $method, $totals['total']);
        $payOk = $paymentObj->mockProcess($paymentId, $method);

        // Update the order status based on whether the payment went through
        if ($payOk) {
            $orderObj->updateStatus($orderId, 'processing', 'Payment confirmed', $uid);
        } else {
            $orderObj->updateStatus($orderId, 'cancelled', 'Payment failed', $uid);
        }

        // Send a notification to the customer about their order
        $notifObj->create(
            $uid,
            'order_update',
            $payOk ? 'Order Placed Successfully' : 'Payment Failed',
            $payOk ? "Your order #$orderId has been placed and is being processed."
            : "Payment failed for order #$orderId. Please try again.",
            BASE_URL . '/pages/orders.php'
        );

        // Clear the cart since the order has been placed
        $cartObj->clear($uid);

        // Store the confirmed order details in the session for the confirmation page
        $_SESSION['confirmed_order'] = [
            'order_id' => $orderId,
            'success' => $payOk,
            'total' => $totals['total'],
            'method' => $method,
            'ref' => $paymentObj->getByOrderId($orderId)['transaction_ref'] ?? '',
        ];

        // Clean up the checkout session data and go to step 3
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
    <!-- Step indicator showing which step the user is on -->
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

    <!-- Show any validation errors at the top -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span class="banner-icon">✕</span>
            <span class="banner-body"><?php foreach ($errors as $e): ?>
                    <p><?= sanitize($e) ?></p><?php endforeach; ?>
            </span>
        </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <!-- ── Step 1: Shipping Address Form ── -->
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

                <!-- Loop through each cart item and show a summary -->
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
        <!-- ── Step 2: Payment Method Selection ── -->
        <div class="checkout-card">
            <h2>Payment Method</h2>
            <form method="POST" id="paymentForm">
                <!-- Loop through all available payment methods and show them as radio options -->
                <div class="payment-methods">
                    <?php foreach (PAYMENT_METHODS as $key => $label): ?>
                        <label class="payment-option" id="pay-<?= $key ?>">
                            <input type="radio" name="payment_method" value="<?= $key ?>" required
                                onchange="showPaymentForm('<?= $key ?>')">
                            <span class="payment-icon">
                                <?php
                                // Pick the right emoji icon for each payment method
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

                <!-- Card fields that show up when credit or debit card is selected -->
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

                <!-- Show the total amount the user is about to pay -->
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
        <!-- ── Step 3: Order Confirmation ── -->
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

            <!-- Show the order details -->
            <div class="confirmation-details">
                <div class="detail-row"><span>Order Number</span><strong>#<?= $order['order_id'] ?></strong></div>
                <div class="detail-row"><span>Amount</span><strong><?= formatCurrency($order['total']) ?></strong></div>
                <div class="detail-row"><span>Payment
                        Method</span><strong><?= PAYMENT_METHODS[$order['method']] ?? $order['method'] ?></strong></div>
                <?php if ($order['ref']): ?>
                    <div class="detail-row"><span>Transaction Ref</span><strong><?= sanitize($order['ref']) ?></strong></div>
                <?php endif; ?>
            </div>

            <!-- Navigation buttons depending on success or failure -->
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
    // Show or hide the payment form fields based on which method the user picks
    function showPaymentForm(method) {
        ['card-fields', 'mobile-fields', 'bank-fields'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });
        // Map each payment method to its form section
        const map = {
            credit_card: 'card-fields',
            debit_card: 'card-fields',
            mobile_payment: 'mobile-fields',
            bank_transfer: 'bank-fields',
        };
        if (map[method]) document.getElementById(map[method]).style.display = 'block';
    }

    // Auto format the card number input with spaces every 4 digits
    function formatCardNumber(input) {
        input.value = input.value.replace(/\D/g, '').replace(/(.{4})/g, '$1 ').trim();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>