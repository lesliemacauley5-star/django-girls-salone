<?php
/**
 * Community Projects Showcase (public/projects.php)
 *
 * - Displays community and learning projects with description, category, status,
 *   author, and repository/demo links.
 * - Search and filter by status and category.
 * - Logged-in members can submit a new project (CSRF-protected POST).
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

startSecureSession();

$pdo        = get_db();
$isLoggedIn = isLoggedIn();
$userId     = currentUserId();
$errors     = [];

// Handle new project submission by logged-in members
if ($_SERVER['REQUEST_METHOD'] === 'POST' && postValue('action') === 'create_project') {
    requireLogin();
    requireValidCsrf();

    $title       = postValue('title');
    $description = postValue('description');
    $category    = postValue('category', 'Web Development');
    $repoUrl     = postValue('repo_url');
    $demoUrl     = postValue('demo_url');
    $status      = postValue('status', 'active');

    if ($title === '' || mb_strlen($title) < 3) {
        $errors[] = 'Project title must be at least 3 characters.';
    }
    if ($description === '' || mb_strlen($description) < 10) {
        $errors[] = 'Please provide a short project description (at least 10 characters).';
    }
    if ($repoUrl !== '' && !filter_var($repoUrl, FILTER_VALIDATE_URL)) {
        $errors[] = 'Repository URL must be a valid link (e.g. https://github.com/...).';
    }
    if ($demoUrl !== '' && !filter_var($demoUrl, FILTER_VALIDATE_URL)) {
        $errors[] = 'Live Demo URL must be a valid link (starting with https://).';
    }
    if (!in_array($status, ['active', 'completed'], true)) {
        $status = 'active';
    }

    if (empty($errors)) {
        $ins = $pdo->prepare(
            'INSERT INTO projects (title, description, category, repo_url, demo_url, status, created_by)
             VALUES (:title, :desc, :cat, :repo, :demo, :status, :uid)'
        );
        $ins->execute([
            ':title'  => mb_substr($title, 0, 180),
            ':desc'   => $description,
            ':cat'    => mb_substr($category, 0, 60),
            ':repo'   => mb_substr($repoUrl, 0, 255),
            ':demo'   => mb_substr($demoUrl, 0, 255),
            ':status' => $status,
            ':uid'    => $userId,
        ]);

        logActivity($pdo, $userId, currentUserRole(), 'PROJECT_CREATE', 'Submitted project: ' . $title);
        setFlash('success', 'Project "' . $title . '" has been added to the showcase!');
        redirect('/projects.php');
    }
}

// Filters
$statusFilter = isset($_GET['status']) && in_array($_GET['status'], ['all', 'active', 'completed', 'archived'], true)
    ? $_GET['status'] : 'all';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$where  = ['1=1'];
$params = [];

if ($statusFilter !== 'all') {
    $where[]           = 'p.status = :status';
    $params[':status'] = $statusFilter;
}
if ($search !== '') {
    $where[]      = '(p.title ILIKE :q OR p.description ILIKE :q OR p.category ILIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    'SELECT p.id, p.title, p.description, p.category, p.repo_url, p.demo_url, p.status, p.created_at,
            u.id AS author_id, u.full_name AS author_name
     FROM projects p
     LEFT JOIN users u ON u.id = p.created_by
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.created_at DESC'
);
$stmt->execute($params);
$projects = $stmt->fetchAll();

$pageTitle = 'Projects';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="dg-section-eyebrow">Community Showcase</div>
                <h1 class="h2 mb-1">Member &amp; Learning Projects</h1>
                <p class="small text-muted mb-0">Explore projects built by Django Girls Salone members and mentors.</p>
            </div>
            <?php if ($isLoggedIn): ?>
                <button class="btn btn-brand btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#submitProjectForm">
                    <i class="bi bi-plus-circle me-1"></i>Submit a Project
                </button>
            <?php endif; ?>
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

        <!-- Collapsible Submit Project Form -->
        <?php if ($isLoggedIn): ?>
            <div class="collapse <?= !empty($errors) ? 'show' : '' ?> mb-4" id="submitProjectForm">
                <div class="dg-card">
                    <h2 class="h5 mb-3">Share Your Project</h2>
                    <form method="POST" action="/projects.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create_project">

                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label for="title" class="form-label small fw-semibold">Project Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required maxlength="180"
                                       value="<?= e(postValue('title')) ?>" placeholder="e.g., My First Portfolio Site">
                            </div>
                            <div class="col-md-4">
                                <label for="category" class="form-label small fw-semibold">Category *</label>
                                <input type="text" class="form-control" id="category" name="category" required maxlength="60"
                                       value="<?= e(postValue('category', 'Web Development')) ?>" placeholder="Python, HTML/CSS, Django...">
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label small fw-semibold">Status *</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Active (In Progress)</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="2" required
                                      placeholder="What does your project do and what technologies did you use?"><?= e(postValue('description')) ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="repo_url" class="form-label small fw-semibold">GitHub Repository URL (optional)</label>
                                <input type="url" class="form-control" id="repo_url" name="repo_url"
                                       value="<?= e(postValue('repo_url')) ?>" placeholder="https://github.com/username/project">
                            </div>
                            <div class="col-md-6">
                                <label for="demo_url" class="form-label small fw-semibold">Live Demo URL (optional)</label>
                                <input type="url" class="form-control" id="demo_url" name="demo_url"
                                       value="<?= e(postValue('demo_url')) ?>" placeholder="https://example.com">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-brand btn-sm">
                            <i class="bi bi-check-lg me-1"></i>Publish Project
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Filter & Search -->
        <div class="dg-card p-3 mb-4">
            <form method="GET" action="/projects.php" class="row g-2 align-items-center">
                <div class="col-md-5 d-flex flex-wrap gap-1">
                    <?php foreach (['all' => 'All', 'active' => 'Active', 'completed' => 'Completed', 'archived' => 'Archived'] as $k => $lbl): ?>
                        <a href="/projects.php?status=<?= e($k) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
                           class="btn btn-sm <?= $statusFilter === $k ? 'btn-brand' : 'btn-outline-secondary' ?>">
                            <?= e($lbl) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="col-md-5">
                    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                    <input type="search" class="form-control form-control-sm" name="q" value="<?= e($search) ?>"
                           placeholder="Search projects by title, category, or description...">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-charcoal">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Projects Grid -->
        <?php if (empty($projects)): ?>
            <div class="dg-card text-center p-5">
                <img src="/assets/img/afro-woman-silhouette.svg" alt="No projects" style="max-height: 110px;" class="mb-3 opacity-75">
                <h2 class="h6 mb-1">No projects matched your search</h2>
                <p class="small text-muted mb-3">Try clearing the filter or be the first to submit a project!</p>
                <a href="/projects.php" class="btn btn-sm btn-brand">Show All Projects</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($projects as $proj): ?>
                    <?php
                        $stBadge = $proj['status'] === 'completed' ? 'bg-success-subtle text-success'
                            : ($proj['status'] === 'archived' ? 'bg-secondary-subtle text-secondary' : 'bg-warning-subtle text-dark');
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="dg-card d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <span class="dg-chip"><?= e($proj['category']) ?></span>
                                    <span class="badge <?= $stBadge ?> text-capitalize"><?= e($proj['status']) ?></span>
                                </div>
                                <h2 class="h5 mb-2"><?= e($proj['title']) ?></h2>
                                <p class="small text-muted mb-3"><?= e($proj['description']) ?></p>
                            </div>

                            <div class="pt-3 border-top">
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-person me-1"></i>
                                    <?php if ($proj['author_id'] && $isLoggedIn): ?>
                                        <a href="/profile.php?id=<?= (int) $proj['author_id'] ?>" class="fw-semibold"><?= e($proj['author_name']) ?></a>
                                    <?php else: ?>
                                        <span><?= e($proj['author_name'] ?: 'Community') ?></span>
                                    <?php endif; ?>
                                    &bull; <?= e(formatDate($proj['created_at'])) ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if (!empty($proj['repo_url'])): ?>
                                        <a href="<?= e($proj['repo_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark flex-grow-1">
                                            <i class="bi bi-github me-1"></i>Repository
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($proj['demo_url'])): ?>
                                        <a href="<?= e($proj['demo_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-brand flex-grow-1">
                                            <i class="bi bi-box-arrow-up-right me-1"></i>Live Demo
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
