<?php
/**
 * Admin Community Moderation (admin/community.php)
 *
 * Protected by requireAdmin(). Review flagged posts, approve/unflag,
 * pin/unpin, delete posts, and moderate comments.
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
    logActivity($pdo, currentUserId(), 'admin', 'ADMIN_MODERATION', 'Action: ' . $action);

    if ($action === 'unflag_post') {
        $id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('UPDATE community_posts SET is_flagged = FALSE, flag_reason = NULL WHERE id = :id')->execute([':id' => $id]);
            setFlash('success', 'Post approved and flag cleared.');
        }
    } elseif ($action === 'toggle_pin') {
        $id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('UPDATE community_posts SET is_pinned = NOT is_pinned WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Post pin status updated.');
        }
    } elseif ($action === 'delete_post') {
        $id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM community_posts WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Post deleted.');
        }
    } elseif ($action === 'delete_comment') {
        $id = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM comments WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Comment deleted.');
        }
    }

    redirect('/admin/community.php');
}

$posts = $pdo->query(
    'SELECT cp.*, u.full_name AS author_name,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = cp.id) AS comment_count
     FROM community_posts cp
     JOIN users u ON u.id = cp.user_id
     ORDER BY cp.is_flagged DESC, cp.is_pinned DESC, cp.created_at DESC'
)->fetchAll();

$comments = $pdo->query(
    'SELECT c.id, c.content, c.created_at, u.full_name AS author_name, cp.title AS post_title
     FROM comments c
     JOIN users u ON u.id = c.user_id
     JOIN community_posts cp ON cp.id = c.post_id
     ORDER BY c.created_at DESC
     LIMIT 25'
)->fetchAll();

$pageTitle   = 'Community Moderation – Admin';
$basePath    = '/';
$activeAdmin = 'community';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="mb-3">
            <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
            <h1 class="h3 mb-0">Community Moderation</h1>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <section class="dg-card mb-4">
            <h2 class="h5 mb-3">Forum Posts (<?= count($posts) ?>)</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Post</th><th>Author</th><th>Status</th><th>Replies</th><th class="text-end">Moderation</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $p): ?>
                            <tr class="<?= !empty($p['is_flagged']) ? 'table-warning' : '' ?>">
                                <td>
                                    <div class="fw-semibold"><?= e($p['title']) ?></div>
                                    <div class="text-muted" style="font-size: 0.78rem;"><?= e(mb_strimwidth($p['content'], 0, 90, '...')) ?></div>
                                    <?php if (!empty($p['is_flagged'])): ?>
                                        <div class="text-danger small fw-semibold"><i class="bi bi-flag-fill me-1"></i>Flagged: <?= e($p['flag_reason'] ?? 'Needs review') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($p['author_name']) ?></td>
                                <td>
                                    <?php if (!empty($p['is_pinned'])): ?><span class="badge bg-dark">Pinned</span><?php endif; ?>
                                    <?php if (!empty($p['is_flagged'])): ?><span class="badge bg-danger">Flagged</span><?php else: ?><span class="badge bg-success-subtle text-success">OK</span><?php endif; ?>
                                </td>
                                <td><?= (int) $p['comment_count'] ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if (!empty($p['is_flagged'])): ?>
                                        <form method="POST" action="/admin/community.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="unflag_post">
                                            <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success py-0 px-2">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" action="/admin/community.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_pin">
                                        <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2"><?= !empty($p['is_pinned']) ? 'Unpin' : 'Pin' ?></button>
                                    </form>
                                    <form method="POST" action="/admin/community.php" class="d-inline" onsubmit="return confirm('Delete post?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_post">
                                        <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dg-card">
            <h2 class="h5 mb-3">Recent Comments (<?= count($comments) ?>)</h2>
            <?php if (empty($comments)): ?>
                <p class="small text-muted mb-0">No comments yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light">
                            <tr><th>Comment</th><th>Author</th><th>On Post</th><th>Date</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comments as $cm): ?>
                                <tr>
                                    <td><?= e(mb_strimwidth($cm['content'], 0, 100, '...')) ?></td>
                                    <td><?= e($cm['author_name']) ?></td>
                                    <td class="text-muted"><?= e(mb_strimwidth($cm['post_title'], 0, 40, '...')) ?></td>
                                    <td><?= e(formatDate($cm['created_at'])) ?></td>
                                    <td class="text-end">
                                        <form method="POST" action="/admin/community.php" onsubmit="return confirm('Delete comment?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_comment">
                                            <input type="hidden" name="comment_id" value="<?= (int) $cm['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
