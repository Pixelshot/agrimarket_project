<?php
/**
 * Product Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class Product
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Get all active products with optional filters */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = '(c.slug = ? OR pc.slug = ?)';
            $params[] = $filters['category'];
            $params[] = $filters['category'];
        }
        if (!empty($filters['vendor_id'])) {
            $where[] = 'p.vendor_id = ?';
            $params[] = (int) $filters['vendor_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($filters['min_price'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float) $filters['max_price'];
        }

        $orderBy = match ($filters['sort'] ?? '') {
            'price_asc' => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'newest' => 'p.created_at DESC',
            default => 'p.created_at DESC',
        };

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       v.business_name AS vendor_name,
                       COALESCE(AVG(r.rating),0) AS avg_rating,
                       COUNT(DISTINCT r.review_id) AS review_count
                FROM PRODUCT p
                JOIN CATEGORY c ON p.category_id = c.category_id
                LEFT JOIN CATEGORY pc ON c.parent_id = pc.category_id
                JOIN VENDOR v ON p.vendor_id = v.vendor_id AND v.is_approved = 1
                LEFT JOIN REVIEW r ON p.product_id = r.product_id AND r.status = 'approved'
                WHERE " . implode(' AND ', $where) . "
                GROUP BY p.product_id
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";

        $params[] = $perPage;
        $params[] = $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Count total products matching filters (for pagination) */
    public function count(array $filters = []): int
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = '(c.slug = ? OR pc.slug = ?)';
            $params[] = $filters['category'];
            $params[] = $filters['category'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($filters['min_price'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float) $filters['max_price'];
        }

        $sql = "SELECT COUNT(DISTINCT p.product_id)
                FROM PRODUCT p
                JOIN CATEGORY c ON p.category_id = c.category_id
                LEFT JOIN CATEGORY pc ON c.parent_id = pc.category_id
                JOIN VENDOR v ON p.vendor_id = v.vendor_id AND v.is_approved = 1
                WHERE " . implode(' AND ', $where);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Get a single product by ID */
    public function getById(int $productId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    v.business_name AS vendor_name, v.vendor_id,
                    v.rating_avg AS vendor_rating,
                    COALESCE(AVG(r.rating),0) AS avg_rating,
                    COUNT(DISTINCT r.review_id) AS review_count
             FROM PRODUCT p
             JOIN CATEGORY c ON p.category_id = c.category_id
             JOIN VENDOR v ON p.vendor_id = v.vendor_id
             LEFT JOIN REVIEW r ON p.product_id = r.product_id AND r.status = 'approved'
             WHERE p.product_id = ?
             GROUP BY p.product_id"
        );
        $stmt->execute([$productId]);
        return $stmt->fetch();
    }

    /** Get product by slug */
    public function getBySlug(string $slug): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, v.business_name AS vendor_name, v.vendor_id
             FROM PRODUCT p
             JOIN CATEGORY c ON p.category_id = c.category_id
             JOIN VENDOR v ON p.vendor_id = v.vendor_id
             WHERE p.slug = ?"
        );
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    /** Create a new product */
    public function create(array $data): int
    {
        $slug = slugify($data['name']) . '-' . time();
        $stmt = $this->db->prepare(
            'INSERT INTO PRODUCT (vendor_id, category_id, name, slug, description,
             specifications, packaging, price, stock_qty, low_stock_threshold, image, unit)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['vendor_id'],
            (int) $data['category_id'],
            trim($data['name']),
            $slug,
            $data['description'] ?? '',
            $data['specifications'] ?? '',
            $data['packaging'] ?? '',
            (float) $data['price'],
            (int) ($data['stock_qty'] ?? 0),
            (int) ($data['low_stock_threshold'] ?? LOW_STOCK_THRESHOLD),
            $data['image'] ?? null,
            $data['unit'] ?? 'kg',
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Update a product */
    public function update(int $productId, array $data): bool
    {
        $allowed = [
            'name',
            'description',
            'specifications',
            'packaging',
            'price',
            'stock_qty',
            'low_stock_threshold',
            'image',
            'unit',
            'category_id',
            'is_active'
        ];
        $fields = [];
        $values = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields))
            return false;
        $values[] = $productId;
        $stmt = $this->db->prepare('UPDATE PRODUCT SET ' . implode(', ', $fields) . ' WHERE product_id = ?');
        return $stmt->execute($values);
    }

    /** Soft-delete a product (sets is_active = 0 to preserve order history) */
    public function delete(int $productId): bool
    {
        $stmt = $this->db->prepare('UPDATE PRODUCT SET is_active = 0 WHERE product_id = ?');
        return $stmt->execute([$productId]);
    }

    /** Live search (for AJAX autocomplete) */
    public function search(string $query, int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.product_id, p.name, p.price, p.image, c.name AS category
             FROM PRODUCT p JOIN CATEGORY c ON p.category_id = c.category_id
             WHERE p.is_active = 1 AND p.name LIKE ?
             LIMIT ?"
        );
        $stmt->execute(['%' . $query . '%', $limit]);
        return $stmt->fetchAll();
    }

    /** Fetch multiple products by IDs (for comparison) */
    public function getByIds(array $ids): array
    {
        if (empty($ids))
            return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, v.business_name AS vendor_name,
                    COALESCE(AVG(r.rating),0) AS avg_rating
             FROM PRODUCT p
             JOIN CATEGORY c ON p.category_id = c.category_id
             JOIN VENDOR v ON p.vendor_id = v.vendor_id
             LEFT JOIN REVIEW r ON p.product_id = r.product_id AND r.status = 'approved'
             WHERE p.product_id IN ({$placeholders})
             GROUP BY p.product_id"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /** Get featured products for homepage */
    public function getFeatured(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, v.business_name AS vendor_name,
                    COALESCE(AVG(r.rating),0)        AS avg_rating,
                    COUNT(DISTINCT r.review_id)      AS review_count
             FROM PRODUCT p
             JOIN CATEGORY c ON p.category_id = c.category_id
             JOIN VENDOR v ON p.vendor_id = v.vendor_id AND v.is_approved = 1
             LEFT JOIN REVIEW r ON p.product_id = r.product_id AND r.status = 'approved'
             WHERE p.is_active = 1
             GROUP BY p.product_id
             ORDER BY avg_rating DESC, p.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /** Decrease stock after a purchase */
    public function decreaseStock(int $productId, int $qty): void
    {
        $this->db->prepare(
            'UPDATE PRODUCT SET stock_qty = GREATEST(0, stock_qty - ?) WHERE product_id = ?'
        )->execute([$qty, $productId]);
    }

    /** Check if stock is at or below threshold */
    public function isLowStock(int $productId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT stock_qty <= low_stock_threshold FROM PRODUCT WHERE product_id = ?'
        );
        $stmt->execute([$productId]);
        return (bool) $stmt->fetchColumn();
    }
}
