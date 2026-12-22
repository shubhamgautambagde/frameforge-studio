<?php
declare(strict_types=1);

/**
 * Protected web installer. Reads requirements, connects to MySQL, imports
 * schema + seeds, writes config/env.php and creates the first administrator.
 * After completion it writes storage/installed.lock and refuses further runs.
 * Delete the install/ directory after verification on production.
 */

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/Core/functions.php';

$lockFile = APP_ROOT . '/storage/installed.lock';
$step = (int) ($_GET['step'] ?? 1);
$errors = [];

function installer_view(string $title, string $body): void
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . htmlspecialchars($title) . '</title><style>
    body{font-family:system-ui,sans-serif;background:#f6f7fb;color:#1f2430;margin:0;padding:2rem}
    .box{max-width:680px;margin:0 auto;background:#fff;border:1px solid #e2e6ef;border-radius:12px;padding:2rem;box-shadow:0 1px 3px rgba(16,24,40,.08)}
    h1{margin-top:0} label{display:block;font-weight:600;margin:12px 0 4px} input,select{width:100%;padding:10px;border:1px solid #e2e6ef;border-radius:8px;font:inherit}
    .btn{display:inline-block;background:#4f46e5;color:#fff;padding:10px 18px;border-radius:8px;border:0;font-weight:600;cursor:pointer;margin-top:16px}
    .ok{color:#15803d}.bad{color:#b91c1c}.muted{color:#5b6472} table{width:100%;border-collapse:collapse} td,th{padding:8px;border-bottom:1px solid #e2e6ef;text-align:left}
    .note{background:#fffbeb;border:1px solid #fde68a;padding:12px;border-radius:8px;margin:12px 0}
    </style></head><body><div class="box">' . $body . '</div></body></html>';
}

function installer_requirements(): array
{
    $req = [];
    $req[] = ['PHP >= 8.1 (target 8.3+)', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION];
    foreach (['pdo_mysql', 'curl', 'openssl', 'mbstring', 'fileinfo', 'json'] as $ext) {
        $req[] = ['Extension ' . $ext, extension_loaded($ext), extension_loaded($ext) ? 'loaded' : 'missing'];
    }
    $req[] = ['GD (image metadata)', extension_loaded('gd'), extension_loaded('gd') ? 'loaded' : 'optional'];
    foreach (['storage', 'storage/private', 'storage/logs', 'config'] as $dir) {
        $path = APP_ROOT . '/' . $dir;
        $req[] = ['Writable ' . $dir, is_dir($path) && is_writable($path), is_writable($path) ? 'writable' : 'not writable'];
    }
    return $req;
}

function splitSql(string $sql): array
{
    $lines = [];
    foreach (preg_split('/\r\n|\n/', $sql) as $line) {
        $trim = ltrim($line);
        if (str_starts_with($trim, '--') || $trim === '') {
            continue;
        }
        $lines[] = $line;
    }
    $statements = preg_split('/;\s*$/m', implode("\n", $lines));
    return array_values(array_filter(array_map('trim', $statements), fn($s) => $s !== ''));
}

function installer_import(string $host, int $port, string $db, string $user, string $pass): PDO
{
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo->exec("USE `$db`");
    $schema = file_get_contents(APP_ROOT . '/database/schema.sql');
    foreach (splitSql($schema) as $stmt) {
        $pdo->exec($stmt);
    }
    foreach (glob(APP_ROOT . '/database/migrations/*.sql') as $file) {
        foreach (splitSql((string) file_get_contents($file)) as $stmt) {
            $pdo->exec($stmt);
        }
        $pdo->exec('INSERT IGNORE INTO schema_migrations (version) VALUES (' . $pdo->quote(basename($file)) . ')');
    }
    return $pdo;
}

if (is_file($lockFile)) {
    installer_view('Installer locked', '<h1>Installer locked</h1><p class="muted">The application is already installed. Delete <code>storage/installed.lock</code> only for a deliberate reinstall; remove the <code>install/</code> directory on production.</p>');
    exit;
}

if ($step === 1) {
    $req = installer_requirements();
    $allOk = true;
    $rows = '';
    foreach ($req as [$label, $ok, $detail]) {
        if (!$ok && $label !== 'GD (image metadata)') {
            $allOk = false;
        }
        $rows .= '<tr><td>' . htmlspecialchars($label) . '</td><td class="' . ($ok ? 'ok' : 'bad') . '">' . ($ok ? 'OK' : 'FAIL') . '</td><td class="muted">' . htmlspecialchars($detail) . '</td></tr>';
    }
    $next = $allOk ? '<a class="btn" href="?step=2">Continue to configuration</a>'
        : '<p class="bad">Resolve the failing requirements (GD is optional) then reload.</p>';
    installer_view('Requirements', '<h1>FrameForge installer</h1><p class="muted">Step 1 of 3 — environment check</p><table>' . $rows . '</table>' . $next);
    exit;
}

if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
    $dbPort = (int) ($_POST['db_port'] ?? 3306);
    $dbName = trim((string) ($_POST['db_name'] ?? 'frameforge'));
    $dbUser = trim((string) ($_POST['db_user'] ?? 'root'));
    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $appUrl = trim((string) ($_POST['app_url'] ?? 'http://localhost'));
    $adminName = trim((string) ($_POST['admin_name'] ?? ''));
    $adminEmail = mb_strtolower(trim((string) ($_POST['admin_email'] ?? '')));
    $adminPass = (string) ($_POST['admin_pass'] ?? '');

    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Valid administrator email is required.'; }
    if (mb_strlen($adminPass) < 10) { $errors[] = 'Administrator password must be at least 10 characters.'; }
    if ($dbName === '' || $dbUser === '') { $errors[] = 'Database name and user are required.'; }

    if (!$errors) {
        try {
            $pdo = installer_import($dbHost, $dbPort, $dbName, $dbUser, $dbPass);
        } catch (\Throwable $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }

    if (!$errors) {
        $appKey = bin2hex(random_bytes(32));
        $envContent = "<?php\nreturn " . var_export([
            'APP_ENV' => 'production',
            'APP_DEBUG' => false,
            'APP_NAME' => 'FrameForge Studio',
            'APP_URL' => rtrim($appUrl, '/'),
            'APP_KEY' => $appKey,
            'APP_TIMEZONE' => 'UTC',
            'DB_HOST' => $dbHost,
            'DB_PORT' => $dbPort,
            'DB_NAME' => $dbName,
            'DB_USER' => $dbUser,
            'DB_PASS' => $dbPass,
            'DB_CHARSET' => 'utf8mb4',
            'MAIL_DRIVER' => 'log',
            'PROVIDER_DRIVER' => 'disabled',
            'PAYMENT_DRIVER' => 'disabled',
        ], true) . ";\n";
        file_put_contents(APP_ROOT . '/config/env.php', $envContent, LOCK_EX);
        @chmod(APP_ROOT . '/config/env.php', 0640);

        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO users (email,password_hash,full_name,status,is_admin,locale,timezone,created_at,updated_at) VALUES (?,?,?,"active",1,"en","UTC",NOW(),NOW())')
            ->execute([$adminEmail, $hash, $adminName]);
        $adminId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO workspaces (name,slug,owner_user_id,plan_id,currency,locale,timezone,status,credits_balance,created_at,updated_at)
                       VALUES (?,?,?, (SELECT id FROM plans WHERE slug="free" LIMIT 1),"INR","en","UTC","active",10,NOW(),NOW())')
            ->execute(['Admin Workspace', 'admin-' . $adminId, $adminId]);
        $wsId = (int) $pdo->lastInsertId();
        $ownerRole = $pdo->query('SELECT id FROM roles WHERE name="workspace_owner"')->fetchColumn();
        $pdo->prepare('INSERT INTO workspace_members (workspace_id,user_id,role_id,created_at) VALUES (?,?,?,NOW())')
            ->execute([$wsId, $adminId, $ownerRole]);
        $pdo->prepare('UPDATE users SET primary_workspace_id = ? WHERE id = ?')->execute([$wsId, $adminId]);

        file_put_contents($lockFile, "installed=" . date('c') . "\nadmin=" . $adminEmail . "\n", LOCK_EX);
        installer_view('Done', '<h1 class="ok">Installation complete</h1>
        <p>Administrator account created: <strong>' . htmlspecialchars($adminEmail) . '</strong></p>
        <div class="note">Delete or lock the <code>install/</code> directory now. Keep <code>config/env.php</code> outside version control. Set document root to <code>public/</code>.</div>
        <p><a class="btn" href="' . htmlspecialchars(rtrim($appUrl, '/') ?: '/') . '/login">Go to login</a></p>');
        exit;
    }

    $errorHtml = '';
    foreach ($errors as $err) {
        $errorHtml .= '<p class="bad">' . htmlspecialchars($err) . '</p>';
    }
    installer_view('Configuration', '<h1>Step 2 — database &amp; administrator</h1>' . $errorHtml . '
    <form method="post">
      <label>Database host</label><input name="db_host" value="' . htmlspecialchars($dbHost ?? '127.0.0.1') . '">
      <label>Port</label><input name="db_port" value="' . htmlspecialchars((string) ($dbPort ?? 3306)) . '">
      <label>Database name</label><input name="db_name" value="' . htmlspecialchars($dbName ?? 'frameforge') . '">
      <label>Database user</label><input name="db_user" value="' . htmlspecialchars($dbUser ?? 'root') . '">
      <label>Database password</label><input type="password" name="db_pass">
      <label>Site URL (no trailing slash)</label><input name="app_url" value="' . htmlspecialchars($appUrl ?? 'http://localhost') . '">
      <hr>
      <label>Admin full name</label><input name="admin_name" value="' . htmlspecialchars($adminName ?? '') . '">
      <label>Admin email</label><input name="admin_email" value="' . htmlspecialchars($adminEmail ?? '') . '">
      <label>Admin password (min 10 characters)</label><input type="password" name="admin_pass">
      <button class="btn" type="submit">Install database and create admin</button>
    </form>');
    exit;
}

installer_view('Configuration', '<h1>Step 2 — database &amp; administrator</h1><p class="muted">Submit the configuration form.</p><p><a class="btn" href="?step=1">Back to requirements</a></p>');
