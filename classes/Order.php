<?php
/**
 * Order Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';

class Order
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Create a new order from cart contents.
     * Returns the new order_id.
     */
    public function create(int $customerId, array $cartItems, float $total, string $shippingAddr, string $notes = ''): int
    {
        $this->db->beginTransaction();
        try {
            // Insert order
            $stmt = $this->db->prepare(
                'INSERT INTO `ORDER` (customer_id, total_amount, shipping_addr, notes)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$customerId, $total, $shippingAddr, $notes]);
            $orderId = (int) $this->db->lastInsertId();

            // Insert order items
            $itemStmt = $this->db->prepare(
                'INSERT INTO ORDER_ITEM (order_id, product_id, vendor_id, quantity, unit_price, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['vendor_id'],
                    $item['quantity'],
                    $item['price'],
                    $item['line_total'],
                ]);
            }

            // Insert initial tracking entry
            $this->addTracking($orderId, 'pending', 'Order placed', $customerId);

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Update order status and log the change */
    public function updateStatus(int $orderId, string $status, string $note = '', int $updatedBy = 0): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE `ORDER` SET status = ? WHERE order_id = ?"
        );
        $ok = $stmt->execute([$status, $orderId]);
        if ($ok) {
            try {
                $this->addTracking($orderId, $status, $note, $updatedBy);
            } catch (Throwable $e) {
                // Tracking failure should not roll back the status update
            }
        }
        return $ok;
    }

    /** Add a tracking entry */
    private function addTracking(int $orderId, string $status, string $note, int $updatedBy): void
    {
        $this->db->prepare(
            'INSERT INTO ORDER_TRACKING (order_id, status, note, updated_by)
             VALUES (?, ?, ?, ?)'
        )->execute([$orderId, $status, $note, $updatedBy]);
    }

    /** Get a single order by ID */
    public function getById(int $orderId): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM `ORDER` WHERE order_id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order)
            return false;

        // Items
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

        // Tracking
        $stmt = $this->db->prepare(
            'SELECT ot.*, u.username AS updated_by_name
             FROM ORDER_TRACKING ot JOIN USER u ON ot.updated_by = u.user_id
             WHERE ot.order_id = ? ORDER BY ot.created_at ASC'
        );
        $stmt->execute([$orderId]);
        $order['tracking'] = $stmt->fetchAll();

        return $order;
    }

    /** Get orders by customer */
    public function getByCustomer(int $customerId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            'SELECT o.*, p.status AS payment_status, p.method AS payment_method
             FROM `ORDER` o
             LEFT JOIN PAYMENT p ON o.order_id = p.order_id
             WHERE o.customer_id = ?
             ORDER BY o.created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$customerId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    /** Get orders for a vendor */
    public function getByVendor(int $vendorId, string $status = ''): array
    {
        $params = [$vendorId];
        $extra = '';
        if ($status !== '') {
            $extra = " AND o.status = ?";
            $params[] = $status;
        }
        $stmt = $this->db->prepare(
            "SELECT DISTINCT o.order_id, o.customer_id, o.total_amount, o.status, o.created_at,
                    u.username AS customer_name, SUM(oi.subtotal) AS vendor_subtotal
             FROM `ORDER` o
             JOIN ORDER_ITEM oi ON o.order_id = oi.order_id
             JOIN USER u ON o.customer_id = u.user_id
             WHERE oi.vendor_id = ? {$extra}
             GROUP BY o.order_id ORDER BY o.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Cancel an order — verifies ownership and that it is still cancellable */
    public function cancel(int $orderId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT status FROM `ORDER` WHERE order_id = ? AND customer_id = ?"
        );
        $stmt->execute([$orderId, $userId]);
        $current = $stmt->fetchColumn();
        if (!$current || !in_array($current, ['pending', 'processing']))
            return false;
        return $this->updateStatus($orderId, 'cancelled', 'Cancelled by customer', $userId);
    }

    public function getItems(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.*, p.name AS product_name, p.image
             FROM ORDER_ITEM oi
             JOIN PRODUCT p ON oi.product_id = p.product_id
             WHERE oi.order_id = ?"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function getTracking(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ot.*, u.username AS updated_by_name
             FROM ORDER_TRACKING ot
             JOIN USER u ON ot.updated_by = u.user_id
             WHERE ot.order_id = ?
             ORDER BY ot.created_at ASC"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
