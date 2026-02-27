<?php
/**
 * Customer Class (extends User)
 * This class inherits from User and adds customer-specific features
 * like viewing order history, reordering past orders, and checking
 * if they've purchased a product (for review eligibility).
 *
 * Since it extends User, it automatically gets access to login, register,
 * updateProfile, changePassword, and all other User methods.
 */

require_once __DIR__ . '/User.php';

class Customer extends User
{

    /**
     * Get a list of orders this customer has placed.
     * Results are paginated so we don't load everything at once.
     */
    public function getOrderHistory(int $customerId, int $page = 1, int $perPage = 10): array
    {
        // Calculate how many rows to skip based on the page number
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            'SELECT * FROM `ORDER` WHERE customer_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$customerId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    /** Count the total number of orders this customer has. Used for pagination math. */
    public function countOrders(int $customerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `ORDER` WHERE customer_id = ?');
        $stmt->execute([$customerId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get the full details of a single order including its items and tracking history.
     * We also verify the order belongs to this customer so people can't view others' orders.
     */
    public function getOrder(int $orderId, int $customerId): array|false
    {
        // First get the order itself, making sure it belongs to this customer
        $stmt = $this->db->prepare(
            'SELECT * FROM `ORDER` WHERE order_id = ? AND customer_id = ?'
        );
        $stmt->execute([$orderId, $customerId]);
        $order = $stmt->fetch();
        if (!$order)
            return false;

        // Then get all the items in this order with product and vendor info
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

        // Also get the tracking history so the customer can see order progress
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
     * Reorder: take all items from a previous order and add them back into the cart.
     * First we check that the order actually belongs to this customer,
     * then we loop through each item and insert it into the cart.
     * Returns how many items were added.
     */
    public function reorder(int $orderId, int $customerId): int
    {
        // Make sure this customer actually owns this order
        $stmt = $this->db->prepare(
            'SELECT order_id FROM `ORDER` WHERE order_id = ? AND customer_id = ?'
        );
        $stmt->execute([$orderId, $customerId]);
        if (!$stmt->fetch())
            return 0;

        // Get all the items from the original order
        $stmt = $this->db->prepare(
            'SELECT product_id, quantity FROM ORDER_ITEM WHERE order_id = ?'
        );
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        // Add each item to the cart (if it already exists, just increase the quantity)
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

    /**
     * Save a customer preference like their favorite category.
     * Stores it as a JSON blob in the address field for simplicity.
     */
    public function savePreference(int $customerId, string $key, string $value): bool
    {
        // Read the current address field which might already have preferences in it
        $stmt = $this->db->prepare('SELECT address FROM USER WHERE user_id = ?');
        $stmt->execute([$customerId]);
        $current = $stmt->fetchColumn();

        // If it looks like JSON, decode it. Otherwise start fresh.
        $prefs = [];
        if ($current && str_starts_with($current, '{')) {
            $prefs = json_decode($current, true) ?? [];
        }
        $prefs['preferences'][$key] = $value;

        // Save it back as JSON
        $stmt = $this->db->prepare('UPDATE USER SET address = ? WHERE user_id = ?');
        return $stmt->execute([json_encode($prefs), $customerId]);
    }

    /**
     * Check if this customer has bought a specific product before.
     * This is used to decide if they're eligible to leave a review.
     * Only counts orders that have been delivered.
     */
    public function hasPurchased(int $customerId, int $productId): array|false
    {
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
