<?php
declare(strict_types=1);

/**
 * Housekeeping: expired sessions, stale queue locks, log rotation, monthly
 * credit grants. Cron example: 15 3 * * * php /path/to/scripts/cron/housekeeping.php
 */
define('APP_ROOT', dirname(__DIR__, 2));
require APP_ROOT . '/app/Core/functions.php';

$envFile = APP_ROOT . '/config/env.php';
if (!is_file($envFile)) {
    fwrite(STDERR, "Missing config/env.php. Run the installer before scheduling housekeeping.\n");
    exit(1);
}
foreach ((require $envFile) as $k => $v) {
    putenv("$k=$v");
    $_ENV[$k] = $v;
}
spl_autoload_register(function (string $class): void {
    foreach (['Core\\' => 'app/Core/', 'Models\\' => 'app/Models/', 'Services\\' => 'app/Services/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . '/' . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) { require $file; }
            return;
        }
    }
});
\Core\Config::load();

use Core\Database as DB;
use Services\CreditService;

// 1. Expired sessions.
$deleted = DB::exec('DELETE FROM sessions WHERE expires_at < NOW()');
echo "sessions purged: $deleted\n";

// 2. Stale queue locks (older than 1 hour) returned to pending.
$stale = DB::exec('UPDATE job_queue SET status = "pending", locked_at = NULL, updated_at = NOW()
                    WHERE status = "running" AND locked_at < NOW() - INTERVAL 1 HOUR');
echo "stale queue locks reset: $stale\n";

// 3. Monthly credit grant on the first day for active/trialing subscriptions.
if ((int) date('j') === 1) {
    $subs = DB::all(
        'SELECT s.workspace_id, p.render_credits_monthly FROM subscriptions s
         JOIN plans p ON p.id = s.plan_id
         WHERE s.status IN ("trialing","active")'
    );
    foreach ($subs as $sub) {
        CreditService::grant((int) $sub['workspace_id'], (int) $sub['render_credits_monthly'], 'grant.monthly_refill');
    }
    echo "monthly grants: " . count($subs) . "\n";
}

// 4. Rotate large error log.
$log = config('paths.logs') . '/error.log';
if (is_file($log) && filesize($log) > 2 * 1024 * 1024) {
    rename($log, config('paths.logs') . '/error-' . date('Ymd-His') . '.log');
    echo "error log rotated\n";
}
echo "housekeeping complete\n";
