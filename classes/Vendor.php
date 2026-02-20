<?php
/**
 * Vendor Class — extends User
 * AgriMarket Solutions
 */

require_once __DIR__ . '/User.php';

class Vendor extends User {

    /** Get the vendor profile by user_id */
    public function getVendorByUserId(int $userId): array|false {
        $stmt = $this->db->prepare(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name, u.phone
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             WHERE v.user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    /** Get vendor by vendor_id */
    public function getVendorById(int $vendorId): array|false {
        $stmt = $this->db->prepare(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name, u.phone
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             WHERE v.vendor_id = ?'
        );
        $stmt->execute([$vendorId]);
        return $stmt->fetch();
    }

    /** Create vendor profile after user registration */
    public function createVendorProfile(int $userId, string $businessName, string $businessDesc = ''): int {
        $stmt = $this->db->prepare(
            'INSERT INTO VENDOR (user_id, business_name, business_desc) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $businessName, $businessDesc]);
        return (int)$this->db->lastInsertId();
    }

    /** Update vendor business profile */
    public function updateVendorProfile(int $vendorId, array $data): bool {
        $allowed = ['business_name', 'business_desc', 'business_logo', 'bank_account'];
        $fields  = [];
        $values  = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $vendorId;
        $stmt = $this->db->prepare('UPDATE VENDOR SET ' . implode(', ', $fields) . ' WHERE vendor_id = ?');
        return $stmt->execute($values);
    }

    /** Get vendor's products */
    public function getProducts(int $vendorId, array $filters = []): array {
        $where  = ['vendor_id = ?'];
        $params = [$vendorId];

        if (isset($filters['is_active'])) {
            $where[]  = 'is_active = ?';
            $params[] = (int)$filters['is_active'];
        }
        if (!empty($filters['search'])) {
            $where[]  = 'name LIKE ?';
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

    /** Get vendor orders (orders containing at least one of their products) */
    public function getOrders(int $vendorId, string $status = ''): array {
        $params = [$vendorId];
        $extra  = '';
        if ($status !== '') {
            $extra    = " AND o.status = ?";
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

    /** Get the vendor's subscription tier details */
    public function getSubscription(int $vendorId): array|false {
        $stmt = $this->db->prepare(
            'SELECT v.subscription_tier, v.subscription_end, s.*
             FROM VENDOR v
             JOIN SUBSCRIPTION s ON s.tier = v.subscription_tier
             WHERE v.vendor_id = ?'
        );
        $stmt->execute([$vendorId]);
        return $stmt->fetch();
    }

    /** Upgrade subscription tier */
    public function upgradeSubscription(int $vendorId, string $tier): bool {
        $endDate = date('Y-m-d', strtotime('+1 month'));
        $stmt = $this->db->prepare(
            'UPDATE VENDOR SET subscription_tier = ?, subscription_end = ? WHERE vendor_id = ?'
        );
        return $stmt->execute([$tier, $endDate, $vendorId]);
    }

    /** Recalculate and update vendor's average rating */
    public function recalculateRating(int $vendorId): void {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) FROM REVIEW WHERE vendor_id = ? AND status = 'approved'"
        );
        $stmt->execute([$vendorId]);
        $avg = round((float)$stmt->fetchColumn(), 2);
        $this->db->prepare('UPDATE VENDOR SET rating_avg = ? WHERE vendor_id = ?')
                 ->execute([$avg, $vendorId]);
    }

    /**
     * Bulk insert products from a parsed CSV rows array.
     * Each row must have: name, description, price, stock_qty, category_id, packaging, unit
     * Returns array with 'inserted' count and 'errors' array.
     */
    public function bulkUploadFromCSV(array $rows, int $vendorId): array {
        $result = ['inserted' => 0, 'errors' => []];

        $stmt = $this->db->prepare(
            'INSERT INTO PRODUCT (vendor_id, category_id, name, slug, description,
             specifications, packaging, price, stock_qty, unit)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($rows as $i => $row) {
            // Validate required fields
            if (empty($row['name']) || empty($row['price']) || empty($row['category_id'])) {
                $result['errors'][] = "Row " . ($i + 2) . ": missing required fields (name, price, category_id).";
                continue;
            }

            // Generate unique slug
            $slug = slugify($row['name']) . '-' . time() . $i;

            try {
                $stmt->execute([
                    $vendorId,
                    (int)$row['category_id'],
                    trim($row['name']),
                    $slug,
                    $row['description']    ?? '',
                    $row['specifications'] ?? '',
                    $row['packaging']      ?? '',
                    (float)$row['price'],
                    (int)($row['stock_qty'] ?? 0),
                    $row['unit'] ?? 'kg',
                ]);
                $result['inserted']++;
            } catch (PDOException $e) {
                $result['errors'][] = "Row " . ($i + 2) . ": " . $e->getMessage();
            }
        }
        return $result;
    }

    /** Dashboard stats for the vendor */
    public function getDashboardStats(int $vendorId): array {
        $stats = [];
        $stats['total_products'] = (int)$this->db->prepare(
            'SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND is_active = 1'
        )->execute([$vendorId]) ? $this->db->prepare(
            'SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND is_active = 1'
        )->execute([$vendorId]) && false : 0;

        // Simplified single queries
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND is_active = 1');
        $stmt->execute([$vendorId]);
        $stats['total_products'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM PRODUCT WHERE vendor_id = ? AND stock_qty <= low_stock_threshold AND is_active = 1');
        $stmt->execute([$vendorId]);
        $stats['low_stock'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT o.order_id) FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             WHERE oi.vendor_id = ? AND o.status = 'pending'"
        );
        $stmt->execute([$vendorId]);
        $stats['pending_orders'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(p.amount),0) FROM PAYMENT p
             JOIN ORDER_ITEM oi ON p.order_id = oi.order_id
             WHERE oi.vendor_id = ? AND p.status = 'completed'"
        );
        $stmt->execute([$vendorId]);
        $stats['total_revenue'] = (float)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT o.order_id) FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             WHERE oi.vendor_id = ?"
        );
        $stmt->execute([$vendorId]);
        $stats['total_orders'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare('SELECT COALESCE(rating_avg, 0) FROM VENDOR WHERE vendor_id = ?');
        $stmt->execute([$vendorId]);
        $stats['avg_rating'] = (float)$stmt->fetchColumn();

        return $stats;
    }
}
