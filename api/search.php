<?php
/**
 * API: Search — live product search suggestions
 * Returns JSON array of {product_id, name, price, slug, category}
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Product.php';

header('Content-Type: application/json');

$q = sanitize(trim($_GET['q'] ?? ''));

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $db = Database::getInstance();
    $productObj = new Product($db);
    $results = $productObj->search($q, 8);

    $output = [];
    foreach ($results as $p) {
        $output[] = [
            'product_id' => (int) $p['product_id'],
            'name' => $p['name'],
            'price' => formatCurrency($p['price']),
            'slug' => $p['slug'],
            'category' => $p['category_name'] ?? '',
            'image' => $p['image'] ?? '',
        ];
    }

    // Log search for analytics
    try {
        require_once __DIR__ . '/../includes/auth_check.php';
        $logStmt = $db->prepare(
            'INSERT INTO SEARCH_LOG (query_term, user_id, result_count, source) VALUES (?, ?, ?, ?)'
        );
        $logStmt->execute([$q, is_logged_in() ? current_user_id() : null, count($output), 'api']);
    } catch (PDOException $e) {
        // Silently ignore
    }

    echo json_encode($output);
} catch (Exception $e) {
    echo json_encode([]);
}
