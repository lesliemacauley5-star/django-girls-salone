<?php
/**
 * Shared Admin Sub-Navigation Bar (admin/_nav.php)
 * Every admin page includes this right after requireAdmin() and navbar.php.
 */

$activeAdmin = $activeAdmin ?? 'index';
$adminLinks = [
    'index'     => ['href' => '/admin/index.php',     'icon' => 'bi-speedometer2',      'label' => 'Overview'],
    'users'     => ['href' => '/admin/users.php',     'icon' => 'bi-people-fill',       'label' => 'Users'],
    'events'    => ['href' => '/admin/events.php',    'icon' => 'bi-calendar-event',    'label' => 'Events & Attendance'],
    'content'   => ['href' => '/admin/content.php',   'icon' => 'bi-collection-fill',   'label' => 'Content'],
    'community' => ['href' => '/admin/community.php', 'icon' => 'bi-shield-check',      'label' => 'Moderation'],
    'reports'   => ['href' => '/admin/reports.php',   'icon' => 'bi-bar-chart-line',    'label' => 'Reports & Analytics'],
];
?>
<div class="dg-card p-2 mb-4 no-print">
    <nav class="nav nav-pills flex-wrap gap-1" aria-label="Admin navigation">
        <?php foreach ($adminLinks as $key => $lnk): ?>
            <a class="nav-link small fw-semibold <?= $activeAdmin === $key ? 'active' : 'text-dark' ?>"
               style="<?= $activeAdmin === $key ? 'background-color: var(--brand-orange); color: var(--brand-charcoal);' : '' ?>"
               href="<?= e($lnk['href']) ?>">
                <i class="bi <?= e($lnk['icon']) ?> me-1"></i><?= e($lnk['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</div>
