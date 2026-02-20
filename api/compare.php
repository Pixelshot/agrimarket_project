<?php
/**
 * API: Compare — add / remove / clear from session comparison list
 * Returns JSON {success, count, ids, message}
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

session_start();
$action    = sanitize($_POST['action'] ?? $_GET['action'] ?? '');
$productId = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

try {
    switch ($action) {
        case 'add':
            if (!$productId) throw new Exception('Invalid product.');
            $result = addToCompare($productId);
            if (!$result) throw new Exception('Compare list is full (max ' . MAX_COMPARE_ITEMS . ').');
            break;

        case 'remove':
            removeFromCompare($productId);
            break;

        case 'clear':
            clearCompare();
            break;

        case 'details':
            $ids = getCompareList();
            $products = [];
            if (!empty($ids)) {
                $db = Database::getInstance();
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $db->prepare(
                    "SELECT p.product_id, p.name, p.price, p.unit, p.stock_qty,
                            c.name AS category_name, v.business_name AS vendor_name,
                            COALESCE(AVG(r.rating),0) AS avg_rating,
                            COUNT(DISTINCT r.review_id) AS review_count
                     FROM PRODUCT p
                     JOIN CATEGORY c ON p.category_id = c.category_id
                     JOIN VENDOR v ON p.vendor_id = v.vendor_id
                     LEFT JOIN REVIEW r ON p.product_id = r.product_id AND r.status = 'approved'
                     WHERE p.product_id IN ($placeholders)
                     GROUP BY p.product_id"
                );
                $stmt->execute($ids);
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            echo json_encode(['success' => true, 'products' => $products]);
            exit;

        default:
            // Just return current state
    }

    $ids = getCompareList();
    echo json_encode([
        'success' => true,
        'count'   => count($ids),
        'ids'     => $ids,
        'message' => '',
    ]);
} catch (Exception $e) {
    $ids = getCompareList();
    echo json_encode([
        'success' => false,
        'count'   => count($ids),
        'ids'     => $ids,
        'message' => $e->getMessage(),
    ]);
}
