<?php
/**
 * Review Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';

class Review {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /** Create a product or vendor review */
    public function create(array $data): int {
        $stmt = $this->db->prepare(
            'INSERT INTO REVIEW (review_type, product_id, vendor_id, customer_id, order_id, rating, comment)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['review_type'] ?? 'product',
            $data['product_id']  ?? null,
            $data['vendor_id']   ?? null,
            $data['customer_id'],
            $data['order_id'],
            (int)$data['rating'],
            $data['comment'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Get approved reviews for a product */
    public function getByProduct(int $productId, int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.username, u.profile_image
             FROM REVIEW r JOIN USER u ON r.customer_id = u.user_id
             WHERE r.product_id = ? AND r.review_type = 'product' AND r.status = 'approved'
             ORDER BY r.created_at DESC LIMIT ?"
        );
        $stmt->execute([$productId, $limit]);
        return $stmt->fetchAll();
    }

    /** Get approved reviews for a vendor */
    public function getByVendor(int $vendorId, int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.username, u.profile_image
             FROM REVIEW r JOIN USER u ON r.customer_id = u.user_id
             WHERE r.vendor_id = ? AND r.review_type = 'vendor' AND r.status = 'approved'
             ORDER BY r.created_at DESC LIMIT ?"
        );
        $stmt->execute([$vendorId, $limit]);
        return $stmt->fetchAll();
    }

    /** Get average rating for a product */
    public function getAverageRating(int $productId): float {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) FROM REVIEW
             WHERE product_id = ? AND review_type = 'product' AND status = 'approved'"
        );
        $stmt->execute([$productId]);
        return round((float)$stmt->fetchColumn(), 1);
    }

    /** Rating distribution (1-5 star counts) for a product */
    public function getRatingDistribution(int $productId): array {
        $dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $stmt = $this->db->prepare(
            "SELECT rating, COUNT(*) AS cnt FROM REVIEW
             WHERE product_id = ? AND review_type = 'product' AND status = 'approved'
             GROUP BY rating"
        );
        $stmt->execute([$productId]);
        foreach ($stmt->fetchAll() as $row) {
            $dist[(int)$row['rating']] = (int)$row['cnt'];
        }
        return $dist;
    }

    /** Moderate a review */
    public function moderate(int $reviewId, string $status): bool {
        $stmt = $this->db->prepare("UPDATE REVIEW SET status = ? WHERE review_id = ?");
        return $stmt->execute([$status, $reviewId]);
    }

    /** Check if a customer has already reviewed a product on an order */
    public function hasReviewed(int $customerId, int $productId, int $orderId): bool {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM REVIEW
             WHERE customer_id = ? AND product_id = ? AND order_id = ? AND review_type = 'product'"
        );
        $stmt->execute([$customerId, $productId, $orderId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
