<?php
/**
 * Navigation Bar — AgriMarket Solutions
 * Role-aware: shows different links for each role.
 */

require_once __DIR__ . '/../includes/auth_check.php';

// Cart count for customers
$cartCount = 0;
if (is_logged_in() && current_role() === 'customer') {
    require_once __DIR__ . '/../config/database.php';
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM CART WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    $cartCount = (int)$stmt->fetchColumn();
}

// Unread notification count
$notifCount = 0;
if (is_logged_in()) {
    require_once __DIR__ . '/../config/database.php';
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM NOTIFICATION WHERE user_id = ? AND is_read = 0');
    $stmt->execute([current_user_id()]);
    $notifCount = (int)$stmt->fetchColumn();
}
?>
<header class="site-header">
    <nav class="navbar">
        <div class="nav-brand">
            <a href="<?= BASE_URL ?>/index.php">
                <span class="brand-icon">🌾</span> <?= SITE_NAME ?>
            </a>
        </div>

        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
            <li><a href="<?= BASE_URL ?>/pages/shop.php">Shop</a></li>
            <li><a href="<?= BASE_URL ?>/pages/knowledge.php">Knowledge Hub</a></li>
        </ul>

        <ul class="nav-auth">
            <?php if (!is_logged_in()): ?>
                <li><a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm">Login</a></li>
                <li><a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Register</a></li>

            <?php elseif (current_role() === 'customer'): ?>
                <li>
                    <a href="<?= BASE_URL ?>/pages/cart.php" class="nav-icon-link">
                        🛒 <?php if ($cartCount > 0): ?><span class="badge"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>/pages/orders.php">My Orders</a></li>
                <li>
                    <a href="<?= BASE_URL ?>/pages/profile.php" class="nav-icon-link">
                        👤 Profile<?php if ($notifCount > 0): ?><span class="badge notif-badge"><?= $notifCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm">Logout</a></li>

            <?php elseif (current_role() === 'vendor'): ?>
                <li><a href="<?= BASE_URL ?>/vendor_panel/dashboard.php">Vendor Panel</a></li>
                <li>
                    <a href="<?= BASE_URL ?>/pages/profile.php" class="nav-icon-link">
                        👤 Profile<?php if ($notifCount > 0): ?><span class="badge notif-badge"><?= $notifCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm">Logout</a></li>

            <?php elseif (current_role() === 'staff'): ?>
                <li><a href="<?= BASE_URL ?>/staff/dashboard.php">Staff Panel</a></li>
                <li>
                    <a href="<?= BASE_URL ?>/pages/profile.php" class="nav-icon-link">
                        👤 Profile<?php if ($notifCount > 0): ?><span class="badge notif-badge"><?= $notifCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm">Logout</a></li>

            <?php elseif (current_role() === 'admin'): ?>
                <li><a href="<?= BASE_URL ?>/admin/dashboard.php">Admin Panel</a></li>
                <li>
                    <a href="<?= BASE_URL ?>/pages/profile.php" class="nav-icon-link">
                        👤 <?= sanitize($_SESSION['username'] ?? 'Admin') ?><?php if ($notifCount > 0): ?><span class="badge notif-badge"><?= $notifCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm">Logout</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
