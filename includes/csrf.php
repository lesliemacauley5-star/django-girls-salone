<?php
/**
 * CSRF Protection Helpers (includes/csrf.php)
 *
 * Generates and verifies per-session cryptographic tokens for every POST form,
 * including login, registration, profile updates, and logout.
 */

require_once __DIR__ . '/auth.php';

/**
 * Get (or generate) the current session's CSRF token.
 */
function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden HTML input containing the CSRF token.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validate a submitted CSRF token using timing-safe comparison.
 */
function verifyCsrfToken(?string $token): bool
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Require a valid CSRF token on POST requests, or abort with HTTP 403.
 */
function requireValidCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? null;
    if (!verifyCsrfToken(is_string($submitted) ? $submitted : null)) {
        http_response_code(403);
        exit('Invalid or missing security token. Please go back, refresh the page, and try again.');
    }
}
