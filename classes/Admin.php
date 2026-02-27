<?php
/**
 * Admin Class (extends User)
 * Handles everything an admin can do: viewing stats, managing users,
 * approving vendors, moderating reviews, and generating reports.
 */

require_once __DIR__ . '/User.php';

class Admin extends User
{

    // ── Dashboard Stats ───────────────────────────────────────

    /**
     * Gather all the key stats for the admin dashboard.
     * Returns a multidimensional array with user counts by role,
     * order totals, revenue, product count, and pending items.
     */
    public function getStats(): array
    {
        $stats = [];

        // Count users grouped by role and store as an associative array
        // This builds a multidimensional result like ['admin' => 1, 'vendor' => 5, ...]
        $stmt = $this->db->query(
            "SELECT role, COUNT(*) AS total FROM USER GROUP BY role"
        );
        $byRole = [];
        foreach ($stmt->fetchAll() as $row) {
            // Each row becomes a key value pair in the $byRole array
            $byRole[$row['role']] = (int) $row['total'];
        }
        $stats['users_by_role'] = $byRole;

        // Use array_sum() to add up all the role counts into one total
        $stats['total_users'] = array_sum($byRole);

        // Count all orders and how many are still pending
        $stats['total_orders'] = (int) $this->db->query("SELECT COUNT(*) FROM `ORDER`")->fetchColumn();
        $stats['pending_orders'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM `ORDER` WHERE status = 'pending'"
        )->fetchColumn();

        // Total revenue from all completed payments
        $stats['total_revenue'] = (float) $this->db->query(
            "SELECT COALESCE(SUM(amount),0) FROM PAYMENT WHERE status = 'completed'"
        )->fetchColumn();

        // Count active products
        $stats['total_products'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM PRODUCT WHERE is_active = 1"
        )->fetchColumn();

        // Count vendors waiting for approval
        $stats['pending_vendors'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM VENDOR WHERE is_approved = 0"
        )->fetchColumn();

        // Count reviews waiting for moderation
        $stats['pending_reviews'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM REVIEW WHERE status = 'pending'"
        )->fetchColumn();

        return $stats;
    }

    // ── User Management ───────────────────────────────────────

    /**
     * Get a list of users with optional filters for role and search term.
     * Results are paginated so we don't load everything at once.
     */
    public function getUsers(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        // If a role filter was provided, add it to the WHERE clause
        if (!empty($filters['role'])) {
            $where[] = 'role = ?';
            $params[] = $filters['role'];
        }

        // If there's a search term, look for it in both username and email
        if (!empty($filters['search'])) {
            $where[] = '(username LIKE ? OR email LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
        }

        // Build the final query with LIMIT and OFFSET for pagination
        $sql = 'SELECT * FROM USER WHERE ' . implode(' AND ', $where)
            . ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
        $params[] = $perPage;
        $params[] = ($page - 1) * $perPage;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Turn a user's account on or off. */
    public function setUserActive(int $userId, bool $active): bool
    {
        $stmt = $this->db->prepare('UPDATE USER SET is_active = ? WHERE user_id = ?');
        return $stmt->execute([(int) $active, $userId]);
    }

    /** Change what role a user has (admin, staff, vendor, or customer). */
    public function changeUserRole(int $userId, string $role): bool
    {
        // Only allow valid roles from our ROLES constant
        if (!in_array($role, ROLES))
            return false;
        $stmt = $this->db->prepare('UPDATE USER SET role = ? WHERE user_id = ?');
        return $stmt->execute([$role, $userId]);
    }

    // ── Vendor Management ─────────────────────────────────────

    /** Get all vendors that are still waiting to be approved. */
    public function getPendingVendors(): array
    {
        $stmt = $this->db->query(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name, u.phone
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             WHERE v.is_approved = 0 ORDER BY v.created_at ASC'
        );
        return $stmt->fetchAll();
    }

    /** Get every vendor, approved ones first. */
    public function getAllVendors(): array
    {
        $stmt = $this->db->query(
            'SELECT v.*, u.username, u.email, u.first_name, u.last_name
             FROM VENDOR v JOIN USER u ON v.user_id = u.user_id
             ORDER BY v.is_approved DESC, v.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    /** Approve or reject a vendor application. */
    public function setVendorApproval(int $vendorId, bool $approve): bool
    {
        $stmt = $this->db->prepare('UPDATE VENDOR SET is_approved = ? WHERE vendor_id = ?');
        return $stmt->execute([(int) $approve, $vendorId]);
    }

    // ── Reports ───────────────────────────────────────────────

    /**
     * Generate a sales report for a given date range.
     * Returns a 2D array where each row contains the date,
     * how many orders were placed, and the total revenue for that day.
     */
    public function generateSalesReport(string $startDate, string $endDate): array
    {
        $stmt = $this->db->prepare(
            "SELECT DATE(o.created_at) AS sale_date,
                    COUNT(DISTINCT o.order_id) AS order_count,
                    SUM(o.total_amount) AS revenue
             FROM `ORDER` o
             WHERE o.status = 'delivered'
               AND DATE(o.created_at) BETWEEN ? AND ?
             GROUP BY DATE(o.created_at)
             ORDER BY sale_date ASC"
        );
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }

    /** Get the top selling products ranked by how many units were sold. */
    public function getTopProducts(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.name, p.product_id,
                    SUM(oi.quantity) AS units_sold,
                    SUM(oi.subtotal) AS total_revenue
             FROM ORDER_ITEM oi
             JOIN PRODUCT p ON oi.product_id = p.product_id
             GROUP BY p.product_id
             ORDER BY units_sold DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /** Show how much revenue each product category has brought in. */
    public function getRevenueByCategory(): array
    {
        $stmt = $this->db->query(
            "SELECT c.name AS category, SUM(oi.subtotal) AS revenue
             FROM ORDER_ITEM oi
             JOIN PRODUCT p  ON oi.product_id  = p.product_id
             JOIN CATEGORY c ON p.category_id  = c.category_id
             GROUP BY c.category_id
             ORDER BY revenue DESC"
        );
        return $stmt->fetchAll();
    }

    // ── Article Management ────────────────────────────────────

    /** Get all articles along with the author's name for the admin view. */
    public function getAllArticles(): array
    {
        $stmt = $this->db->query(
            'SELECT a.*, u.username AS author_name
             FROM ARTICLE a JOIN USER u ON a.author_id = u.user_id
             ORDER BY a.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    /** Publish, unpublish, or change the status of an article. */
    public function setArticleStatus(int $articleId, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE ARTICLE SET status = ? WHERE article_id = ?');
        return $stmt->execute([$status, $articleId]);
    }

    /** Delete an article permanently from the database. */
    public function deleteArticle(int $articleId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ARTICLE WHERE article_id = ?');
        return $stmt->execute([$articleId]);
    }

    // ── Review Moderation ─────────────────────────────────────

    /** Get all reviews that are waiting to be approved or rejected. */
    public function getPendingReviews(): array
    {
        $stmt = $this->db->query(
            "SELECT r.*, u.username AS reviewer,
                    COALESCE(p.name,'') AS product_name,
                    COALESCE(v.business_name,'') AS vendor_name
             FROM REVIEW r
             JOIN USER u ON r.customer_id = u.user_id
             LEFT JOIN PRODUCT p ON r.product_id = p.product_id
             LEFT JOIN VENDOR v  ON r.vendor_id   = v.vendor_id
             WHERE r.status = 'pending'
             ORDER BY r.created_at ASC"
        );
        return $stmt->fetchAll();
    }

    /** Approve or reject a review. */
    public function moderateReview(int $reviewId, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE REVIEW SET status = ? WHERE review_id = ?");
        return $stmt->execute([$status, $reviewId]);
    }

    // ── Staff Tasks ───────────────────────────────────────────

    /** Create a new task and assign it to a staff member. */
    public function assignTask(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO STAFF_TASK (assigned_to, assigned_by, title, description, priority, due_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['assigned_to'],
            $data['assigned_by'],
            $data['title'],
            $data['description'] ?? null,
            $data['priority'] ?? 'medium',
            $data['due_date'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Get a list of all active staff members for the task assignment dropdown. */
    public function getStaffList(): array
    {
        $stmt = $this->db->query(
            "SELECT user_id, username, first_name, last_name FROM USER WHERE role = 'staff' AND is_active = 1"
        );
        return $stmt->fetchAll();
    }

    // ── Search and Page View Analytics ───────────────────────

    /** Get the most searched terms on the platform, ranked by frequency. */
    public function getMostSearched(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT query_term, COUNT(*) AS search_count,
                    MAX(created_at) AS last_searched
             FROM SEARCH_LOG
             GROUP BY query_term
             ORDER BY search_count DESC
             LIMIT ?'
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /** Get the most viewed product pages, ranked by view count. */
    public function getMostViewedProducts(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.product_id, p.name, p.slug, c.name AS category_name,
                    COUNT(pv.view_id) AS view_count
             FROM PAGE_VIEW pv
             JOIN PRODUCT p ON pv.product_id = p.product_id
             JOIN CATEGORY c ON p.category_id = c.category_id
             GROUP BY pv.product_id
             ORDER BY view_count DESC
             LIMIT ?'
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
