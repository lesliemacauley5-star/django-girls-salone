a
<?php
/**
 * Automatic Database Initializer & Team Admin Sync for Cloud Deployment (docker/init_db.php)
 *
 * Runs on container startup:
 * 1. If the `users` table does not exist yet, runs sql/database.sql and sql/seed.sql.
 * 2. Ensures the 3 team admin accounts (Joseph Sheriff, Donald Smith, Leslie Macauley)
 *    exist and are active without overwriting other user data.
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

    if (!$exists) {
        echo "init_db: Empty database detected. Running sql/database.sql...\n";
        $pdo->exec(file_get_contents(dirname(__DIR__) . '/sql/database.sql'));

        echo "init_db: Running sql/seed.sql...\n";
        $pdo->exec(file_get_contents(dirname(__DIR__) . '/sql/seed.sql'));
        echo "init_db: Schema and seed data applied successfully!\n";
    } else {
        echo "init_db: Database already initialized. Syncing schema & team admin accounts...\n";

        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login TIMESTAMP DEFAULT NULL");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS activity_logs (
                id         SERIAL PRIMARY KEY,
                user_id    INTEGER     DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
                user_role  VARCHAR(20) DEFAULT '',
                action     VARCHAR(80) NOT NULL,
                details    TEXT        DEFAULT '',
                ip_address VARCHAR(45) DEFAULT '',
                created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_notifications (
                id         SERIAL PRIMARY KEY,
                user_id    INTEGER      DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
                event_type VARCHAR(50)  NOT NULL,
                title      VARCHAR(180) NOT NULL,
                message    TEXT         NOT NULL,
                link       VARCHAR(255) DEFAULT '/admin/index.php',
                is_read    BOOLEAN      NOT NULL DEFAULT FALSE,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Replace default Demo Admin with Joseph Sheriff if still present
        $pdo->exec("
            UPDATE users
            SET full_name = 'Joseph Sheriff',
                email = 'joseph.sheriff@gmail.com',
                password_hash = '\$2y\$10\$BAjgEXfQxsgr77LruDpcmenFhwBx4YXEtJ8Kp1Dzn85obsX/Hf45a',
                role = 'admin',
                is_active = TRUE
            WHERE email = 'admin@gmail.com'
              AND NOT EXISTS (SELECT 1 FROM users WHERE email = 'joseph.sheriff@gmail.com')
        ");

        $admins = [
            ['Joseph Sheriff', 'joseph.sheriff@gmail.com', '$2y$10$BAjgEXfQxsgr77LruDpcmenFhwBx4YXEtJ8Kp1Dzn85obsX/Hf45a'],
            ['Donald Smith', 'donald.smith@gmail.com', '$2y$10$pu/QYSDmIrJVXlq6kuiPIO77iF41F2ZcHDc8tZ/oVOUEpBUzQwXRW'],
            ['Leslie Macauley', 'leslie.macauley@gmail.com', '$2y$10$7fnU4CFmH53RV1KoS1j7uum5GNX1vL2EBxcWBDr82.RtcH6UeFcnm'],
        ];

        $upsertUser = $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash, role, is_active)
             VALUES (:name, :email, :hash, 'admin', TRUE)
             ON CONFLICT (email) DO UPDATE
             SET full_name = EXCLUDED.full_name,
                 password_hash = EXCLUDED.password_hash,
                 role = 'admin',
                 is_active = TRUE
             RETURNING id"
        );
        $ensureProf = $pdo->prepare(
            "INSERT INTO member_profiles (user_id, bio, interests, skills, experience_level, location, is_available_to_mentor)
             VALUES (:uid, 'Platform Administrator for Django Girls Salone.', 'Community,Python,Web Development', 'PHP,PostgreSQL,Administration', 'advanced', 'Freetown, Sierra Leone', FALSE)
             ON CONFLICT (user_id) DO NOTHING"
        );

        foreach ($admins as [$name, $email, $hash]) {
            $upsertUser->execute([':name' => $name, ':email' => $email, ':hash' => $hash]);
            $uid = (int) $upsertUser->fetchColumn();
            if ($uid > 0) {
                $ensureProf->execute([':uid' => $uid]);
            }
        }
        echo "init_db: Team admin accounts synced!\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "init_db ERROR: " . $e->getMessage() . "\n");
    exit(1);
}
