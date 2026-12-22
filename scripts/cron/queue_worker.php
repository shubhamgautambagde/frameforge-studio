<?php
declare(strict_types=1);

/**
 * CLI render queue worker. Suitable for a cron entry on hosts that permit CLI:
 *   * * * * * php /path/to/scripts/cron/queue_worker.php 20
 * On hosts without cron, failed/disabled jobs are also surfaced honestly in
 * the web UI; the worker only advances configured providers.
 */
define('APP_ROOT', dirname(__DIR__, 2));
require APP_ROOT . '/app/Core/functions.php';

$envFile = APP_ROOT . '/config/env.php';
if (!is_file($envFile)) {
    fwrite(STDERR, "Missing config/env.php. Run the installer before scheduling this worker.\n");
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
use Models\JobQueue;
use Models\VideoJob;
use Services\JobService;

$rounds = (int) ($argv[1] ?? 20);
$processed = 0;

for ($i = 0; $i < $rounds; $i++) {
    $rows = JobQueue::next('render', 5);
    if (!$rows) {
        break;
    }
    foreach ($rows as $row) {
        $payload = json_decode((string) $row['payload_json'], true);
        $jobId = (int) ($payload['job_id'] ?? 0);
        if (!$jobId) {
            DB::exec('UPDATE job_queue SET status = "failed", error = "missing job_id", updated_at = NOW() WHERE id = ?', [$row['id']]);
            continue;
        }
        DB::exec('UPDATE job_queue SET locked_at = NOW(), updated_at = NOW() WHERE id = ?', [$row['id']]);
        JobService::dispatch($jobId);
        $job = VideoJob::find($jobId);
        $status = $job['status'] ?? 'failed';
        $map = ['failed' => 'failed', 'cancelled' => 'cancelled', 'succeeded' => 'succeeded', 'running' => 'running', 'queued' => 'pending'];
        DB::exec('UPDATE job_queue SET status = ?, attempts = attempts + 1, updated_at = NOW() WHERE id = ?',
            [$map[$status] ?? 'failed', $row['id']]);
        $processed++;
    }
}
echo "queue_worker: processed $processed item(s).\n";
