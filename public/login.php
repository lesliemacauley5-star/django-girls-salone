<?php
/**
 * Member & Admin Login Page (public/login.php)
 *
 * - Authenticates via email + password_verify()
 * - Regenerates session ID on login (prevents session fixation)
 * - Displays a generic error message on invalid credentials
 * - Redirects members/mentors to /dashboard.php and admins to /admin/index.php
 * - Protected by CSRF token
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

startSecureSession();

if (isLoggedIn()) {
    redirect(currentUserRole() === 'admin' ? '/admin/index.php' : '/dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $email    = strtolower(postValue('email'));
    $password = $_POST['password'] ?? '';

    if ($email === '' || !is_string($password) || $password === '') {
        $error = 'Invalid email or password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, role, is_active
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
            $pdo->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id')
                ->execute([':id' => (int) $user['id']]);
            logActivity($pdo, (int) $user['id'], (string) $user['role'], 'LOGIN', 'User signed in (' . $user['email'] . ')');

            loginUser($user);
            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');

            if ($user['role'] === 'admin') {
                redirect('/admin/index.php');
            }
            redirect('/dashboard.php');
        } else {
            // Generic error message so attackers cannot enumerate valid emails
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
$basePath  = '/';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-warm">
    <div class="container">
        <div class="row g-0 rounded-4 overflow-hidden shadow bg-white mx-auto" style="max-width: 900px;">
            <!-- Left Brand Side Panel -->
            <div class="col-lg-5 d-flex flex-column justify-content-between p-4 p-lg-5"
                 style="background: linear-gradient(155deg, #FFF7ED 0%, #FFEDD5 100%); border-right: 1px solid rgba(247,148,29,0.2);">
                <div>
                    <div class="dg-tagline-pill mb-3">
                        <span class="dg-tagline-dot" aria-hidden="true"></span>
                        <span>Learn. Build. Grow together.</span>
                    </div>
                    <h1 class="h3 mb-2">Welcome Back!</h1>
                    <p class="small mb-4" style="color: var(--brand-muted);">
                        Sign in to view your personalised dashboard, upcoming workshops, training progress, and community discussions.
                    </p>
                </div>

                <div class="text-center my-2">
                    <img src="/assets/img/afro-woman-silhouette.svg"
                         alt="Django Girls Salone Illustration"
                         class="img-fluid"
                         style="max-height: 240px;">
                </div>

                <p class="small mb-0 text-center" style="color: var(--brand-muted);">
                    New here? <a href="/register.php" class="fw-bold">Create a free account</a>
                </p>
            </div>

            <!-- Right Login Form -->
            <div class="col-lg-7 p-4 p-lg-5 d-flex flex-column justify-content-center">
                <h2 class="h4 mb-1">Sign In to Your Account</h2>
                <p class="small text-muted mb-4">Enter your registered email and password below.</p>

                <?= renderFlash() ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger rounded-3 small" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-2"></i><?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($email) ?>" required autofocus placeholder="you@gmail.com">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold small">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               required placeholder="Enter your password">
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
