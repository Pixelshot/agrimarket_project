<?php
/**
 * Global Footer — AgriMarket Solutions
 * Must appear on every page per coursework requirements.
 */

require_once __DIR__ . '/../config/constants.php';
?>
</main><!-- /.main-content -->

<!-- Compare Side Panel -->
<div id="compare-bar" class="compare-panel">
    <div class="compare-toggle-tab" onclick="toggleComparePanel()">
        <span id="compare-tab-icon">▶</span>
    </div>
    <div class="compare-panel-header">
        <span>⚖️ Compare <strong id="compare-count">0</strong> / 4</span>
        <button class="compare-panel-toggle" onclick="toggleComparePanel()" title="Minimise">✕</button>
    </div>
    <div id="compare-panel-body" class="compare-panel-body">
        <p class="compare-empty-msg">Add at least 2 products to make a comparison.</p>
    </div>
    <div class="compare-panel-footer">
        <button class="btn btn-primary btn-sm" style="width:100%" onclick="openCompareModal()">View Full
            Comparison</button>
        <button class="btn btn-outline btn-sm" style="width:100%;margin-top:.4rem" onclick="clearCompareList()">✕ Clear
            All</button>
    </div>
</div>

<!-- Compare Full Modal -->
<div id="compare-modal" class="modal-overlay" style="display:none"
    onclick="if(event.target===this)closeModal('compare-modal')">
    <div class="modal-box modal-wide">
        <div class="modal-header">
            <h3>Product Comparison</h3>
            <button class="modal-close" onclick="closeModal('compare-modal')">✕</button>
        </div>
        <div id="compare-modal-body" class="modal-body" style="overflow-x:auto"></div>
    </div>
</div>

<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-top">
            <div class="footer-brand">
                <h3><?= SITE_NAME ?></h3>
                <p><?= SITE_TAGLINE ?></p>
            </div>
            <div class="footer-links">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/shop.php">Shop</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/knowledge.php">Knowledge Hub</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register.php">Register</a></li>
                </ul>
            </div>
            <div class="footer-categories">
                <h4>Categories</h4>
                <ul>
                    <?php foreach (AGRI_CATEGORIES as $cat): ?>
                        <li><a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $cat['slug'] ?>"><?= $cat['name'] ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-contact">
                <h4>Contact</h4>
                <p>Email: <?= SITE_EMAIL ?></p>
                <p>Phone: <?= SITE_PHONE ?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <p class="footer-disclaimer">
                ⚠️ <strong><?= FOOTER_DISCLAIMER ?></strong>
                Course: <em><?= COURSE_NAME ?></em>
            </p>
            <p class="footer-copy">
                &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
            </p>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (!empty($extraJs)):
    foreach ($extraJs as $js): ?>
        <script src="<?= BASE_URL ?>/assets/js/<?= sanitize($js) ?>"></script>
    <?php endforeach; endif; ?>
</body>

</html>