<?php
/**
 * Resources, Learning Materials & Training Courses (public/resources.php) – 10 Marks
 *
 * - Accessible to all logged-in members (requireLogin()).
 * - Search & filter library of tutorials, guides, videos, documents, and links
 *   by category, resource type, and difficulty level.
 * - Interactive Training Courses tracker where members update completed modules
 *   (writes directly to member_training_progress, feeding Dashboard progress bars).
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireLogin();

$pdo    = get_db();
$userId = currentUserId();

// Handle Training Course Progress updates (CSRF-protected POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && postValue('action') === 'set_progress') {
    requireValidCsrf();

    $courseId  = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
    $completed = filter_input(INPUT_POST, 'completed_modules', FILTER_VALIDATE_INT);

    if ($courseId && $completed !== false && $completed !== null) {
        $cStmt = $pdo->prepare('SELECT id, title, total_modules FROM training_courses WHERE id = :cid');
        $cStmt->execute([':cid' => $courseId]);
        $course = $cStmt->fetch();

        if ($course) {
            $totalMods = max(1, (int) $course['total_modules']);
            $clamped   = max(0, min($totalMods, (int) $completed));
            $percent   = (int) round(($clamped / $totalMods) * 100);
            $status    = $clamped === 0 ? 'not_started' : ($clamped >= $totalMods ? 'completed' : 'in_progress');

            $upsert = $pdo->prepare(
                'INSERT INTO member_training_progress (user_id, course_id, completed_modules, progress_percent, status, last_updated)
                 VALUES (:uid, :cid, :mods, :pct, :status, CURRENT_TIMESTAMP)
                 ON CONFLICT (user_id, course_id)
                 DO UPDATE SET completed_modules = EXCLUDED.completed_modules,
                               progress_percent  = EXCLUDED.progress_percent,
                               status            = EXCLUDED.status,
                               last_updated      = CURRENT_TIMESTAMP'
            );
            $upsert->execute([
                ':uid'    => $userId,
                ':cid'    => $courseId,
                ':mods'   => $clamped,
                ':pct'    => $percent,
                ':status' => $status,
            ]);

            logActivity($pdo, $userId, currentUserRole(), 'TRAINING_PROGRESS', 'Course "' . $course['title'] . '" updated to ' . $clamped . '/' . $totalMods . ' (' . $percent . '%)');
            setFlash('success', 'Updated "' . $course['title'] . '" to ' . $clamped . '/' . $totalMods . ' modules (' . $percent . '%). Your Dashboard progress bar is synced!');
        }
    }
    redirect('/resources.php#training-courses');
}

// Filters for Resources Library
$catFilter  = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : 'all';
$typeFilter = isset($_GET['type']) && in_array($_GET['type'], ['all', 'tutorial', 'guide', 'video', 'document', 'link'], true)
    ? $_GET['type'] : 'all';
$diffFilter = isset($_GET['level']) && in_array($_GET['level'], ['all', 'beginner', 'intermediate', 'advanced'], true)
    ? $_GET['level'] : 'all';
$search     = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

// Distinct categories for filter dropdown
$categories = $pdo->query('SELECT DISTINCT category FROM resources ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$where  = ['1=1'];
$params = [];

if ($catFilter !== 'all' && $catFilter !== '') {
    $where[]        = 'r.category = :cat';
    $params[':cat'] = $catFilter;
}
if ($typeFilter !== 'all') {
    $where[]          = 'r.resource_type = :rtype';
    $params[':rtype'] = $typeFilter;
}
if ($diffFilter !== 'all') {
    $where[]        = 'r.difficulty_level = :lvl';
    $params[':lvl'] = $diffFilter;
}
if ($search !== '') {
    $where[]      = '(r.title ILIKE :q OR r.description ILIKE :q OR r.category ILIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$resStmt = $pdo->prepare(
    'SELECT r.id, r.title, r.description, r.resource_type, r.category, r.difficulty_level, r.url, r.created_at,
            u.full_name AS author_name
     FROM resources r
     LEFT JOIN users u ON u.id = r.created_by
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY r.created_at DESC'
);
$resStmt->execute($params);
$resources = $resStmt->fetchAll();

// Load Training Courses with member's current progress
$courseStmt = $pdo->prepare(
    "SELECT tc.id, tc.title, tc.description, tc.category, tc.difficulty_level, tc.total_modules,
            COALESCE(mtp.completed_modules, 0)  AS completed_modules,
            COALESCE(mtp.progress_percent, 0)   AS progress_percent,
            COALESCE(mtp.status, 'not_started') AS progress_status
     FROM training_courses tc
     LEFT JOIN member_training_progress mtp
            ON mtp.course_id = tc.id AND mtp.user_id = :uid
     ORDER BY tc.id ASC"
);
$courseStmt->execute([':uid' => $userId]);
$courses = $courseStmt->fetchAll();

$typeIcons = [
    'tutorial' => 'bi-journal-code',
    'guide'    => 'bi-book',
    'video'    => 'bi-play-circle',
    'document' => 'bi-file-earmark-text',
    'link'     => 'bi-link-45deg',
];

$pageTitle = 'Resources & Learning Materials';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="dg-section-eyebrow">Learning Library</div>
                <h1 class="h2 mb-1">Resources, Tutorials &amp; Training Courses</h1>
                <p class="small text-muted mb-0">Explore curated learning materials and update your course progress anytime.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="#training-courses" class="btn btn-sm btn-brand">
                    <i class="bi bi-bar-chart-steps me-1"></i>Training Courses (<?= count($courses) ?>)
                </a>
                <a href="/projects.php" class="btn btn-sm btn-brand-outline">
                    <i class="bi bi-code-slash me-1"></i>Projects
                </a>
            </div>
        </div>

        <?= renderFlash() ?>

        <!-- Search & Filter Bar -->
        <div class="dg-card p-3 mb-4">
            <form method="GET" action="/resources.php" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="q" class="form-label small fw-semibold mb-1">Search</label>
                    <input type="search" class="form-control form-control-sm" id="q" name="q"
                           value="<?= e($search) ?>" placeholder="Search tutorials, topics, keywords...">
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label small fw-semibold mb-1">Category</label>
                    <select class="form-select form-select-sm" id="category" name="category">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="type" class="form-label small fw-semibold mb-1">Type</label>
                    <select class="form-select form-select-sm" id="type" name="type">
                        <option value="all">All Types</option>
                        <?php foreach (['tutorial', 'guide', 'video', 'document', 'link'] as $t): ?>
                            <option value="<?= e($t) ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e(ucfirst($t)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="level" class="form-label small fw-semibold mb-1">Level</label>
                    <select class="form-select form-select-sm" id="level" name="level">
                        <option value="all">All Levels</option>
                        <?php foreach (['beginner', 'intermediate', 'advanced'] as $lv): ?>
                            <option value="<?= e($lv) ?>" <?= $diffFilter === $lv ? 'selected' : '' ?>><?= e(ucfirst($lv)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-sm btn-charcoal">Go</button>
                </div>
            </form>
        </div>

        <!-- Learning Resources Grid -->
        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Learning Materials (<?= count($resources) ?>)</h2>
                <?php if ($catFilter !== 'all' || $typeFilter !== 'all' || $diffFilter !== 'all' || $search !== ''): ?>
                    <a href="/resources.php" class="small fw-semibold">Reset Filters</a>
                <?php endif; ?>
            </div>

            <?php if (empty($resources)): ?>
                <div class="dg-card text-center p-5">
                    <img src="/assets/img/afro-woman-silhouette.svg" alt="No resources" style="max-height: 110px;" class="mb-3 opacity-75">
                    <h3 class="h6 mb-1">No resources match your current filters</h3>
                    <p class="small text-muted mb-3">Try broadening your search or resetting the filters.</p>
                    <a href="/resources.php" class="btn btn-sm btn-brand">Show All Resources</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($resources as $res): ?>
                        <?php $icon = $typeIcons[$res['resource_type']] ?? 'bi-book'; ?>
                        <div class="col-md-6 col-lg-4">
                            <article class="dg-card d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="dg-chip"><?= e($res['category']) ?></span>
                                        <span class="badge bg-dark-subtle text-dark text-capitalize">
                                            <i class="bi <?= e($icon) ?> me-1"></i><?= e($res['resource_type']) ?>
                                        </span>
                                    </div>
                                    <h3 class="h5 mb-2"><?= e($res['title']) ?></h3>
                                    <p class="small text-muted mb-3"><?= e($res['description']) ?></p>
                                </div>

                                <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                    <span class="small text-muted text-capitalize">
                                        <i class="bi bi-speedometer2 me-1" style="color: var(--brand-orange-dark);"></i><?= e($res['difficulty_level']) ?>
                                    </span>
                                    <a href="<?= e($res['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-brand">
                                        Open Material <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Training Courses & Interactive Progress Updater -->
        <section id="training-courses" class="dg-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <div class="dg-section-eyebrow mb-0">Structured Tracks</div>
                    <h2 class="h4 mb-0">Training Courses &amp; Progress</h2>
                    <p class="small text-muted mb-0">Update your completed modules here &mdash; changes automatically sync to your Dashboard progress bars.</p>
                </div>
                <a href="/dashboard.php" class="btn btn-sm btn-brand-outline">View on Dashboard &rarr;</a>
            </div>

            <?php if (empty($courses)): ?>
                <p class="small text-muted mb-0">No training courses published yet.</p>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($courses as $c): ?>
                        <?php
                            $pct   = (int) $c['progress_percent'];
                            $done  = (int) $c['completed_modules'];
                            $total = (int) $c['total_modules'];
                            $st    = $c['progress_status'];
                            $stCls = $st === 'completed' ? 'bg-success-subtle text-success'
                                : ($st === 'in_progress' ? 'bg-warning-subtle text-dark' : 'bg-secondary-subtle text-secondary');
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between bg-light bg-opacity-50">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="dg-chip"><?= e($c['category']) ?></span>
                                        <span class="badge <?= $stCls ?> text-capitalize"><?= e(str_replace('_', ' ', $st)) ?></span>
                                    </div>
                                    <h3 class="h6 mb-1"><?= e($c['title']) ?></h3>
                                    <p class="small text-muted mb-3"><?= e($c['description']) ?></p>
                                </div>

                                <div>
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="fw-semibold"><?= $done ?> / <?= $total ?> modules</span>
                                        <span class="fw-bold"><?= $pct ?>%</span>
                                    </div>
                                    <div class="progress dg-progress mb-3" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: <?= $pct ?>%;"><?= $pct ?>%</div>
                                    </div>

                                    <form method="POST" action="/resources.php" class="d-flex gap-2 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_progress">
                                        <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                                        <select name="completed_modules" class="form-select form-select-sm" aria-label="Completed modules">
                                            <?php for ($m = 0; $m <= $total; $m++): ?>
                                                <option value="<?= $m ?>" <?= $m === $done ? 'selected' : '' ?>>
                                                    <?= $m ?> / <?= $total ?> modules
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-brand text-nowrap">Update</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
