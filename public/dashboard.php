<?php
/**
 * Interactive Member Dashboard (public/dashboard.php) – 15 Marks
 *
 * Features:
 * - Welcome header + profile summary + avatar + interest chips
 * - 4 live KPI stat cards
 * - Interactive TRAINING PROGRESS bars with +1/-1 module controls
 * - PERSONALISED recommendations matched from member interests & experience level
 * - Upcoming events & My registered events (with participation status)
 * - Active announcements, latest learning resources, community projects, recent activity
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireLogin();

$pdo    = get_db();
$userId = currentUserId();

// Handle interactive Training Progress updates (+1 / -1 module)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && postValue('action') === 'update_training') {
    requireValidCsrf();

    $courseId = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
    $delta    = (postValue('direction') === 'dec') ? -1 : 1;

    if ($courseId) {
        $cStmt = $pdo->prepare('SELECT id, total_modules FROM training_courses WHERE id = :cid');
        $cStmt->execute([':cid' => $courseId]);
        $course = $cStmt->fetch();

        if ($course) {
            $totalMods = max(1, (int) $course['total_modules']);

            $pStmt = $pdo->prepare(
                'SELECT completed_modules FROM member_training_progress WHERE user_id = :uid AND course_id = :cid'
            );
            $pStmt->execute([':uid' => $userId, ':cid' => $courseId]);
            $currentMods = (int) ($pStmt->fetchColumn() ?: 0);

            $newMods = max(0, min($totalMods, $currentMods + $delta));
            $percent = (int) round(($newMods / $totalMods) * 100);
            $status  = $newMods === 0 ? 'not_started' : ($newMods >= $totalMods ? 'completed' : 'in_progress');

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
                ':mods'   => $newMods,
                ':pct'    => $percent,
                ':status' => $status,
            ]);

            logActivity($pdo, $userId, currentUserRole(), 'TRAINING_PROGRESS', 'Course #' . $courseId . ' updated to ' . $newMods . '/' . $totalMods . ' (' . $percent . '%)');
            setFlash('success', 'Training progress updated (' . $newMods . '/' . $totalMods . ' modules, ' . $percent . '%).');
        }
    }
    redirect('/dashboard.php');
}

// 1. Load member profile
$profStmt = $pdo->prepare(
    'SELECT u.full_name, u.email, u.role, u.created_at,
            p.bio, p.interests, p.skills, p.experience_level, p.location, p.profile_picture
     FROM users u
     LEFT JOIN member_profiles p ON p.user_id = u.id
     WHERE u.id = :uid LIMIT 1'
);
$profStmt->execute([':uid' => $userId]);
$member = $profStmt->fetch();
$interests = parseInterests($member['interests'] ?? '');
$expLevel  = $member['experience_level'] ?? 'beginner';

// 2. Training courses + member progress
$coursesStmt = $pdo->prepare(
    "SELECT tc.id, tc.title, tc.category, tc.difficulty_level, tc.total_modules,
            COALESCE(mtp.completed_modules, 0) AS completed_modules,
            COALESCE(mtp.progress_percent, 0)  AS progress_percent,
            COALESCE(mtp.status, 'not_started') AS progress_status
     FROM training_courses tc
     LEFT JOIN member_training_progress mtp
            ON mtp.course_id = tc.id AND mtp.user_id = :uid
     ORDER BY mtp.progress_percent DESC NULLS LAST, tc.id ASC"
);
$coursesStmt->execute([':uid' => $userId]);
$trainingCourses = $coursesStmt->fetchAll();

$avgProgress = 0;
$completedCount = 0;
if (!empty($trainingCourses)) {
    $sumPct = 0;
    foreach ($trainingCourses as $tc) {
        $sumPct += (int) $tc['progress_percent'];
        if ($tc['progress_status'] === 'completed') {
            $completedCount++;
        }
    }
    $avgProgress = (int) round($sumPct / count($trainingCourses));
}

// 3. Upcoming events (limit 4)
$upcomingEvents = $pdo->query(
    "SELECT e.id, e.title, e.event_type, e.category, e.event_date, e.location, e.capacity,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status <> 'cancelled') AS reg_count
     FROM events e
     WHERE e.status = 'upcoming' AND e.event_date >= CURRENT_TIMESTAMP - INTERVAL '1 day'
     ORDER BY e.event_date ASC
     LIMIT 4"
)->fetchAll();

// 4. My registered events
$myEventsStmt = $pdo->prepare(
    'SELECT e.id, e.title, e.event_date, e.location, er.status, er.registered_at
     FROM event_registrations er
     JOIN events e ON e.id = er.event_id
     WHERE er.user_id = :uid
     ORDER BY e.event_date DESC
     LIMIT 5'
);
$myEventsStmt->execute([':uid' => $userId]);
$myEvents = $myEventsStmt->fetchAll();

// 5. Personalised Recommendations based on member interests & experience level
$recResources = [];
$recEvents    = [];

if (!empty($interests)) {
    $conditions = [];
    $params     = [];
    foreach ($interests as $i => $tag) {
        $key = ':tag' . $i;
        $conditions[] = "(category ILIKE {$key} OR title ILIKE {$key} OR description ILIKE {$key})";
        $params[$key] = '%' . $tag . '%';
    }
    $whereSql = implode(' OR ', $conditions);

    $rrStmt = $pdo->prepare(
        "SELECT id, title, resource_type, category, difficulty_level, url
         FROM resources
         WHERE ({$whereSql})
         ORDER BY CASE WHEN difficulty_level = :lvl THEN 0 ELSE 1 END, created_at DESC
         LIMIT 4"
    );
    $rrStmt->execute(array_merge($params, [':lvl' => $expLevel]));
    $recResources = $rrStmt->fetchAll();

    $reStmt = $pdo->prepare(
        "SELECT id, title, event_type, category, event_date, location
         FROM events
         WHERE status = 'upcoming' AND ({$whereSql})
         ORDER BY event_date ASC
         LIMIT 3"
    );
    $reStmt->execute($params);
    $recEvents = $reStmt->fetchAll();
}

// Smart fallback: match experience level if no interest keyword matched
if (empty($recResources)) {
    $fallbackStmt = $pdo->prepare(
        'SELECT id, title, resource_type, category, difficulty_level, url
         FROM resources
         WHERE difficulty_level = :lvl
         ORDER BY created_at DESC
         LIMIT 4'
    );
    $fallbackStmt->execute([':lvl' => $expLevel]);
    $recResources = $fallbackStmt->fetchAll();
}

// 6. Active announcements, latest resources, projects
$announcements = $pdo->query(
    'SELECT title, content, created_at FROM announcements WHERE is_active = TRUE ORDER BY created_at DESC LIMIT 3'
)->fetchAll();

$latestResources = $pdo->query(
    'SELECT id, title, resource_type, category, difficulty_level, url FROM resources ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$latestProjects = $pdo->query(
    'SELECT p.id, p.title, p.category, p.status, p.repo_url, u.full_name AS author
     FROM projects p
     LEFT JOIN users u ON u.id = p.created_by
     ORDER BY p.created_at DESC
     LIMIT 3'
)->fetchAll();

// 7. Quick KPI counts
$postsCountStmt = $pdo->prepare('SELECT COUNT(*) FROM community_posts WHERE user_id = :uid');
$postsCountStmt->execute([':uid' => $userId]);
$myPostsCount = (int) $postsCountStmt->fetchColumn();

$mentorCountStmt = $pdo->prepare("SELECT COUNT(*) FROM mentorships WHERE (mentor_id = :uid OR mentee_id = :uid) AND status IN ('pending','active')");
$mentorCountStmt->execute([':uid' => $userId]);
$myMentorshipsCount = (int) $mentorCountStmt->fetchColumn();

// 8. Recent activity timeline (UNION of member's own events, training, posts, mentorships)
$actStmt = $pdo->prepare(
    "(SELECT 'Event' AS kind, ('Registered for ' || e.title) AS label, er.registered_at AS ts
      FROM event_registrations er JOIN events e ON e.id = er.event_id WHERE er.user_id = :uid)
     UNION ALL
     (SELECT 'Training' AS kind, (tc.title || ' (' || mtp.progress_percent || '%)') AS label, mtp.last_updated AS ts
      FROM member_training_progress mtp JOIN training_courses tc ON tc.id = mtp.course_id WHERE mtp.user_id = :uid)
     UNION ALL
     (SELECT 'Forum' AS kind, ('Posted: ' || title) AS label, created_at AS ts
      FROM community_posts WHERE user_id = :uid)
     UNION ALL
     (SELECT 'Mentorship' AS kind, ('Mentorship (' || status || '): ' || topic) AS label, updated_at AS ts
      FROM mentorships WHERE mentor_id = :uid OR mentee_id = :uid)
     ORDER BY ts DESC
     LIMIT 6"
);
$actStmt->execute([':uid' => $userId]);
$recentActivity = $actStmt->fetchAll();

$publicDir = __DIR__;
$pageTitle = 'Dashboard';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <?= renderFlash() ?>

        <!-- ================================================================
             Welcome & Profile Summary Banner
             ================================================================ -->
        <div class="dg-card p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-8 d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                    <img src="<?= e(avatarUrl($member['profile_picture'] ?? null)) ?>"
                         alt="<?= e($member['full_name']) ?> Avatar"
                         class="dg-avatar-lg flex-shrink-0" style="width: 84px; height: 84px;">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge dg-badge-brand text-uppercase"><?= e($member['role']) ?></span>
                            <span class="badge bg-dark-subtle text-dark text-capitalize"><?= e($expLevel) ?></span>
                        </div>
                        <h1 class="h3 mb-1">Welcome back, <?= e($member['full_name']) ?>!</h1>
                        <p class="small text-muted mb-2">
                            <?= !empty($member['bio']) ? e(mb_strimwidth($member['bio'], 0, 140, '...')) : 'Add a short bio and interests on your profile to personalise your learning feed.' ?>
                        </p>
                        <?php if (!empty($interests)): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($interests as $tag): ?>
                                    <span class="dg-chip"><?= e($tag) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                    <a href="/profile.php" class="btn btn-brand btn-sm">
                        <i class="bi bi-pencil-square me-1"></i>Edit Profile
                    </a>
                    <?php if ($member['role'] === 'admin'): ?>
                        <a href="/admin/index.php" class="btn btn-charcoal btn-sm">
                            <i class="bi bi-shield-lock me-1"></i>Admin Panel
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ================================================================
             4 KPI Summary Cards
             ================================================================ -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Training Average</div>
                    <div class="fs-2 fw-bold" style="color: var(--brand-orange-dark);"><?= $avgProgress ?>%</div>
                    <div class="small text-muted"><?= $completedCount ?> of <?= count($trainingCourses) ?> completed</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">My Events</div>
                    <div class="fs-2 fw-bold"><?= count($myEvents) ?></div>
                    <div class="small text-muted"><?= count($upcomingEvents) ?> upcoming open</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Forum Posts</div>
                    <div class="fs-2 fw-bold"><?= $myPostsCount ?></div>
                    <div class="small text-muted">Community discussions</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dg-card dg-stat-card p-3">
                    <div class="small text-muted fw-semibold">Mentorships</div>
                    <div class="fs-2 fw-bold"><?= $myMentorshipsCount ?></div>
                    <div class="small text-muted">Active / pending links</div>
                </div>
            </div>
        </div>

        <!-- ================================================================
             Active Announcements
             ================================================================ -->
        <?php if (!empty($announcements)): ?>
            <div class="dg-card p-3 mb-4" style="border-left: 5px solid var(--brand-orange);">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-megaphone-fill" style="color: var(--brand-orange-dark);"></i>
                    <h2 class="h6 mb-0">Organisation Announcements</h2>
                </div>
                <?php foreach ($announcements as $idx => $ann): ?>
                    <div class="<?= $idx > 0 ? 'border-top pt-2 mt-2' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                            <strong class="small"><?= e($ann['title']) ?></strong>
                            <span class="small text-muted"><?= e(formatDate($ann['created_at'])) ?></span>
                        </div>
                        <p class="small text-muted mb-0"><?= e($ann['content']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Main Column (8 cols) -->
            <div class="col-lg-8 d-grid gap-4">
                <!-- Interactive Training Progress -->
                <section class="dg-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="dg-section-eyebrow mb-0">Learning Tracker</div>
                            <h2 class="h5 mb-0">Your Training Progress</h2>
                        </div>
                        <span class="badge dg-badge-brand"><?= $avgProgress ?>% Overall</span>
                    </div>

                    <?php if (empty($trainingCourses)): ?>
                        <p class="small text-muted mb-0">No training courses available yet.</p>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($trainingCourses as $course): ?>
                                <?php
                                    $pct    = (int) $course['progress_percent'];
                                    $status = $course['progress_status'];
                                    $badgeClass = $status === 'completed' ? 'bg-success-subtle text-success'
                                        : ($status === 'in_progress' ? 'bg-warning-subtle text-dark' : 'bg-secondary-subtle text-secondary');
                                ?>
                                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div>
                                            <strong class="d-block"><?= e($course['title']) ?></strong>
                                            <span class="small text-muted">
                                                <?= e($course['category']) ?> &bull; <?= e(ucfirst($course['difficulty_level'])) ?>
                                                &bull; <?= (int) $course['completed_modules'] ?>/<?= (int) $course['total_modules'] ?> modules
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge <?= $badgeClass ?> text-capitalize"><?= e(str_replace('_', ' ', $status)) ?></span>
                                            <form method="POST" action="/dashboard.php" class="d-inline-flex gap-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_training">
                                                <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                                                <button type="submit" name="direction" value="dec" class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        title="Decrease completed modules" <?= (int) $course['completed_modules'] <= 0 ? 'disabled' : '' ?>>&minus;</button>
                                                <button type="submit" name="direction" value="inc" class="btn btn-sm btn-brand py-0 px-2"
                                                        title="Mark next module complete" <?= (int) $course['completed_modules'] >= (int) $course['total_modules'] ? 'disabled' : '' ?>>+1</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="progress dg-progress" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar" style="width: <?= $pct ?>%;"><?= $pct ?>%</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Personalised Recommendations -->
                <section class="dg-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <div class="dg-section-eyebrow mb-0">Personalised For You</div>
                            <h2 class="h5 mb-0">Recommended Based on Your Interests &amp; Level</h2>
                        </div>
                        <a href="/profile.php" class="small fw-semibold">Update Interests &rarr;</a>
                    </div>

                    <?php if (empty($interests)): ?>
                        <div class="dg-placeholder-note mb-3">
                            Tip: Add your interests on your <a href="/profile.php" class="fw-bold">Profile page</a> (e.g., <em>Python, HTML/CSS, Web Development</em>) to get even better recommendations. Showing items for your <strong><?= e($expLevel) ?></strong> level.
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <?php foreach ($recResources as $res): ?>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="dg-chip"><?= e($res['category']) ?></span>
                                            <span class="small text-muted text-capitalize"><?= e($res['resource_type']) ?></span>
                                        </div>
                                        <h3 class="h6 mb-1"><?= e($res['title']) ?></h3>
                                        <div class="small text-muted mb-2 text-capitalize">Level: <?= e($res['difficulty_level']) ?></div>
                                    </div>
                                    <a href="<?= e($res['url']) ?>" target="_blank" rel="noopener noreferrer" class="small fw-bold">
                                        Open Resource <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php foreach ($recEvents as $ev): ?>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border h-100" style="background-color: var(--brand-warm-light);">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge dg-badge-brand">Recommended Event</span>
                                        <span class="small text-muted"><?= e(formatDate($ev['event_date'])) ?></span>
                                    </div>
                                    <h3 class="h6 mb-1"><?= e($ev['title']) ?></h3>
                                    <div class="small text-muted"><?= e($ev['category']) ?> &bull; <?= e($ev['location']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Upcoming Events & My Registered Events -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <section class="dg-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 mb-0"><i class="bi bi-calendar-event me-2" style="color: var(--brand-orange-dark);"></i>Upcoming Events</h2>
                                <a href="<?= is_file($publicDir . '/events.php') ? '/events.php' : '#' ?>"
                                   class="small fw-semibold" <?= is_file($publicDir . '/events.php') ? '' : 'data-placeholder-page="Events"' ?>>View All</a>
                            </div>
                            <?php if (empty($upcomingEvents)): ?>
                                <p class="small text-muted mb-0">No upcoming events scheduled yet.</p>
                            <?php else: ?>
                                <div class="d-grid gap-3">
                                    <?php foreach ($upcomingEvents as $ev): ?>
                                        <div class="border-bottom pb-2">
                                            <div class="fw-semibold small"><?= e($ev['title']) ?></div>
                                            <div class="small text-muted">
                                                <i class="bi bi-clock me-1"></i><?= e(formatDate($ev['event_date'], 'M j, Y g:i A')) ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-geo-alt me-1"></i><?= e($ev['location']) ?> &bull; <?= (int) $ev['reg_count'] ?>/<?= (int) $ev['capacity'] ?> seats
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <div class="col-md-6">
                        <section class="dg-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 mb-0"><i class="bi bi-check2-circle me-2" style="color: var(--brand-orange-dark);"></i>My Registered Events</h2>
                            </div>
                            <?php if (empty($myEvents)): ?>
                                <p class="small text-muted mb-0">You have not registered for any events yet.</p>
                            <?php else: ?>
                                <div class="d-grid gap-3">
                                    <?php foreach ($myEvents as $me): ?>
                                        <?php
                                            $stBadge = $me['status'] === 'attended' ? 'bg-success-subtle text-success'
                                                : ($me['status'] === 'cancelled' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-dark');
                                        ?>
                                        <div class="border-bottom pb-2 d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="fw-semibold small"><?= e($me['title']) ?></div>
                                                <div class="small text-muted"><?= e(formatDate($me['event_date'])) ?></div>
                                            </div>
                                            <span class="badge <?= $stBadge ?> text-capitalize"><?= e($me['status']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar Column (4 cols) -->
            <div class="col-lg-4 d-grid gap-4 align-content-start">
                <!-- Latest Resources -->
                <section class="dg-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0"><i class="bi bi-book-half me-2" style="color: var(--brand-orange-dark);"></i>Latest Resources</h2>
                        <a href="<?= is_file($publicDir . '/resources.php') ? '/resources.php' : '#' ?>"
                           class="small fw-semibold" <?= is_file($publicDir . '/resources.php') ? '' : 'data-placeholder-page="Resources"' ?>>Library</a>
                    </div>
                    <div class="d-grid gap-2">
                        <?php foreach ($latestResources as $lr): ?>
                            <a href="<?= e($lr['url']) ?>" target="_blank" rel="noopener noreferrer"
                               class="p-2 rounded-3 border d-block text-decoration-none">
                                <div class="fw-semibold small text-dark"><?= e($lr['title']) ?></div>
                                <div class="small text-muted"><?= e($lr['category']) ?> &bull; <?= e(ucfirst($lr['resource_type'])) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Community Projects -->
                <section class="dg-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0"><i class="bi bi-code-slash me-2" style="color: var(--brand-orange-dark);"></i>Community Projects</h2>
                        <a href="<?= is_file($publicDir . '/projects.php') ? '/projects.php' : '#' ?>"
                           class="small fw-semibold" <?= is_file($publicDir . '/projects.php') ? '' : 'data-placeholder-page="Projects"' ?>>All</a>
                    </div>
                    <?php if (empty($latestProjects)): ?>
                        <p class="small text-muted mb-0">No projects published yet.</p>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($latestProjects as $proj): ?>
                                <div class="p-2 rounded-3 border">
                                    <div class="fw-semibold small"><?= e($proj['title']) ?></div>
                                    <div class="small text-muted"><?= e($proj['category']) ?> &bull; by <?= e($proj['author'] ?: 'Community') ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Recent Activity -->
                <section class="dg-card">
                    <h2 class="h6 mb-3"><i class="bi bi-activity me-2" style="color: var(--brand-orange-dark);"></i>Recent Activity</h2>
                    <?php if (empty($recentActivity)): ?>
                        <p class="small text-muted mb-0">Your recent registrations, training updates, and forum activity will appear here.</p>
                    <?php else: ?>
                        <ul class="list-unstyled d-grid gap-2 mb-0">
                            <?php foreach ($recentActivity as $act): ?>
                                <li class="small border-start border-3 ps-2" style="border-color: var(--brand-orange) !important;">
                                    <span class="fw-bold"><?= e($act['kind']) ?>:</span> <?= e($act['label']) ?>
                                    <div class="text-muted" style="font-size: 0.78rem;"><?= e(formatDate($act['ts'], 'M j, Y')) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
