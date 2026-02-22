<?php
/**
 * Admin Dashboard — AgriMarket Solutions (Page 11 of 13)
 * Tabs: Stats | Users | Vendors | Reports | Articles
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/Article.php';
require_once __DIR__ . '/../classes/Notification.php';

require_role('admin');

$db = Database::getInstance();
$adminObj = new Admin($db);
$uid = current_user_id();
$tab = sanitize($_GET['tab'] ?? 'stats');

// ── Handle POST actions ───────────────────────────────────────

// Vendor approval
if (isset($_POST['approve_vendor'])) {
    $adminObj->setVendorApproval((int) $_POST['vendor_id'], true);
    $notifObj = new Notification($db);
    $stmt = $db->prepare('SELECT user_id, business_name FROM VENDOR WHERE vendor_id = ?');
    $stmt->execute([(int) $_POST['vendor_id']]);
    $v = $stmt->fetch();
    if ($v) {
        $notifObj->create(
            $v['user_id'],
            'system',
            'Vendor Approved!',
            'Your vendor account "' . $v['business_name'] . '" has been approved. You can now list products.',
            BASE_URL . '/vendor_panel/dashboard.php'
        );
    }
    setFlash('success', 'Vendor approved.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=vendors');
}
if (isset($_POST['reject_vendor'])) {
    $adminObj->setVendorApproval((int) $_POST['vendor_id'], false);
    setFlash('info', 'Vendor rejected.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=vendors');
}

// User activate/deactivate
if (isset($_POST['toggle_user'])) {
    $adminObj->setUserActive((int) $_POST['user_id'], (bool) $_POST['active']);
    setFlash('success', 'User updated.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=users');
}

// Change user role
if (isset($_POST['change_role'])) {
    $adminObj->changeUserRole((int) $_POST['user_id'], $_POST['new_role']);
    setFlash('success', 'Role updated.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=users');
}

// Review moderation
if (isset($_POST['moderate_review'])) {
    $adminObj->moderateReview((int) $_POST['review_id'], $_POST['review_action']);
    setFlash('success', 'Review moderated.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=reviews');
}

// Article toggle
if (isset($_POST['toggle_article'])) {
    $adminObj->setArticleStatus((int) $_POST['article_id'], $_POST['article_status']);
    setFlash('success', 'Article status updated.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=articles');
}

// Article delete
if (isset($_POST['delete_article'])) {
    $adminObj->deleteArticle((int) $_POST['article_id']);
    setFlash('success', 'Article deleted.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=articles');
}

// Assign task
if (isset($_POST['assign_task'])) {
    $adminObj->assignTask([
        'assigned_to' => (int) $_POST['assigned_to'],
        'assigned_by' => $uid,
        'title' => sanitize($_POST['task_title']),
        'description' => sanitize($_POST['task_desc'] ?? ''),
        'priority' => sanitize($_POST['priority'] ?? 'medium'),
        'due_date' => $_POST['due_date'] ?? null,
    ]);
    $notifObj = new Notification($db);
    $notifObj->create(
        (int) $_POST['assigned_to'],
        'task',
        'New Task Assigned',
        'You have been assigned: ' . sanitize($_POST['task_title']),
        BASE_URL . '/staff/dashboard.php'
    );
    setFlash('success', 'Task assigned.');
    redirect(BASE_URL . '/admin/dashboard.php?tab=staff');
}

// Promotional notification
if (isset($_POST['send_promo'])) {
    $notifObj = new Notification($db);
    $sent = $notifObj->sendPromotional(
        sanitize($_POST['promo_title']),
        sanitize($_POST['promo_message']),
        sanitize($_POST['promo_link'] ?? '')
    );
    setFlash('success', "Promotional notification sent to {$sent} customers.");
    redirect(BASE_URL . '/admin/dashboard.php?tab=stats');
}

// Load data for active tab
$stats = $adminObj->getStats();
$users = $tab === 'users' ? $adminObj->getUsers(1, 30, ['search' => sanitize($_GET['search'] ?? '')]) : [];
$vendors = $tab === 'vendors' ? $adminObj->getAllVendors() : [];
$pendingVendors = $adminObj->getPendingVendors();
$articles = $tab === 'articles' ? $adminObj->getAllArticles() : [];
$staffList = $tab === 'staff' ? $adminObj->getStaffList() : [];
$pendingReviews = $tab === 'reviews' ? $adminObj->getPendingReviews() : [];

// Reports
$reportData = [];
if ($tab === 'reports') {
    $start = sanitize($_GET['start'] ?? date('Y-m-01'));
    $end = sanitize($_GET['end'] ?? date('Y-m-d'));
    $reportData = [
        'sales' => $adminObj->generateSalesReport($start, $end),
        'top' => $adminObj->getTopProducts(10),
        'byCategory' => $adminObj->getRevenueByCategory(),
        'searched' => $adminObj->getMostSearched(10),
        'viewed' => $adminObj->getMostViewedProducts(10),
        'start' => $start,
        'end' => $end,
    ];
}

$pageTitle = 'Admin Dashboard';
$extraCss = ['admin.css'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="admin-section">
    <h1>Admin Dashboard</h1>

    <!-- Pending Vendors Banner -->
    <?php if ($pendingVendors): ?>
        <div class="alert alert-warning">
            <span class="banner-icon">⚠</span>
            <span class="banner-body"><?= count($pendingVendors) ?> vendor(s) pending approval.
                <a href="?tab=vendors" class="btn btn-sm btn-primary">Review Now</a></span>
        </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <div class="tab-nav">
        <?php foreach ([
            'stats' => '📊 Stats',
            'users' => '👥 Users',
            'vendors' => '🏪 Vendors',
            'reports' => '📈 Reports',
            'articles' => '📰 Articles',
            'reviews' => '⭐ Reviews',
            'staff' => '👷 Staff'
        ] as $t => $label): ?>
            <a href="?tab=<?= $t ?>" class="tab-btn <?= $tab === $t ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <!-- ── Stats Tab ── -->
    <?php if ($tab === 'stats'): ?>
        <div class="stats-grid">
            <?php
            $statCards = [
                ['Total Users', $stats['total_users'], '👥'],
                ['Total Products', $stats['total_products'], '📦'],
                ['Total Orders', $stats['total_orders'], '🛒'],
                ['Pending Orders', $stats['pending_orders'], '⏳'],
                ['Total Revenue', formatCurrency($stats['total_revenue']), '💰'],
                ['Pending Vendors', $stats['pending_vendors'], '🏪'],
                ['Pending Reviews', $stats['pending_reviews'], '⭐'],
            ];
            foreach ($statCards as [$label, $value, $icon]): ?>
                <div class="stat-card">
                    <span class="stat-icon"><?= $icon ?></span>
                    <div><strong><?= $value ?></strong><span><?= $label ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Users by role -->
        <div class="card mt-4">
            <h3>Users by Role</h3>
            <div class="role-breakdown">
                <?php foreach (ROLES as $role): ?>
                    <div class="role-stat">
                        <strong><?= ucfirst($role) ?></strong>
                        <span><?= $stats['users_by_role'][$role] ?? 0 ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Send Promotional Notification -->
        <div class="card mt-4">
            <h3>📢 Send Promotional Notification</h3>
            <form method="POST" class="inline-form">
                <input type="text" name="promo_title" placeholder="Title" required class="form-control">
                <input type="text" name="promo_message" placeholder="Message" required class="form-control">
                <input type="text" name="promo_link" placeholder="Link (optional)" class="form-control">
                <button type="submit" name="send_promo" class="btn btn-primary">Send to All Customers</button>
            </form>
        </div>

        <!-- ── Users Tab ── -->
    <?php elseif ($tab === 'users'): ?>
        <div class="tab-panel-header">
            <form method="GET">
                <input type="hidden" name="tab" value="users">
                <input type="text" name="search" placeholder="Search by username or email..."
                    value="<?= sanitize($_GET['search'] ?? '') ?>" class="form-control">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= sanitize($u['username']) ?></td>
                        <td><?= sanitize($u['email']) ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                <select name="new_role" onchange="this.form.submit()">
                                    <?php foreach (ROLES as $r): ?>
                                        <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="change_role" value="1">
                            </form>
                        </td>
                        <td><span
                                class="status-badge status-<?= $u['is_active'] ? 'active' : 'inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?php if ($u['user_id'] != $uid): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <input type="hidden" name="active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                                    <button name="toggle_user"
                                        class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>">
                                        <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── Vendors Tab ── -->
    <?php elseif ($tab === 'vendors'): ?>
        <?php if (!empty($pendingVendors)): ?>
            <h3>⏳ Pending Approval</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>Owner</th>
                        <th>Email</th>
                        <th>Applied</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingVendors as $v): ?>
                        <tr>
                            <td><strong><?= sanitize($v['business_name']) ?></strong><br><small><?= sanitize(truncateText($v['business_desc'] ?? '', 60)) ?></small>
                            </td>
                            <td><?= sanitize($v['username']) ?></td>
                            <td><?= sanitize($v['email']) ?></td>
                            <td><?= date('d M Y', strtotime($v['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="vendor_id" value="<?= $v['vendor_id'] ?>">
                                    <button name="approve_vendor" class="btn btn-sm btn-success">✅ Approve</button>
                                </form>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Reject this vendor?')">
                                    <input type="hidden" name="vendor_id" value="<?= $v['vendor_id'] ?>">
                                    <button name="reject_vendor" class="btn btn-sm btn-danger">❌ Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h3>All Vendors</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Business</th>
                    <th>Owner</th>
                    <th>Tier</th>
                    <th>Status</th>
                    <th>Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vendors as $v): ?>
                    <tr>
                        <td><?= sanitize($v['business_name']) ?></td>
                        <td><?= sanitize($v['username']) ?></td>
                        <td><span
                                class="tier-badge tier-<?= $v['subscription_tier'] ?>"><?= ucfirst($v['subscription_tier']) ?></span>
                        </td>
                        <td><span
                                class="status-badge <?= $v['is_approved'] ? 'status-active' : 'status-pending' ?>"><?= $v['is_approved'] ? 'Approved' : 'Pending' ?></span>
                        </td>
                        <td><?= number_format($v['rating_avg'], 1) ?> ★</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── Reports Tab ── -->
    <?php elseif ($tab === 'reports'): ?>
        <form method="GET" class="report-filter">
            <input type="hidden" name="tab" value="reports">
            <label>From: <input type="date" name="start" value="<?= $reportData['start'] ?>"></label>
            <label>To: <input type="date" name="end" value="<?= $reportData['end'] ?>"></label>
            <button type="submit" class="btn btn-primary">Generate Report</button>
        </form>

        <div class="reports-grid">
            <div class="card">
                <h3>Sales by Day</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalRevenue = 0;
                        $totalOrders = 0;
                        foreach ($reportData['sales'] as $row):
                            $totalRevenue += $row['revenue'];
                            $totalOrders += $row['order_count'];
                            ?>
                            <tr>
                                <td><?= $row['sale_date'] ?></td>
                                <td><?= $row['order_count'] ?></td>
                                <td><?= formatCurrency($row['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><?= $totalOrders ?></td>
                            <td><?= formatCurrency($totalRevenue) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="card">
                <h3>Top Products</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData['top'] as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= sanitize($row['name']) ?></td>
                                <td><?= $row['units_sold'] ?></td>
                                <td><?= formatCurrency($row['total_revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h3>Revenue by Category</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData['byCategory'] as $row): ?>
                            <tr>
                                <td><?= sanitize($row['category']) ?></td>
                                <td><?= formatCurrency($row['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h3>🔍 Most Searched Terms</h3>
                <?php if (empty($reportData['searched'])): ?>
                    <p class="empty-state">No search data yet.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Search Term</th>
                                <th>Searches</th>
                                <th>Last Searched</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['searched'] as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= sanitize($row['query_term']) ?></td>
                                    <td><?= $row['search_count'] ?></td>
                                    <td><?= date('d M Y', strtotime($row['last_searched'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>👁️ Most Viewed Products</h3>
                <?php if (empty($reportData['viewed'])): ?>
                    <p class="empty-state">No page view data yet.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Views</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['viewed'] as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><a
                                            href="<?= BASE_URL ?>/pages/product.php?id=<?= $row['product_id'] ?>"><?= sanitize($row['name']) ?></a>
                                    </td>
                                    <td><?= sanitize($row['category_name']) ?></td>
                                    <td><?= $row['view_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Articles Tab ── -->
    <?php elseif ($tab === 'articles'): ?>
        <div class="tab-panel-header">
            <a href="<?= BASE_URL ?>/admin/dashboard.php?tab=articles&action=new" class="btn btn-primary">+ New Article</a>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Views</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $a): ?>
                    <tr>
                        <td><a
                                href="<?= BASE_URL ?>/pages/knowledge.php?slug=<?= $a['slug'] ?>"><?= sanitize($a['title']) ?></a>
                        </td>
                        <td><?= ARTICLE_CATEGORIES[$a['category']] ?? $a['category'] ?></td>
                        <td><?= sanitize($a['author_name']) ?></td>
                        <td><span class="status-badge status-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
                        <td><?= $a['views'] ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="article_id" value="<?= $a['article_id'] ?>">
                                <input type="hidden" name="article_status"
                                    value="<?= $a['status'] === 'published' ? 'draft' : 'published' ?>">
                                <button name="toggle_article" class="btn btn-sm btn-outline">
                                    <?= $a['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                                </button>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this article?')">
                                <input type="hidden" name="article_id" value="<?= $a['article_id'] ?>">
                                <button name="delete_article" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── Reviews Tab ── -->
    <?php elseif ($tab === 'reviews'): ?>
        <?php if (empty($pendingReviews)): ?>
            <p class="empty-state">✅ No pending reviews.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reviewer</th>
                        <th>Target</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingReviews as $r): ?>
                        <tr>
                            <td><?= sanitize($r['reviewer']) ?></td>
                            <td><?= sanitize($r['product_name'] ?: $r['vendor_name']) ?></td>
                            <td><?= str_repeat('★', $r['rating']) ?></td>
                            <td><?= sanitize(truncateText($r['comment'] ?? '', 80)) ?></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="review_id" value="<?= $r['review_id'] ?>">
                                    <button name="moderate_review" value="1" type="submit" formaction="?tab=reviews"
                                        class="btn btn-sm btn-success"
                                        onclick="document.querySelector('[name=review_action]').value='approved'">✅ Approve</button>
                                    <input type="hidden" name="review_action" value="approved">
                                </form>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="review_id" value="<?= $r['review_id'] ?>">
                                    <input type="hidden" name="review_action" value="rejected">
                                    <button name="moderate_review" class="btn btn-sm btn-danger">❌ Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- ── Staff Tab ── -->
    <?php elseif ($tab === 'staff'): ?>
        <div class="card">
            <h3>Assign Task to Staff</h3>
            <form method="POST" class="task-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Staff Member</label>
                        <select name="assigned_to" required>
                            <option value="">Select staff...</option>
                            <?php foreach ($staffList as $s): ?>
                                <option value="<?= $s['user_id'] ?>"><?= sanitize($s['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority">
                            <?php foreach (TASK_PRIORITIES as $p): ?>
                                <option value="<?= $p ?>"><?= ucfirst($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Due Date</label>
                        <input type="date" name="due_date">
                    </div>
                </div>
                <div class="form-group">
                    <label>Task Title</label>
                    <input type="text" name="task_title" required placeholder="Task title...">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="task_desc" rows="3" placeholder="Task details..."></textarea>
                </div>
                <button type="submit" name="assign_task" class="btn btn-primary">Assign Task</button>
            </form>
        </div>
    <?php endif; ?>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>