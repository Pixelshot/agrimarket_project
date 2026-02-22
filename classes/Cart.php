<?php
/**
 * Cart Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';

class Cart
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Add or increment a product in the cart */
    public function add(int $userId, int $productId, int $quantity = 1): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO CART (user_id, product_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
        );
        return $stmt->execute([$userId, $productId, $quantity]);
    }

    /** Set exact quantity for a cart item */
    public function update(int $userId, int $productId, int $quantity): bool
    {
        if ($quantity <= 0)
            return $this->remove($userId, $productId);
        $stmt = $this->db->prepare(
            'UPDATE CART SET quantity = ? WHERE user_id = ? AND product_id = ?'
        );
        return $stmt->execute([$quantity, $userId, $productId]);
    }

    /** Remove a single item from the cart */
    public function remove(int $userId, int $productId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM CART WHERE user_id = ? AND product_id = ?');
        return $stmt->execute([$userId, $productId]);
    }

    /** Clear the entire cart for a user */
    public function clear(int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM CART WHERE user_id = ?');
        return $stmt->execute([$userId]);
    }

    /** Get all cart items with product and vendor info */
    public function getItems(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.cart_id, c.quantity, c.added_at,
                    p.product_id, p.name, p.price, p.image, p.stock_qty, p.unit,
                    p.packaging, v.business_name AS vendor_name, v.vendor_id,
                    (c.quantity * p.price) AS line_total
             FROM CART c
             JOIN PRODUCT p ON c.product_id = p.product_id
             JOIN VENDOR v  ON p.vendor_id  = v.vendor_id
             WHERE c.user_id = ? AND p.is_active = 1
             ORDER BY c.added_at ASC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Calculate cart totals; returns subtotal, tax, shipping, total */
    public function getTotal(int $userId): array
    {
        $items = $this->getItems($userId);
        $subtotal = array_sum(array_column($items, 'line_total'));
        $tax = round($subtotal * TAX_RATE, 2);
        $shipping = ($subtotal >= FREE_SHIPPING_OVER || $subtotal === 0.0) ? 0.0 : SHIPPING_FEE;
        $total = $subtotal + $tax + $shipping;

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping' => $shipping,
            'total' => $total,
            'count' => count($items),  // distinct items, not total units
        ];
    }

    /** Check if cart has any items */
    public function isEmpty(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM CART WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() === 0;
    }
}
