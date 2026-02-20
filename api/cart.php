<?php
/**
 * API: Cart — add / update / remove cart items
 * Returns JSON {success, cart_count, message}
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Cart.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Login required', 'cart_count' => 0]);
    exit;
}

$db      = Database::getInstance();
$uid     = current_user_id();
$cartObj = new Cart($db);
$action  = sanitize($_POST['action'] ?? $_GET['action'] ?? '');

try {
    switch ($action) {
        case 'add':
            $productId = (int)($_POST['product_id'] ?? 0);
            $qty       = max(1, (int)($_POST['quantity'] ?? 1));
            if (!$productId) throw new Exception('Invalid product.');
            $cartObj->add($uid, $productId, $qty);
            $count = $cartObj->getTotal($uid)['count'];
            echo json_encode(['success' => true, 'message' => 'Added to cart!', 'cart_count' => $count]);
            break;

        case 'update':
            $productId = (int)($_POST['product_id'] ?? 0);
            $qty       = max(1, (int)($_POST['quantity'] ?? 1));
            $cartObj->update($uid, $productId, $qty);
            $total = $cartObj->getTotal($uid);
            echo json_encode([
                'success'    => true,
                'message'    => 'Cart updated.',
                'cart_count' => $total['count'],
                'subtotal'   => formatCurrency($total['subtotal']),
                'total'      => formatCurrency($total['total']),
            ]);
            break;

        case 'remove':
            $productId = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
            $cartObj->remove($uid, $productId);
            $total = $cartObj->getTotal($uid);
            echo json_encode([
                'success'    => true,
                'message'    => 'Item removed.',
                'cart_count' => $total['count'],
                'subtotal'   => formatCurrency($total['subtotal']),
                'total'      => formatCurrency($total['total']),
            ]);
            break;

        case 'count':
            $count = $cartObj->getTotal($uid)['count'];
            echo json_encode(['success' => true, 'cart_count' => $count]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
