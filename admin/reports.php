<?php
/**
 * Admin Reports & Analytics (admin/reports.php)
 *
 * Protected by requireAdmin().
 * - Engagement & participation analytics across users, events, training, community, mentorships
 * - Interactive Chart.js charts via CDN
 * - Printable report view (window.print()) + downloadable CSV export (?export=csv)
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();

$pdo = get_db();

// 1. Role distribution
$roleStats = $pdo->query('SELECT role, COUNT(*) AS cnt FROM users GROUP BY role ORDER BY role')->fetchAll();

// 2. Event registration & attendance report
$eventStats = $pdo->query(
    "SELECT e.title, e.event_type, e.event_date, e.capacity,
            COUNT(er.id) FILTER (WHERE er.status IN ('registered','attended')) AS registered_count,
            COUNT(er.id) FILTER (WHERE er.status = 'attended') AS attended_count,
            COUNT(er.id) FILTER (WHERE er.status = 'cancelled') AS cancelled_count
     FROM events e
     LEFT JOIN event_registrations er ON er.event_id = e.id
     GROUP BY e.id
     ORDER BY e.event_date DESC"
)->fetchAll();

// 3. Training course completion report
$trainingStats = $pdo->query(
    "SELECT tc.title, tc.category, tc.total_modules,
            COUNT(mtp.id) AS enrolled,
            COALESCE(ROUND(AVG(mtp.progress_percent)), 0) AS avg_progress,
            COUNT(mtp.id) FILTER (WHERE mtp.status = 'completed') AS completed_members
     FROM training_courses tc
     LEFT JOIN member_training_progress mtp ON mtp.course_id = tc.id
     GROUP BY tc.id
     ORDER BY tc.id ASC"
)->fetchAll();

// 4. Community & mentorship summary
$summary = [
    'total_users'         => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'new_users_month'     => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= date_trunc('month', CURRENT_TIMESTAMP)")->fetchColumn(),
    'total_posts'         => (int) $pdo->query('SELECT COUNT(*) FROM community_posts')->fetchColumn(),
    'total_comments'      => (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(),
    'active_mentorships'  => (int) $pdo->query("SELECT COUNT(*) FROM mentorships WHERE status = 'active'")->fetchColumn(),
    'completed_mentors'   => (int) $pdo->query("SELECT COUNT(*) FROM mentorships WHERE status = 'completed'")->fetchColumn(),
    'total_resources'     => (int) $pdo->query('SELECT COUNT(*) FROM resources')->fetchColumn(),
    'total_projects'      => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
];

// CSV Export Handler
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'djangogirls_salone_report_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Django Girls Salone - Engagement & Participation Report', date('Y-m-d H:i')]);
    fputcsv($out, []);
    fputcsv($out, ['SECTION 1: PLATFORM SUMMARY']);
    fputcsv($out, ['Metric', 'Value']);
    fputcsv($out, ['Total Users', $summary['total_users']]);
    fputcsv($out, ['New Users This Month', $summary['new_users_month']]);
    fputcsv($out, ['Community Posts', $summary['total_posts']]);
    fputcsv($out, ['Community Comments', $summary['total_comments']]);
    fputcsv($out, ['Active Mentorships', $summary['active_mentorships']]);
    fputcsv($out, ['Completed Mentorships', $summary['completed_mentors']]);
    fputcsv($out, ['Learning Resources', $summary['total_resources']]);
    fputcsv($out, ['Community Projects', $summary['total_projects']]);

    fputcsv($out, []);
    fputcsv($out, ['SECTION 2: EVENT PARTICIPATION']);
    fputcsv($out, ['Event Title', 'Type', 'Date', 'Capacity', 'Registered', 'Attended', 'Cancelled', 'Attendance Rate (%)']);
    foreach ($eventStats as $es) {
        $reg = (int) $es['registered_count'];
        $att = (int) $es['attended_count'];
        $rate = $reg > 0 ? round(($att / $reg) * 100) : 0;
        fputcsv($out, [$es['title'], $es['event_type'], $es['event_date'], $es['capacity'], $reg, $att, (int) $es['cancelled_count'], $rate . '%']);
    }

    fputcsv($out, []);
    fputcsv($out, ['SECTION 3: TRAINING PROGRESS']);
    fputcsv($out, ['Course Title', 'Category', 'Enrolled Members', 'Average Progress (%)', 'Completed Members']);
    foreach ($trainingStats as $ts) {
        fputcsv($out, [$ts['title'], $ts['category'], (int) $ts['enrolled'], (int) $ts['avg_progress'] . '%', (int) $ts['completed_members']]);
    }
    fclose($out);
    exit;
}

// Prepare JSON for Chart.js
$eventLabels = array_map(static fn($r) => mb_strimwidth($r['title'], 0, 26, '...'), $eventStats);
$eventRegData = array_map(static fn($r) => (int) $r['registered_count'], $eventStats);
$eventAttData = array_map(static fn($r) => (int) $r['attended_count'], $eventStats);

$roleLabels = array_map(static fn($r) => ucfirst($r['role']), $roleStats);
$roleCounts = array_map(static fn($r) => (int) $r['cnt'], $roleStats);

$pageTitle   = 'Reports & Analytics – Admin';
$basePath    = '/';
$activeAdmin = 'reports';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
                <h1 class="h3 mb-0">Engagement &amp; Participation Reports</h1>
                <div class="small text-muted">Generated on <?= e(date('F j, Y \a\t g:i A')) ?></div>
            </div>
            <div class="d-flex gap-2 no-print">
                <a href="/admin/reports.php?export=csv" class="btn btn-sm btn-brand">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-charcoal">
                    <i class="bi bi-printer me-1"></i>Print Report
                </button>
            </div>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="dg-card">
                    <h2 class="h6 mb-3">Event Registrations vs. Attendance</h2>
                    <canvas id="eventsChart" height="120"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="dg-card">
                    <h2 class="h6 mb-3">Members by Role</h2>
                    <canvas id="rolesChart" height="220"></canvas>
                </div>
            </div>
        </div>

        <!-- Event Participation Table -->
        <section class="dg-card mb-4">
            <h2 class="h5 mb-3">Event Participation Breakdown</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Event</th><th>Type</th><th>Date</th><th>Capacity</th><th>Registered</th><th>Attended</th><th>Cancelled</th><th>Attendance Rate</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventStats as $es): ?>
                            <?php
                                $reg  = (int) $es['registered_count'];
                                $att  = (int) $es['attended_count'];
                                $rate = $reg > 0 ? (int) round(($att / $reg) * 100) : 0;
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($es['title']) ?></td>
                                <td class="text-capitalize"><?= e($es['event_type']) ?></td>
                                <td><?= e(formatDate($es['event_date'])) ?></td>
                                <td><?= (int) $es['capacity'] ?></td>
                                <td><?= $reg ?></td>
                                <td class="text-success fw-semibold"><?= $att ?></td>
                                <td class="text-danger"><?= (int) $es['cancelled_count'] ?></td>
                                <td><span class="badge dg-badge-brand"><?= $rate ?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Training & Community Engagement Tables -->
        <div class="row g-4">
            <div class="col-lg-7">
                <section class="dg-card">
                    <h2 class="h5 mb-3">Training Course Engagement</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                                <tr><th>Course</th><th>Category</th><th>Enrolled</th><th>Avg Progress</th><th>Completed</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trainingStats as $ts): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($ts['title']) ?></td>
                                        <td><?= e($ts['category']) ?></td>
                                        <td><?= (int) $ts['enrolled'] ?></td>
                                        <td><?= (int) $ts['avg_progress'] ?>%</td>
                                        <td class="text-success fw-semibold"><?= (int) $ts['completed_members'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-lg-5">
                <section class="dg-card">
                    <h2 class="h5 mb-3">Community &amp; Platform Totals</h2>
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Total Registered Accounts</span><strong><?= $summary['total_users'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>New Accounts This Month</span><strong><?= $summary['new_users_month'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Forum Posts / Comments</span><strong><?= $summary['total_posts'] ?> / <?= $summary['total_comments'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Active / Completed Mentorships</span><strong><?= $summary['active_mentorships'] ?> / <?= $summary['completed_mentors'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Learning Resources / Projects</span><strong><?= $summary['total_resources'] ?> / <?= $summary['total_projects'] ?></strong></li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</main>

<!-- Chart.js via CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    new Chart(document.getElementById('eventsChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($eventLabels) ?>,
            datasets: [
                { label: 'Registered', data: <?= json_encode($eventRegData) ?>, backgroundColor: '#F7941D', borderRadius: 6 },
                { label: 'Attended',   data: <?= json_encode($eventAttData) ?>, backgroundColor: '#1A1A1A', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('rolesChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($roleLabels) ?>,
            datasets: [{
                data: <?= json_encode($roleCounts) ?>,
                backgroundColor: ['#F7941D', '#C67617', '#1A1A1A'],
                borderWidth: 2
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
