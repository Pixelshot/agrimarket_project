<?php
/**
 * Payment Class — AgriMarket Solutions
 * All payments are mock-simulated.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class Payment {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /** Create a payment record (initially pending) */
    public function create(int $orderId, string $method, float $amount): int {
        $stmt = $this->db->prepare(
            'INSERT INTO PAYMENT (order_id, method, amount, status)
             VALUES (?, ?, ?, "pending")'
        );
        $stmt->execute([$orderId, $method, $amount]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Mock-process a payment.
     * Simulates success for all methods except 'failed_test'.
     * Returns true on simulated success.
     */
    public function mockProcess(int $paymentId, string $method): bool {
        // Simulate a 95% success rate
        $success = ($method !== 'failed_test') && (rand(1, 100) <= 95);

        $status = $success ? 'completed' : 'failed';
        $ref    = $success ? generateRef('AGM') : null;
        $paidAt = $success ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare(
            'UPDATE PAYMENT SET status = ?, transaction_ref = ?, paid_at = ?
             WHERE payment_id = ?'
        );
        $stmt->execute([$status, $ref, $paidAt, $paymentId]);
        return $success;
    }

    /** Get payment record for an order */
    public function getByOrderId(int $orderId): array|false {
        $stmt = $this->db->prepare('SELECT * FROM PAYMENT WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetch();
    }

    /** Update payment status manually */
    public function updateStatus(int $paymentId, string $status): bool {
        $stmt = $this->db->prepare('UPDATE PAYMENT SET status = ? WHERE payment_id = ?');
        return $stmt->execute([$status, $paymentId]);
    }

    /** Process a refund (mock) */
    public function refund(int $paymentId): bool {
        $stmt = $this->db->prepare(
            "UPDATE PAYMENT SET status = 'refunded', paid_at = NULL WHERE payment_id = ?"
        );
        return $stmt->execute([$paymentId]);
    }
}
