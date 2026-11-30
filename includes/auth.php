<?php
/**
 * Authentication & Role-Based Access Control (includes/auth.php)
 *
 * Manages secure PHP sessions, login/logout helpers, and access guards:
 * - startSecureSession()
 * - isLoggedIn(), currentUserId(), currentUserRole()
 * - loginUser(), logoutUser()
 * - requireLogin(), requireAdmin()
 */

require_once __DIR__ . '/helpers.php';

/**
 * Start a hardened PHP session once per request.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Prevent uninitialized session IDs from being accepted
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Check whether a user is currently authenticated.
 */
function isLoggedIn(): bool
{
    startSecureSession();
    return !empty($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function currentUserId(): ?int
{
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

function currentUserRole(): string
{
    return isLoggedIn() ? (string) ($_SESSION['user_role'] ?? 'member') : '';
}

function currentUserName(): string
{
    return isLoggedIn() ? (string) ($_SESSION['user_name'] ?? '') : '';
}

/**
 * Complete login: regenerate session ID to prevent session fixation,
 * store minimal user identity, and rotate the CSRF token.
 */
function loginUser(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = (string) $user['full_name'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['user_role']  = (string) $user['role'];

    // Generate a fresh CSRF token for the authenticated session
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroy the current session and expire its cookie completely.
 */
function logoutUser(): void
{
    startSecureSession();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Protect any member-only page. Unauthenticated visitors are sent to login.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to access that page.');
        redirect('/login.php');
    }
}

/**
 * Protect any admin-only page.
 * Unauthenticated visitors go to login; non-admin members receive HTTP 403.
 */
function requireAdmin(): void
{
    requireLogin();

    if (currentUserRole() !== 'admin') {
        http_response_code(403);
        $pageTitle = 'Access Denied';
        $basePath  = '/';
        require dirname(__DIR__) . '/includes/header.php';
        require dirname(__DIR__) . '/includes/navbar.php';
        echo '<main class="container py-5">'
           . '<div class="dg-card mx-auto text-center p-5" style="max-width: 560px;">'
           . '<div class="dg-icon-box mx-auto"><i class="bi bi-shield-exclamation"></i></div>'
           . '<h1 class="h3 mb-2">403 &mdash; Access Denied</h1>'
           . '<p class="text-muted mb-4">This area is restricted to Django Girls Salone administrators.</p>'
           . '<a href="/dashboard.php" class="btn btn-brand">Back to Member Dashboard</a>'
           . '</div>'
           . '</main>';
        require dirname(__DIR__) . '/includes/footer.php';
        exit;
    }
}
