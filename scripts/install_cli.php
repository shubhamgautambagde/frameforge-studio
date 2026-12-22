<?php
declare(strict_types=1);

/**
 * CLI installer for hosts without the web wizard.
 * Example:
 *   php scripts/install_cli.php \
 *     --db-host=127.0.0.1 --db-name=frameforge --db-user=frameforge --db-pass=secret \
 *     --url=https://example.test --admin-name=Owner --admin-email=admin@example.test --admin-pass='StrongPass123!'
 */
define('APP_ROOT', dirname(__DIR__));

$opts = getopt('', ['db-host:', 'db-port::', 'db-name:', 'db-user:', 'db-pass::', 'url::', 'admin-name:', 'admin-email:', 'admin-pass:']);
$required = ['db-name', 'db-user', 'admin-name', 'admin-email', 'admin-pass'];
foreach ($required as $r) {
    if (!isset($opts[$r])) {
        fwrite(STDERR, "Missing --$r\n");
        exit(1);
    }
}
$host = $opts['db-host'] ?? '127.0.0.1';
$port = (int) ($opts['db-port'] ?? 3306);
$name = $opts['db-name'];
$user = $opts['db-user'];
$pass = $opts['db-pass'] ?? '';
$url = rtrim($opts['url'] ?? 'http://localhost', '/');

try {
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo->exec("USE `$name`");
    foreach (glob(APP_ROOT . '/database/*.sql') as $sqlFile) {
        foreach (preg_split('/;\s*$/m', (string) file_get_contents($sqlFile)) as $stmt) {
            $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
        echo "Imported $sqlFile\n";
    }
    foreach (glob(APP_ROOT . '/database/migrations/*.sql') as $file) {
        foreach (preg_split('/;\s*$/m', (string) file_get_contents($file)) as $stmt) {
            $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
        $pdo->exec('INSERT IGNORE INTO schema_migrations (version) VALUES (' . $pdo->quote(basename($file)) . ')');
    }

    $env = [
        'APP_ENV' => 'production', 'APP_DEBUG' => false, 'APP_NAME' => 'FrameForge Studio',
        'APP_URL' => $url, 'APP_KEY' => bin2hex(random_bytes(32)), 'APP_TIMEZONE' => 'UTC',
        'DB_HOST' => $host, 'DB_PORT' => $port, 'DB_NAME' => $name, 'DB_USER' => $user, 'DB_PASS' => $pass,
        'DB_CHARSET' => 'utf8mb4', 'MAIL_DRIVER' => 'log', 'PROVIDER_DRIVER' => 'disabled', 'PAYMENT_DRIVER' => 'disabled',
    ];
    file_put_contents(APP_ROOT . '/config/env.php', "<?php\nreturn " . var_export($env, true) . ";\n", LOCK_EX);
    @chmod(APP_ROOT . '/config/env.php', 0640);

    $pdo->prepare('INSERT INTO users (email,password_hash,full_name,status,is_admin,locale,timezone,created_at,updated_at) VALUES (?,?,?,"active",1,"en","UTC",NOW(),NOW())')
        ->execute([mb_strtolower($opts['admin-email']), password_hash($opts['admin-pass'], PASSWORD_DEFAULT), $opts['admin-name']]);
    $adminId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO workspaces (name,slug,owner_user_id,plan_id,currency,locale,timezone,status,credits_balance,created_at,updated_at)
                   VALUES (?,?,?,(SELECT id FROM plans WHERE slug="free" LIMIT 1),"INR","en","UTC","active",10,NOW(),NOW())')
        ->execute(['Admin Workspace', 'admin-' . $adminId, $adminId]);
    $wsId = (int) $pdo->lastInsertId();
    $ownerRole = $pdo->query('SELECT id FROM roles WHERE name="workspace_owner"')->fetchColumn();
    $pdo->prepare('INSERT INTO workspace_members (workspace_id,user_id,role_id,created_at) VALUES (?,?,?,NOW())')->execute([$wsId, $adminId, $ownerRole]);
    $pdo->prepare('UPDATE users SET primary_workspace_id = ? WHERE id = ?')->execute([$wsId, $adminId]);

    file_put_contents(APP_ROOT . '/storage/installed.lock', "installed=" . date('c') . "\n", LOCK_EX);
    echo "Installed. Admin: {$opts['admin-email']}\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}
