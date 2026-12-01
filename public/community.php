<?php
/**
 * Community Forum & Announcements (public/community.php) – 10 Marks (Part 1)
 *
 * - Organisation announcements visible to all members
 * - Discussion board with categories, search, author avatar & role badge, date
 * - Create post, edit own post, delete own post (or admin), comment on posts
 * - Flag posts for admin moderation
 * - All user content strictly escaped via e() to prevent XSS
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireLogin();

$pdo      = get_db();
$userId   = currentUserId();
$userRole = currentUserRole();
$errors   = [];

$categories = ['General Discussion', 'Beginner Questions', 'Python & Django', 'HTML/CSS & UI', 'Career & Events', 'Announcements'];

// Handle POST actions (CSRF-protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = postValue('action');

    if ($action === 'create_post') {
        $title    = postValue('title');
        $content  = postValue('content');
        $category = postValue('category', 'General Discussion');
        if (!in_array($category, $categories, true)) {
            $category = 'General Discussion';
        }

        if ($title === '' || mb_strlen($title) < 3) {
            $errors[] = 'Post title must be at least 3 characters.';
        }
        if ($content === '' || mb_strlen($content) < 5) {
            $errors[] = 'Post content must be at least 5 characters.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO community_posts (user_id, title, content, category)
                 VALUES (:uid, :title, :content, :cat)'
            );
            $stmt->execute([
                ':uid'     => $userId,
                ':title'   => mb_substr($title, 0, 200),
                ':content' => $content,
                ':cat'     => $category,
            ]);
            logActivity($pdo, $userId, $userRole, 'POST_CREATE', 'Created forum post: ' . $title);
            setFlash('success', 'Your discussion post has been published!');
            redirect('/community.php');
        }
    } elseif ($action === 'edit_post') {
        $postId   = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        $title    = postValue('title');
        $content  = postValue('content');
        $category = postValue('category', 'General Discussion');
        if (!in_array($category, $categories, true)) {
            $category = 'General Discussion';
        }

        if ($postId && mb_strlen($title) >= 3 && mb_strlen($content) >= 5) {
            // Only the author (or admin) can edit
            $upd = $pdo->prepare(
                'UPDATE community_posts
                 SET title = :title, content = :content, category = :cat, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :pid AND (user_id = :uid OR :role = \'admin\')'
            );
            $upd->execute([
                ':title'   => mb_substr($title, 0, 200),
                ':content' => $content,
                ':cat'     => $category,
                ':pid'     => $postId,
                ':uid'     => $userId,
                ':role'    => $userRole,
            ]);
            if ($upd->rowCount() > 0) {
                setFlash('success', 'Post updated successfully.');
            } else {
                setFlash('danger', 'You do not have permission to edit that post.');
            }
        } else {
            setFlash('danger', 'Please provide a valid title and message to update your post.');
        }
        redirect('/community.php');
    } elseif ($action === 'delete_post') {
        $postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        if ($postId) {
            $del = $pdo->prepare(
                'DELETE FROM community_posts WHERE id = :pid AND (user_id = :uid OR :role = \'admin\')'
            );
            $del->execute([':pid' => $postId, ':uid' => $userId, ':role' => $userRole]);
            if ($del->rowCount() > 0) {
                setFlash('info', 'Discussion post deleted.');
            } else {
                setFlash('danger', 'You do not have permission to delete that post.');
            }
        }
        redirect('/community.php');
    } elseif ($action === 'flag_post') {
        $postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        $reason = postValue('flag_reason', 'Flagged by member for review');
        if ($postId) {
            $flg = $pdo->prepare(
                'UPDATE community_posts SET is_flagged = TRUE, flag_reason = :reason WHERE id = :pid'
            );
            $flg->execute([
                ':reason' => mb_substr($reason !== '' ? $reason : 'Flagged for moderation', 0, 255),
                ':pid'    => $postId,
            ]);
            logActivity($pdo, $userId, $userRole, 'POST_FLAG', 'Flagged post #' . $postId . ': ' . $reason);
            setFlash('warning', 'Post has been flagged for administrator moderation. Thank you for helping keep our community welcoming.');
        }
        redirect('/community.php');
    } elseif ($action === 'add_comment') {
        $postId  = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
        $content = postValue('content');
        if ($postId && mb_strlen($content) >= 2) {
            $ins = $pdo->prepare(
                'INSERT INTO comments (post_id, user_id, content) VALUES (:pid, :uid, :content)'
            );
            $ins->execute([':pid' => $postId, ':uid' => $userId, ':content' => $content]);
            logActivity($pdo, $userId, $userRole, 'COMMENT_CREATE', 'Commented on post #' . $postId);
            setFlash('success', 'Reply added to the discussion.');
        } else {
            setFlash('danger', 'Reply cannot be empty.');
        }
        redirect('/community.php#post-' . (int) $postId);
    } elseif ($action === 'delete_comment') {
        $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
        if ($commentId) {
            $del = $pdo->prepare(
                'DELETE FROM comments WHERE id = :cid AND (user_id = :uid OR :role = \'admin\')'
            );
            $del->execute([':cid' => $commentId, ':uid' => $userId, ':role' => $userRole]);
            if ($del->rowCount() > 0) {
                setFlash('info', 'Comment deleted.');
            }
        }
        redirect('/community.php');
    }
}

// Filters
$catFilter = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : 'all';
$search    = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$where  = ['1=1'];
$params = [];
if ($catFilter !== 'all' && $catFilter !== '') {
    $where[]        = 'cp.category = :cat';
    $params[':cat'] = $catFilter;
}
if ($search !== '') {
    $where[]      = '(cp.title ILIKE :q OR cp.content ILIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

// Load Announcements
$announcements = $pdo->query(
    'SELECT a.title, a.content, a.created_at, u.full_name AS author_name
     FROM announcements a
     LEFT JOIN users u ON u.id = a.created_by
     WHERE a.is_active = TRUE
     ORDER BY a.created_at DESC
     LIMIT 3'
)->fetchAll();

// Load Posts
$postsStmt = $pdo->prepare(
    'SELECT cp.id, cp.user_id, cp.title, cp.content, cp.category, cp.is_pinned, cp.is_flagged,
            cp.created_at, cp.updated_at,
            u.full_name AS author_name, u.role AS author_role, mp.profile_picture
     FROM community_posts cp
     JOIN users u ON u.id = cp.user_id
     LEFT JOIN member_profiles mp ON mp.user_id = u.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY cp.is_pinned DESC, cp.created_at DESC'
);
$postsStmt->execute($params);
$posts = $postsStmt->fetchAll();

// Load Comments grouped by post_id
$commentsByPost = [];
if (!empty($posts)) {
    $postIds = array_map(static fn($p) => (int) $p['id'], $posts);
    $placeholders = implode(',', array_fill(0, count($postIds), '?'));
    $cStmt = $pdo->prepare(
        "SELECT c.id, c.post_id, c.user_id, c.content, c.created_at,
                u.full_name AS author_name, u.role AS author_role, mp.profile_picture
         FROM comments c
         JOIN users u ON u.id = c.user_id
         LEFT JOIN member_profiles mp ON mp.user_id = u.id
         WHERE c.post_id IN ({$placeholders})
         ORDER BY c.created_at ASC"
    );
    $cStmt->execute($postIds);
    foreach ($cStmt->fetchAll() as $row) {
        $commentsByPost[(int) $row['post_id']][] = $row;
    }
}

$pageTitle = 'Community Forum';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="dg-section-eyebrow">Community Interaction</div>
                <h1 class="h2 mb-1">Discussion Board &amp; Announcements</h1>
                <p class="small text-muted mb-0">Ask questions, share coding wins, and collaborate with fellow members and mentors.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/mentorship.php" class="btn btn-sm btn-brand-outline">
                    <i class="bi bi-people me-1"></i>Mentorship Hub
                </a>
                <button class="btn btn-sm btn-brand" type="button" data-bs-toggle="collapse" data-bs-target="#newPostBox">
                    <i class="bi bi-pencil-square me-1"></i>New Discussion
                </button>
            </div>
        </div>

        <?= renderFlash() ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger rounded-3" role="alert">
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Announcements Banner -->
        <?php if (!empty($announcements)): ?>
            <section class="dg-card p-3 mb-4" style="border-left: 5px solid var(--brand-orange);">
                <h2 class="h6 mb-2"><i class="bi bi-megaphone-fill me-2" style="color: var(--brand-orange-dark);"></i>Announcements for All Members</h2>
                <?php foreach ($announcements as $idx => $ann): ?>
                    <div class="<?= $idx > 0 ? 'border-top pt-2 mt-2' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                            <strong class="small"><?= e($ann['title']) ?></strong>
                            <span class="small text-muted"><?= e(formatDate($ann['created_at'])) ?></span>
                        </div>
                        <p class="small text-muted mb-0"><?= nl2br(e($ann['content'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <!-- New Post Collapsible Form -->
        <div class="collapse <?= !empty($errors) ? 'show' : '' ?> mb-4" id="newPostBox">
            <div class="dg-card">
                <h2 class="h5 mb-3">Start a New Discussion</h2>
                <form method="POST" action="/community.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_post">

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="title" class="form-label small fw-semibold">Topic Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required maxlength="200"
                                   value="<?= e(postValue('title')) ?>" placeholder="What would you like to discuss or ask?">
                        </div>
                        <div class="col-md-4">
                            <label for="category" class="form-label small fw-semibold">Category *</label>
                            <select class="form-select" id="category" name="category">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label small fw-semibold">Message *</label>
                        <textarea class="form-control" id="content" name="content" rows="3" required
                                  placeholder="Share details, code questions, or ideas..."><?= e(postValue('content')) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-brand btn-sm">
                        <i class="bi bi-send me-1"></i>Publish Post
                    </button>
                </form>
            </div>
        </div>

        <!-- Category Filter & Search -->
        <div class="dg-card p-3 mb-4">
            <form method="GET" action="/community.php" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>"
                           placeholder="Search discussions...">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-charcoal">Search</button>
                </div>
            </form>
        </div>

        <!-- Posts Feed -->
        <?php if (empty($posts)): ?>
            <div class="dg-card text-center p-5">
                <img src="/assets/img/afro-woman-silhouette.svg" alt="No discussions" style="max-height: 110px;" class="mb-3 opacity-75">
                <h2 class="h6 mb-1">No discussions found</h2>
                <p class="small text-muted mb-0">Start a new topic above to get the conversation going!</p>
            </div>
        <?php else: ?>
            <div class="d-grid gap-4">
                <?php foreach ($posts as $post): ?>
                    <?php
                        $pid      = (int) $post['id'];
                        $isOwner  = ((int) $post['user_id'] === $userId);
                        $canEdit  = ($isOwner || $userRole === 'admin');
                        $comments = $commentsByPost[$pid] ?? [];
                    ?>
                    <article id="post-<?= $pid ?>" class="dg-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(avatarUrl($post['profile_picture'] ?? null)) ?>" alt="<?= e($post['author_name']) ?>" class="dg-avatar-sm">
                                <div>
                                    <a href="/profile.php?id=<?= (int) $post['user_id'] ?>" class="fw-bold small text-dark"><?= e($post['author_name']) ?></a>
                                    <span class="badge dg-badge-brand text-uppercase ms-1" style="font-size: 0.68rem;"><?= e($post['author_role']) ?></span>
                                    <div class="small text-muted" style="font-size: 0.78rem;">
                                        <?= e(formatDate($post['created_at'], 'M j, Y g:i A')) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <?php if (!empty($post['is_pinned'])): ?>
                                    <span class="badge bg-dark text-white"><i class="bi bi-pin-angle-fill me-1"></i>Pinned</span>
                                <?php endif; ?>
                                <?php if (!empty($post['is_flagged'])): ?>
                                    <span class="badge bg-danger-subtle text-danger"><i class="bi bi-flag-fill me-1"></i>Flagged</span>
                                <?php endif; ?>
                                <span class="dg-chip"><?= e($post['category']) ?></span>
                            </div>
                        </div>

                        <h2 class="h5 mb-2"><?= e($post['title']) ?></h2>
                        <p class="mb-3" style="color: var(--brand-charcoal);"><?= nl2br(e($post['content'])) ?></p>

                        <!-- Post Actions -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mb-3">
                            <span class="small text-muted">
                                <i class="bi bi-chat-left-text me-1"></i><?= count($comments) ?> <?= count($comments) === 1 ? 'Reply' : 'Replies' ?>
                            </span>

                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($canEdit): ?>
                                    <button class="btn btn-sm btn-outline-secondary py-0 px-2" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#edit-post-<?= $pid ?>">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    <form method="POST" action="/community.php" class="d-inline" onsubmit="return confirm('Delete this post?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_post">
                                        <input type="hidden" name="post_id" value="<?= $pid ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (!$isOwner && empty($post['is_flagged'])): ?>
                                    <form method="POST" action="/community.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="flag_post">
                                        <input type="hidden" name="post_id" value="<?= $pid ?>">
                                        <input type="hidden" name="flag_reason" value="Flagged by member for review">
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark py-0 px-2" title="Flag for moderation">
                                            <i class="bi bi-flag me-1"></i>Flag
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Inline Edit Form (Owner / Admin) -->
                        <?php if ($canEdit): ?>
                            <div class="collapse mb-3" id="edit-post-<?= $pid ?>">
                                <form method="POST" action="/community.php" class="p-3 rounded-3 bg-light border">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit_post">
                                    <input type="hidden" name="post_id" value="<?= $pid ?>">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-8">
                                            <input type="text" name="title" class="form-control form-control-sm" value="<?= e($post['title']) ?>" required maxlength="200">
                                        </div>
                                        <div class="col-md-4">
                                            <select name="category" class="form-select form-select-sm">
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?= e($cat) ?>" <?= $post['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <textarea name="content" class="form-control form-control-sm mb-2" rows="2" required><?= e($post['content']) ?></textarea>
                                    <button type="submit" class="btn btn-sm btn-brand">Save Changes</button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <!-- Comments List -->
                        <?php if (!empty($comments)): ?>
                            <div class="d-grid gap-2 mb-3 ps-3 border-start border-2" style="border-color: rgba(247,148,29,0.4) !important;">
                                <?php foreach ($comments as $cm): ?>
                                    <div class="p-2 rounded-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e(avatarUrl($cm['profile_picture'] ?? null)) ?>" alt="<?= e($cm['author_name']) ?>"
                                                     style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                                                <a href="/profile.php?id=<?= (int) $cm['user_id'] ?>" class="fw-semibold small text-dark"><?= e($cm['author_name']) ?></a>
                                                <span class="small text-muted" style="font-size: 0.75rem;"><?= e(formatDate($cm['created_at'], 'M j, g:i A')) ?></span>
                                            </div>
                                            <?php if ((int) $cm['user_id'] === $userId || $userRole === 'admin'): ?>
                                                <form method="POST" action="/community.php" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_comment">
                                                    <input type="hidden" name="comment_id" value="<?= (int) $cm['id'] ?>">
                                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" title="Delete comment">&times;</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        <p class="small mb-0"><?= nl2br(e($cm['content'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Add Reply Form -->
                        <form method="POST" action="/community.php" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_comment">
                            <input type="hidden" name="post_id" value="<?= $pid ?>">
                            <input type="text" name="content" class="form-control form-control-sm" required
                                   placeholder="Write a helpful reply...">
                            <button type="submit" class="btn btn-sm btn-brand text-nowrap">Reply</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
