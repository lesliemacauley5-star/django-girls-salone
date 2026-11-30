<?php
/**
 * Safe Avatar Image Endpoint (public/avatar.php)
 *
 * Serves uploaded profile pictures from outside the public/ webroot
 * (uploads/avatars/) after strict filename validation to prevent
 * path traversal and script execution.
 */

$file = $_GET['file'] ?? '';

// Strict allowlist: 32 lowercase hex chars + allowed image extension only
if (!is_string($file) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
    header('Content-Type: image/svg+xml');
    readfile(__DIR__ . '/assets/img/default-avatar.svg');
    exit;
}

$avatarPath = dirname(__DIR__) . '/uploads/avatars/' . $file;

if (!is_file($avatarPath)) {
    header('Content-Type: image/svg+xml');
    readfile(__DIR__ . '/assets/img/default-avatar.svg');
    exit;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg'  => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
];

header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
header('Content-Length: ' . filesize($avatarPath));
readfile($avatarPath);
exit;
