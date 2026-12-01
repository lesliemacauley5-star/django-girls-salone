<?php
/**
 * Secure Logout Handler (public/logout.php)
 *
 * Accepts POST requests with a valid CSRF token only.
 * Destroys the session + session cookie and redirects to login with a message.
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('warning', 'Please use the Logout button to sign out safely.');
    redirect(isLoggedIn() ? '/dashboard.php' : '/login.php');
}

requireValidCsrf();
if (isLoggedIn()) {
    logActivity(get_db(), currentUserId(), currentUserRole(), 'LOGOUT', 'User signed out');
}
logoutUser();

// Start a fresh clean session solely to show the logout confirmation flash
setFlash('success', 'You have been logged out safely.');
redirect('/login.php');
