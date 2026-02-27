<?php
/**
 * Vendor Class (extends User)
 * This class inherits from User and adds all the vendor-specific stuff
 * like managing products, handling orders, subscriptions, and bulk CSV uploads.
 *
 * It shows OOP inheritance since Vendor gets all User methods (login, register, etc.)
 * plus its own methods on top.
 */

require_once __DIR__ . '/User.php';

class Vendor extends User
{

    /** Look up a vendor profile using their user_id. */
    public function getVendorByUserId(int $userId): array|false
    {
        // Join VENDOR and USER tables to get the full vendor info in one query
        $stmt = $this->db->prepare(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name, u.phone
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             WHERE v.user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    /** Look up a vendor profile using their vendor_id instead. */
    public function getVendorById(int $vendorId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name, u.phone
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             WHERE v.vendor_id = ?'
        );
        $stmt->execute([$vendorId]);
        return $stmt->fetch();
    }

    /** Create a new vendor profile after a user registers as a vendor. */
    public function createVendorProfile(int $userId, string $businessName, string $businessDesc = ''): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO VENDOR (user_id, business_name, business_desc) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $businessName, $businessDesc]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update the vendor's business profile.
     * Only allows changing specific fields like business name, description, logo, and bank info.
     */
    public function updateVendorProfile(int $vendorId, array $data): bool
    {
        // Whitelist of fields that can be updated
        $allowed = ['business_name', 'business_desc', 'business_logo', 'bank_account'];
        $fields = [];
        $values = [];

        // Only include fields that are in the submitted data
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        // Nothing to update if no valid fields were provided
        if (empty($fields))
            return false;

        $values[] = $vendorId;
        $stmt = $this->db->prepare('UPDATE VENDOR SET ' . implode(', ', $fields) . ' WHERE vendor_id = ?');
        return $stmt->execute($values);
    }

    /**
     * Get all products belonging to this vendor.
     * By default it hides soft-deleted products (is_active = 0).
     * You can also pass a search filter to find specific products.
     */
    public function getProducts(int $vendorId, array $filters = []): array
    {
        $where = ['p.vendor_id = ?'];
        $params = [$vendorId];

        // Check if we need to show active or inactive products
        if (isset($filters['is_active'])) {
            $where[] = 'p.is_active = ?';
            $params[] = (int) $filters['is_active'];
        } else {
            // Default to only showing active products
            $where[] = 'p.is_active = 1';
        }

        // If there's a search term, filter products by name
        if (!empty($filters['search'])) {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name FROM PRODUCT p
             JOIN CATEGORY c ON p.category_id = c.category_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get all orders that contain at least one product from this vendor.
     * Optionally filter by order status.
     */
    public function getOrders(int $vendorId, string $status = ''): array
    {
        $params = [$vendorId];
        $extra = '';

        // Add status filter if one was provided
        if ($status !== '') {
            $extra = " AND o.status = ?";
            $params[] = $status;
        }

        $stmt = $this->db->prepare(
            "SELECT DISTINCT o.order_id, o.customer_id, o.total_amount, o.status,
                    o.created_at, u.username AS customer_name,
                    SUM(oi.subtotal) AS vendor_subtotal
             FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             JOIN USER u ON o.customer_id = u.user_id
             WHERE oi.vendor_id = ? {$extra}
             GROUP BY o.order_id
             ORDER BY o.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Get the vendor's current subscription tier and its details. */
    public function getSubscription(int $vendorId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT v.subscription_tier, v.subscription_end, s.*
             FROM VENDOR v
             JOIN SUBSCRIPTION s ON s.tier = v.subscription_tier
             WHERE v.vendor_id = ?'
        );
        $stmt->execute([$vendorId]);
        return $stmt->fetch();
    }

    /** Upgrade the vendor's subscription tier and set it to expire in 1 month. */
    public function upgradeSubscription(int $vendorId, string $tier): bool
    {
        $endDate = date('Y-m-d', strtotime('+1 month'));
        $stmt = $this->db->prepare(
            'UPDATE VENDOR SET subscription_tier = ?, subscription_end = ? WHERE vendor_id = ?'
        );
        return $stmt->execute([$tier, $endDate, $vendorId]);
    }

    /** Recalculate and save the vendor's average rating from all approved reviews. */
    public function recalculateRating(int $vendorId): void
    {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) FROM REVIEW WHERE vendor_id = ? AND status = 'approved'"
        );
        $stmt->execute([$vendorId]);
        $avg = round((float) $stmt->fetchColumn(), 2);
        $this->db->prepare('UPDATE VENDOR SET rating_avg = ? WHERE vendor_id = ?')
            ->execute([$avg, $vendorId]);
    }

    /**
     * Bulk upload products from a CSV file.
     * Takes an array of rows (already parsed from CSV) and inserts them as products.
     * Each row needs at least: name, price, and category_id.
     * Returns how many were inserted and any errors that happened along the way.
     */
    public function bulkUploadFromCSV(array $rows, int $vendorId): array
    {
        $result = ['inserted' => 0, 'errors' => []];

        // Prepare the insert statement once and reuse it for each row
        $stmt = $this->db->prepare(
            'INSERT INTO PRODUCT (vendor_id, category_id, name, slug, description,
             specifications, packaging, price, stock_qty, unit)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        // Loop through each CSV row and try to insert it
        foreach ($rows as $i => $row) {
            // Make sure the required fields are present
            if (empty($row['name']) || empty($row['price']) || empty($row['category_id'])) {
                $result['errors'][] = "Row " . ($i + 2) . ": missing required fields (name, price, category_id).";
                continue;
            }

            // Create a unique slug from the product name
            $slug = slugify($row['name']) . '-' . time() . $i;

            try {
                $stmt->execute([
                    $vendorId,
                    (int) $row['category_id'],
                    trim($row['name']),
                    $slug,
                    $row['description'] ?? '',
                    $row['specifications'] ?? '',
                    $row['packaging'] ?? '',
                    (float) $row['price'],
                    (int) ($row['stock_qty'] ?? 0),
                    $row['unit'] ?? 'kg',
                ]);
                $result['inserted']++;
            } catch (PDOException $e) {
                $result['errors'][] = "Row " . ($i + 2) . ": " . $e->getMessage();
            }
        }
        return $result;
    }

    /** Get a summary of stats for the vendor's own dashboard. */
    public function getDashboardStats(int $vendorId): array
    {
        $stats = [];

        // Count the vendor's active products
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND is_active = 1');
        $stmt->execute([$vendorId]);
        $stats['total_products'] = (int) $stmt->fetchColumn();

        // Count products that are running low on stock
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND stock_qty <= low_stock_threshold AND is_active = 1');
        $stmt->execute([$vendorId]);
        $stats['low_stock'] = (int) $stmt->fetchColumn();

        // Count pending orders that include this vendor's products
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT o.order_id) FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             WHERE oi.vendor_id = ? AND o.status = 'pending'"
        );
        $stmt->execute([$vendorId]);
        $stats['pending_orders'] = (int) $stmt->fetchColumn();

        // Total revenue from completed payments for this vendor
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(p.amount),0) FROM PAYMENT p
             JOIN ORDER_ITEM oi ON p.order_id = oi.order_id
             WHERE oi.vendor_id = ? AND p.status = 'completed'"
        );
        $stmt->execute([$vendorId]);
        $stats['total_revenue'] = (float) $stmt->fetchColumn();

        // Total number of orders this vendor has ever been part of
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT o.order_id) FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             WHERE oi.vendor_id = ?"
        );
        $stmt->execute([$vendorId]);
        $stats['total_orders'] = (int) $stmt->fetchColumn();

        // The vendor's average rating
        $stmt = $this->db->prepare('SELECT COALESCE(rating_avg, 0) FROM VENDOR WHERE vendor_id = ?');
        $stmt->execute([$vendorId]);
        $stats['avg_rating'] = (float) $stmt->fetchColumn();

        return $stats;
    }
}
