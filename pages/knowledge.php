<?php
/**
 * Knowledge Hub — AgriMarket Solutions (Page 10 of 13)
 * Article listing + inline article reader
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Article.php';

$db         = Database::getInstance();
$articleObj = new Article($db);

// If a slug is provided, show full article inline
$slug          = sanitize($_GET['slug'] ?? '');
$activeArticle = null;
$related       = [];

if ($slug) {
    $activeArticle = $articleObj->getBySlug($slug);
    if ($activeArticle) {
        $articleObj->incrementViews($activeArticle['article_id']);
        $related = $articleObj->getRelated(
            $activeArticle['article_id'],
            $activeArticle['category'],
            3
        );
    }
}

// Listing filters
$filters = [
    'category' => sanitize($_GET['category'] ?? ''),
    'search'   => sanitize($_GET['search']   ?? ''),
];
$page     = max(1, (int)($_GET['page'] ?? 1));
$total    = $articleObj->count($filters);
$pager    = paginate($total, $page, ARTICLES_PER_PAGE);
$articles = $articleObj->getAll($filters, $page, ARTICLES_PER_PAGE);

$pageTitle = $activeArticle ? sanitize($activeArticle['title']) : 'Knowledge Hub';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="knowledge-section">

<?php if ($activeArticle): ?>
<!-- ── Full Article View ── -->
<nav class="breadcrumb">
    <a href="<?= BASE_URL ?>/index.php">Home</a> &rsaquo;
    <a href="<?= BASE_URL ?>/pages/knowledge.php">Knowledge Hub</a> &rsaquo;
    <span><?= sanitize($activeArticle['title']) ?></span>
</nav>

<article class="article-full">
    <?php if ($activeArticle['image']): ?>
        <img src="<?= sanitize($activeArticle['image']) ?>" alt="<?= sanitize($activeArticle['title']) ?>"
             class="article-hero-img">
    <?php endif; ?>

    <div class="article-meta">
        <span class="article-cat-badge"><?= ARTICLE_CATEGORIES[$activeArticle['category']] ?? $activeArticle['category'] ?></span>
        <span>By <strong><?= sanitize($activeArticle['author_name']) ?></strong></span>
        <span><?= date('d M Y', strtotime($activeArticle['created_at'])) ?></span>
        <span>👁 <?= number_format($activeArticle['views']) ?> views</span>
    </div>

    <h1><?= sanitize($activeArticle['title']) ?></h1>
    <div class="article-content">
        <?= nl2br(sanitize($activeArticle['content'])) ?>
    </div>

    <?php if (!empty($related)): ?>
    <div class="related-articles">
        <h3>Related Articles</h3>
        <div class="article-grid small">
            <?php foreach ($related as $rel): ?>
            <div class="article-card">
                <?php if ($rel['image']): ?>
                    <img src="<?= sanitize($rel['image']) ?>" alt="<?= sanitize($rel['title']) ?>">
                <?php endif; ?>
                <div class="article-body">
                    <h4><a href="<?= BASE_URL ?>/pages/knowledge.php?slug=<?= $rel['slug'] ?>"><?= sanitize($rel['title']) ?></a></h4>
                    <small><?= date('d M Y', strtotime($rel['created_at'])) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>/pages/knowledge.php" class="btn btn-outline">← Back to Knowledge Hub</a>
</article>

<?php else: ?>
<!-- ── Article Listing ── -->
<div class="knowledge-header">
    <h1>🌿 Knowledge Hub</h1>
    <p>Insights on farming techniques, market pricing, and agricultural best practices.</p>
</div>

<!-- Filters -->
<div class="knowledge-filters">
    <form method="GET" class="filter-row">
        <input type="text" name="search" placeholder="Search articles..."
               value="<?= sanitize($filters['search']) ?>">
        <select name="category" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach (ARTICLE_CATEGORIES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>>
                <?= $label ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($filters['category'] || $filters['search']): ?>
            <a href="<?= BASE_URL ?>/pages/knowledge.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($articles)): ?>
    <div class="empty-state">
        <p>No articles found.</p>
        <a href="<?= BASE_URL ?>/pages/knowledge.php" class="btn btn-outline">View All Articles</a>
    </div>
<?php else: ?>

<div class="article-grid">
    <?php foreach ($articles as $article): ?>
    <div class="article-card">
        <?php if ($article['image']): ?>
            <img src="<?= sanitize($article['image']) ?>" alt="<?= sanitize($article['title']) ?>"
                 loading="lazy">
        <?php else: ?>
            <div class="article-img-placeholder">📰</div>
        <?php endif; ?>
        <div class="article-body">
            <span class="article-cat-badge"><?= ARTICLE_CATEGORIES[$article['category']] ?? '' ?></span>
            <h3><a href="<?= BASE_URL ?>/pages/knowledge.php?slug=<?= $article['slug'] ?>">
                <?= sanitize($article['title']) ?>
            </a></h3>
            <p><?= sanitize(truncateText($article['excerpt'] ?? $article['content'], 120)) ?></p>
            <div class="article-footer">
                <small>By <?= sanitize($article['author_name']) ?> | <?= timeAgo($article['created_at']) ?></small>
                <span>👁 <?= $article['views'] ?></span>
            </div>
            <a href="<?= BASE_URL ?>/pages/knowledge.php?slug=<?= $article['slug'] ?>"
               class="btn btn-sm btn-outline">Read More →</a>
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
<?php endif; ?>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
