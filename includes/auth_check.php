<?php
/**
 * Auth Check Helper — AgriMarket Solutions
 * Provides role-based access control guards.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';

/** Returns true if a user is currently logged in */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

/** Returns the current user's role, or null if not logged in */
function current_role(): ?string {
    return $_SESSION['role'] ?? null;
}

/** Returns the current user's ID, or null if not logged in */
function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Enforce that the current user is logged in and has one of the given roles.
 * Redirects to login with a flash message if not authorised.
 *
 * @param string|array $roles  A single role or array of allowed roles.
 */
function require_role($roles): void {
    if (!is_logged_in()) {
        setFlash('error', 'Please log in to access that page.');
        redirect(BASE_URL . '/auth/login.php');
    }
    $allowed = (array)$roles;
    if (!in_array(current_role(), $allowed)) {
        setFlash('error', 'You do not have permission to access that page.');
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * Redirect logged-in users away from guest-only pages (login, register).
 */
function redirect_if_logged_in(): void {
    if (is_logged_in()) {
        redirect(BASE_URL . '/index.php');
    }
}

/** Returns the dashboard URL for the current user's role */
function role_dashboard_url(): string {
    $map = [
        'admin'    => BASE_URL . '/admin/dashboard.php',
        'staff'    => BASE_URL . '/staff/dashboard.php',
        'vendor'   => BASE_URL . '/vendor_panel/dashboard.php',
        'customer' => BASE_URL . '/index.php',
    ];
    return $map[current_role()] ?? BASE_URL . '/index.php';
}
