<?php
/**
 * Database Loader (includes/db.php)
 *
 * Supports two environments seamlessly:
 * 1. Cloud hosting (e.g., Render.com) via the DATABASE_URL environment variable.
 * 2. Local development via config/database.php (excluded from Git via .gitignore).
 */

$databaseUrl = getenv('DATABASE_URL');

if ($databaseUrl && is_string($databaseUrl)) {
    $parts = parse_url($databaseUrl);
    if ($parts === false || empty($parts['host']) || empty($parts['path'])) {
        http_response_code(500);
        exit('Database configuration is invalid.');
    }

    $host     = $parts['host'];
    $port     = $parts['port'] ?? 5432;
    $dbname   = ltrim($parts['path'], '/');
    $user     = $parts['user'] ?? '';
    $password = $parts['pass'] ?? '';

    try {
        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=prefer";
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection failed.');
    }
} else {
    $dbConfigPath = dirname(__DIR__) . '/config/database.php';

    if (!is_file($dbConfigPath)) {
        http_response_code(500);
        exit('Database configuration is missing.');
    }

    // require_once ensures we only open one PDO connection per request
    require_once $dbConfigPath;

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        http_response_code(500);
        exit('Database connection is not available.');
    }
}

/**
 * Helper function to retrieve the shared PDO instance cleanly inside functions.
 */
function get_db(): PDO
{
    global $pdo;
    return $pdo;
}
