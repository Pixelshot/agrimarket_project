<?php
/**
 * Global Header — AgriMarket Solutions
 * Include at the top of every page.
 *
 * Expects $pageTitle to be set before including.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php if (!empty($extraCss)): foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= sanitize($css) ?>">
    <?php endforeach; endif; ?>
    <script>const BASE_URL = '<?= BASE_URL ?>';</script>
</head>
<body<?= !empty($bodyClass) ? ' class="' . sanitize($bodyClass) . '"' : '' ?>>
<?php require_once __DIR__ . '/nav.php'; ?>
<main class="main-content">
<?php renderFlash(); ?>
