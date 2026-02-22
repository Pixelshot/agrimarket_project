<?php
/**
 * Product Detail Page — AgriMarket Solutions (Page 5 of 13)
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Review.php';
require_once __DIR__ . '/../classes/Notification.php';

$db = Database::getInstance();
$productObj = new Product($db);
$reviewObj = new Review($db);

$productId = (int) ($_GET['id'] ?? 0);
$product = $productId ? $productObj->getById($productId) : null;

if (!$product) {
    setFlash('error', 'Product not found.');
    redirect(BASE_URL . '/pages/shop.php');
}

// Log page view for analytics (wrapped in try-catch to avoid FK errors from stale sessions)
try {
    $pvStmt = $db->prepare('INSERT INTO PAGE_VIEW (product_id, user_id) VALUES (?, ?)');
    $pvStmt->execute([$productId, is_logged_in() ? current_user_id() : null]);
} catch (PDOException $e) {
    // Silently ignore — analytics should never break the page
}

$reviews = $reviewObj->getByProduct($productId, 10);
$ratingDist = $reviewObj->getRatingDistribution($productId);
$canReview = false;
$purchaseInfo = null;

if (is_logged_in() && current_role() === 'customer') {
    require_once __DIR__ . '/../classes/Customer.php';
    $custObj = new Customer($db);
    $purchaseInfo = $custObj->hasPurchased(current_user_id(), $productId);
    $canReview = $purchaseInfo && !$reviewObj->hasReviewed(current_user_id(), $productId, $purchaseInfo['order_id']);
}

// Handle review submission
$reviewError = '';
$reviewSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    require_role('customer');
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $reviewError = 'Please select a rating between 1 and 5.';
    } elseif (!$purchaseInfo) {
        $reviewError = 'You must purchase this product before reviewing it.';
    } else {
        $reviewObj->create([
            'review_type' => 'product',
            'product_id' => $productId,
            'customer_id' => current_user_id(),
            'order_id' => $purchaseInfo['order_id'],
            'rating' => $rating,
            'comment' => $comment,
        ]);
        $reviewSuccess = 'Your review has been submitted for moderation.';
        $canReview = false;
    }
}

$pageTitle = sanitize($product['name']);
$extraJs = ['cart.js', 'compare.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Breadcrumb -->
<nav class="breadcrumb">
    <a href="<?= BASE_URL ?>/index.php">Home</a> &rsaquo;
    <a href="<?= BASE_URL ?>/pages/shop.php">Shop</a> &rsaquo;
    <a
        href="<?= BASE_URL ?>/pages/shop.php?category=<?= $product['category_slug'] ?>"><?= sanitize($product['category_name']) ?></a>
    &rsaquo;
    <span><?= sanitize($product['name']) ?></span>
</nav>

<section class="product-detail">
    <div class="product-detail-grid">

        <!-- Product Image -->
        <div class="product-gallery">
            <?php if ($product['image']): ?>
                <img src="<?= sanitize($product['image']) ?>" alt="<?= sanitize($product['name']) ?>"
                    class="product-main-img">
            <?php else: ?>
                <div class="product-img-placeholder large">📦</div>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div class="product-detail-info">
            <span class="product-category-badge"><?= sanitize($product['category_name']) ?></span>
            <h1><?= sanitize($product['name']) ?></h1>
            <p class="product-vendor-link">
                Sold by <strong><?= sanitize($product['vendor_name']) ?></strong>
                <span class="vendor-rating">(<?= number_format($product['vendor_rating'], 1) ?>★)</span>
            </p>

            <!-- Rating -->
            <div class="product-rating-summary">
                <?php $avg = round($product['avg_rating'], 1); ?>
                <span class="rating-number"><?= $avg ?></span>
                <div class="stars"><?= str_repeat('★', (int) $avg) ?><?= str_repeat('☆', 5 - (int) $avg) ?></div>
                <span class="review-count">(<?= $product['review_count'] ?> reviews)</span>
            </div>

            <div class="product-price-block">
                <span class="price"><?= formatCurrency($product['price']) ?></span>
                <span class="unit">per <?= sanitize($product['unit']) ?></span>
            </div>
            <?php if ($product['packaging']): ?>
                <?php if (strtolower(trim($product['packaging'])) !== strtolower(trim('Per ' . $product['unit'])) && strtolower(trim($product['packaging'])) !== strtolower(trim($product['unit']))): ?>
                    <div class="packaging-info">📦 Packaged as: <strong><?= sanitize($product['packaging']) ?></strong></div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Stock -->
            <div class="stock-status <?= $product['stock_qty'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                <?= $product['stock_qty'] > 0
                    ? '✅ In Stock (' . $product['stock_qty'] . ' ' . sanitize($product['unit']) . ' available)'
                    : '❌ Out of Stock' ?>
            </div>

            <!-- Actions Block -->
            <div class="product-detail-actions">
                <?php if (is_logged_in() && current_role() === 'customer' && $product['stock_qty'] > 0): ?>
                    <div class="qty-control">
                        <label for="qty-input" class="sr-only">Quantity</label>
                        <input type="number" id="qty-input" value="1" min="1" max="<?= $product['stock_qty'] ?>"
                            title="Quantity">
                    </div>
                    <button class="btn btn-primary btn-lg add-to-cart flex-1" data-add-cart="<?= $productId ?>"
                        id="addToCartBtn">
                        🛒 Add to Cart
                    </button>
                <?php elseif (!is_logged_in()): ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary btn-lg flex-1">Login to Purchase</a>
                <?php endif; ?>

                <button class="btn btn-outline btn-lg add-to-compare flex-1" data-id="<?= $productId ?>">⚖️ Add to
                    Compare</button>
            </div>
        </div>
    </div>

    <!-- Tabs: Description / Specs / Reviews -->
    <div class="product-tabs">
        <div class="tab-nav">
            <button class="tab-btn active" onclick="switchTab(event,'tab-desc')">Description</button>
            <?php if ($product['specifications']): ?>
                <button class="tab-btn" onclick="switchTab(event,'tab-specs')">Specifications</button>
            <?php endif; ?>
            <button class="tab-btn" onclick="switchTab(event,'tab-reviews')">
                Reviews (<?= $product['review_count'] ?>)
            </button>
        </div>

        <div id="tab-desc" class="tab-panel active">
            <p><?= nl2br(sanitize($product['description'] ?? 'No description available.')) ?></p>
        </div>

        <?php if ($product['specifications']): ?>
            <div id="tab-specs" class="tab-panel">
                <pre class="specs-block"><?= sanitize($product['specifications']) ?></pre>
            </div>
        <?php endif; ?>

        <div id="tab-reviews" class="tab-panel">
            <!-- Rating distribution -->
            <div class="rating-distribution">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <div class="rating-bar">
                        <span><?= $i ?>★</span>
                        <div class="bar-track">
                            <?php $cnt = $ratingDist[$i] ?? 0;
                            $total_reviews = array_sum($ratingDist) ?: 1; ?>
                            <div class="bar-fill" style="width:<?= round(($cnt / $total_reviews) * 100) ?>%"></div>
                        </div>
                        <span><?= $cnt ?></span>
                    </div>
                <?php endfor; ?>
            </div>

            <!-- Write Review -->
            <?php if ($canReview): ?>
                <div class="write-review-section">
                    <h3>Write a Review</h3>
                    <?php if ($reviewError): ?>
                        <div class="alert alert-error"><span class="banner-icon">✕</span><span
                                class="banner-body"><?= sanitize($reviewError) ?></span></div><?php endif; ?>
                    <?php if ($reviewSuccess): ?>
                        <div class="alert alert-success"><span class="banner-icon">✓</span><span
                                class="banner-body"><?= sanitize($reviewSuccess) ?></span></div><?php endif; ?>
                    <form method="POST">
                        <div class="star-rating-input" id="starInput">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
                                <label for="star<?= $i ?>">★</label>
                            <?php endfor; ?>
                        </div>
                        <textarea name="comment" rows="4" placeholder="Share your experience..."
                            class="form-control"></textarea>
                        <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            <?php elseif (is_logged_in() && current_role() === 'customer' && !$purchaseInfo): ?>
                <p class="review-note">Purchase this product to leave a review.</p>
            <?php endif; ?>

            <!-- Existing Reviews -->
            <?php if (empty($reviews)): ?>
                <p class="empty-state">No reviews yet. Be the first!</p>
            <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <strong><?= sanitize($review['username']) ?></strong>
                                <span class="review-stars"><?= str_repeat('★', $review['rating']) ?></span>
                                <span class="review-date"><?= timeAgo($review['created_at']) ?></span>
                            </div>
                            <?php if ($review['comment']): ?>
                                <p><?= sanitize($review['comment']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>