<?php
/**
 * Customer Class — extends User
 * AgriMarket Solutions
 */

require_once __DIR__ . '/User.php';

class Customer extends User {

    /** Get this customer's order history */
    public function getOrderHistory(int $customerId, int $page = 1, int $perPage = 10): array {
        $offset = ($page - 1) * $perPage;
        $stmt   = $this->db->prepare(
            'SELECT * FROM `ORDER` WHERE customer_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$customerId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    /** Count total orders for pagination */
    public function countOrders(int $customerId): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `ORDER` WHERE customer_id = ?');
        $stmt->execute([$customerId]);
        return (int)$stmt->fetchColumn();
    }

    /** Get a single order with its items */
    public function getOrder(int $orderId, int $customerId): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM `ORDER` WHERE order_id = ? AND customer_id = ?'
        );
        $stmt->execute([$orderId, $customerId]);
        $order = $stmt->fetch();
        if (!$order) return false;

        $stmt = $this->db->prepare(
            'SELECT oi.*, p.name AS product_name, p.image AS product_image,
                    v.business_name AS vendor_name
             FROM ORDER_ITEM oi
             JOIN PRODUCT p ON oi.product_id = p.product_id
             JOIN VENDOR v  ON oi.vendor_id  = v.vendor_id
             WHERE oi.order_id = ?'
        );
        $stmt->execute([$orderId]);
        $order['items'] = $stmt->fetchAll();

        // Tracking history
        $stmt = $this->db->prepare(
            'SELECT ot.*, u.username AS updated_by_name
             FROM ORDER_TRACKING ot JOIN USER u ON ot.updated_by = u.user_id
             WHERE ot.order_id = ? ORDER BY ot.created_at ASC'
        );
        $stmt->execute([$orderId]);
        $order['tracking'] = $stmt->fetchAll();

        return $order;
    }

    /**
     * Reorder: add items from a previous order back into the cart.
     * Returns the number of items added.
     */
    public function reorder(int $orderId, int $customerId): int {
        // Verify ownership
        $stmt = $this->db->prepare(
            'SELECT order_id FROM `ORDER` WHERE order_id = ? AND customer_id = ?'
        );
        $stmt->execute([$orderId, $customerId]);
        if (!$stmt->fetch()) return 0;

        $stmt = $this->db->prepare(
            'SELECT product_id, quantity FROM ORDER_ITEM WHERE order_id = ?'
        );
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        $added = 0;
        $insertStmt = $this->db->prepare(
            'INSERT INTO CART (user_id, product_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
        );
        foreach ($items as $item) {
            $insertStmt->execute([$customerId, $item['product_id'], $item['quantity']]);
            $added++;
        }
        return $added;
    }

    /** Save a customer preference (e.g. preferred category) */
    public function savePreference(int $customerId, string $key, string $value): bool {
        // Store as address field extension — using a simple JSON blob in address
        // (or in a real app you'd have a PREFERENCES table)
        $stmt = $this->db->prepare('SELECT address FROM USER WHERE user_id = ?');
        $stmt->execute([$customerId]);
        $current = $stmt->fetchColumn();

        $prefs = [];
        if ($current && str_starts_with($current, '{')) {
            $prefs = json_decode($current, true) ?? [];
        }
        $prefs['preferences'][$key] = $value;

        $stmt = $this->db->prepare('UPDATE USER SET address = ? WHERE user_id = ?');
        return $stmt->execute([json_encode($prefs), $customerId]);
    }

    /** Check if a customer has purchased a specific product (for review eligibility) */
    public function hasPurchased(int $customerId, int $productId): array|false {
        $stmt = $this->db->prepare(
            "SELECT o.order_id FROM ORDER_ITEM oi
             JOIN `ORDER` o ON oi.order_id = o.order_id
             WHERE o.customer_id = ? AND oi.product_id = ? AND o.status = 'delivered'
             LIMIT 1"
        );
        $stmt->execute([$customerId, $productId]);
        return $stmt->fetch();
    }
}
