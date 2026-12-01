<?php
/**
 * Events and Workshops Page (public/events.php) – 10 Marks
 *
 * - Displays upcoming events, workshops, training sessions, and meetups
 *   (title, description, date, time, venue, type, seats left)
 * - Filter by event type and keyword search
 * - CSRF-protected Register / Cancel with duplicate prevention & capacity check
 * - "My Events" section to track participation status (registered, attended, cancelled)
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

startSecureSession();

$pdo        = get_db();
$isLoggedIn = isLoggedIn();
$userId     = currentUserId();

// Handle Register / Cancel POST actions (logged-in users only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    requireValidCsrf();

    $action  = postValue('action');
    $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

    if (!$eventId) {
        setFlash('danger', 'Invalid event selected.');
        redirect('/events.php');
    }

    if ($action === 'register') {
        try {
            $pdo->beginTransaction();

            // Lock event row to enforce capacity safely
            $evStmt = $pdo->prepare('SELECT id, title, capacity, status FROM events WHERE id = :eid FOR UPDATE');
            $evStmt->execute([':eid' => $eventId]);
            $event = $evStmt->fetch();

            if (!$event || $event['status'] !== 'upcoming') {
                $pdo->rollBack();
                setFlash('warning', 'This event is no longer open for registration.');
                redirect('/events.php');
            }

            // Check existing registration for this member
            $exStmt = $pdo->prepare('SELECT id, status FROM event_registrations WHERE event_id = :eid AND user_id = :uid');
            $exStmt->execute([':eid' => $eventId, ':uid' => $userId]);
            $existing = $exStmt->fetch();

            if ($existing && in_array($existing['status'], ['registered', 'attended'], true)) {
                $pdo->rollBack();
                setFlash('info', 'You are already registered for "' . $event['title'] . '".');
                redirect('/events.php');
            }

            // Count active seats taken
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = :eid AND status IN ('registered', 'attended')");
            $cntStmt->execute([':eid' => $eventId]);
            $seatsTaken = (int) $cntStmt->fetchColumn();

            if ($seatsTaken >= (int) $event['capacity']) {
                $pdo->rollBack();
                setFlash('warning', 'Sorry, "' . $event['title'] . '" is currently full.');
                redirect('/events.php');
            }

            if ($existing) {
                // Re-activate a previously cancelled registration
                $upd = $pdo->prepare(
                    "UPDATE event_registrations
                     SET status = 'registered', registered_at = CURRENT_TIMESTAMP
                     WHERE id = :id"
                );
                $upd->execute([':id' => $existing['id']]);
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO event_registrations (event_id, user_id, status)
                     VALUES (:eid, :uid, 'registered')"
                );
                $ins->execute([':eid' => $eventId, ':uid' => $userId]);
            }

            $pdo->commit();
            logActivity($pdo, $userId, currentUserRole(), 'EVENT_REGISTER', 'Registered for event #' . $eventId . ': ' . $event['title']);
            setFlash('success', 'You have successfully registered for "' . $event['title'] . '"!');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'Could not complete event registration. Please try again.');
        }
        redirect('/events.php');
    }

    if ($action === 'cancel') {
        $upd = $pdo->prepare(
            "UPDATE event_registrations
             SET status = 'cancelled'
             WHERE event_id = :eid AND user_id = :uid AND status = 'registered'"
        );
        $upd->execute([':eid' => $eventId, ':uid' => $userId]);

        if ($upd->rowCount() > 0) {
            logActivity($pdo, $userId, currentUserRole(), 'EVENT_CANCEL', 'Cancelled registration for event #' . $eventId);
            setFlash('info', 'Your event registration has been cancelled.');
        } else {
            setFlash('warning', 'No active registration found to cancel.');
        }
        redirect('/events.php');
    }
}

// Filters
$allowedTypes = ['all', 'workshop', 'training', 'meetup', 'event'];
$typeFilter   = isset($_GET['type']) && in_array($_GET['type'], $allowedTypes, true) ? $_GET['type'] : 'all';
$search       = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

// Query upcoming events with seats taken
$where  = ["e.status = 'upcoming'"];
$params = [];

if ($typeFilter !== 'all') {
    $where[]         = 'e.event_type = :etype';
    $params[':etype'] = $typeFilter;
}
if ($search !== '') {
    $where[]      = '(e.title ILIKE :q OR e.description ILIKE :q OR e.location ILIKE :q OR e.category ILIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$sql = "SELECT e.id, e.title, e.description, e.event_type, e.category,
               e.event_date, e.end_date, e.location, e.online_link, e.capacity, e.status,
               (SELECT COUNT(*) FROM event_registrations er
                WHERE er.event_id = e.id AND er.status IN ('registered', 'attended')) AS seats_taken
        FROM events e
        WHERE " . implode(' AND ', $where) . "
        ORDER BY e.event_date ASC";

$evStmt = $pdo->prepare($sql);
$evStmt->execute($params);
$upcomingEvents = $evStmt->fetchAll();

// Member's registrations (for button states and "My Events" participation tracker)
$myRegistrations = [];
$myStatusByEvent = [];
$trackCounts     = ['registered' => 0, 'attended' => 0, 'cancelled' => 0];

if ($isLoggedIn) {
    $myStmt = $pdo->prepare(
        'SELECT er.id AS reg_id, er.event_id, er.status, er.registered_at, er.attended_at,
                e.title, e.event_type, e.event_date, e.location, e.status AS event_status
         FROM event_registrations er
         JOIN events e ON e.id = er.event_id
         WHERE er.user_id = :uid
         ORDER BY e.event_date DESC'
    );
    $myStmt->execute([':uid' => $userId]);
    $myRegistrations = $myStmt->fetchAll();

    foreach ($myRegistrations as $reg) {
        $myStatusByEvent[(int) $reg['event_id']] = $reg['status'];
        if (isset($trackCounts[$reg['status']])) {
            $trackCounts[$reg['status']]++;
        }
    }
}

$pageTitle = 'Events & Workshops';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <!-- Header & Filter Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="dg-section-eyebrow">Community Calendar</div>
                <h1 class="h2 mb-1">Events, Workshops &amp; Training Sessions</h1>
                <p class="small text-muted mb-0">Register for upcoming hands-on sessions and track your participation history.</p>
            </div>
            <?php if ($isLoggedIn): ?>
                <a href="#my-events" class="btn btn-sm btn-brand-outline">
                    <i class="bi bi-check2-square me-1"></i>My Events (<?= count($myRegistrations) ?>)
                </a>
            <?php endif; ?>
        </div>

        <?= renderFlash() ?>

        <!-- Filter & Search Form -->
        <div class="dg-card p-3 mb-4">
            <form method="GET" action="/events.php" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="d-flex flex-wrap gap-1">
                        <?php
                            $typeLabels = [
                                'all'      => 'All Types',
                                'workshop' => 'Workshops',
                                'training' => 'Training',
                                'meetup'   => 'Meetups',
                                'event'    => 'Events',
                            ];
                        ?>
                        <?php foreach ($typeLabels as $key => $label): ?>
                            <a href="/events.php?type=<?= e($key) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
                               class="btn btn-sm <?= $typeFilter === $key ? 'btn-brand' : 'btn-outline-secondary' ?>">
                                <?= e($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-5">
                    <input type="hidden" name="type" value="<?= e($typeFilter) ?>">
                    <input type="search" class="form-control form-control-sm" name="q"
                           value="<?= e($search) ?>" placeholder="Search by title, topic, or venue...">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-charcoal">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Upcoming Events Grid -->
        <section class="mb-5">
            <h2 class="h5 mb-3">Upcoming Sessions (<?= count($upcomingEvents) ?>)</h2>

            <?php if (empty($upcomingEvents)): ?>
                <div class="dg-card text-center p-5">
                    <img src="/assets/img/afro-woman-silhouette.svg" alt="No events illustration" style="max-height: 120px;" class="mb-3 opacity-75">
                    <h3 class="h6 mb-1">No matching upcoming events found</h3>
                    <p class="small text-muted mb-3">Try clearing your filter or check back soon for new workshops.</p>
                    <a href="/events.php" class="btn btn-sm btn-brand">Show All Events</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($upcomingEvents as $ev): ?>
                        <?php
                            $eid       = (int) $ev['id'];
                            $seatsLeft = max(0, (int) $ev['capacity'] - (int) $ev['seats_taken']);
                            $myStatus  = $myStatusByEvent[$eid] ?? null;
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <article class="dg-card d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge dg-badge-brand text-capitalize"><?= e($ev['event_type']) ?></span>
                                        <span class="dg-chip"><?= e($ev['category']) ?></span>
                                    </div>

                                    <h3 class="h5 mb-2"><?= e($ev['title']) ?></h3>
                                    <p class="small text-muted mb-3"><?= e($ev['description']) ?></p>

                                    <ul class="list-unstyled small d-grid gap-1 mb-3 text-muted">
                                        <li><i class="bi bi-calendar3 me-2" style="color: var(--brand-orange-dark);"></i><strong>Date:</strong> <?= e(formatDate($ev['event_date'], 'D, M j, Y')) ?></li>
                                        <li><i class="bi bi-clock me-2" style="color: var(--brand-orange-dark);"></i><strong>Time:</strong> <?= e(formatDate($ev['event_date'], 'g:i A')) ?><?= $ev['end_date'] ? ' – ' . e(formatDate($ev['end_date'], 'g:i A')) : '' ?> GMT</li>
                                        <li><i class="bi bi-geo-alt me-2" style="color: var(--brand-orange-dark);"></i><strong>Venue:</strong> <?= e($ev['location']) ?></li>
                                        <?php if (!empty($ev['online_link'])): ?>
                                            <li>
                                                <i class="bi bi-camera-video me-2" style="color: var(--brand-orange-dark);"></i>
                                                <strong>Online:</strong>
                                                <a href="<?= e($ev['online_link']) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                                    Join Online Session <i class="bi bi-box-arrow-up-right ms-1"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <li>
                                            <i class="bi bi-people me-2" style="color: var(--brand-orange-dark);"></i>
                                            <strong>Seats Left:</strong>
                                            <span class="<?= $seatsLeft === 0 ? 'text-danger fw-bold' : 'fw-semibold text-dark' ?>">
                                                <?= $seatsLeft ?> of <?= (int) $ev['capacity'] ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="pt-3 border-top">
                                    <?php if (!$isLoggedIn): ?>
                                        <a href="/login.php" class="btn btn-brand btn-sm w-100">Login to Register</a>
                                    <?php elseif ($myStatus === 'attended'): ?>
                                        <span class="badge bg-success-subtle text-success w-100 py-2">
                                            <i class="bi bi-patch-check-fill me-1"></i>Attended
                                        </span>
                                    <?php elseif ($myStatus === 'registered'): ?>
                                        <div class="d-flex gap-2 align-items-center">
                                            <span class="badge bg-warning-subtle text-dark py-2 px-3 flex-grow-1">
                                                <i class="bi bi-check-circle-fill me-1"></i>Registered
                                            </span>
                                            <form method="POST" action="/events.php">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="event_id" value="<?= $eid ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                            </form>
                                        </div>
                                    <?php elseif ($seatsLeft <= 0): ?>
                                        <button type="button" class="btn btn-secondary btn-sm w-100" disabled>Event Full</button>
                                    <?php else: ?>
                                        <form method="POST" action="/events.php">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="register">
                                            <input type="hidden" name="event_id" value="<?= $eid ?>">
                                            <button type="submit" class="btn btn-brand btn-sm w-100">
                                                <i class="bi bi-calendar-plus me-1"></i><?= $myStatus === 'cancelled' ? 'Re-Register' : 'Register Now' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- My Events Participation Tracker -->
        <?php if ($isLoggedIn): ?>
            <section id="my-events" class="dg-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <div class="dg-section-eyebrow mb-0">Participation Tracker</div>
                        <h2 class="h5 mb-0">My Events History</h2>
                    </div>
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="badge bg-warning-subtle text-dark">Registered: <?= $trackCounts['registered'] ?></span>
                        <span class="badge bg-success-subtle text-success">Attended: <?= $trackCounts['attended'] ?></span>
                        <span class="badge bg-danger-subtle text-danger">Cancelled: <?= $trackCounts['cancelled'] ?></span>
                    </div>
                </div>

                <?php if (empty($myRegistrations)): ?>
                    <p class="small text-muted mb-0">You have not registered for any events yet. Choose an upcoming session above to join!</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Event</th>
                                    <th>Type</th>
                                    <th>Date &amp; Time</th>
                                    <th>Venue</th>
                                    <th>Participation Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myRegistrations as $reg): ?>
                                    <?php
                                        $st = $reg['status'];
                                        $badge = $st === 'attended' ? 'bg-success-subtle text-success'
                                            : ($st === 'cancelled' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-dark');
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($reg['title']) ?></td>
                                        <td class="text-capitalize"><?= e($reg['event_type']) ?></td>
                                        <td><?= e(formatDate($reg['event_date'], 'M j, Y g:i A')) ?></td>
                                        <td><?= e($reg['location']) ?></td>
                                        <td><span class="badge <?= $badge ?> text-capitalize"><?= e($st) ?></span></td>
                                        <td class="text-end">
                                            <?php if ($st === 'registered' && $reg['event_status'] === 'upcoming'): ?>
                                                <form method="POST" action="/events.php" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="event_id" value="<?= (int) $reg['event_id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Cancel</button>
                                                </form>
                                            <?php elseif ($st === 'cancelled' && $reg['event_status'] === 'upcoming'): ?>
                                                <form method="POST" action="/events.php" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="register">
                                                    <input type="hidden" name="event_id" value="<?= (int) $reg['event_id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-brand py-0 px-2">Re-Register</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
