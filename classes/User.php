<?php
/**
 * Base User Class
 * This is the parent class that all user types (Admin, Staff, Vendor, Customer) inherit from.
 * It handles the core stuff like logging in, signing up, and managing profiles.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class User
{
    // These properties are shared by every user type
    protected int $userId;
    protected string $username;
    protected string $email;
    protected string $role;
    protected bool $isActive;

    // Database connection, used by all methods below
    protected PDO $db;

    // Constructor takes in the database connection so we can reuse it everywhere
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ── Authentication ────────────────────────────────────────

    /**
     * Try to log the user in with their email and password.
     * If the credentials are correct, we store their info in the session and return their data.
     * If something's wrong, we just return false.
     */
    public function login(string $email, string $password): array|false
    {
        // Look up the user by email, but only if their account is active
        $stmt = $this->db->prepare(
            'SELECT * FROM USER WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        // Check if the user exists and the password matches the stored hash
        if ($user && password_verify($password, $user['password_hash'])) {
            // Start a session if one isn't already running
            if (session_status() === PHP_SESSION_NONE)
                session_start();

            // Store the user's key details in the session so we know who's logged in
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            return $user;
        }
        return false;
    }

    /**
     * Log the user out by clearing and destroying the session.
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        // Wipe all session data and end the session
        session_unset();
        session_destroy();
    }

    /**
     * Hash a plain text password using bcrypt with a cost of 12.
     * This is a static method so we can call it without creating an object first.
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    // ── Profile ───────────────────────────────────────────────

    /**
     * Grab a single user's data by their ID.
     */
    public function getById(int $userId): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM USER WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    /**
     * Find a user by their email address.
     */
    public function getByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM USER WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /**
     * Get the full profile of whoever is currently logged in.
     * We check the session for the user_id and then look them up.
     */
    public function getProfile(): array|false
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId)
            return false;
        return $this->getById((int) $userId);
    }

    /**
     * Update the user's profile with the given data.
     * We only allow certain fields to be updated for safety.
     */
    public function updateProfile(int $userId, array $data): bool
    {
        // Only these fields can be changed through this method
        $allowed = ['first_name', 'last_name', 'phone', 'address', 'profile_image'];
        $fields = [];
        $values = [];

        // Loop through the allowed fields and pick out the ones that were submitted
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }

        // If nothing valid was submitted, there's nothing to update
        if (empty($fields))
            return false;

        // Build and run the UPDATE query with the user's ID at the end
        $values[] = $userId;
        $sql = 'UPDATE USER SET ' . implode(', ', $fields) . ' WHERE user_id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Change a user's password to a new one.
     * The new password gets hashed before being saved.
     */
    public function changePassword(int $userId, string $newPassword): bool
    {
        $stmt = $this->db->prepare('UPDATE USER SET password_hash = ? WHERE user_id = ?');
        return $stmt->execute([self::hashPassword($newPassword), $userId]);
    }

    // ── Registration ──────────────────────────────────────────

    /**
     * Register a brand new user.
     * We insert their details into the database and return the new user_id.
     * The role defaults to 'customer' if none is specified.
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

    /**
     * Check if a username or email is already taken.
     * Returns true if it exists, false if it's available.
     */
    public function exists(string $field, string $value): bool
    {
        // Only allow checking username or email to prevent misuse
        $allowed = ['username', 'email'];
        if (!in_array($field, $allowed))
            return false;
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM USER WHERE {$field} = ?");
        $stmt->execute([$value]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ── Preferences ───────────────────────────────────────────

    /**
     * Load all the user's saved preferences as a simple key => value array.
     * If some preferences haven't been set yet, we fill in sensible defaults.
     */
    public function getPreferences(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pref_key, pref_value FROM USER_PREFERENCES WHERE user_id = ?'
        );
        $stmt->execute([$userId]);

        // Build an associative array from the results
        $prefs = [];
        foreach ($stmt->fetchAll() as $row) {
            $prefs[$row['pref_key']] = $row['pref_value'];
        }

        // Default values for any preferences the user hasn't set yet
        $defaults = [
            'notify_email' => '1',
            'notify_sms' => '1',
            'notify_push' => '1',
            'theme' => 'light',
        ];

        // Merge defaults with whatever the user already has saved
        return array_merge($defaults, $prefs);
    }

    /**
     * Save multiple preferences for a user at once.
     * Uses INSERT with ON DUPLICATE KEY so it either creates or updates each preference.
     */
    public function savePreferences(int $userId, array $prefs): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO USER_PREFERENCES (user_id, pref_key, pref_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)'
        );
        // Loop through each preference and save it
        foreach ($prefs as $key => $value) {
            $stmt->execute([$userId, $key, $value]);
        }
    }
}
