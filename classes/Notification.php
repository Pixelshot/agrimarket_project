<?php
/**
 * Notification Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/NotificationService.php';

class Notification
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Create a notification AND dispatch via mock email/SMS/push */
    public function create(int $userId, string $type, string $title, string $message, string $link = ''): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO NOTIFICATION (user_id, type, title, message, link)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $type, $title, $message, $link ?: null]);
        $notifId = (int) $this->db->lastInsertId();

        // Dispatch mock email / SMS / push
        NotificationService::dispatchAll($this->db, $userId, $title, $message);

        return $notifId;
    }

    /** Get paginated notifications for a user */
    public function getAll(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            'SELECT * FROM NOTIFICATION WHERE user_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$userId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    /** Get unread notifications for a user */
    public function getUnread(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM NOTIFICATION WHERE user_id = ? AND is_read = 0
             ORDER BY created_at DESC LIMIT 15'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Count unread notifications */
    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM NOTIFICATION WHERE user_id = ? AND is_read = 0'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Mark a specific notification as read */
    public function markRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE NOTIFICATION SET is_read = 1 WHERE notification_id = ? AND user_id = ?'
        );
        return $stmt->execute([$notificationId, $userId]);
    }

    /** Mark all notifications as read for a user */
    public function markAllRead(int $userId): bool
    {
        $stmt = $this->db->prepare('UPDATE NOTIFICATION SET is_read = 1 WHERE user_id = ?');
        return $stmt->execute([$userId]);
    }

    /** Delete a notification */
    public function delete(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM NOTIFICATION WHERE notification_id = ? AND user_id = ?'
        );
        return $stmt->execute([$notificationId, $userId]);
    }

    /** Send a low-stock notification to all vendors with low stock products */
    public function sendLowStockAlerts(): int
    {
        $stmt = $this->db->query(
            "SELECT p.product_id, p.name, p.stock_qty, p.low_stock_threshold,
                    v.vendor_id, v.user_id
             FROM PRODUCT p JOIN VENDOR v ON p.vendor_id = v.vendor_id
             WHERE p.stock_qty <= p.low_stock_threshold AND p.is_active = 1"
        );
        $products = $stmt->fetchAll();
        $sent = 0;
        foreach ($products as $product) {
            // Avoid duplicate notifications (check last 24 hours)
            $check = $this->db->prepare(
                "SELECT COUNT(*) FROM NOTIFICATION
                 WHERE user_id = ? AND type = 'low_stock'
                   AND message LIKE ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
            $check->execute([$product['user_id'], '%' . $product['name'] . '%']);
            if ((int) $check->fetchColumn() === 0) {
                $this->create(
                    $product['user_id'],
                    'low_stock',
                    'Low Stock Alert',
                    "Your product \"{$product['name']}\" has only {$product['stock_qty']} units left.",
                    BASE_URL . '/vendor_panel/dashboard.php?tab=products'
                );
                $sent++;
            }
        }
        return $sent;
    }

    /** Broadcast a promotional notification to all customers */
    public function sendPromotional(string $title, string $message, string $link = ''): int
    {
        $stmt = $this->db->query(
            "SELECT user_id FROM USER WHERE role = 'customer' AND is_active = 1"
        );
        $customers = $stmt->fetchAll();
        $sent = 0;
        $insertStmt = $this->db->prepare(
            "INSERT INTO NOTIFICATION (user_id, type, title, message, link)
             VALUES (?, 'promotional', ?, ?, ?)"
        );
        foreach ($customers as $customer) {
            $insertStmt->execute([$customer['user_id'], $title, $message, $link ?: null]);
            $sent++;
        }
        return $sent;
    }
}
