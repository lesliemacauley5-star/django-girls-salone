<?php
/**
 * Member Profile Page (public/profile.php)
 *
 * - View/edit own profile: full name, bio, interests, skills, experience level,
 *   location, GitHub/LinkedIn links, and mentor availability.
 * - Safe profile picture upload: JPG/PNG/WEBP, max 2MB, MIME-verified via fileinfo,
 *   random filename stored in uploads/avatars/, fallback to default-avatar.svg.
 * - Public view of other community members via /profile.php?id=<user_id>.
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireLogin();

$pdo        = get_db();
$myUserId   = currentUserId();
$viewUserId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : $myUserId;
$isOwnProfile = ($viewUserId === $myUserId);

$errors = [];

// Handle POST updates (only allowed on the logged-in user's own profile)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = postValue('action', 'update_profile');

    // Ensure profile row exists for current user
    $pdo->prepare(
        'INSERT INTO member_profiles (user_id) VALUES (:uid) ON CONFLICT (user_id) DO NOTHING'
    )->execute([':uid' => $myUserId]);

    if ($action === 'upload_avatar') {
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please choose an image file (JPG, PNG, or WEBP) to upload.';
        } else {
            $file = $_FILES['profile_picture'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'File upload failed. Please try again with a smaller image.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile picture must be 2 MB or smaller.';
            } else {
                // Verify real MIME type from file bytes (not trusting client extension)
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
                if ($finfo) {
                    finfo_close($finfo);
                }

                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedMimes[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $errors[] = 'Only valid JPG, PNG, or WEBP image files are allowed.';
                } else {
                    $ext        = $allowedMimes[$mime];
                    $newName    = bin2hex(random_bytes(16)) . '.' . $ext;
                    $uploadDir  = dirname(__DIR__) . '/uploads/avatars';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $targetPath = $uploadDir . '/' . $newName;

                    // Fetch old filename so we can clean it up after saving the new one
                    $oldStmt = $pdo->prepare('SELECT profile_picture FROM member_profiles WHERE user_id = :uid');
                    $oldStmt->execute([':uid' => $myUserId]);
                    $oldFile = $oldStmt->fetchColumn();

                    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                        $upd = $pdo->prepare(
                            'UPDATE member_profiles SET profile_picture = :pic, updated_at = CURRENT_TIMESTAMP WHERE user_id = :uid'
                        );
                        $upd->execute([':pic' => $newName, ':uid' => $myUserId]);

                        if ($oldFile && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $oldFile)) {
                            $oldPath = $uploadDir . '/' . $oldFile;
                            if (is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }

                        logActivity($pdo, $myUserId, currentUserRole(), 'AVATAR_UPLOAD', 'Uploaded new profile picture');
                        setFlash('success', 'Profile picture updated successfully!');
                        redirect('/profile.php');
                    } else {
                        $errors[] = 'Could not save the uploaded image. Please check folder permissions.';
                    }
                }
            }
        }
    } elseif ($action === 'remove_avatar') {
        $oldStmt = $pdo->prepare('SELECT profile_picture FROM member_profiles WHERE user_id = :uid');
        $oldStmt->execute([':uid' => $myUserId]);
        $oldFile = $oldStmt->fetchColumn();

        $pdo->prepare('UPDATE member_profiles SET profile_picture = NULL, updated_at = CURRENT_TIMESTAMP WHERE user_id = :uid')
            ->execute([':uid' => $myUserId]);

        if ($oldFile && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $oldFile)) {
            $oldPath = dirname(__DIR__) . '/uploads/avatars/' . $oldFile;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        setFlash('info', 'Profile picture removed. Default avatar restored.');
        redirect('/profile.php');
    } elseif ($action === 'update_profile') {
        $fullName        = postValue('full_name');
        $bio             = postValue('bio');
        $interests       = postValue('interests');
        $skills          = postValue('skills');
        $experienceLevel = postValue('experience_level', 'beginner');
        $location        = postValue('location');
        $githubUrl       = postValue('github_url');
        $linkedinUrl     = postValue('linkedin_url');
        $availMentor     = isset($_POST['is_available_to_mentor']) ? 'true' : 'false';

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Full name must be at least 2 characters.';
        } elseif (mb_strlen($fullName) > 120) {
            $errors[] = 'Full name must be 120 characters or fewer.';
        }

        $allowedLevels = ['beginner', 'intermediate', 'advanced'];
        if (!in_array($experienceLevel, $allowedLevels, true)) {
            $experienceLevel = 'beginner';
        }

        if ($githubUrl !== '' && !filter_var($githubUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'GitHub URL must be a valid web link (starting with https://).';
        }
        if ($linkedinUrl !== '' && !filter_var($linkedinUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'LinkedIn URL must be a valid web link (starting with https://).';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $pdo->prepare('UPDATE users SET full_name = :name, updated_at = CURRENT_TIMESTAMP WHERE id = :uid')
                    ->execute([':name' => $fullName, ':uid' => $myUserId]);

                $pdo->prepare(
                    'UPDATE member_profiles
                     SET bio = :bio,
                         interests = :interests,
                         skills = :skills,
                         experience_level = :exp,
                         location = :loc,
                         github_url = :gh,
                         linkedin_url = :li,
                         is_available_to_mentor = :mentor,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE user_id = :uid'
                )->execute([
                    ':bio'       => $bio,
                    ':interests' => mb_substr($interests, 0, 255),
                    ':skills'    => mb_substr($skills, 0, 255),
                    ':exp'       => $experienceLevel,
                    ':loc'       => mb_substr($location, 0, 100),
                    ':gh'        => mb_substr($githubUrl, 0, 255),
                    ':li'        => mb_substr($linkedinUrl, 0, 255),
                    ':mentor'    => $availMentor,
                    ':uid'       => $myUserId,
                ]);

                $pdo->commit();

                // Refresh name in active session
                $_SESSION['user_name'] = $fullName;
                logActivity($pdo, $myUserId, currentUserRole(), 'PROFILE_UPDATE', 'Updated profile details & interests');

                setFlash('success', 'Your profile has been updated!');
                redirect('/profile.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Could not save profile changes. Please try again.';
            }
        }
    }
}

// Fetch profile details to display
$stmt = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email, u.role, u.created_at,
            p.bio, p.interests, p.skills, p.experience_level, p.location,
            p.profile_picture, p.github_url, p.linkedin_url, p.is_available_to_mentor
     FROM users u
     LEFT JOIN member_profiles p ON p.user_id = u.id
     WHERE u.id = :uid
     LIMIT 1'
);
$stmt->execute([':uid' => $viewUserId]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('warning', 'Member profile not found.');
    redirect('/dashboard.php');
}

// Fetch quick stats for the viewed member
$evStmt = $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE user_id = :uid AND status IN ('registered','attended')");
$evStmt->execute([':uid' => $viewUserId]);
$eventsCount = (int) $evStmt->fetchColumn();

$postStmt = $pdo->prepare('SELECT COUNT(*) FROM community_posts WHERE user_id = :uid');
$postStmt->execute([':uid' => $viewUserId]);
$postsCount = (int) $postStmt->fetchColumn();

$courseStmt = $pdo->prepare("SELECT COUNT(*) FROM member_training_progress WHERE user_id = :uid AND status = 'completed'");
$courseStmt->execute([':uid' => $viewUserId]);
$completedCourses = (int) $courseStmt->fetchColumn();

$interestTags = parseInterests($profile['interests'] ?? '');
$skillTags    = parseInterests($profile['skills'] ?? '');

$pageTitle = $isOwnProfile ? 'My Profile' : ($profile['full_name'] . ' – Profile');
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <div class="dg-section-eyebrow"><?= $isOwnProfile ? 'Member Profile' : 'Community Member' ?></div>
                <h1 class="h3 mb-0"><?= e($profile['full_name']) ?></h1>
            </div>
            <a href="/dashboard.php" class="btn btn-sm btn-brand-outline">
                <i class="bi bi-speedometer2 me-1"></i>Back to Dashboard
            </a>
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

        <div class="row g-4">
            <!-- Left Column: Profile Card & Avatar Upload -->
            <div class="col-lg-4">
                <div class="dg-card text-center mb-4">
                    <img src="<?= e(avatarUrl($profile['profile_picture'] ?? null)) ?>"
                         alt="<?= e($profile['full_name']) ?> Avatar"
                         class="dg-avatar-lg mb-3">

                    <h2 class="h5 mb-1"><?= e($profile['full_name']) ?></h2>
                    <p class="small text-muted mb-2"><?= e($profile['email']) ?></p>

                    <div class="d-flex justify-content-center flex-wrap gap-2 mb-3">
                        <span class="badge dg-badge-brand text-uppercase"><?= e($profile['role']) ?></span>
                        <span class="badge bg-dark-subtle text-dark text-capitalize">
                            <?= e($profile['experience_level'] ?? 'beginner') ?>
                        </span>
                        <?php if (!empty($profile['is_available_to_mentor'])): ?>
                            <span class="badge bg-success-subtle text-success">Available to Mentor</span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($profile['location'])): ?>
                        <p class="small text-muted mb-2">
                            <i class="bi bi-geo-alt-fill me-1" style="color: var(--brand-orange-dark);"></i><?= e($profile['location']) ?>
                        </p>
                    <?php endif; ?>

                    <p class="small text-muted mb-3">
                        Member since <?= e(formatDate($profile['created_at'])) ?>
                    </p>

                    <div class="row g-2 border-top pt-3 text-center">
                        <div class="col-4">
                            <div class="fw-bold fs-5"><?= $eventsCount ?></div>
                            <div class="small text-muted">Events</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-5"><?= $completedCourses ?></div>
                            <div class="small text-muted">Courses</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-5"><?= $postsCount ?></div>
                            <div class="small text-muted">Posts</div>
                        </div>
                    </div>

                    <?php if (!empty($profile['github_url']) || !empty($profile['linkedin_url'])): ?>
                        <div class="d-flex justify-content-center gap-2 mt-3 pt-3 border-top">
                            <?php if (!empty($profile['github_url'])): ?>
                                <a href="<?= e($profile['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark">
                                    <i class="bi bi-github me-1"></i>GitHub
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($profile['linkedin_url'])): ?>
                                <a href="<?= e($profile['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark">
                                    <i class="bi bi-linkedin me-1"></i>LinkedIn
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($isOwnProfile): ?>
                    <div class="dg-card">
                        <h3 class="h6 mb-2"><i class="bi bi-camera-fill me-2" style="color: var(--brand-orange-dark);"></i>Profile Picture</h3>
                        <p class="small text-muted mb-3">Upload a JPG, PNG, or WEBP image (max 2 MB).</p>

                        <form method="POST" action="/profile.php" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload_avatar">
                            <div class="mb-3">
                                <input class="form-control form-control-sm" type="file" name="profile_picture"
                                       id="profile_picture" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                            </div>
                            <button type="submit" class="btn btn-brand btn-sm w-100">
                                <i class="bi bi-upload me-1"></i>Upload Photo
                            </button>
                        </form>

                        <?php if (!empty($profile['profile_picture'])): ?>
                            <form method="POST" action="/profile.php" class="mt-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove_avatar">
                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                    Remove Photo
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Bio/Tags Summary + Edit Form -->
            <div class="col-lg-8">
                <div class="dg-card mb-4">
                    <h3 class="h5 mb-3">About</h3>
                    <p class="mb-3" style="color: var(--brand-muted);">
                        <?= !empty($profile['bio']) ? nl2br(e($profile['bio'])) : 'No bio added yet.' ?>
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <h4 class="h6 mb-2">Interests</h4>
                            <?php if (!empty($interestTags)): ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ($interestTags as $tag): ?>
                                        <span class="dg-chip"><?= e($tag) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="small text-muted mb-0">No interests listed yet.</p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <h4 class="h6 mb-2">Skills</h4>
                            <?php if (!empty($skillTags)): ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ($skillTags as $skill): ?>
                                        <span class="dg-chip dg-chip-grey"><?= e($skill) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="small text-muted mb-0">No skills listed yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($isOwnProfile): ?>
                    <div class="dg-card">
                        <h3 class="h5 mb-1">Edit Profile Details</h3>
                        <p class="small text-muted mb-4">Updating your interests and experience level immediately personalises your dashboard recommendations.</p>

                        <form method="POST" action="/profile.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_profile">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label fw-semibold small">Full Name *</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name"
                                           value="<?= e($profile['full_name']) ?>" required maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label for="experience_level" class="form-label fw-semibold small">Experience Level *</label>
                                    <select class="form-select" id="experience_level" name="experience_level">
                                        <?php $lvl = $profile['experience_level'] ?? 'beginner'; ?>
                                        <option value="beginner" <?= $lvl === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                                        <option value="intermediate" <?= $lvl === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                                        <option value="advanced" <?= $lvl === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="bio" class="form-label fw-semibold small">Short Bio</label>
                                <textarea class="form-control" id="bio" name="bio" rows="3"
                                          placeholder="Tell the community about yourself and your learning goals..."><?= e($profile['bio'] ?? '') ?></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="interests" class="form-label fw-semibold small">Interests (comma-separated)</label>
                                    <input type="text" class="form-control" id="interests" name="interests"
                                           value="<?= e($profile['interests'] ?? '') ?>" maxlength="255"
                                           placeholder="Python, HTML/CSS, Web Development, Community">
                                </div>
                                <div class="col-md-6">
                                    <label for="skills" class="form-label fw-semibold small">Skills (comma-separated)</label>
                                    <input type="text" class="form-control" id="skills" name="skills"
                                           value="<?= e($profile['skills'] ?? '') ?>" maxlength="255"
                                           placeholder="HTML, CSS, Python, Git">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label for="location" class="form-label fw-semibold small">Location</label>
                                    <input type="text" class="form-control" id="location" name="location"
                                           value="<?= e($profile['location'] ?? '') ?>" maxlength="100"
                                           placeholder="e.g., Freetown">
                                </div>
                                <div class="col-md-4">
                                    <label for="github_url" class="form-label fw-semibold small">GitHub URL</label>
                                    <input type="url" class="form-control" id="github_url" name="github_url"
                                           value="<?= e($profile['github_url'] ?? '') ?>" maxlength="255"
                                           placeholder="https://github.com/username">
                                </div>
                                <div class="col-md-4">
                                    <label for="linkedin_url" class="form-label fw-semibold small">LinkedIn URL</label>
                                    <input type="url" class="form-control" id="linkedin_url" name="linkedin_url"
                                           value="<?= e($profile['linkedin_url'] ?? '') ?>" maxlength="255"
                                           placeholder="https://linkedin.com/in/username">
                                </div>
                            </div>

                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_available_to_mentor"
                                       name="is_available_to_mentor" value="1" <?= !empty($profile['is_available_to_mentor']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="is_available_to_mentor">
                                    List me as available to mentor newer members
                                </label>
                            </div>

                            <button type="submit" class="btn btn-brand">
                                <i class="bi bi-check-lg me-1"></i>Save Profile Changes
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
