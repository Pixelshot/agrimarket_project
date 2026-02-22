<?php
/**
 * NotificationService — AgriMarket Solutions
 * Mock Email / SMS / Push notification delivery.
 * All "sends" are logged to text files under uploads/logs/.
 * Demonstrates file I/O (fopen, fwrite, fclose) and directory creation.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

class NotificationService
{

    /** Base directory for all log files */
    private const LOG_DIR = __DIR__ . '/../uploads/logs/';

    // ── Ensure log directory exists ─────────────────────────

    private static function ensureLogDir(): void
    {
        if (!is_dir(self::LOG_DIR)) {
            mkdir(self::LOG_DIR, 0755, true);
        }
    }

    // ── Preference helpers ──────────────────────────────────

    /**
     * Check if a user has opted IN to a specific channel.
     * Returns true if no preference is stored (default = on).
     */
    private static function isChannelEnabled(PDO $db, int $userId, string $channel): bool
    {
        $key = 'notify_' . $channel;   // notify_email, notify_sms, notify_push
        $stmt = $db->prepare(
            'SELECT pref_value FROM USER_PREFERENCES
             WHERE user_id = ? AND pref_key = ?'
        );
        $stmt->execute([$userId, $key]);
        $val = $stmt->fetchColumn();
        // Default is enabled when no pref stored
        return ($val === false || $val === '1');
    }

    // ── Mock Email ──────────────────────────────────────────

    /**
     * Mock-send an email. Logs to uploads/logs/email_log.txt.
     * @return bool true if logged, false if user opted out
     */
    public static function sendEmail(PDO $db, int $userId, string $to, string $subject, string $body): bool
    {
        if (!self::isChannelEnabled($db, $userId, 'email')) {
            return false;
        }
        self::ensureLogDir();
        $timestamp = date('Y-m-d H:i:s');
        $entry = "========================================\n";
        $entry .= "[EMAIL] {$timestamp}\n";
        $entry .= "To:      {$to}\n";
        $entry .= "Subject: {$subject}\n";
        $entry .= "Body:    {$body}\n";
        $entry .= "========================================\n\n";

        $handle = fopen(self::LOG_DIR . 'email_log.txt', 'a');
        fwrite($handle, $entry);
        fclose($handle);
        return true;
    }

    // ── Mock SMS ────────────────────────────────────────────

    /**
     * Mock-send an SMS. Logs to uploads/logs/sms_log.txt.
     * @return bool true if logged, false if user opted out
     */
    public static function sendSMS(PDO $db, int $userId, string $phone, string $message): bool
    {
        if (!self::isChannelEnabled($db, $userId, 'sms')) {
            return false;
        }
        self::ensureLogDir();
        $timestamp = date('Y-m-d H:i:s');
        $entry = "========================================\n";
        $entry .= "[SMS] {$timestamp}\n";
        $entry .= "To:      {$phone}\n";
        $entry .= "Message: {$message}\n";
        $entry .= "========================================\n\n";

        $handle = fopen(self::LOG_DIR . 'sms_log.txt', 'a');
        fwrite($handle, $entry);
        fclose($handle);
        return true;
    }

    // ── Mock Push Notification ───────────────────────────────

    /**
     * Mock-send a push notification. Logs to uploads/logs/push_log.txt.
     * @return bool true if logged, false if user opted out
     */
    public static function sendPush(PDO $db, int $userId, string $title, string $message): bool
    {
        if (!self::isChannelEnabled($db, $userId, 'push')) {
            return false;
        }
        self::ensureLogDir();
        $timestamp = date('Y-m-d H:i:s');
        $entry = "========================================\n";
        $entry .= "[PUSH] {$timestamp}\n";
        $entry .= "UserID:  {$userId}\n";
        $entry .= "Title:   {$title}\n";
        $entry .= "Message: {$message}\n";
        $entry .= "========================================\n\n";

        $handle = fopen(self::LOG_DIR . 'push_log.txt', 'a');
        fwrite($handle, $entry);
        fclose($handle);
        return true;
    }

    // ── Dispatch all channels at once ────────────────────────

    /**
     * Attempt to send via all three channels for a given user.
     * Looks up the user's email and phone from the DB.
     */
    public static function dispatchAll(PDO $db, int $userId, string $title, string $message): array
    {
        // Fetch user contact info
        $stmt = $db->prepare('SELECT email, phone FROM USER WHERE user_id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user)
            return ['email' => false, 'sms' => false, 'push' => false];

        return [
            'email' => self::sendEmail($db, $userId, $user['email'], $title, $message),
            'sms' => ($user['phone']) ? self::sendSMS($db, $userId, $user['phone'], $message) : false,
            'push' => self::sendPush($db, $userId, $title, $message),
        ];
    }
}
