<?php
declare(strict_types=1);

/**
 * Forward migration runner. Applies every database/migrations/*.sql file not
 * yet recorded in schema_migrations. Usage: php scripts/migrate.php
 */
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/Core/functions.php';

$envFile = APP_ROOT . '/config/env.php';
if (!is_file($envFile)) {
    fwrite(STDERR, "Missing config/env.php. Run the installer first.\n");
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
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});
\Core\Config::load();

use Core\Database as DB;

$applied = array_column(DB::all('SELECT version FROM schema_migrations'), 'version');
$files = glob(APP_ROOT . '/database/migrations/*.sql') ?: [];
sort($files);
$ran = 0;
foreach ($files as $file) {
    $version = basename($file);
    if (in_array($version, $applied, true)) {
        echo "SKIP  $version (applied)\n";
        continue;
    }
    $sql = (string) file_get_contents($file);
    foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
        $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
        if ($stmt !== '') {
            DB::pdo()->exec($stmt);
        }
    }
    DB::insert('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
    echo "APPLY $version\n";
    $ran++;
}
echo "Done. $ran migration(s) applied.\n";
