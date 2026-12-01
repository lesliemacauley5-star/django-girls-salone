<?php
/**
 * Admin Content Management (admin/content.php)
 *
 * Protected by requireAdmin(). Manage Announcements, Learning Resources,
 * Training Courses, and Community Projects from one organised workspace.
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();

$pdo     = get_db();
$adminId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = postValue('action');
    logActivity($pdo, $adminId, 'admin', 'ADMIN_CONTENT', 'Action: ' . $action);

    if ($action === 'add_announcement') {
        $title   = postValue('title');
        $content = postValue('content');
        if ($title !== '' && $content !== '') {
            $pdo->prepare('INSERT INTO announcements (title, content, is_active, created_by) VALUES (:t, :c, TRUE, :uid)')
                ->execute([':t' => mb_substr($title, 0, 180), ':c' => $content, ':uid' => $adminId]);
            setFlash('success', 'Announcement published!');
        }
    } elseif ($action === 'toggle_announcement') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('UPDATE announcements SET is_active = NOT is_active WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Announcement visibility updated.');
        }
    } elseif ($action === 'delete_announcement') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM announcements WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Announcement deleted.');
        }
    } elseif ($action === 'add_resource') {
        $title = postValue('title');
        $desc  = postValue('description');
        $rtype = postValue('resource_type', 'tutorial');
        $cat   = postValue('category', 'General');
        $diff  = postValue('difficulty_level', 'beginner');
        $url   = postValue('url');

        if (!in_array($rtype, ['tutorial', 'guide', 'video', 'document', 'link'], true)) { $rtype = 'tutorial'; }
        if (!in_array($diff, ['beginner', 'intermediate', 'advanced'], true)) { $diff = 'beginner'; }

        if ($title !== '' && $desc !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
            $pdo->prepare(
                'INSERT INTO resources (title, description, resource_type, category, difficulty_level, url, created_by)
                 VALUES (:t, :d, :rt, :cat, :diff, :url, :uid)'
            )->execute([
                ':t' => mb_substr($title, 0, 180), ':d' => $desc, ':rt' => $rtype,
                ':cat' => mb_substr($cat, 0, 60), ':diff' => $diff, ':url' => mb_substr($url, 0, 255), ':uid' => $adminId,
            ]);
            setFlash('success', 'Learning resource added!');
        } else {
            setFlash('danger', 'Please enter a valid title, description, and URL.');
        }
    } elseif ($action === 'delete_resource') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM resources WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Resource deleted.');
        }
    } elseif ($action === 'add_course') {
        $title = postValue('title');
        $desc  = postValue('description');
        $cat   = postValue('category', 'Web Development');
        $diff  = postValue('difficulty_level', 'beginner');
        $mods  = max(1, (int) postValue('total_modules', '5'));
        if (!in_array($diff, ['beginner', 'intermediate', 'advanced'], true)) { $diff = 'beginner'; }

        if ($title !== '' && $desc !== '') {
            $pdo->prepare(
                'INSERT INTO training_courses (title, description, category, difficulty_level, total_modules, created_by)
                 VALUES (:t, :d, :cat, :diff, :mods, :uid)'
            )->execute([
                ':t' => mb_substr($title, 0, 180), ':d' => $desc, ':cat' => mb_substr($cat, 0, 60),
                ':diff' => $diff, ':mods' => $mods, ':uid' => $adminId,
            ]);
            setFlash('success', 'Training course created!');
        }
    } elseif ($action === 'delete_course') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM training_courses WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Training course deleted.');
        }
    } elseif ($action === 'update_project_status') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $st = postValue('status');
        if ($id && in_array($st, ['active', 'completed', 'archived'], true)) {
            $pdo->prepare('UPDATE projects SET status = :st WHERE id = :id')->execute([':st' => $st, ':id' => $id]);
            setFlash('success', 'Project status updated.');
        }
    } elseif ($action === 'delete_project') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM projects WHERE id = :id')->execute([':id' => $id]);
            setFlash('info', 'Project deleted.');
        }
    }

    redirect('/admin/content.php');
}

$announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();
$resources     = $pdo->query('SELECT * FROM resources ORDER BY created_at DESC')->fetchAll();
$courses       = $pdo->query('SELECT * FROM training_courses ORDER BY created_at DESC')->fetchAll();
$projects      = $pdo->query('SELECT p.*, u.full_name AS author FROM projects p LEFT JOIN users u ON u.id = p.created_by ORDER BY p.created_at DESC')->fetchAll();

$pageTitle   = 'Manage Content – Admin';
$basePath    = '/';
$activeAdmin = 'content';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="mb-3">
            <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
            <h1 class="h3 mb-0">Content Management</h1>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <div class="row g-4">
            <!-- Announcements -->
            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-megaphone me-2" style="color: var(--brand-orange-dark);"></i>Announcements (<?= count($announcements) ?>)</h2>
                    <form method="POST" action="/admin/content.php" class="mb-3 p-3 rounded-3 bg-light border">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_announcement">
                        <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Announcement title" required maxlength="180">
                        <textarea name="content" class="form-control form-control-sm mb-2" rows="2" placeholder="Announcement message..." required></textarea>
                        <button type="submit" class="btn btn-sm btn-brand">Publish Announcement</button>
                    </form>
                    <div class="d-grid gap-2">
                        <?php foreach ($announcements as $a): ?>
                            <div class="p-2 rounded-3 border d-flex justify-content-between align-items-start gap-2 small">
                                <div>
                                    <div class="fw-semibold"><?= e($a['title']) ?>
                                        <span class="badge <?= $a['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> ms-1">
                                            <?= $a['is_active'] ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </div>
                                    <div class="text-muted"><?= e(mb_strimwidth($a['content'], 0, 100, '...')) ?></div>
                                </div>
                                <div class="d-flex gap-1 text-nowrap">
                                    <form method="POST" action="/admin/content.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_announcement">
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">Toggle</button>
                                    </form>
                                    <form method="POST" action="/admin/content.php" onsubmit="return confirm('Delete announcement?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_announcement">
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">&times;</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Learning Resources -->
            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-book-half me-2" style="color: var(--brand-orange-dark);"></i>Learning Resources (<?= count($resources) ?>)</h2>
                    <form method="POST" action="/admin/content.php" class="mb-3 p-3 rounded-3 bg-light border">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_resource">
                        <div class="row g-2 mb-2">
                            <div class="col-md-7"><input type="text" name="title" class="form-control form-control-sm" placeholder="Resource title" required></div>
                            <div class="col-md-5"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category (Python...)" value="Python" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <select name="resource_type" class="form-select form-select-sm">
                                    <option value="tutorial">Tutorial</option><option value="guide">Guide</option><option value="video">Video</option><option value="document">Document</option><option value="link">Link</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="difficulty_level" class="form-select form-select-sm">
                                    <option value="beginner">Beginner</option><option value="intermediate">Intermediate</option><option value="advanced">Advanced</option>
                                </select>
                            </div>
                            <div class="col-md-4"><input type="url" name="url" class="form-control form-control-sm" placeholder="https://..." required></div>
                        </div>
                        <textarea name="description" class="form-control form-control-sm mb-2" rows="2" placeholder="Short description" required></textarea>
                        <button type="submit" class="btn btn-sm btn-brand">Add Resource</button>
                    </form>
                    <div class="d-grid gap-2">
                        <?php foreach ($resources as $r): ?>
                            <div class="p-2 rounded-3 border d-flex justify-content-between align-items-center gap-2 small">
                                <div>
                                    <div class="fw-semibold"><?= e($r['title']) ?></div>
                                    <div class="text-muted"><?= e($r['category']) ?> &bull; <?= e(ucfirst($r['resource_type'])) ?> &bull; <?= e(ucfirst($r['difficulty_level'])) ?></div>
                                </div>
                                <form method="POST" action="/admin/content.php" onsubmit="return confirm('Delete resource?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_resource">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Training Courses -->
            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-bar-chart-steps me-2" style="color: var(--brand-orange-dark);"></i>Training Courses (<?= count($courses) ?>)</h2>
                    <form method="POST" action="/admin/content.php" class="mb-3 p-3 rounded-3 bg-light border">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_course">
                        <div class="row g-2 mb-2">
                            <div class="col-md-6"><input type="text" name="title" class="form-control form-control-sm" placeholder="Course title" required></div>
                            <div class="col-md-3"><input type="text" name="category" class="form-control form-control-sm" value="Python" required></div>
                            <div class="col-md-3"><input type="number" name="total_modules" class="form-control form-control-sm" min="1" value="5" required></div>
                        </div>
                        <textarea name="description" class="form-control form-control-sm mb-2" rows="2" placeholder="Course description" required></textarea>
                        <button type="submit" class="btn btn-sm btn-brand">Add Course</button>
                    </form>
                    <div class="d-grid gap-2">
                        <?php foreach ($courses as $c): ?>
                            <div class="p-2 rounded-3 border d-flex justify-content-between align-items-center gap-2 small">
                                <div>
                                    <div class="fw-semibold"><?= e($c['title']) ?></div>
                                    <div class="text-muted"><?= e($c['category']) ?> &bull; <?= (int) $c['total_modules'] ?> modules</div>
                                </div>
                                <form method="POST" action="/admin/content.php" onsubmit="return confirm('Delete course?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_course">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- Projects -->
            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-code-slash me-2" style="color: var(--brand-orange-dark);"></i>Projects Showcase (<?= count($projects) ?>)</h2>
                    <div class="d-grid gap-2">
                        <?php foreach ($projects as $p): ?>
                            <div class="p-2 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                                <div>
                                    <div class="fw-semibold"><?= e($p['title']) ?></div>
                                    <div class="text-muted"><?= e($p['category']) ?> &bull; by <?= e($p['author'] ?: 'Community') ?></div>
                                </div>
                                <div class="d-flex gap-1 align-items-center">
                                    <form method="POST" action="/admin/content.php" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_project_status">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <select name="status" class="form-select form-select-sm py-0" style="width: auto;">
                                            <?php foreach (['active', 'completed', 'archived'] as $ps): ?>
                                                <option value="<?= $ps ?>" <?= $p['status'] === $ps ? 'selected' : '' ?>><?= ucfirst($ps) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">Save</button>
                                    </form>
                                    <form method="POST" action="/admin/content.php" onsubmit="return confirm('Delete project?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_project">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">&times;</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
