<?php
/**
 * Logout — AgriMarket Solutions
 * Script only — no HTML output.
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/User.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$userObj = new User(Database::getInstance());
$userObj->logout();

setFlash('success', 'You have been logged out successfully.');
redirect(BASE_URL . '/auth/login.php');
