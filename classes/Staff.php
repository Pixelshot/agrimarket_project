<?php
/**
 * Staff Class — extends User
 * AgriMarket Solutions
 */

require_once __DIR__ . '/User.php';

class Staff extends User {

    /** Get all tasks assigned to this staff member */
    public function getTasks(int $staffId, array $filters = []): array {
        $where  = ['assigned_to = ?'];
        $params = [$staffId];

        if (!empty($filters['status'])) {
            $where[]  = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['priority'])) {
            $where[]  = 'priority = ?';
            $params[] = $filters['priority'];
        }

        $sql  = 'SELECT t.*, u.username AS assigned_by_name
                 FROM STAFF_TASK t JOIN USER u ON t.assigned_by = u.user_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY
                 FIELD(priority,"urgent","high","medium","low"), due_date ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Get a single task by ID */
    public function getTaskById(int $taskId): array|false {
        $stmt = $this->db->prepare('SELECT * FROM STAFF_TASK WHERE task_id = ?');
        $stmt->execute([$taskId]);
        return $stmt->fetch();
    }

    /** Update the status of a task */
    public function updateTaskStatus(int $taskId, string $status): bool {
        $completedAt = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare(
            'UPDATE STAFF_TASK SET status = ?, completed_at = ? WHERE task_id = ?'
        );
        return $stmt->execute([$status, $completedAt, $taskId]);
    }

    /** Update task notes / description */
    public function updateTaskNotes(int $taskId, string $description): bool {
        $stmt = $this->db->prepare('UPDATE STAFF_TASK SET description = ? WHERE task_id = ?');
        return $stmt->execute([$description, $taskId]);
    }

    /** Performance summary for a staff member */
    public function getPerformance(int $staffId): array {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(status = 'completed') AS completed,
                SUM(status = 'pending')   AS pending,
                SUM(status = 'in_progress') AS in_progress,
                SUM(status = 'cancelled') AS cancelled,
                SUM(status = 'completed' AND (due_date IS NULL OR completed_at <= due_date)) AS on_time
             FROM STAFF_TASK WHERE assigned_to = ?"
        );
        $stmt->execute([$staffId]);
        $row = $stmt->fetch();

        // Derived metrics
        $row['completion_rate'] = $row['total'] > 0
            ? round(($row['completed'] / $row['total']) * 100, 1)
            : 0;
        $row['on_time_rate'] = $row['completed'] > 0
            ? round(($row['on_time'] / $row['completed']) * 100, 1)
            : 0;
        return $row;
    }

    /** Moderate a review (approve/reject) — staff can also moderate */
    public function moderateReview(int $reviewId, string $status): bool {
        $stmt = $this->db->prepare("UPDATE REVIEW SET status = ? WHERE review_id = ?");
        return $stmt->execute([$status, $reviewId]);
    }

    /** Get pending reviews for moderation */
    public function getPendingReviews(): array {
        $stmt = $this->db->query(
            "SELECT r.*, u.username AS reviewer,
                    COALESCE(p.name,'') AS product_name
             FROM REVIEW r
             JOIN USER u ON r.customer_id = u.user_id
             LEFT JOIN PRODUCT p ON r.product_id = p.product_id
             WHERE r.status = 'pending' ORDER BY r.created_at ASC"
        );
        return $stmt->fetchAll();
    }
}
