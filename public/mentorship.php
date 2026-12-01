<?php
/**
 * Mentorship Connections Hub (public/mentorship.php) – 10 Marks (Part 2)
 *
 * - Experienced members can toggle "Offer to Mentor" (updates is_available_to_mentor)
 * - New members browse available mentors and send mentorship requests (topic + message)
 * - Mentors accept, decline, or complete mentorship requests
 * - Displays "My Mentors" (as mentee) and "My Mentees" (as mentor) with status badges
 * - All user content escaped with e() (XSS safe) and all POST actions CSRF-protected
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireLogin();

$pdo    = get_db();
$userId = currentUserId();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = postValue('action');

    if ($action === 'toggle_mentor_offer') {
        $pdo->prepare('INSERT INTO member_profiles (user_id) VALUES (:uid) ON CONFLICT (user_id) DO NOTHING')
            ->execute([':uid' => $userId]);

        $offer = postValue('offer') === '1';
        $pdo->prepare(
            'UPDATE member_profiles SET is_available_to_mentor = :avail, updated_at = CURRENT_TIMESTAMP WHERE user_id = :uid'
        )->execute([
            ':avail' => $offer ? 'true' : 'false',
            ':uid'   => $userId,
        ]);

        setFlash('success', $offer
            ? 'You are now listed as available to mentor new members!'
            : 'You have paused your mentor availability.');
        redirect('/mentorship.php');
    } elseif ($action === 'request_mentorship') {
        $mentorId = filter_input(INPUT_POST, 'mentor_id', FILTER_VALIDATE_INT);
        $topic    = postValue('topic', 'General Guidance');
        $message  = postValue('message');

        if (!$mentorId || $mentorId === $userId) {
            setFlash('danger', 'Please select a valid mentor.');
            redirect('/mentorship.php');
        }

        // Verify target mentor exists and is available
        $mStmt = $pdo->prepare(
            'SELECT u.id, u.full_name FROM users u
             JOIN member_profiles mp ON mp.user_id = u.id
             WHERE u.id = :mid AND u.is_active = TRUE AND (mp.is_available_to_mentor = TRUE OR u.role = \'mentor\')'
        );
        $mStmt->execute([':mid' => $mentorId]);
        $mentor = $mStmt->fetch();

        if (!$mentor) {
            setFlash('warning', 'That mentor is currently not available.');
            redirect('/mentorship.php');
        }

        // Check existing connection between this mentor & mentee
        $exStmt = $pdo->prepare('SELECT id, status FROM mentorships WHERE mentor_id = :mid AND mentee_id = :uid');
        $exStmt->execute([':mid' => $mentorId, ':uid' => $userId]);
        $existing = $exStmt->fetch();

        if ($existing && in_array($existing['status'], ['pending', 'active'], true)) {
            setFlash('info', 'You already have a ' . $existing['status'] . ' mentorship connection with ' . $mentor['full_name'] . '.');
            redirect('/mentorship.php');
        }

        if ($existing) {
            $upd = $pdo->prepare(
                "UPDATE mentorships
                 SET topic = :topic, message = :msg, status = 'pending', updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $upd->execute([
                ':topic' => mb_substr($topic !== '' ? $topic : 'General Guidance', 0, 150),
                ':msg'   => $message,
                ':id'    => $existing['id'],
            ]);
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO mentorships (mentor_id, mentee_id, topic, message, status)
                 VALUES (:mid, :uid, :topic, :msg, 'pending')"
            );
            $ins->execute([
                ':mid'   => $mentorId,
                ':uid'   => $userId,
                ':topic' => mb_substr($topic !== '' ? $topic : 'General Guidance', 0, 150),
                ':msg'   => $message,
            ]);
        }

        logActivity($pdo, $userId, currentUserRole(), 'MENTORSHIP_REQUEST', 'Requested mentorship from mentor #' . $mentorId . ' (' . $topic . ')');
        setFlash('success', 'Mentorship request sent to ' . $mentor['full_name'] . '!');
        redirect('/mentorship.php');
    } elseif ($action === 'respond_mentorship') {
        $mentorshipId = filter_input(INPUT_POST, 'mentorship_id', FILTER_VALIDATE_INT);
        $decision     = postValue('decision');
        $allowedMap   = [
            'accept'   => 'active',
            'decline'  => 'declined',
            'complete' => 'completed',
        ];

        if ($mentorshipId && isset($allowedMap[$decision])) {
            $upd = $pdo->prepare(
                'UPDATE mentorships
                 SET status = :status, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND mentor_id = :uid'
            );
            $upd->execute([
                ':status' => $allowedMap[$decision],
                ':id'     => $mentorshipId,
                ':uid'    => $userId,
            ]);
            if ($upd->rowCount() > 0) {
                logActivity($pdo, $userId, currentUserRole(), 'MENTORSHIP_RESPOND', 'Mentorship #' . $mentorshipId . ' set to ' . $allowedMap[$decision]);
                setFlash('success', 'Mentorship status updated to "' . $allowedMap[$decision] . '".');
            } else {
                setFlash('danger', 'Unable to update that mentorship request.');
            }
        }
        redirect('/mentorship.php');
    }
}

// Current user's mentor availability
$myProfStmt = $pdo->prepare('SELECT is_available_to_mentor, experience_level FROM member_profiles WHERE user_id = :uid');
$myProfStmt->execute([':uid' => $userId]);
$myProf = $myProfStmt->fetch() ?: ['is_available_to_mentor' => false, 'experience_level' => 'beginner'];
$isOffering = !empty($myProf['is_available_to_mentor']);

// Available mentors directory (excluding self)
$mentorsStmt = $pdo->prepare(
    "SELECT u.id, u.full_name, u.email, u.role, mp.bio, mp.skills, mp.interests,
            mp.experience_level, mp.location, mp.github_url, mp.linkedin_url, mp.profile_picture
     FROM users u
     JOIN member_profiles mp ON mp.user_id = u.id
     WHERE u.is_active = TRUE
       AND u.id <> :uid
       AND (mp.is_available_to_mentor = TRUE OR u.role = 'mentor')
     ORDER BY u.full_name ASC"
);
$mentorsStmt->execute([':uid' => $userId]);
$availableMentors = $mentorsStmt->fetchAll();

// My Mentors (requests I sent as mentee)
$myMentorsStmt = $pdo->prepare(
    'SELECT m.id, m.mentor_id, m.topic, m.message, m.status, m.updated_at,
            u.full_name AS mentor_name, mp.profile_picture, mp.skills
     FROM mentorships m
     JOIN users u ON u.id = m.mentor_id
     LEFT JOIN member_profiles mp ON mp.user_id = u.id
     WHERE m.mentee_id = :uid
     ORDER BY m.updated_at DESC'
);
$myMentorsStmt->execute([':uid' => $userId]);
$myMentors = $myMentorsStmt->fetchAll();

// Map mentor_id => status for quick button state
$myMentorStatus = [];
foreach ($myMentors as $mm) {
    $myMentorStatus[(int) $mm['mentor_id']] = $mm['status'];
}

// My Mentees (incoming requests where I am the mentor)
$myMenteesStmt = $pdo->prepare(
    'SELECT m.id, m.mentee_id, m.topic, m.message, m.status, m.created_at, m.updated_at,
            u.full_name AS mentee_name, mp.profile_picture, mp.experience_level
     FROM mentorships m
     JOIN users u ON u.id = m.mentee_id
     LEFT JOIN member_profiles mp ON mp.user_id = u.id
     WHERE m.mentor_id = :uid
     ORDER BY CASE WHEN m.status = \'pending\' THEN 0 ELSE 1 END, m.updated_at DESC'
);
$myMenteesStmt->execute([':uid' => $userId]);
$myMentees = $myMenteesStmt->fetchAll();

$statusBadges = [
    'pending'   => 'bg-warning-subtle text-dark',
    'active'    => 'bg-success-subtle text-success',
    'completed' => 'bg-primary-subtle text-primary',
    'declined'  => 'bg-danger-subtle text-danger',
];

$pageTitle = 'Mentorship';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm py-4">
    <div class="container">
        <!-- Header & Offer-to-Mentor Toggle -->
        <div class="dg-card p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <div class="dg-section-eyebrow mb-1">Community Mentorship</div>
                    <h1 class="h2 mb-1">Connect With Experienced Developers</h1>
                    <p class="small text-muted mb-0">
                        New members can request one-on-one guidance from mentors, and experienced members can volunteer to support learners.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <form method="POST" action="/mentorship.php" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_mentor_offer">
                        <input type="hidden" name="offer" value="<?= $isOffering ? '0' : '1' ?>">
                        <?php if ($isOffering): ?>
                            <button type="submit" class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-check-circle-fill text-success me-1"></i>Offering to Mentor (Pause)
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-sm btn-brand">
                                <i class="bi bi-heart-fill me-1"></i>Offer to Mentor Members
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <?= renderFlash() ?>

        <!-- My Mentors & My Mentees -->
        <div class="row g-4 mb-5">
            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-person-check me-2" style="color: var(--brand-orange-dark);"></i>My Mentors (<?= count($myMentors) ?>)</h2>
                    <?php if (empty($myMentors)): ?>
                        <p class="small text-muted mb-0">You haven't requested a mentor yet. Browse available mentors below!</p>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($myMentors as $mm): ?>
                                <?php $bCls = $statusBadges[$mm['status']] ?? 'bg-secondary-subtle text-secondary'; ?>
                                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(avatarUrl($mm['profile_picture'] ?? null)) ?>" alt="<?= e($mm['mentor_name']) ?>" class="dg-avatar-sm">
                                            <div>
                                                <a href="/profile.php?id=<?= (int) $mm['mentor_id'] ?>" class="fw-bold small text-dark"><?= e($mm['mentor_name']) ?></a>
                                                <div class="small text-muted"><?= e($mm['topic']) ?></div>
                                            </div>
                                        </div>
                                        <span class="badge <?= $bCls ?> text-capitalize"><?= e($mm['status']) ?></span>
                                    </div>
                                    <?php if (!empty($mm['message'])): ?>
                                        <p class="small text-muted mb-0 mt-1"><?= e($mm['message']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="dg-card">
                    <h2 class="h5 mb-3"><i class="bi bi-people-fill me-2" style="color: var(--brand-orange-dark);"></i>My Mentees (<?= count($myMentees) ?>)</h2>
                    <?php if (empty($myMentees)): ?>
                        <p class="small text-muted mb-0">No incoming mentorship requests yet. Turn on <strong>Offer to Mentor</strong> above to appear in the directory.</p>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($myMentees as $me): ?>
                                <?php $bCls = $statusBadges[$me['status']] ?? 'bg-secondary-subtle text-secondary'; ?>
                                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(avatarUrl($me['profile_picture'] ?? null)) ?>" alt="<?= e($me['mentee_name']) ?>" class="dg-avatar-sm">
                                            <div>
                                                <a href="/profile.php?id=<?= (int) $me['mentee_id'] ?>" class="fw-bold small text-dark"><?= e($me['mentee_name']) ?></a>
                                                <div class="small text-muted"><?= e($me['topic']) ?> &bull; <?= e(ucfirst($me['experience_level'] ?? 'beginner')) ?></div>
                                            </div>
                                        </div>
                                        <span class="badge <?= $bCls ?> text-capitalize"><?= e($me['status']) ?></span>
                                    </div>
                                    <?php if (!empty($me['message'])): ?>
                                        <p class="small text-muted mb-2 mt-1"><?= e($me['message']) ?></p>
                                    <?php endif; ?>

                                    <?php if ($me['status'] === 'pending'): ?>
                                        <div class="d-flex gap-2 mt-2">
                                            <form method="POST" action="/mentorship.php">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="respond_mentorship">
                                                <input type="hidden" name="mentorship_id" value="<?= (int) $me['id'] ?>">
                                                <input type="hidden" name="decision" value="accept">
                                                <button type="submit" class="btn btn-sm btn-brand py-0 px-3">Accept</button>
                                            </form>
                                            <form method="POST" action="/mentorship.php">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="respond_mentorship">
                                                <input type="hidden" name="mentorship_id" value="<?= (int) $me['id'] ?>">
                                                <input type="hidden" name="decision" value="decline">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-3">Decline</button>
                                            </form>
                                        </div>
                                    <?php elseif ($me['status'] === 'active'): ?>
                                        <form method="POST" action="/mentorship.php" class="mt-2">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="respond_mentorship">
                                            <input type="hidden" name="mentorship_id" value="<?= (int) $me['id'] ?>">
                                            <input type="hidden" name="decision" value="complete">
                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-3">Mark Completed</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>

        <!-- Available Mentors Directory -->
        <section>
            <h2 class="h4 mb-3">Available Mentors (<?= count($availableMentors) ?>)</h2>
            <?php if (empty($availableMentors)): ?>
                <div class="dg-card text-center p-5">
                    <img src="/assets/img/afro-woman-silhouette.svg" alt="No mentors" style="max-height: 110px;" class="mb-3 opacity-75">
                    <h3 class="h6 mb-1">No other mentors are listed right now</h3>
                    <p class="small text-muted mb-0">Check back soon or volunteer to mentor newer members above!</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($availableMentors as $mentor): ?>
                        <?php
                            $mid = (int) $mentor['id'];
                            $existingStatus = $myMentorStatus[$mid] ?? null;
                            $skillList = parseInterests($mentor['skills'] ?? '');
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <article class="dg-card d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img src="<?= e(avatarUrl($mentor['profile_picture'] ?? null)) ?>" alt="<?= e($mentor['full_name']) ?>"
                                             class="dg-avatar-sm" style="width: 54px; height: 54px;">
                                        <div>
                                            <a href="/profile.php?id=<?= $mid ?>" class="fw-bold text-dark d-block"><?= e($mentor['full_name']) ?></a>
                                            <span class="badge dg-badge-brand text-capitalize" style="font-size: 0.7rem;">
                                                <?= e($mentor['experience_level'] ?? 'advanced') ?> Mentor
                                            </span>
                                        </div>
                                    </div>

                                    <p class="small text-muted mb-3">
                                        <?= !empty($mentor['bio']) ? e($mentor['bio']) : 'Available to guide members on coding and web development.' ?>
                                    </p>

                                    <ul class="list-unstyled small text-muted d-grid gap-1 mb-3">
                                        <?php if (!empty($mentor['location'])): ?>
                                            <li><i class="bi bi-geo-alt-fill me-2" style="color: var(--brand-orange-dark);"></i><?= e($mentor['location']) ?></li>
                                        <?php endif; ?>
                                        <li><i class="bi bi-envelope-fill me-2" style="color: var(--brand-orange-dark);"></i><a href="mailto:<?= e($mentor['email']) ?>"><?= e($mentor['email']) ?></a></li>
                                        <?php if (!empty($mentor['github_url']) || !empty($mentor['linkedin_url'])): ?>
                                            <li class="d-flex gap-3 mt-1">
                                                <?php if (!empty($mentor['github_url'])): ?>
                                                    <a href="<?= e($mentor['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                                        <i class="bi bi-github me-1"></i>GitHub
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($mentor['linkedin_url'])): ?>
                                                    <a href="<?= e($mentor['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                                        <i class="bi bi-linkedin me-1"></i>LinkedIn
                                                    </a>
                                                <?php endif; ?>
                                            </li>
                                        <?php endif; ?>
                                    </ul>

                                    <?php if (!empty($skillList)): ?>
                                        <div class="d-flex flex-wrap gap-1 mb-3">
                                            <?php foreach ($skillList as $sk): ?>
                                                <span class="dg-chip"><?= e($sk) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-3 border-top">
                                    <?php if ($existingStatus === 'pending' || $existingStatus === 'active'): ?>
                                        <span class="badge <?= $statusBadges[$existingStatus] ?> w-100 py-2 text-capitalize">
                                            Connection <?= e($existingStatus) ?>
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" action="/mentorship.php">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="request_mentorship">
                                            <input type="hidden" name="mentor_id" value="<?= $mid ?>">
                                            <div class="mb-2">
                                                <input type="text" name="topic" class="form-control form-control-sm" required maxlength="150"
                                                       placeholder="Topic (e.g., Python basics, Portfolio help)">
                                            </div>
                                            <div class="mb-2">
                                                <textarea name="message" class="form-control form-control-sm" rows="2"
                                                          placeholder="Short intro message (optional)"></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-brand btn-sm w-100">
                                                <i class="bi bi-send me-1"></i>Send Mentorship Request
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
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
