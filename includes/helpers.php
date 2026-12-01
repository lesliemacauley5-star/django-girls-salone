<?php
/**
 * Shared Helper Functions (includes/helpers.php)
 *
 * Output escaping, redirects, flash messages, and input helpers.
 */

// Use Sierra Leone local time (GMT / UTC+0) across the entire platform
date_default_timezone_set('Africa/Freetown');

/**
 * Safely escape output for HTML to prevent XSS attacks.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect cleanly to another URL and stop execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Store a one-time flash message in the session.
 * Supported types: 'success', 'danger', 'warning', 'info'.
 */
function setFlash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message (if any).
 */
function getFlash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render the flash message as a Bootstrap 5 alert if one exists.
 */
function renderFlash(): string
{
    $flash = getFlash();
    if (!$flash) {
        return '';
    }
    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $type = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';

    return '<div class="alert alert-' . e($type) . ' alert-dismissible fade show rounded-3 shadow-sm" role="alert" data-auto-dismiss>'
         . e($flash['message'])
         . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
         . '</div>';
}

/**
 * Return trimmed POST value safely.
 */
function postValue(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

/**
 * Return the safe URL for a member's avatar (uploaded photo or default SVG).
 */
function avatarUrl(?string $profilePicture): string
{
    if ($profilePicture && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $profilePicture)) {
        return '/avatar.php?file=' . rawurlencode($profilePicture);
    }
    return '/assets/img/default-avatar.svg';
}

/**
 * Split a comma-separated interests string into clean, unique tags.
 */
function parseInterests(?string $interests): array
{
    if (!$interests) {
        return [];
    }
    $parts = array_map('trim', explode(',', $interests));
    $parts = array_filter($parts, static fn($item) => $item !== '');
    return array_values(array_unique($parts));
}

/**
 * Format a PostgreSQL timestamp into a readable date/time string.
 */
function formatDate(?string $timestamp, string $format = 'M j, Y'): string
{
    if (!$timestamp) {
        return '';
    }
    try {
        return (new DateTime($timestamp))->format($format);
    } catch (Exception $e) {
        return $timestamp;
    }
}

/**
 * Create an unread notification for administrators in admin_notifications.
 */
function notifyAdmins(PDO $pdo, ?int $userId, string $eventType, string $title, string $message, string $link = '/admin/index.php'): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_notifications (user_id, event_type, title, message, link, is_read)
             VALUES (:uid, :etype, :title, :msg, :link, FALSE)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':etype' => mb_substr($eventType, 0, 50),
            ':title' => mb_substr($title, 0, 180),
            ':msg'   => $message,
            ':link'  => mb_substr($link, 0, 255),
        ]);
    } catch (Throwable $e) {
        // Never interrupt user actions if notification insert fails
    }
}

/**
 * Record a user or admin action into PostgreSQL activity_logs,
 * and automatically notify admins for key member/mentor actions.
 */
function logActivity(PDO $pdo, ?int $userId, string $role, string $action, string $details = ''): void
{
    try {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, user_role, action, details, ip_address)
             VALUES (:uid, :role, :action, :details, :ip)'
        );
        $stmt->execute([
            ':uid'     => $userId,
            ':role'    => mb_substr($role, 0, 20),
            ':action'  => mb_substr($action, 0, 80),
            ':details' => $details,
            ':ip'      => mb_substr($ip, 0, 45),
        ]);

        // Auto-notify admins whenever a non-admin member/mentor performs an action
        if ($role !== 'admin') {
            $notifMap = [
                'REGISTER'           => ['New Member Registered',      '/admin/users.php'],
                'EVENT_REGISTER'     => ['New Event Registration',     '/admin/events.php'],
                'EVENT_CANCEL'       => ['Event Registration Cancelled','/admin/events.php'],
                'PROJECT_CREATE'     => ['New Project Submitted',      '/admin/content.php'],
                'POST_CREATE'        => ['New Community Post',         '/admin/community.php'],
                'POST_FLAG'          => ['Post Flagged for Moderation','/admin/community.php'],
                'COMMENT_CREATE'     => ['New Forum Comment',          '/admin/community.php'],
                'MENTORSHIP_REQUEST' => ['New Mentorship Request',     '/admin/index.php'],
                'TRAINING_PROGRESS'  => ['Training Progress Updated',  '/admin/reports.php'],
                'PROFILE_UPDATE'     => ['Member Updated Profile',     '/admin/users.php'],
                'AVATAR_UPLOAD'      => ['Member Uploaded Photo',      '/admin/users.php'],
            ];
            if (isset($notifMap[$action])) {
                [$nTitle, $nLink] = $notifMap[$action];
                notifyAdmins($pdo, $userId, $action, $nTitle, $details, $nLink);
            }
        }
    } catch (Throwable $e) {
        // Never interrupt normal page flow if logging fails
    }
}
