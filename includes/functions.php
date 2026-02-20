<?php
/**
 * Utility Functions — AgriMarket Solutions
 */

require_once __DIR__ . '/../config/constants.php';

// ── String Helpers ───────────────────────────────────────────

/** Convert a string to a URL-friendly slug */
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

/** Strip tags and trim a string for safe output */
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/** Format a number as currency */
function formatCurrency(float $amount, string $symbol = 'RM'): string {
    return $symbol . number_format($amount, 2);
}

/** Truncate text to a given length, appending ellipsis */
function truncateText(string $text, int $length = 100): string {
    $text = strip_tags($text);
    if (strlen($text) <= $length) return $text;
    return rtrim(substr($text, 0, $length)) . '…';
}

/** Generate a unique order/transaction reference string */
function generateRef(string $prefix = 'TXN'): string {
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/** Convert a datetime string to a human-readable relative time */
function timeAgo(string $datetime): string {
    $time  = strtotime($datetime);
    $diff  = time() - $time;
    $units = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
    ];
    foreach ($units as $secs => $unit) {
        $count = (int)($diff / $secs);
        if ($count >= 1) {
            return $count . ' ' . $unit . ($count > 1 ? 's' : '') . ' ago';
        }
    }
    return 'Just now';
}

// ── Flash Messages ───────────────────────────────────────────

/** Store a flash message in the session */
function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Retrieve and clear the flash message */
function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Render the flash message HTML (called in header/template) */
function renderFlash(): void {
    $flash = getFlash();
    if ($flash) {
        $type  = sanitize($flash['type']);
        $msg   = sanitize($flash['message']);
        $icons = ['success' => '✓', 'error' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
        $icon  = $icons[$type] ?? '•';
        echo "<div class=\"alert alert-{$type}\" role=\"alert\">"
           . "<span class=\"banner-icon\">{$icon}</span>"
           . "<span class=\"banner-body\">{$msg}</span>"
           . "</div>";
    }
}

// ── Redirect ─────────────────────────────────────────────────

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

// ── File / Directory Helpers ─────────────────────────────────

/**
 * Upload an image file to the given subdirectory under UPLOAD_DIR.
 * Returns the relative URL path on success, or throws on failure.
 */
function uploadImage(array $file, string $subdir = 'products'): string {
    $uploadPath = UPLOAD_DIR . $subdir . '/';

    // Ensure upload directory exists
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error code: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File exceeds maximum size of 5 MB.');
    }

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        throw new RuntimeException('Invalid file type. Only JPEG, PNG, WebP, GIF allowed.');
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid($subdir . '_', true) . '.' . strtolower($ext);
    $dest     = $uploadPath . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    return UPLOAD_URL . $subdir . '/' . $filename;
}

/**
 * Parse a CSV file and return rows as a multidimensional array.
 * First row is treated as headers.
 */
function parseCSV(string $filePath): array {
    $rows = [];
    if (!file_exists($filePath) || !is_readable($filePath)) {
        throw new RuntimeException('CSV file not found or not readable.');
    }
    $handle = fopen($filePath, 'r');
    if ($handle === false) throw new RuntimeException('Cannot open CSV file.');

    $headers = fgetcsv($handle); // First row = column names
    if ($headers === false) {
        fclose($handle);
        throw new RuntimeException('Empty CSV file.');
    }
    $headers = array_map('trim', $headers);

    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) === count($headers)) {
            $rows[] = array_combine($headers, array_map('trim', $row));
        }
    }
    fclose($handle);
    return $rows;
}

// ── Pagination ───────────────────────────────────────────────

/** Return pagination data for a given total count and page number */
function paginate(int $total, int $page, int $perPage): array {
    $totalPages  = max(1, (int)ceil($total / $perPage));
    $currentPage = max(1, min($page, $totalPages));
    $offset      = ($currentPage - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'offset'      => $offset,
        'has_prev'    => $currentPage > 1,
        'has_next'    => $currentPage < $totalPages,
    ];
}

// ── Cart (session-based helpers) ─────────────────────────────

/** Get comparison list from session */
function getCompareList(): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['compare'] ?? [];
}

/** Add a product ID to the comparison session list */
function addToCompare(int $productId): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $list = $_SESSION['compare'] ?? [];
    if (in_array($productId, $list)) return false;
    if (count($list) >= MAX_COMPARE_ITEMS) return false;
    $list[] = $productId;
    $_SESSION['compare'] = $list;
    return true;
}

/** Remove a product ID from comparison list */
function removeFromCompare(int $productId): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['compare'] = array_values(
        array_filter($_SESSION['compare'] ?? [], fn($id) => $id !== $productId)
    );
}

/** Clear the entire comparison list */
function clearCompare(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['compare'] = [];
}
