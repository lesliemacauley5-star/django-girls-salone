<?php
/**
 * Automatic One-Time Database Initializer for Cloud Deployment (docker/init_db.php)
 *
 * Runs on container startup: if the `users` table does not exist yet in the
 * target PostgreSQL database, it executes sql/database.sql and sql/seed.sql.
 * On subsequent restarts/redeploys, it safely skips initialization so user data is preserved.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

if (!getenv('DATABASE_URL')) {
    echo "init_db: DATABASE_URL not set, skipping.\n";
    exit(0);
}

require_once dirname(__DIR__) . '/includes/db.php';

try {
    $pdo = get_db();
    $exists = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();

    if ($exists) {
        echo "init_db: Database already initialized (users table exists).\n";
        exit(0);
    }

    echo "init_db: Empty database detected. Running sql/database.sql...\n";
    $schemaSql = file_get_contents(dirname(__DIR__) . '/sql/database.sql');
    $pdo->exec($schemaSql);

    echo "init_db: Running sql/seed.sql...\n";
    $seedSql = file_get_contents(dirname(__DIR__) . '/sql/seed.sql');
    $pdo->exec($seedSql);

    echo "init_db: Schema and seed data applied successfully!\n";
} catch (Throwable $e) {
    fwrite(STDERR, "init_db ERROR: " . $e->getMessage() . "\n");
    exit(1);
}
