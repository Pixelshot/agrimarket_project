<?php
/**
 * API: Notifications
 * Actions: mark_read | mark_all_read | get_count | order_detail
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../classes/Order.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$db      = Database::getInstance();
$uid     = current_user_id();
$notif   = new Notification($db);
$action  = sanitize($_GET['action'] ?? $_POST['action'] ?? '');

try {
    switch ($action) {

        case 'mark_read':
            $nid = (int)($_POST['notification_id'] ?? 0);
            $notif->markRead($nid, $uid);
            $count = $notif->countUnread($uid);
            echo json_encode(['success' => true, 'unread_count' => $count]);
            break;

        case 'mark_all_read':
            $notif->markAllRead($uid);
            echo json_encode(['success' => true, 'unread_count' => 0]);
            break;

        case 'get_count':
            $count = $notif->countUnread($uid);
            echo json_encode(['success' => true, 'unread_count' => $count]);
            break;

        case 'order_detail':
            // Returns HTML for the order tracking modal used in pages/orders.php
            $orderId  = (int)($_GET['id'] ?? 0);
            $orderObj = new Order($db);
            $order    = $orderObj->getById($orderId);

            // Security: customer can only see own orders; staff/admin can see all
            $role = current_role();
            if (!$order) throw new Exception('Order not found.');
            if ($role === 'customer' && $order['customer_id'] != $uid) throw new Exception('Access denied.');

            $items    = $orderObj->getItems($orderId);
            $tracking = $orderObj->getTracking($orderId);

            ob_start();
            ?>
            <div class="modal-order-detail">
                <h4>Order #<?= $orderId ?> — <?= ucfirst(str_replace('_', ' ', $order['status'])) ?></h4>

                <table class="data-table">
                    <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= sanitize($item['product_name']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= formatCurrency($item['unit_price']) ?></td>
                        <td><?= formatCurrency($item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3"><strong>Total</strong></td><td><?= formatCurrency($order['total_amount']) ?></td></tr>
                    </tfoot>
                </table>

                <div class="tracking-timeline">
                    <h5>📦 Order Timeline</h5>
                    <?php if (empty($tracking)): ?>
                        <p class="muted">No tracking events yet.</p>
                    <?php else: ?>
                    <ul class="timeline">
                        <?php foreach (array_reverse($tracking) as $event): ?>
                        <li class="timeline-item status-<?= $event['status'] ?>">
                            <span class="timeline-dot"></span>
                            <div class="timeline-content">
                                <strong><?= ucfirst(str_replace('_', ' ', $event['status'])) ?></strong>
                                <?php if ($event['note']): ?>
                                    <span> — <?= sanitize($event['note']) ?></span>
                                <?php endif; ?>
                                <small><?= date('d M Y H:i', strtotime($event['created_at'])) ?></small>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
            <?php
            $html = ob_get_clean();
            echo json_encode(['success' => true, 'html' => $html]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
