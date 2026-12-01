<?php
/**
 * Admin Events & Attendance Management (admin/events.php)
 *
 * Protected by requireAdmin(). Create, edit, delete events, and mark
 * member participation attendance (registered / attended / cancelled).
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

    if ($action === 'save_event') {
        $eventId   = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
        $title     = postValue('title');
        $desc      = postValue('description');
        $eventType = postValue('event_type', 'workshop');
        $category  = postValue('category', 'General');
        $eventDate  = postValue('event_date');
        $endDate    = postValue('end_date');
        $location   = postValue('location');
        $onlineLink = postValue('online_link');
        $capacity   = max(1, (int) postValue('capacity', '50'));
        $status     = postValue('status', 'upcoming');

        if ($onlineLink !== '' && !filter_var($onlineLink, FILTER_VALIDATE_URL)) {
            $onlineLink = '';
        }

        if (!in_array($eventType, ['workshop', 'event', 'training', 'meetup'], true)) {
            $eventType = 'workshop';
        }
        if (!in_array($status, ['upcoming', 'ongoing', 'completed', 'cancelled'], true)) {
            $status = 'upcoming';
        }

        if ($title === '' || $desc === '' || $eventDate === '' || $location === '') {
            setFlash('danger', 'Please fill in all required event fields.');
        } else {
            if ($eventId) {
                $stmt = $pdo->prepare(
                    'UPDATE events
                     SET title = :t, description = :d, event_type = :et, category = :cat,
                         event_date = :dt, end_date = :edt, location = :loc, online_link = :ol, capacity = :cap, status = :st
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':t' => $title, ':d' => $desc, ':et' => $eventType, ':cat' => $category,
                    ':dt' => $eventDate, ':edt' => $endDate !== '' ? $endDate : null,
                    ':loc' => $location, ':ol' => mb_substr($onlineLink, 0, 255), ':cap' => $capacity, ':st' => $status,
                    ':id' => $eventId,
                ]);
                logActivity($pdo, $adminId, 'admin', 'ADMIN_EVENT_UPDATE', 'Updated event #' . $eventId . ': ' . $title);
                setFlash('success', 'Event updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO events (title, description, event_type, category, event_date, end_date, location, online_link, capacity, status, created_by)
                     VALUES (:t, :d, :et, :cat, :dt, :edt, :loc, :ol, :cap, :st, :uid)'
                );
                $stmt->execute([
                    ':t' => $title, ':d' => $desc, ':et' => $eventType, ':cat' => $category,
                    ':dt' => $eventDate, ':edt' => $endDate !== '' ? $endDate : null,
                    ':loc' => $location, ':ol' => mb_substr($onlineLink, 0, 255), ':cap' => $capacity, ':st' => $status,
                    ':uid' => $adminId,
                ]);
                logActivity($pdo, $adminId, 'admin', 'ADMIN_EVENT_CREATE', 'Created event: ' . $title);
                setFlash('success', 'New event "' . $title . '" created!');
            }
        }
        redirect('/admin/events.php');
    } elseif ($action === 'delete_event') {
        $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
        if ($eventId) {
            $pdo->prepare('DELETE FROM events WHERE id = :id')->execute([':id' => $eventId]);
            setFlash('info', 'Event deleted.');
        }
        redirect('/admin/events.php');
    } elseif ($action === 'mark_attendance') {
        $regId     = filter_input(INPUT_POST, 'reg_id', FILTER_VALIDATE_INT);
        $eventId   = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
        $newStatus = postValue('status');

        if ($regId && in_array($newStatus, ['registered', 'attended', 'cancelled'], true)) {
            $stmt = $pdo->prepare(
                "UPDATE event_registrations
                 SET status = :st,
                     attended_at = CASE WHEN :st2 = 'attended' THEN CURRENT_TIMESTAMP ELSE NULL END
                 WHERE id = :rid"
            );
            $stmt->execute([':st' => $newStatus, ':st2' => $newStatus, ':rid' => $regId]);
            logActivity($pdo, $adminId, 'admin', 'ADMIN_ATTENDANCE', 'Marked reg #' . $regId . ' as ' . $newStatus);
            setFlash('success', 'Attendance status updated to "' . $newStatus . '".');
        }
        redirect('/admin/events.php?attendees=' . (int) $eventId);
    }
}

// Optional edit target
$editEvent = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $eStmt = $pdo->prepare('SELECT * FROM events WHERE id = :id');
    $eStmt->execute([':id' => (int) $_GET['edit']]);
    $editEvent = $eStmt->fetch() ?: null;
}

// Optional attendance viewer
$attendeesEvent = null;
$attendees      = [];
if (isset($_GET['attendees']) && ctype_digit((string) $_GET['attendees'])) {
    $aeStmt = $pdo->prepare('SELECT * FROM events WHERE id = :id');
    $aeStmt->execute([':id' => (int) $_GET['attendees']]);
    $attendeesEvent = $aeStmt->fetch() ?: null;

    if ($attendeesEvent) {
        $rStmt = $pdo->prepare(
            'SELECT er.id AS reg_id, er.status, er.registered_at, er.attended_at,
                    u.id AS user_id, u.full_name, u.email
             FROM event_registrations er
             JOIN users u ON u.id = er.user_id
             WHERE er.event_id = :eid
             ORDER BY er.registered_at ASC'
        );
        $rStmt->execute([':eid' => (int) $attendeesEvent['id']]);
        $attendees = $rStmt->fetchAll();
    }
}

$events = $pdo->query(
    "SELECT e.*,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status IN ('registered','attended')) AS reg_count,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status = 'attended') AS att_count
     FROM events e
     ORDER BY e.event_date DESC"
)->fetchAll();

$pageTitle   = 'Manage Events – Admin';
$basePath    = '/';
$activeAdmin = 'events';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="mb-3">
            <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
            <h1 class="h3 mb-0">Events &amp; Attendance Management</h1>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <!-- Attendance Panel (if an event is selected) -->
        <?php if ($attendeesEvent): ?>
            <div class="dg-card mb-4" style="border-left: 5px solid var(--brand-orange);">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h5 mb-0">Attendance: <?= e($attendeesEvent['title']) ?></h2>
                        <div class="small text-muted"><?= e(formatDate($attendeesEvent['event_date'], 'M j, Y g:i A')) ?> &bull; <?= count($attendees) ?> total records</div>
                    </div>
                    <a href="/admin/events.php" class="btn btn-sm btn-outline-secondary">Close</a>
                </div>

                <?php if (empty($attendees)): ?>
                    <p class="small text-muted mb-0">No members have registered for this event yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                                <tr><th>Member</th><th>Registered</th><th>Current Status</th><th class="text-end">Mark Attendance</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendees as $att): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e($att['full_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.78rem;"><?= e($att['email']) ?></div>
                                        </td>
                                        <td><?= e(formatDate($att['registered_at'], 'M j, Y')) ?></td>
                                        <td><span class="badge bg-secondary-subtle text-dark text-capitalize"><?= e($att['status']) ?></span></td>
                                        <td class="text-end">
                                            <form method="POST" action="/admin/events.php" class="d-inline-flex gap-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="mark_attendance">
                                                <input type="hidden" name="reg_id" value="<?= (int) $att['reg_id'] ?>">
                                                <input type="hidden" name="event_id" value="<?= (int) $attendeesEvent['id'] ?>">
                                                <button type="submit" name="status" value="attended" class="btn btn-sm btn-success py-0 px-2">Attended</button>
                                                <button type="submit" name="status" value="registered" class="btn btn-sm btn-outline-dark py-0 px-2">Registered</button>
                                                <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-outline-danger py-0 px-2">Cancelled</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Create / Edit Event Form -->
        <div class="dg-card mb-4">
            <h2 class="h5 mb-3"><?= $editEvent ? 'Edit Event' : 'Create New Event / Workshop' ?></h2>
            <form method="POST" action="/admin/events.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_event">
                <?php if ($editEvent): ?>
                    <input type="hidden" name="event_id" value="<?= (int) $editEvent['id'] ?>">
                <?php endif; ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Title *</label>
                        <input type="text" name="title" class="form-control form-control-sm" required maxlength="180"
                               value="<?= e($editEvent['title'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Type *</label>
                        <select name="event_type" class="form-select form-select-sm">
                            <?php $et = $editEvent['event_type'] ?? 'workshop'; ?>
                            <?php foreach (['workshop', 'training', 'meetup', 'event'] as $opt): ?>
                                <option value="<?= $opt ?>" <?= $et === $opt ? 'selected' : '' ?>><?= ucfirst($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Category *</label>
                        <input type="text" name="category" class="form-control form-control-sm" required maxlength="60"
                               value="<?= e($editEvent['category'] ?? 'Python') ?>">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Start Date &amp; Time (GMT) *</label>
                        <?php $dtVal = $editEvent ? date('Y-m-d\TH:i', strtotime($editEvent['event_date'])) : date('Y-m-d\T10:00', strtotime('+7 days')); ?>
                        <input type="datetime-local" name="event_date" class="form-control form-control-sm" required value="<?= e($dtVal) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">End Date &amp; Time (GMT)</label>
                        <?php $edtVal = ($editEvent && !empty($editEvent['end_date'])) ? date('Y-m-d\TH:i', strtotime($editEvent['end_date'])) : date('Y-m-d\T14:00', strtotime('+7 days')); ?>
                        <input type="datetime-local" name="end_date" class="form-control form-control-sm" value="<?= e($edtVal) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Venue / Location *</label>
                        <input type="text" name="location" class="form-control form-control-sm" required maxlength="180"
                               value="<?= e($editEvent['location'] ?? '') ?>" placeholder="Freetown, Sierra Leone">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Online Link (optional)</label>
                        <input type="url" name="online_link" class="form-control form-control-sm" maxlength="255"
                               value="<?= e($editEvent['online_link'] ?? '') ?>" placeholder="https://meet.jit.si/...">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Capacity *</label>
                        <input type="number" name="capacity" class="form-control form-control-sm" min="1" required
                               value="<?= (int) ($editEvent['capacity'] ?? 40) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status *</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php $st = $editEvent['status'] ?? 'upcoming'; ?>
                            <?php foreach (['upcoming', 'ongoing', 'completed', 'cancelled'] as $opt): ?>
                                <option value="<?= $opt ?>" <?= $st === $opt ? 'selected' : '' ?>><?= ucfirst($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description *</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" required><?= e($editEvent['description'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-sm btn-brand"><?= $editEvent ? 'Update Event' : 'Create Event' ?></button>
                <?php if ($editEvent): ?>
                    <a href="/admin/events.php" class="btn btn-sm btn-outline-secondary ms-2">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Events Table -->
        <div class="dg-card">
            <h2 class="h6 mb-3">All Events (<?= count($events) ?>)</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Title</th><th>Type</th><th>Date</th><th>Status</th><th>Reg / Attended</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $ev): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($ev['title']) ?></td>
                                <td class="text-capitalize"><?= e($ev['event_type']) ?></td>
                                <td><?= e(formatDate($ev['event_date'], 'M j, Y')) ?></td>
                                <td><span class="badge bg-secondary-subtle text-dark text-capitalize"><?= e($ev['status']) ?></span></td>
                                <td><?= (int) $ev['reg_count'] ?> / <?= (int) $ev['capacity'] ?> (<?= (int) $ev['att_count'] ?> attended)</td>
                                <td class="text-end text-nowrap">
                                    <a href="/admin/events.php?attendees=<?= (int) $ev['id'] ?>" class="btn btn-sm btn-brand py-0 px-2">Attendance</a>
                                    <a href="/admin/events.php?edit=<?= (int) $ev['id'] ?>" class="btn btn-sm btn-outline-dark py-0 px-2">Edit</a>
                                    <form method="POST" action="/admin/events.php" class="d-inline" onsubmit="return confirm('Delete this event?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
