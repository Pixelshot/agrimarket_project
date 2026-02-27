<?php
/**
 * Order History + Tracking — AgriMarket Solutions (Page 8 of 13)
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/Customer.php';
require_once __DIR__ . '/../classes/Cart.php';

require_role('customer');

$db = Database::getInstance();
$orderObj = new Order($db);
$custObj = new Customer($db);
$uid = current_user_id();

// Handle reorder action
if (isset($_POST['reorder_id'])) {
    $reorderId = (int) $_POST['reorder_id'];
    $added = $custObj->reorder($reorderId, $uid);
    if ($added > 0) {
        setFlash('success', "{$added} item(s) added back to your cart!");
    } else {
        setFlash('error', 'Could not reorder those items.');
    }
    redirect(BASE_URL . '/pages/orders.php');
}

// Handle cancel
if (isset($_POST['cancel_order_id'])) {
    $cancelId = (int) $_POST['cancel_order_id'];
    if ($orderObj->cancel($cancelId, $uid)) {
        setFlash('success', 'Order #' . $cancelId . ' has been cancelled.');
    } else {
        setFlash('error', 'This order cannot be cancelled at its current stage.');
    }
    redirect(BASE_URL . '/pages/orders.php');
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$total = $custObj->countOrders($uid);
$pager = paginate($total, $page, ORDERS_PER_PAGE);
$orders = $orderObj->getByCustomer($uid, $page, ORDERS_PER_PAGE);

// Load detail for modal if requested
$detailOrder = null;
if (isset($_GET['detail'])) {
    $detailOrder = $custObj->getOrder((int) $_GET['detail'], $uid);
}

$pageTitle = 'My Orders';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="orders-section">
    <h1>My Orders</h1>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <p>You haven't placed any orders yet.</p>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>

        <div class="orders-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= $order['order_id'] ?></td>
                            <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                            <td><?= formatCurrency($order['total_amount']) ?></td>
                            <td>
                                <span class="status-badge status-<?= $order['status'] ?>">
                                    <?= ORDER_STATUSES[$order['status']] ?? $order['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($order['payment_method']): ?>
                                    <span class="status-badge status-<?= $order['payment_status'] ?>">
                                        <?= PAYMENT_METHODS[$order['payment_method']] ?? '' ?>
                                        (<?= ucfirst($order['payment_status'] ?? '') ?>)
                                    </span>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="action-btns">
                                <button class="btn btn-sm btn-outline" onclick="openOrderModal(<?= $order['order_id'] ?>)">
                                    📦 Track
                                </button>

                                <?php if (in_array($order['status'], ['delivered'])): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="reorder_id" value="<?= $order['order_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">🔄 Reorder</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
                                    <form method="POST" style="display:inline"
                                        onsubmit="return confirm('Cancel order #<?= $order['order_id'] ?>?')">
                                        <input type="hidden" name="cancel_order_id" value="<?= $order['order_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pager['total_pages'] > 1): ?>
            <div class="pagination">
                <?php if ($pager['has_prev']): ?>
                    <a href="?page=<?= $pager['current'] - 1 ?>" class="btn btn-sm btn-outline">← Prev</a>
                <?php endif; ?>
                <span>Page <?= $pager['current'] ?> of <?= $pager['total_pages'] ?></span>
                <?php if ($pager['has_next']): ?>
                    <a href="?page=<?= $pager['current'] + 1 ?>" class="btn btn-sm btn-outline">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</section>

<!-- Order Tracking Modal -->
<div id="orderModal" class="modal" style="display:none">
    <div class="modal-overlay" onclick="closeModal('orderModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2>Order Details & Tracking</h2>
            <button onclick="closeModal('orderModal')" class="modal-close">✕</button>
        </div>
        <div class="modal-body" id="orderModalBody">
            <p class="loading">Loading order details...</p>
        </div>
    </div>
</div>

<script>
    function openOrderModal(orderId) {
        document.getElementById('orderModal').style.display = 'flex';
        document.getElementById('orderModalBody').innerHTML = '<p class="loading">Loading...</p>';
        fetch('<?= BASE_URL ?>/api/notifications.php?action=order_detail&id=' + orderId)
            .then(r => r.json())
            .then(data => {
                if (data.html) {
                    document.getElementById('orderModalBody').innerHTML = data.html;
                }
            });
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>