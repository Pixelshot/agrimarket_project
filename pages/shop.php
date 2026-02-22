<?php
/**
 * Shop / Catalog Page — AgriMarket Solutions (Page 4 of 13)
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Product.php';

$db = Database::getInstance();
$productObj = new Product($db);

// Filters from query string
$filters = [
    'category' => sanitize($_GET['category'] ?? ''),
    'search' => sanitize($_GET['search'] ?? ''),
    'min_price' => (float) ($_GET['min_price'] ?? 0),
    'max_price' => (float) ($_GET['max_price'] ?? 0),
    'sort' => sanitize($_GET['sort'] ?? 'newest'),
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$total = $productObj->count($filters);
$pager = paginate($total, $page, PRODUCTS_PER_PAGE);
$products = $productObj->getAll($filters, $page, PRODUCTS_PER_PAGE);

// Log search query for analytics (only when a search term is present)
if (!empty($filters['search'])) {
    try {
        $slStmt = $db->prepare(
            'INSERT INTO SEARCH_LOG (query_term, user_id, result_count, source) VALUES (?, ?, ?, ?)'
        );
        $slStmt->execute([$filters['search'], is_logged_in() ? current_user_id() : null, $total, 'shop']);
    } catch (PDOException $e) {
        // Silently ignore — analytics should never break the page
    }
}

// All categories for filter sidebar
$catStmt = $db->query('SELECT * FROM CATEGORY WHERE parent_id IS NULL ORDER BY name');
$categories = $catStmt->fetchAll();

// Compare list
$compareList = getCompareList();

$pageTitle = 'Shop' . ($filters['category'] ? ' — ' . ucfirst($filters['category']) : '');
$extraJs = ['cart.js', 'compare.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="shop-section">
    <div class="shop-layout">

        <!-- Sidebar Filters -->
        <aside class="shop-sidebar">
            <form method="GET" action="" id="filterForm">
                <h3>Filters</h3>

                <!-- Search -->
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" value="<?= sanitize($filters['search']) ?>"
                        placeholder="e.g. corn, cattle...">
                </div>

                <!-- Categories -->
                <div class="filter-group">
                    <label>Category</label>
                    <?php foreach ($categories as $cat): ?>
                        <label class="checkbox-label">
                            <input type="radio" name="category" value="<?= $cat['slug'] ?>"
                                <?= $filters['category'] === $cat['slug'] ? 'checked' : '' ?> onchange="this.form.submit()">
                            <?= sanitize($cat['name']) ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($filters['category']): ?>
                        <a href="<?= BASE_URL ?>/pages/shop.php" class="clear-filter">✕ Clear category</a>
                    <?php endif; ?>
                </div>

                <!-- Price Range -->
                <div class="filter-group">
                    <label>Price Range</label>
                    <div class="price-range">
                        <input type="number" name="min_price" placeholder="Min RM"
                            value="<?= $filters['min_price'] ?: '' ?>" min="0" step="0.01">
                        <span>–</span>
                        <input type="number" name="max_price" placeholder="Max RM"
                            value="<?= $filters['max_price'] ?: '' ?>" min="0" step="0.01">
                    </div>
                </div>

                <!-- Sort -->
                <div class="filter-group">
                    <label>Sort By</label>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to
                            High</option>
                        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High
                            to Low</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-full">Apply Filters</button>
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline btn-full">Reset</a>
                </div>
            </form>
        </aside>

        <!-- Main Product Area -->
        <div class="shop-main">
            <div class="shop-header">
                <p class="results-count"><?= $total ?> product<?= $total !== 1 ? 's' : '' ?> found</p>

                <!-- Compare Bar -->
                <?php if (!empty($compareList)): ?>
                    <div class="compare-bar">
                        <span><?= count($compareList) ?> item(s) to compare</span>
                        <a href="<?= BASE_URL ?>/pages/shop.php?compare=1" class="btn btn-sm btn-primary"
                            id="viewCompareBtn">Compare Now</a>
                        <button onclick="clearCompareList()" class="btn btn-sm btn-outline">Clear</button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <p>No products found matching your criteria.</p>
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline">Browse All Products</a>
                </div>
            <?php else: ?>

                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card" data-product-id="<?= $product['product_id'] ?>">
                            <?php if ($product['image']): ?>
                                <img src="<?= sanitize($product['image']) ?>" alt="<?= sanitize($product['name']) ?>"
                                    class="product-img" loading="lazy">
                            <?php else: ?>
                                <div class="product-img-placeholder">📦</div>
                            <?php endif; ?>
                            <div class="product-card-body">
                                <span class="product-category"><?= sanitize($product['category_name']) ?></span>
                                <h3 class="product-name">
                                    <a href="<?= BASE_URL ?>/pages/product.php?id=<?= $product['product_id'] ?>">
                                        <?= sanitize($product['name']) ?>
                                    </a>
                                </h3>
                                <p class="product-vendor">by <?= sanitize($product['vendor_name']) ?></p>
                                <div class="product-rating">
                                    <?php $rating = (int) $product['avg_rating']; ?>
                                    <?= str_repeat('★', $rating) ?>         <?= str_repeat('☆', 5 - $rating) ?>
                                    <span>(<?= $product['review_count'] ?>)</span>
                                </div>
                                <div class="product-footer">
                                    <span
                                        class="product-price"><?= formatCurrency($product['price']) ?>/<?= sanitize($product['unit']) ?></span>
                                    <div class="product-actions">
                                        <?php if (is_logged_in() && current_role() === 'customer'): ?>
                                            <button class="btn btn-sm btn-primary add-to-cart"
                                                data-add-cart="<?= $product['product_id'] ?>">🛒</button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline add-to-compare"
                                            data-id="<?= $product['product_id'] ?>" title="Add to Compare"
                                            <?= in_array($product['product_id'], $compareList) ? 'disabled' : '' ?>>
                                            ⚖️
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($pager['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pager['has_prev']): ?>
                            <a href="?<?= http_build_query(array_merge($filters, ['page' => $pager['current'] - 1])) ?>"
                                class="btn btn-sm btn-outline">← Prev</a>
                        <?php endif; ?>
                        <span>Page <?= $pager['current'] ?> of <?= $pager['total_pages'] ?></span>
                        <?php if ($pager['has_next']): ?>
                            <a href="?<?= http_build_query(array_merge($filters, ['page' => $pager['current'] + 1])) ?>"
                                class="btn btn-sm btn-outline">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Product Comparison Modal -->
<div id="compareModal" class="modal" style="display:none">
    <div class="modal-overlay" onclick="closeModal('compareModal')"></div>
    <div class="modal-content modal-wide">
        <div class="modal-header">
            <h2>Product Comparison</h2>
            <button onclick="closeModal('compareModal')" class="modal-close">✕</button>
        </div>
        <div class="modal-body" id="compareTableContainer">
            <p>Loading comparison...</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>