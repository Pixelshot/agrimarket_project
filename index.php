<?php
/**
 * Home Page — AgriMarket Solutions (Page 1 of 13)
 */
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Article.php';

$db          = Database::getInstance();
$productObj  = new Product($db);
$articleObj  = new Article($db);

$featuredProducts = $productObj->getFeatured(8);
$latestArticles   = $articleObj->getAll([], 1, 3);

// Category stats for homepage grid (multidimensional array usage)
$categoryStats = [];
foreach (AGRI_CATEGORIES as $cat) {
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM PRODUCT p
         JOIN CATEGORY c ON p.category_id = c.category_id
         WHERE (c.slug = ? OR c.parent_id = (SELECT category_id FROM CATEGORY WHERE slug = ?))
           AND p.is_active = 1'
    );
    $stmt->execute([$cat['slug'], $cat['slug']]);
    $categoryStats[] = [
        'name'        => $cat['name'],
        'slug'        => $cat['slug'],
        'description' => $cat['description'],
        'count'       => (int)$stmt->fetchColumn(),
    ];
}

$pageTitle = 'Home — Fresh from the Farm';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="hero">
    <div class="hero-content">
        <span class="hero-badge">🌾 Agricultural Marketplace</span>
        <h1>Fresh Products, Direct from Farmers</h1>
        <p>Shop livestock, crops, dairy, fish, nuts, and more from verified local vendors.</p>
        <div class="hero-actions">
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-primary btn-lg">Browse Products</a>
            <?php if (!is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/auth/register.php?role=vendor" class="btn btn-outline btn-lg">Become a Vendor</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-image">🐄 🌽 🥛 🐟 🍯 🌰</div>
</section>

<!-- Category Grid -->
<section class="section">
    <div class="section-header">
        <h2>Shop by Category</h2>
        <a href="<?= BASE_URL ?>/pages/shop.php" class="view-all">View All →</a>
    </div>
    <div class="category-grid">
        <?php
        // Category icons array (1D array)
        $catIcons = [
            'livestock'        => '🐄',
            'crops'            => '🌽',
            'edible-forestry'  => '🌰',
            'dairy'            => '🥛',
            'fish-farming'     => '🐟',
            'miscellaneous'    => '🍯',
        ];
        foreach ($categoryStats as $cat): ?>
        <a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $cat['slug'] ?>" class="category-card">
            <div class="cat-icon"><?= $catIcons[$cat['slug']] ?? '📦' ?></div>
            <h3><?= sanitize($cat['name']) ?></h3>
            <p><?= sanitize($cat['description']) ?></p>
            <span class="cat-count"><?= $cat['count'] ?> products</span>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Products -->
<section class="section section--alt">
    <div class="section-header">
        <h2>Featured Products</h2>
        <a href="<?= BASE_URL ?>/pages/shop.php" class="view-all">View All →</a>
    </div>
    <?php if (empty($featuredProducts)): ?>
        <p class="empty-state">No products yet. <a href="<?= BASE_URL ?>/auth/register.php">Become a vendor</a> to list your products.</p>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($featuredProducts as $product): ?>
        <div class="product-card">
            <?php if ($product['image']): ?>
                <img src="<?= sanitize($product['image']) ?>" alt="<?= sanitize($product['name']) ?>" class="product-img" loading="lazy">
            <?php else: ?>
                <div class="product-img-placeholder">📦</div>
            <?php endif; ?>
            <div class="product-card-body">
                <span class="product-category"><?= sanitize($product['category_name']) ?></span>
                <h3 class="product-name">
                    <a href="<?= BASE_URL ?>/pages/product.php?id=<?= $product['product_id'] ?>"><?= sanitize($product['name']) ?></a>
                </h3>
                <p class="product-vendor">by <?= sanitize($product['vendor_name']) ?></p>
                <div class="product-rating">
                    <?php
                    $rc = (int)($product['review_count'] ?? 0);
                    $ar = $rc > 0 ? (int)round($product['avg_rating']) : 0;
                    ?>
                    <?= str_repeat('★', $ar) ?><?= str_repeat('☆', 5 - $ar) ?>
                    <span>(<?= $rc ?>)</span>
                </div>
                <div class="product-footer">
                    <span class="product-price"><?= formatCurrency($product['price']) ?> / <?= sanitize($product['unit']) ?></span>
                    <?php if (is_logged_in() && current_role() === 'customer'): ?>
                        <button class="btn btn-sm btn-primary add-to-cart"
                                data-id="<?= $product['product_id'] ?>">Add to Cart</button>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/pages/product.php?id=<?= $product['product_id'] ?>"
                           class="btn btn-sm btn-outline">View</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<!-- Why Choose Us -->
<section class="section">
    <h2 class="text-center">Why AgriMarket Solutions?</h2>
    <div class="features-grid">
        <div class="feature-card"><div class="feature-icon">🔒</div><h4>Verified Vendors</h4><p>Every farmer and vendor is reviewed before listing products.</p></div>
        <div class="feature-card"><div class="feature-icon">🚚</div><h4>Real-Time Tracking</h4><p>Track your order from farm to your door, step by step.</p></div>
        <div class="feature-card"><div class="feature-icon">💳</div><h4>Secure Payments</h4><p>Multiple payment options including mobile and bank transfer.</p></div>
        <div class="feature-card"><div class="feature-icon">🌱</div><h4>Knowledge Hub</h4><p>Learn modern farming techniques and compare market pricing.</p></div>
    </div>
</section>

<!-- Latest Knowledge Hub Articles -->
<?php if (!empty($latestArticles)): ?>
<section class="section section--alt">
    <div class="section-header">
        <h2>Agricultural Insights</h2>
        <a href="<?= BASE_URL ?>/pages/knowledge.php" class="view-all">View All →</a>
    </div>
    <div class="article-grid">
        <?php foreach ($latestArticles as $article): ?>
        <div class="article-card">
            <?php if ($article['image']): ?>
                <img src="<?= sanitize($article['image']) ?>" alt="<?= sanitize($article['title']) ?>" loading="lazy">
            <?php endif; ?>
            <div class="article-body">
                <span class="article-cat"><?= ARTICLE_CATEGORIES[$article['category']] ?? $article['category'] ?></span>
                <h3><?= sanitize($article['title']) ?></h3>
                <p><?= sanitize(truncateText($article['excerpt'], 120)) ?></p>
                <a href="<?= BASE_URL ?>/pages/knowledge.php?slug=<?= $article['slug'] ?>" class="btn btn-sm btn-outline">Read More</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/cart.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
