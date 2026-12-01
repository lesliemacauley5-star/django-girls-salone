<?php
/**
 * Admin Notifications Centre (admin/notifications.php)
 *
 * Protected by requireAdmin(). Shows real-time alerts whenever members
 * register, sign up/cancel events, submit projects, post/comment/flag
 * in the community forum, request mentorship, or update training/profile.
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = postValue('action');

    if ($action === 'mark_read') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('UPDATE admin_notifications SET is_read = TRUE WHERE id = :id')->execute([':id' => $id]);
            setFlash('success', 'Notification marked as read.');
        }
    } elseif ($action === 'mark_all_read') {
        $pdo->exec('UPDATE admin_notifications SET is_read = TRUE WHERE is_read = FALSE');
        setFlash('success', 'All notifications marked as read.');
    } elseif ($action === 'clear_read') {
        $pdo->exec('DELETE FROM admin_notifications WHERE is_read = TRUE');
        setFlash('info', 'Cleared all read notifications.');
    }
    redirect('/admin/notifications.php');
}

$filter = (isset($_GET['filter']) && $_GET['filter'] === 'unread') ? 'unread' : 'all';
$whereSql = ($filter === 'unread') ? 'WHERE n.is_read = FALSE' : '';

$notifications = $pdo->query(
    "SELECT n.*, u.full_name AS actor_name, u.email AS actor_email
     FROM admin_notifications n
     LEFT JOIN users u ON u.id = n.user_id
     {$whereSql}
     ORDER BY n.is_read ASC, n.created_at DESC
     LIMIT 100"
)->fetchAll();

$unreadCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = FALSE')->fetchColumn();

$iconMap = [
    'REGISTER'           => 'bi-person-plus-fill',
    'EVENT_REGISTER'     => 'bi-calendar-check-fill',
    'EVENT_CANCEL'       => 'bi-calendar-x-fill',
    'PROJECT_CREATE'     => 'bi-code-slash',
    'POST_CREATE'        => 'bi-chat-left-text-fill',
    'POST_FLAG'          => 'bi-flag-fill',
    'COMMENT_CREATE'     => 'bi-reply-fill',
    'MENTORSHIP_REQUEST' => 'bi-people-fill',
    'TRAINING_PROGRESS'  => 'bi-bar-chart-steps',
    'PROFILE_UPDATE'     => 'bi-person-lines-fill',
    'AVATAR_UPLOAD'      => 'bi-camera-fill',
];

$pageTitle   = 'Admin Notifications';
$basePath    = '/';
$activeAdmin = 'notifications';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
                <h1 class="h3 mb-0">Admin Notifications (<?= $unreadCount ?> Unread)</h1>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="/admin/notifications.php?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-charcoal' : 'btn-outline-dark' ?>">All</a>
                <a href="/admin/notifications.php?filter=unread" class="btn btn-sm <?= $filter === 'unread' ? 'btn-brand' : 'btn-outline-dark' ?>">Unread (<?= $unreadCount ?>)</a>
                <?php if ($unreadCount > 0): ?>
                    <form method="POST" action="/admin/notifications.php" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-sm btn-brand">
                            <i class="bi bi-check2-all me-1"></i>Mark All Read
                        </button>
                    </form>
                <?php endif; ?>
                <form method="POST" action="/admin/notifications.php" class="d-inline" onsubmit="return confirm('Delete all already-read notifications?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear_read">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Clear Read</button>
                </form>
            </div>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <div class="dg-card">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-bell-slash fs-1 text-muted d-block mb-2"></i>
                    <h2 class="h6 mb-1">No notifications yet</h2>
                    <p class="small text-muted mb-0">When members register, sign up for events, post discussions, or request mentorship, alerts will appear here immediately.</p>
                </div>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($notifications as $n): ?>
                        <?php
                            $isUnread = empty($n['is_read']);
                            $icon = $iconMap[$n['event_type']] ?? 'bi-bell-fill';
                        ?>
                        <div class="p-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-3"
                             style="<?= $isUnread ? 'background-color: var(--brand-warm-light); border-left: 4px solid var(--brand-orange) !important;' : 'background-color: #FFFFFF;' ?>">
                            <div class="d-flex align-items-start gap-3">
                                <div class="dg-icon-box mb-0 flex-shrink-0" style="width: 42px; height: 42px; font-size: 1.15rem;">
                                    <i class="bi <?= e($icon) ?>"></i>
                                </div>
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <strong class="small"><?= e($n['title']) ?></strong>
                                        <?php if ($isUnread): ?>
                                            <span class="badge dg-badge-brand" style="font-size: 0.68rem;">NEW</span>
                                        <?php endif; ?>
                                        <span class="small text-muted"><?= e(formatDate($n['created_at'], 'M j, Y g:i A')) ?></span>
                                    </div>
                                    <div class="small text-dark mt-1"><?= e($n['message']) ?></div>
                                    <?php if (!empty($n['actor_name'])): ?>
                                        <div class="small text-muted" style="font-size: 0.78rem;">
                                            Triggered by: <strong><?= e($n['actor_name']) ?></strong> (<?= e($n['actor_email']) ?>)
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <a href="<?= e($n['link'] ?: '/admin/index.php') ?>" class="btn btn-sm btn-outline-dark py-0 px-2">View</a>
                                <?php if ($isUnread): ?>
                                    <form method="POST" action="/admin/notifications.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-brand py-0 px-2">Mark Read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
