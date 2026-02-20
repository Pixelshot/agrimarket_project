<?php
/**
 * Article Class — AgriMarket Solutions (Knowledge Hub)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class Article {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /** Get published articles with optional filters */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 9): array {
        $where  = ["a.status = 'published'"];
        $params = [];

        if (!empty($filters['category'])) {
            $where[]  = 'a.category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['search'])) {
            $where[]  = '(a.title LIKE ? OR a.content LIKE ?)';
            $like     = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $offset   = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->db->prepare(
            'SELECT a.article_id, a.title, a.slug, a.category, a.image,
                    a.views, a.created_at, u.username AS author_name,
                    LEFT(a.content, 300) AS excerpt
             FROM ARTICLE a JOIN USER u ON a.author_id = u.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Count articles for pagination */
    public function count(array $filters = []): int {
        $where  = ["a.status = 'published'"];
        $params = [];
        if (!empty($filters['category'])) {
            $where[]  = 'a.category = ?';
            $params[] = $filters['category'];
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM ARTICLE a WHERE ' . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Get single article by slug */
    public function getBySlug(string $slug): array|false {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.username AS author_name
             FROM ARTICLE a JOIN USER u ON a.author_id = u.user_id
             WHERE a.slug = ? AND a.status = 'published'"
        );
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    /** Get article by ID (admin use — any status) */
    public function getById(int $articleId): array|false {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.username AS author_name
             FROM ARTICLE a JOIN USER u ON a.author_id = u.user_id
             WHERE a.article_id = ?'
        );
        $stmt->execute([$articleId]);
        return $stmt->fetch();
    }

    /** Create a new article */
    public function create(array $data): int {
        $slug = slugify($data['title']) . '-' . time();
        $stmt = $this->db->prepare(
            'INSERT INTO ARTICLE (author_id, title, slug, content, category, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['author_id'],
            trim($data['title']),
            $slug,
            $data['content'],
            $data['category'] ?? 'general',
            $data['image']    ?? null,
            $data['status']   ?? 'draft',
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Update an article */
    public function update(int $articleId, array $data): bool {
        $allowed = ['title', 'content', 'category', 'image', 'status'];
        $fields  = [];
        $values  = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $articleId;
        $stmt = $this->db->prepare('UPDATE ARTICLE SET ' . implode(', ', $fields) . ' WHERE article_id = ?');
        return $stmt->execute($values);
    }

    /** Delete an article */
    public function delete(int $articleId): bool {
        $stmt = $this->db->prepare('DELETE FROM ARTICLE WHERE article_id = ?');
        return $stmt->execute([$articleId]);
    }

    /** Increment view count */
    public function incrementViews(int $articleId): void {
        $this->db->prepare('UPDATE ARTICLE SET views = views + 1 WHERE article_id = ?')
                 ->execute([$articleId]);
    }

    /** Get related articles (same category, excluding current) */
    public function getRelated(int $articleId, string $category, int $limit = 3): array {
        $stmt = $this->db->prepare(
            "SELECT article_id, title, slug, image, created_at
             FROM ARTICLE
             WHERE category = ? AND article_id != ? AND status = 'published'
             ORDER BY created_at DESC LIMIT ?"
        );
        $stmt->execute([$category, $articleId, $limit]);
        return $stmt->fetchAll();
    }
}
