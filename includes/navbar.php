<?php
/**
 * Shared Responsive Navigation Bar (includes/navbar.php)
 *
 * Automatically highlights the active page and adapts links cleanly
 * whether the user is a guest, logged-in member/mentor, or admin.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

startSecureSession();

$basePath    = $basePath ?? '/';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isLoggedIn  = isLoggedIn();
$userRole    = currentUserRole();
$userName    = currentUserName();

$publicDir = dirname(__DIR__) . '/public';
$navItems = [
    ['file' => 'index.php',      'label' => 'Home'],
    ['file' => 'dashboard.php',  'label' => 'Dashboard'],
    ['file' => 'events.php',     'label' => 'Events'],
    ['file' => 'resources.php',  'label' => 'Resources'],
    ['file' => 'projects.php',   'label' => 'Projects'],
    ['file' => 'community.php',  'label' => 'Community'],
    ['file' => 'mentorship.php', 'label' => 'Mentorship'],
];
?>
<header>
    <nav class="navbar navbar-expand-lg dg-navbar sticky-top" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/index.php">
                <img src="/assets/img/logo-lockup.svg" alt="Django Girls Salone Logo">
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#dgMainNav" aria-controls="dgMainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="dgMainNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                    <?php foreach ($navItems as $item): ?>
                        <?php
                            $exists   = is_file($publicDir . '/' . $item['file']);
                            $isActive = ($currentPage === $item['file'] && strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') === false) ? ' active' : '';
                            $href     = $exists ? ('/' . $item['file']) : '#';
                        ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $isActive ?>"
                               href="<?= e($href) ?>"
                               <?= $exists ? '' : 'data-placeholder-page="' . e($item['label']) . '"' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php if ($isLoggedIn && $userRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') !== false ? ' active' : '' ?>" href="/admin/index.php">
                                <i class="bi bi-shield-lock me-1"></i>Admin
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <?php if ($isLoggedIn): ?>
                        <?php $profileExists = is_file($publicDir . '/profile.php'); ?>
                        <a href="<?= $profileExists ? '/profile.php' : '#' ?>"
                           class="btn btn-sm btn-brand-outline"
                           <?= $profileExists ? '' : 'data-placeholder-page="Member Profile"' ?>>
                            <i class="bi bi-person-circle me-1"></i><?= e($userName ?: 'Profile') ?>
                        </a>
                        <form action="/logout.php" method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-brand">Logout</button>
                        </form>
                    <?php else: ?>
                        <a href="/login.php" class="btn btn-sm btn-brand-outline">Login</a>
                        <a href="/register.php" class="btn btn-sm btn-brand">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
