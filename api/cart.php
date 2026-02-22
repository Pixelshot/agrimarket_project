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

$db = Database::getInstance();
$uid = current_user_id();
$cartObj = new Cart($db);
$action = sanitize($_POST['action'] ?? $_GET['action'] ?? '');

try {
    switch ($action) {
        case 'add':
            $productId = (int) ($_POST['product_id'] ?? 0);
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));
            if (!$productId)
                throw new Exception('Invalid product.');
            // Server-side stock check
            $stk = $db->prepare('SELECT stock_qty FROM PRODUCT WHERE product_id = ?');
            $stk->execute([$productId]);
            $stock = (int) ($stk->fetchColumn() ?: 0);
            if ($qty > $stock) {
                echo json_encode(['success' => false, 'message' => 'Only ' . $stock . ' available in stock.']);
                break;
            }
            $cartObj->add($uid, $productId, $qty);
            $count = $cartObj->getTotal($uid)['count'];
            echo json_encode(['success' => true, 'message' => 'Added to cart!', 'cart_count' => $count]);
            break;

        case 'update':
            $productId = (int) ($_POST['product_id'] ?? 0);
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));
            // Server-side stock check
            $stk = $db->prepare('SELECT stock_qty FROM PRODUCT WHERE product_id = ?');
            $stk->execute([$productId]);
            $stock = (int) ($stk->fetchColumn() ?: 0);
            if ($qty > $stock)
                $qty = $stock;
            $cartObj->update($uid, $productId, $qty);
            $total = $cartObj->getTotal($uid);
            $lineTotal = 0;
            foreach ($total['items'] as $it) {
                if ($it['product_id'] == $productId) {
                    $lineTotal = $it['line_total'];
                    break;
                }
            }
            $shippingNote = '';
            if ($total['shipping'] > 0) {
                $shippingNote = 'Add ' . formatCurrency(max(0, FREE_SHIPPING_OVER - $total['subtotal'])) . ' more for free shipping!';
            }
            echo json_encode([
                'success' => true,
                'message' => 'Cart updated.',
                'cart_count' => $total['count'],
                'subtotal' => formatCurrency($total['subtotal']),
                'tax' => formatCurrency($total['tax']),
                'shipping' => $total['shipping'] === 0.0 && $total['subtotal'] > 0 ? 'FREE' : formatCurrency($total['shipping']),
                'shipping_note' => $shippingNote,
                'total' => formatCurrency($total['total']),
                'line_total' => formatCurrency($lineTotal),
            ]);
            break;

        case 'remove':
            $productId = (int) ($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
            $cartObj->remove($uid, $productId);
            $total = $cartObj->getTotal($uid);
            $shippingNote = '';
            if ($total['shipping'] > 0) {
                $shippingNote = 'Add ' . formatCurrency(max(0, FREE_SHIPPING_OVER - $total['subtotal'])) . ' more for free shipping!';
            }
            echo json_encode([
                'success' => true,
                'message' => 'Item removed.',
                'cart_count' => $total['count'],
                'subtotal' => formatCurrency($total['subtotal']),
                'tax' => formatCurrency($total['tax']),
                'shipping' => $total['shipping'] === 0.0 && $total['subtotal'] > 0 ? 'FREE' : formatCurrency($total['shipping']),
                'shipping_note' => $shippingNote,
                'total' => formatCurrency($total['total']),
            ]);
            break;

        case 'count':
            $count = $cartObj->getTotal($uid)['count'];
            echo json_encode(['success' => true, 'cart_count' => $count]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (PDOException $e) {
    // Foreign key violation = stale session (user deleted/re-imported DB)
    if (str_starts_with($e->getCode(), '23')) {
        session_destroy();
        echo json_encode([
            'success' => false,
            'message' => 'Your session has expired. Please log in again.',
            'redirect' => BASE_URL . '/auth/login.php',
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'A database error occurred. Please try again.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
