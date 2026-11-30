<?php
/**
 * Shared HTML Header (includes/header.php)
 *
 * Expected optional variables before including this file:
 * - $pageTitle (string): Page title shown in the browser tab
 * - $basePath  (string): Relative URL prefix to public/ ('' for public/, '../public/' for admin/)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
startSecureSession();

$pageTitle = $pageTitle ?? 'Django Girls Salone';
$basePath  = $basePath ?? '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Django Girls Salone</title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/img/favicon.svg">

    <!-- Google Fonts: Poppins (headings) & Nunito (body) with system fallbacks -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Django Girls Salone Brand Stylesheet -->
    <link href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
