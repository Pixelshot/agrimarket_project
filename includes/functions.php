<?php
/**
 * Utility Functions
 * A collection of helper functions used across the whole app.
 * These handle common tasks like formatting text, uploading files, and managing sessions.
 */

require_once __DIR__ . '/../config/constants.php';

// ── String Helpers ───────────────────────────────────────────

/**
 * Turn any string into a clean URL slug.
 * For example "Fresh Milk!" becomes "fresh-milk".
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));              // make it lowercase and trim whitespace
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text); // remove special characters
    $text = preg_replace('/[\s-]+/', '-', $text);       // replace spaces and dashes with a single dash
    return trim($text, '-');
}

/**
 * Clean up user input so it's safe to display on the page.
 * Strips HTML tags and converts special characters to prevent XSS attacks.
 */
function sanitize(string $value): string
{
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format a number as currency with the RM symbol.
 * For example 29.5 becomes "RM29.50".
 */
function formatCurrency(float $amount, string $symbol = 'RM'): string
{
    return $symbol . number_format($amount, 2);
}

/**
 * Shorten a long piece of text and add "..." at the end.
 * Good for showing previews of descriptions without taking up too much space.
 */
function truncateText(string $text, int $length = 100): string
{
    $text = strip_tags($text);
    if (strlen($text) <= $length)
        return $text;
    return rtrim(substr($text, 0, $length)) . '…';
}

/**
 * Generate a unique reference string for orders and transactions.
 * Creates something like "TXN-20260227-A1B2C3".
 */
function generateRef(string $prefix = 'TXN'): string
{
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Convert a datetime string into a human readable "time ago" format.
 * For example "2 hours ago" or "3 days ago".
 */
function timeAgo(string $datetime): string
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    // Each key is the number of seconds in that time unit
    $units = [
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
    ];

    // Loop through each unit and find the first one that fits
    foreach ($units as $secs => $unit) {
        $count = (int) ($diff / $secs);
        if ($count >= 1) {
            return $count . ' ' . $unit . ($count > 1 ? 's' : '') . ' ago';
        }
    }
    return 'Just now';
}

// ── Flash Messages ───────────────────────────────────────────

/**
 * Store a one-time message in the session.
 * Used for showing success or error banners after a redirect.
 */
function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Grab the flash message from the session and then clear it.
 * Returns null if there's no message waiting.
 */
function getFlash(): ?array
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render the flash message as an HTML banner.
 * This gets called in the header so the message shows up at the top of the page.
 */
function renderFlash(): void
{
    $flash = getFlash();
    if ($flash) {
        $type = sanitize($flash['type']);
        $msg = sanitize($flash['message']);
        // Pick the right icon based on the message type
        $icons = ['success' => '✓', 'error' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
        $icon = $icons[$type] ?? '•';
        echo "<div class=\"alert alert-{$type}\" role=\"alert\">"
            . "<span class=\"banner-icon\">{$icon}</span>"
            . "<span class=\"banner-body\">{$msg}</span>"
            . "</div>";
    }
}

// ── Redirect ─────────────────────────────────────────────────

/** Send the user to a different page and stop running the current script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ── File and Directory Helpers ───────────────────────────────

/**
 * Upload an image file to the server.
 * It checks the file size and type, generates a unique filename,
 * and moves it to the right folder. Returns the URL path on success.
 */
function uploadImage(array $file, string $subdir = 'products'): string
{
    $uploadPath = UPLOAD_DIR . $subdir . '/';

    // Create the folder if it doesn't exist yet
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }

    // Make sure the file uploaded without errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error code: ' . $file['error']);
    }

    // Check the file isn't too big
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File exceeds maximum size of 5 MB.');
    }

    // Verify the file is actually an image by checking its MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        throw new RuntimeException('Invalid file type. Only JPEG, PNG, WebP, GIF allowed.');
    }

    // Generate a unique filename so we don't overwrite anything
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid($subdir . '_', true) . '.' . strtolower($ext);
    $dest = $uploadPath . $filename;

    // Move the temp file to its permanent location
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    return UPLOAD_URL . $subdir . '/' . $filename;
}

/**
 * Parse a CSV file and return the rows as a multidimensional array.
 * The first row is treated as column headers, so each row becomes
 * an associative array like ['name' => 'Corn', 'price' => '5.00'].
 */
function parseCSV(string $filePath): array
{
    $rows = [];

    // Make sure the file exists and we can read it
    if (!file_exists($filePath) || !is_readable($filePath)) {
        throw new RuntimeException('CSV file not found or not readable.');
    }
    $handle = fopen($filePath, 'r');
    if ($handle === false)
        throw new RuntimeException('Cannot open CSV file.');

    // Read the first row as column headers
    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new RuntimeException('Empty CSV file.');
    }
    $headers = array_map('trim', $headers);

    // Read the rest of the rows and combine each one with the headers
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) === count($headers)) {
            $rows[] = array_combine($headers, array_map('trim', $row));
        }
    }
    fclose($handle);
    return $rows;
}

// ── Pagination ───────────────────────────────────────────────

/**
 * Calculate pagination info based on the total number of items and current page.
 * Returns an array with everything we need: current page, total pages, offset, etc.
 */
function paginate(int $total, int $page, int $perPage): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));  // at least 1 page
    $currentPage = max(1, min($page, $totalPages));       // clamp to valid range
    $offset = ($currentPage - 1) * $perPage;         // how many rows to skip in the query
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
    ];
}

// ── Product Comparison Helpers ───────────────────────────────

/** Get the list of product IDs the user is currently comparing. */
function getCompareList(): array
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    return $_SESSION['compare'] ?? [];
}

/**
 * Add a product to the comparison list.
 * Returns false if the product is already in the list or the limit is reached.
 */
function addToCompare(int $productId): bool
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $list = $_SESSION['compare'] ?? [];
    if (in_array($productId, $list))
        return false;       // already in the list
    if (count($list) >= MAX_COMPARE_ITEMS)
        return false;  // hit the max limit
    $list[] = $productId;
    $_SESSION['compare'] = $list;
    return true;
}

/** Remove a product from the comparison list. */
function removeFromCompare(int $productId): void
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $_SESSION['compare'] = array_values(
        array_filter($_SESSION['compare'] ?? [], fn($id) => $id !== $productId)
    );
}

/** Clear the entire comparison list. */
function clearCompare(): void
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $_SESSION['compare'] = [];
}
