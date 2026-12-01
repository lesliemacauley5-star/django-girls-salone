<?php
/**
 * Admin Dashboard Overview (admin/index.php)
 *
 * Protected by requireAdmin(). Displays live organisation statistics:
 * - Total members & new members this month
 * - Event registrations & attendance rate
 * - Active discussions, comments, & flagged posts count
 * - Mentorship matches
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();

$pdo = get_db();

$totalMembers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$newThisMonth = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= date_trunc('month', CURRENT_TIMESTAMP)")->fetchColumn();
$totalRegs    = (int) $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE status IN ('registered','attended')")->fetchColumn();
$attendedRegs = (int) $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'attended'")->fetchColumn();
$attendanceRate = $totalRegs > 0 ? (int) round(($attendedRegs / $totalRegs) * 100) : 0;

$activePosts   = (int) $pdo->query('SELECT COUNT(*) FROM community_posts')->fetchColumn();
$totalComments = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
$flaggedPosts  = (int) $pdo->query('SELECT COUNT(*) FROM community_posts WHERE is_flagged = TRUE')->fetchColumn();

$activeMentorships  = (int) $pdo->query("SELECT COUNT(*) FROM mentorships WHERE status IN ('active','completed')")->fetchColumn();
$pendingMentorships = (int) $pdo->query("SELECT COUNT(*) FROM mentorships WHERE status = 'pending'")->fetchColumn();

$unreadNotifs = $pdo->query(
    'SELECT n.id, n.title, n.message, n.link, n.created_at, u.full_name AS actor_name
     FROM admin_notifications n
     LEFT JOIN users u ON u.id = n.user_id
     WHERE n.is_read = FALSE
     ORDER BY n.created_at DESC
     LIMIT 4'
)->fetchAll();

$recentUsers = $pdo->query(
    'SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

$upcomingEvents = $pdo->query(
    "SELECT e.id, e.title, e.event_date, e.capacity,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status IN ('registered','attended')) AS regs
     FROM events e
     WHERE e.status = 'upcoming'
     ORDER BY e.event_date ASC
     LIMIT 5"
)->fetchAll();

$pageTitle   = 'Admin Dashboard';
$basePath    = '/';
$activeAdmin = 'index';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
                <h1 class="h3 mb-0">Admin Control Centre</h1>
            </div>
            <a href="/admin/reports.php" class="btn btn-sm btn-brand">
                <i class="bi bi-file-earmark-bar-graph me-1"></i>View Full Analytics &amp; Export
            </a>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <!-- 6 Key Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Total Members</div>
                    <div class="fs-2 fw-bold"><?= $totalMembers ?></div>
                    <div class="small text-muted">All accounts</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">New This Month</div>
                    <div class="fs-2 fw-bold" style="color: var(--brand-orange-dark);"><?= $newThisMonth ?></div>
                    <div class="small text-muted">Recent signups</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Event Signups</div>
                    <div class="fs-2 fw-bold"><?= $totalRegs ?></div>
                    <div class="small text-muted">Active registrations</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Attendance Rate</div>
                    <div class="fs-2 fw-bold text-success"><?= $attendanceRate ?>%</div>
                    <div class="small text-muted"><?= $attendedRegs ?> attended</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Discussions</div>
                    <div class="fs-2 fw-bold"><?= $activePosts ?></div>
                    <div class="small text-muted"><?= $totalComments ?> comments</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Mentorships</div>
                    <div class="fs-2 fw-bold"><?= $activeMentorships ?></div>
                    <div class="small text-muted"><?= $pendingMentorships ?> pending</div>
                </div>
            </div>
        </div>

        <?php if (!empty($unreadNotifs)): ?>
            <div class="dg-card p-3 mb-4" style="border-left: 5px solid var(--brand-orange); background-color: var(--brand-warm-light);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0"><i class="bi bi-bell-fill me-2" style="color: var(--brand-orange-dark);"></i>New Member Notifications (<?= count($unreadNotifs) ?>)</h2>
                    <a href="/admin/notifications.php" class="btn btn-sm btn-brand py-0 px-2">View All Notifications</a>
                </div>
                <div class="d-grid gap-2">
                    <?php foreach ($unreadNotifs as $un): ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small border-top pt-2">
                            <div>
                                <strong><?= e($un['title']) ?>:</strong> <?= e($un['message']) ?>
                                <?php if (!empty($un['actor_name'])): ?>
                                    <span class="text-muted">&mdash; by <?= e($un['actor_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted"><?= e(formatDate($un['created_at'], 'M j, g:i A')) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($flaggedPosts > 0): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center rounded-3 mb-4">
                <div>
                    <i class="bi bi-flag-fill text-danger me-2"></i>
                    <strong><?= $flaggedPosts ?></strong> community <?= $flaggedPosts === 1 ? 'post is' : 'posts are' ?> flagged for moderation review.
                </div>
                <a href="/admin/community.php" class="btn btn-sm btn-dark">Review Now</a>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <section class="dg-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0">Recent Member Registrations</h2>
                        <a href="/admin/users.php" class="small fw-semibold">Manage Users &rarr;</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                                <tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $ru): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e($ru['full_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.78rem;"><?= e($ru['email']) ?></div>
                                        </td>
                                        <td><span class="badge dg-badge-brand text-uppercase"><?= e($ru['role']) ?></span></td>
                                        <td>
                                            <span class="badge <?= $ru['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                                <?= $ru['is_active'] ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                        <td><?= e(formatDate($ru['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="dg-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0">Upcoming Events Fill Rate</h2>
                        <a href="/admin/events.php" class="small fw-semibold">Manage Events &rarr;</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                                <tr><th>Event</th><th>Date</th><th>Registrations</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingEvents as $ue): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($ue['title']) ?></td>
                                        <td><?= e(formatDate($ue['event_date'])) ?></td>
                                        <td><?= (int) $ue['regs'] ?> / <?= (int) $ue['capacity'] ?></td>
                                        <td class="text-end">
                                            <a href="/admin/events.php?attendees=<?= (int) $ue['id'] ?>" class="btn btn-sm btn-outline-dark py-0 px-2">Attendance</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
