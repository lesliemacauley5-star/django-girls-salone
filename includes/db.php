<?php
/**
 * Database Loader (includes/db.php)
 *
 * Safely loads config/database.php once and guarantees that $pdo is available
 * to any page or helper that requires this file.
 */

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

/**
 * Helper function to retrieve the shared PDO instance cleanly inside functions.
 */
function get_db(): PDO
{
    global $pdo;
    return $pdo;
}
