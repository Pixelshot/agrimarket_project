<?php
/**
 * Vendor Panel Dashboard — AgriMarket Solutions (Page 12 of 13)
 * Tabs: Products | Bulk Upload | Orders | Subscription
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Vendor.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/Notification.php';

require_role('vendor');

$db = Database::getInstance();
$vendorObj = new Vendor($db);
$productObj = new Product($db);
$uid = current_user_id();
$vendor = $vendorObj->getVendorByUserId($uid);
$tab = sanitize($_GET['tab'] ?? 'products');

if (!$vendor) {
    setFlash('error', 'Vendor profile not found. Contact admin.');
    redirect(BASE_URL . '/pages/profile.php');
}

$vid = $vendor['vendor_id'];

// ── POST Handlers ──────────────────────────────────────────────

// Add/Edit Product
if (isset($_POST['save_product'])) {
    $pid = (int) ($_POST['product_id'] ?? 0);

    $data = [
        'vendor_id' => $vid,
        'category_id' => (int) $_POST['category_id'],
        'name' => sanitize($_POST['name']),
        'description' => sanitize($_POST['description'] ?? ''),
        'specifications' => sanitize($_POST['specifications'] ?? ''),
        'packaging' => sanitize($_POST['packaging'] ?? ''),
        'price' => (float) $_POST['price'],
        'stock_qty' => (int) $_POST['stock_qty'],
        'low_stock_threshold' => (int) ($_POST['low_stock_threshold'] ?? 10),
        'unit' => sanitize($_POST['unit'] ?? 'kg'),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'image' => '',
    ];

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $uploaded = uploadImage($_FILES['image'], 'products');
        if ($uploaded) {
            $data['image'] = $uploaded;
        }
    } elseif ($pid && !empty($_POST['existing_image'])) {
        $data['image'] = $_POST['existing_image'];
    }

    if ($pid) {
        $productObj->update($pid, $data);
        setFlash('success', 'Product updated.');
    } else {
        $productObj->create($data);
        setFlash('success', 'Product created.');
    }
    redirect(BASE_URL . '/vendor_panel/dashboard.php?tab=products');
}

// Delete Product
if (isset($_POST['delete_product'])) {
    $productObj->delete((int) $_POST['product_id']);
    setFlash('success', 'Product deleted.');
    redirect(BASE_URL . '/vendor_panel/dashboard.php?tab=products');
}

// Bulk CSV Upload
if (isset($_POST['bulk_upload']) && !empty($_FILES['csv_file']['name'])) {
    $csvPath = uploadImage($_FILES['csv_file'], 'csv');
    if ($csvPath) {
        $realPath = str_replace(BASE_URL, rtrim(__DIR__ . '/..', '/'), $csvPath);
        $result = $vendorObj->bulkUploadFromCSV($vid, $realPath);
        if ($result['success']) {
            setFlash('success', "Bulk upload: {$result['inserted']} products added, {$result['errors']} errors.");
        } else {
            setFlash('error', 'Upload failed: ' . $result['message']);
        }
    } else {
        setFlash('error', 'CSV upload failed.');
    }
    redirect(BASE_URL . '/vendor_panel/dashboard.php?tab=upload');
}

// Update order status (fulfillment from vendor side)
if (isset($_POST['update_order_status'])) {
    $orderObj = new Order($db);
    $orderObj->updateStatus((int) $_POST['order_id'], $_POST['order_status'], 'Updated by vendor', $uid);
    // Notify customer
    $notifObj = new Notification($db);
    $stmt = $db->prepare('SELECT customer_id FROM `ORDER` WHERE order_id = ?');
    $stmt->execute([(int) $_POST['order_id']]);
    $row = $stmt->fetch();
    if ($row) {
        $notifObj->create(
            $row['customer_id'],
            'order_update',
            'Order #' . (int) $_POST['order_id'] . ' Updated',
            'Your order status has been changed to: ' . ucfirst(str_replace('_', ' ', $_POST['order_status'])),
            BASE_URL . '/pages/orders.php'
        );
    }
    setFlash('success', 'Order status updated.');
    redirect(BASE_URL . '/vendor_panel/dashboard.php?tab=orders');
}

// Upgrade subscription
if (isset($_POST['upgrade_subscription'])) {
    $vendorObj->upgradeSubscription($vid, $_POST['new_tier']);
    setFlash('success', 'Subscription upgraded to ' . ucfirst($_POST['new_tier']) . '.');
    redirect(BASE_URL . '/vendor_panel/dashboard.php?tab=subscription');
}

// Load data
$products = $tab === 'products' ? $vendorObj->getProducts($vid) : [];
$orders = $tab === 'orders' ? $vendorObj->getOrders($vid) : [];
$stats = $vendorObj->getDashboardStats($vid);

// Load categories for product form
$categories = [];
$stmt = $db->query('SELECT category_id, name FROM CATEGORY ORDER BY parent_id, name');
$categories = $stmt->fetchAll();

// Edit product pre-load
$editProduct = null;
if (!empty($_GET['edit'])) {
    $editProduct = $productObj->getById((int) $_GET['edit']);
    if ($editProduct && $editProduct['vendor_id'] != $vid) {
        $editProduct = null; // security: only own products
    }
    $tab = 'products';
}

$pageTitle = 'Vendor Dashboard';
$extraCss = ['admin.css', 'vendor.css'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="vendor-section">
    <div class="vendor-header">
        <div>
            <?php if ($vendor['business_logo']): ?>
                <img src="<?= sanitize($vendor['business_logo']) ?>" alt="logo" class="vendor-logo-sm">
            <?php endif; ?>
            <h1><?= sanitize($vendor['business_name']) ?> — Vendor Panel</h1>
        </div>
        <div class="vendor-tier-badge tier-<?= $vendor['subscription_tier'] ?>">
            <?= ucfirst($vendor['subscription_tier']) ?> Plan
        </div>
    </div>

    <!-- Approval warning -->
    <?php if (!$vendor['is_approved']): ?>
        <div class="alert alert-warning"><span class="banner-icon">⚠</span><span class="banner-body">⏳ Your vendor account
                is pending admin approval. Products will be hidden until approved.</span></div>
    <?php endif; ?>

    <!-- Stats bar -->
    <div class="vendor-stats-bar">
        <div class="vstat"><strong><?= $stats['total_products'] ?></strong><span>Products</span></div>
        <div class="vstat"><strong><?= $stats['total_orders'] ?></strong><span>Orders</span></div>
        <div class="vstat"><strong><?= formatCurrency($stats['total_revenue']) ?></strong><span>Revenue</span></div>
        <div class="vstat"><strong><?= number_format($stats['avg_rating'], 1) ?> ★</strong><span>Rating</span></div>
    </div>

    <!-- Tab Nav -->
    <div class="tab-nav">
        <?php foreach ([
            'products' => '📦 Products',
            'upload' => '📤 Bulk Upload',
            'orders' => '🛒 Orders',
            'subscription' => '💳 Subscription'
        ] as $t => $label): ?>
            <a href="?tab=<?= $t ?>" class="tab-btn <?= $tab === $t ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <!-- ── Products Tab ── -->
    <?php if ($tab === 'products'): ?>

        <div class="tab-panel-header">
            <h3><?= $editProduct ? '✏️ Edit Product' : '+ Add Product' ?></h3>
        </div>

        <!-- Add / Edit Form -->
        <div class="card product-form-card <?= !$editProduct && empty($_GET['add']) ? 'collapsed' : '' ?>"
            id="product-form-card">
            <div class="card-toggle" onclick="toggleCard('product-form-card')">
                <?= $editProduct ? 'Edit: ' . sanitize($editProduct['name']) : '+ New Product' ?>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" class="product-form">
                    <?php if ($editProduct): ?>
                        <input type="hidden" name="product_id" value="<?= $editProduct['product_id'] ?>">
                        <input type="hidden" name="existing_image" value="<?= sanitize($editProduct['image']) ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="name" required value="<?= sanitize($editProduct['name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category_id" required>
                                <option value="">Select category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= ($editProduct['category_id'] ?? '') == $cat['category_id'] ? 'selected' : '' ?>>
                                        <?= sanitize($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Price (<?= CURRENCY_SYMBOL ?>) *</label>
                            <input type="number" name="price" step="0.01" min="0" required
                                value="<?= $editProduct['price'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Stock Qty *</label>
                            <input type="number" name="stock_qty" min="0" required
                                value="<?= $editProduct['stock_qty'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Unit</label>
                            <input type="text" name="unit" placeholder="kg / piece / litre"
                                value="<?= sanitize($editProduct['unit'] ?? 'kg') ?>">
                        </div>
                        <div class="form-group">
                            <label>Low Stock Alert At</label>
                            <input type="number" name="low_stock_threshold" min="0"
                                value="<?= $editProduct['low_stock_threshold'] ?? 10 ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3"><?= sanitize($editProduct['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Specifications</label>
                            <textarea name="specifications"
                                rows="2"><?= sanitize($editProduct['specifications'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Packaging</label>
                            <input type="text" name="packaging" placeholder="e.g. 25kg sack"
                                value="<?= sanitize($editProduct['packaging'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Image</label>
                            <?php if (!empty($editProduct['image'])): ?>
                                <img src="<?= sanitize($editProduct['image']) ?>" alt=""
                                    style="height:60px;display:block;margin-bottom:5px">
                            <?php endif; ?>
                            <input type="file" name="image" accept="image/*">
                        </div>
                        <div class="form-group" style="align-self:flex-end">
                            <label>
                                <input type="checkbox" name="is_active" value="1" <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?>>
                                Active / Visible
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="save_product" class="btn btn-primary">
                            <?= $editProduct ? 'Update Product' : 'Add Product' ?>
                        </button>
                        <?php if ($editProduct): ?>
                            <a href="<?= BASE_URL ?>/vendor_panel/dashboard.php?tab=products" class="btn btn-outline">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products List -->
        <table class="data-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No products yet. Add your first product above.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($products as $p): ?>
                    <tr class="<?= $p['stock_qty'] <= $p['low_stock_threshold'] ? 'low-stock-row' : '' ?>">
                        <td><?php if ($p['image']): ?><img src="<?= sanitize($p['image']) ?>" class="thumb-sm"><?php endif; ?>
                        </td>
                        <td><?= sanitize($p['name']) ?><?php if ($p['stock_qty'] <= $p['low_stock_threshold']): ?> <span
                                    class="badge badge-warning">Low Stock</span><?php endif; ?></td>
                        <td><?= sanitize($p['category_name'] ?? '') ?></td>
                        <td><?= formatCurrency($p['price']) ?>/<?= sanitize($p['unit']) ?></td>
                        <td><?= $p['stock_qty'] ?></td>
                        <td><span
                                class="status-badge status-<?= $p['is_active'] ? 'active' : 'inactive' ?>"><?= $p['is_active'] ? 'Active' : 'Draft' ?></span>
                        </td>
                        <td>
                            <a href="?tab=products&edit=<?= $p['product_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this product?')">
                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                <button name="delete_product" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── Bulk Upload Tab ── -->
    <?php elseif ($tab === 'upload'): ?>
        <div class="card">
            <h3>📤 Bulk Product Upload via CSV</h3>
            <p>Upload a CSV file with the following columns <strong>in order</strong>:</p>
            <code>name, price, category_id, description, specifications, packaging, stock_qty, unit</code>

            <div class="csv-example">
                <strong>Example:</strong>
                <pre>name,price,category_id,description,specifications,packaging,stock_qty,unit
        Maize Grain,2.50,3,Fresh maize from highland farms,Moisture: 13%,50kg bag,500,kg
        Free-Range Eggs,0.30,2,Farm fresh eggs,6 eggs/tray,6-egg tray,1200,piece</pre>
            </div>

            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="form-group">
                    <label>Select CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>
                <button type="submit" name="bulk_upload" class="btn btn-primary">Upload & Import</button>
            </form>

            <div class="info-box mt-3">
                <strong>Notes:</strong>
                <ul>
                    <li>First row must be the header row (it will be skipped).</li>
                    <li>category_id must match an existing category ID.</li>
                    <li>Products are added as <em>inactive</em> by default — activate them in the Products tab.</li>
                    <li>Maximum <?= MAX_UPLOAD_SIZE / 1024 / 1024 ?>MB file size.</li>
                </ul>
            </div>
        </div>

        <!-- ── Orders Tab ── -->
    <?php elseif ($tab === 'orders'): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">No orders yet.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['order_id'] ?></td>
                        <td><?= sanitize($o['customer_name'] ?? '') ?></td>
                        <td><?= formatCurrency($o['total_amount']) ?></td>
                        <td><span
                                class="status-badge status-<?= $o['status'] ?>"><?= ucfirst(str_replace('_', ' ', $o['status'])) ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                        <td>
                            <?php if (!in_array($o['status'], ['delivered', 'cancelled', 'refunded'])): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                    <select name="order_status">
                                        <?php foreach (ORDER_STATUSES as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>>
                                                <?= ucfirst(str_replace('_', ' ', $st)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button name="update_order_status" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ── Subscription Tab ── -->
    <?php elseif ($tab === 'subscription'): ?>
        <div class="card">
            <h3>Current Plan: <span
                    class="tier-badge tier-<?= $vendor['subscription_tier'] ?>"><?= ucfirst($vendor['subscription_tier']) ?></span>
            </h3>
            <?php if ($vendor['subscription_end']): ?>
                <p>Renews / expires: <strong><?= date('d M Y', strtotime($vendor['subscription_end'])) ?></strong></p>
            <?php endif; ?>
        </div>

        <div class="subscription-tiers">
            <?php foreach (SUBSCRIPTION_TIERS as $tier):
                $isCurrent = $tier['name'] === $vendor['subscription_tier'];
                ?>
                <div class="tier-card <?= $isCurrent ? 'tier-current' : '' ?>">
                    <div class="tier-header tier-<?= $tier['name'] ?>">
                        <h3><?= ucfirst($tier['name']) ?></h3>
                        <div class="tier-price"><?= formatCurrency($tier['price']) ?><small>/month</small></div>
                    </div>
                    <ul class="tier-features">
                        <?php foreach ($tier['features'] as $feature): ?>
                            <li>✓ <?= $feature ?></li>
                        <?php endforeach; ?>
                        <li>Max products:
                            <strong><?= $tier['max_products'] === -1 ? 'Unlimited' : $tier['max_products'] ?></strong>
                        </li>
                        <li>Commission: <strong><?= $tier['commission'] ?>%</strong></li>
                    </ul>
                    <?php if ($isCurrent): ?>
                        <button class="btn btn-outline" disabled>Current Plan</button>
                    <?php elseif ($tier['name'] !== 'basic'): ?>
                        <form method="POST">
                            <input type="hidden" name="new_tier" value="<?= $tier['name'] ?>">
                            <button name="upgrade_subscription" class="btn btn-primary"
                                onclick="return confirm('Upgrade to <?= ucfirst($tier['name']) ?> for <?= formatCurrency($tier['price']) ?>/month?')">
                                Upgrade →
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</section>

<script>
    function toggleCard(id) {
        const card = document.getElementById(id);
        card.classList.toggle('collapsed');
    }
    // Auto-open form if URL has ?add param
    <?php if (isset($_GET['add'])): ?>
        document.getElementById('product-form-card')?.classList.remove('collapsed');
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>