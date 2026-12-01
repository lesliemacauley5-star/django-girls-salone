<?php
/**
 * Member Registration Page (public/register.php)
 *
 * Allows new members or mentors to create an account.
 * - Server-side validation (name, email, password 8+ chars, confirm, experience level)
 * - Duplicate email prevention
 * - Secure password hashing (password_hash)
 * - PDO transaction to insert into users + auto-create member_profiles row
 * - CSRF protection on POST
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

startSecureSession();

// Redirect already-logged-in users to their dashboard
if (isLoggedIn()) {
    redirect(currentUserRole() === 'admin' ? '/admin/index.php' : '/dashboard.php');
}

$errors = [];
$old = [
    'full_name'        => '',
    'email'            => '',
    'interests'        => '',
    'experience_level' => 'beginner',
    'role'             => 'member',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $old['full_name']        = postValue('full_name');
    $old['email']            = strtolower(postValue('email'));
    $old['interests']        = postValue('interests');
    $old['experience_level'] = postValue('experience_level', 'beginner');
    $old['role']             = postValue('role', 'member');

    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // 1. Validate full name
    if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    } elseif (mb_strlen($old['full_name']) > 120) {
        $errors[] = 'Full name must be 120 characters or fewer.';
    }

    // 2. Validate email format
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // 3. Validate password length & match
    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // 4. Validate experience level & role (admin cannot be self-assigned)
    $allowedLevels = ['beginner', 'intermediate', 'advanced'];
    if (!in_array($old['experience_level'], $allowedLevels, true)) {
        $old['experience_level'] = 'beginner';
    }
    $allowedRoles = ['member', 'mentor'];
    if (!in_array($old['role'], $allowedRoles, true)) {
        $old['role'] = 'member';
    }

    // 5. Check for duplicate email
    if (empty($errors)) {
        $pdo = get_db();
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $checkStmt->execute([':email' => $old['email']]);
        if ($checkStmt->fetch()) {
            $errors[] = 'An account with that email address already exists. Please log in instead.';
        }
    }

    // 6. Create user + linked member_profiles row inside a transaction
    if (empty($errors)) {
        $pdo = get_db();
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $isAvailableToMentor = ($old['role'] === 'mentor') ? 'true' : 'false';

        try {
            $pdo->beginTransaction();

            $insertUser = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, is_active)
                 VALUES (:full_name, :email, :password_hash, :role, TRUE)
                 RETURNING id'
            );
            $insertUser->execute([
                ':full_name'     => $old['full_name'],
                ':email'         => $old['email'],
                ':password_hash' => $passwordHash,
                ':role'          => $old['role'],
            ]);
            $newUserId = (int) $insertUser->fetchColumn();

            $insertProfile = $pdo->prepare(
                'INSERT INTO member_profiles (user_id, interests, experience_level, is_available_to_mentor)
                 VALUES (:user_id, :interests, :experience_level, :is_available_to_mentor)'
            );
            $insertProfile->execute([
                ':user_id'                => $newUserId,
                ':interests'              => mb_substr($old['interests'], 0, 255),
                ':experience_level'       => $old['experience_level'],
                ':is_available_to_mentor' => $isAvailableToMentor,
            ]);

            $pdo->commit();
            logActivity($pdo, $newUserId, $old['role'], 'REGISTER', 'New account registered (' . $old['email'] . ')');

            setFlash('success', 'Registration successful! You can now log in with your email and password.');
            redirect('/login.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to complete registration right now. Please try again.';
        }
    }
}

$pageTitle = 'Register';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm">
    <div class="container">
        <div class="row g-0 rounded-4 overflow-hidden shadow bg-white mx-auto" style="max-width: 980px;">
            <!-- Left Brand Side Panel -->
            <div class="col-lg-5 d-flex flex-column justify-content-between p-4 p-lg-5"
                 style="background: linear-gradient(155deg, #FFF7ED 0%, #FFEDD5 100%); border-right: 1px solid rgba(247,148,29,0.2);">
                <div>
                    <div class="dg-tagline-pill mb-3">
                        <span class="dg-tagline-dot" aria-hidden="true"></span>
                        <span>Learn. Build. Grow together.</span>
                    </div>
                    <h1 class="h3 mb-2">Join Django Girls Salone</h1>
                    <p class="small mb-4" style="color: var(--brand-muted);">
                        Create your member profile to access curated resources, register for workshops, track training progress, and connect with mentors.
                    </p>
                </div>

                <div class="text-center my-2">
                    <img src="/assets/img/afro-woman-silhouette.svg"
                         alt="Django Girls Salone Illustration"
                         class="img-fluid"
                         style="max-height: 250px;">
                </div>

                <p class="small mb-0 text-center" style="color: var(--brand-muted);">
                    Already have an account? <a href="/login.php" class="fw-bold">Sign in here</a>
                </p>
            </div>

            <!-- Right Registration Form -->
            <div class="col-lg-7 p-4 p-lg-5">
                <h2 class="h4 mb-1">Create Your Account</h2>
                <p class="small text-muted mb-4">Fields marked with * are required.</p>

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

                <form method="POST" action="/register.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold small">Full Name *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= e($old['full_name']) ?>" required maxlength="120"
                               placeholder="e.g., Aminata Kamara">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($old['email']) ?>" required maxlength="150"
                               placeholder="you@gmail.com">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold small">Password * (min 8 chars)</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   required minlength="8" placeholder="At least 8 characters">
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-semibold small">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   required minlength="8" placeholder="Re-enter password">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="experience_level" class="form-label fw-semibold small">Experience Level *</label>
                            <select class="form-select" id="experience_level" name="experience_level">
                                <option value="beginner" <?= $old['experience_level'] === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                                <option value="intermediate" <?= $old['experience_level'] === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                                <option value="advanced" <?= $old['experience_level'] === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label fw-semibold small">Joining As *</label>
                            <select class="form-select" id="role" name="role">
                                <option value="member" <?= $old['role'] === 'member' ? 'selected' : '' ?>>Member (Learner)</option>
                                <option value="mentor" <?= $old['role'] === 'mentor' ? 'selected' : '' ?>>Mentor (Experienced Developer)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="interests" class="form-label fw-semibold small">Interests (used to personalise your dashboard)</label>
                        <input type="text" class="form-control" id="interests" name="interests"
                               value="<?= e($old['interests']) ?>" maxlength="255"
                               placeholder="e.g., Python, HTML/CSS, Web Development, Community">
                        <div class="form-text">Separate topics with commas. You can update these anytime on your profile.</div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">
                        <i class="bi bi-person-plus-fill me-2"></i>Create Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
