<?php
/**
 * Base User Class — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class User
{
    protected int $userId;
    protected string $username;
    protected string $email;
    protected string $role;
    protected bool $isActive;

    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ── Authentication ────────────────────────────────────────

    /**
     * Attempt login. Returns user array on success, false on failure.
     */
    public function login(string $email, string $password): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM USER WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Populate session
            if (session_status() === PHP_SESSION_NONE)
                session_start();
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            return $user;
        }
        return false;
    }

    /** Destroy session and log out */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        session_unset();
        session_destroy();
    }

    /** Hash a plain-text password */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    // ── Profile ───────────────────────────────────────────────

    /** Get a user by ID */
    public function getById(int $userId): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM USER WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    /** Get a user by email */
    public function getByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM USER WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /** Get full profile for the currently logged-in user */
    public function getProfile(): array|false
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId)
            return false;
        return $this->getById((int) $userId);
    }

    /** Update profile fields */
    public function updateProfile(int $userId, array $data): bool
    {
        $allowed = ['first_name', 'last_name', 'phone', 'address', 'profile_image'];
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

        $values[] = $userId;
        $sql = 'UPDATE USER SET ' . implode(', ', $fields) . ' WHERE user_id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /** Change a user's password */
    public function changePassword(int $userId, string $newPassword): bool
    {
        $stmt = $this->db->prepare('UPDATE USER SET password_hash = ? WHERE user_id = ?');
        return $stmt->execute([self::hashPassword($newPassword), $userId]);
    }

    // ── Registration ──────────────────────────────────────────

    /**
     * Register a new user (customer or vendor).
     * Returns the new user_id.
     */
    public function register(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO USER (username, email, password_hash, role, first_name, last_name, phone, address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['username']),
            strtolower(trim($data['email'])),
            self::hashPassword($data['password']),
            $data['role'] ?? 'customer',
            $data['first_name'] ?? null,
            $data['last_name'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Check if a username or email already exists */
    public function exists(string $field, string $value): bool
    {
        $allowed = ['username', 'email'];
        if (!in_array($field, $allowed))
            return false;
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM USER WHERE {$field} = ?");
        $stmt->execute([$value]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ── Preferences ───────────────────────────────────────────

    /** Get all preferences for a user as key => value array */
    public function getPreferences(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pref_key, pref_value FROM USER_PREFERENCES WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $prefs = [];
        foreach ($stmt->fetchAll() as $row) {
            $prefs[$row['pref_key']] = $row['pref_value'];
        }
        // Defaults for any missing keys
        $defaults = [
            'notify_email' => '1',
            'notify_sms' => '1',
            'notify_push' => '1',
            'theme' => 'light',
        ];
        return array_merge($defaults, $prefs);
    }

    /** Save (upsert) multiple preferences for a user */
    public function savePreferences(int $userId, array $prefs): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO USER_PREFERENCES (user_id, pref_key, pref_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)'
        );
        foreach ($prefs as $key => $value) {
            $stmt->execute([$userId, $key, $value]);
        }
    }
}
