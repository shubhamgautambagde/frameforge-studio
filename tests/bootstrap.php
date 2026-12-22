<?php
declare(strict_types=1);

/**
 * CLI test bootstrap: builds a clean frameforge_test database, loads the
 * application classes without starting an HTTP session, and exposes helpers.
 */
define('APP_ROOT', dirname(__DIR__));

putenv('APP_ENV=testing');
putenv('APP_DEBUG=1');
putenv('APP_KEY=' . str_repeat('a', 64));
putenv('APP_URL=http://localhost');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_NAME=frameforge_test');
putenv('DB_USER=fftest');
putenv('DB_PASS=fftest');
putenv('DB_CHARSET=utf8mb4');
putenv('MAIL_DRIVER=log');

spl_autoload_register(function (string $class): void {
    foreach ([
        'Core\\' => 'app/Core/',
        'Models\\' => 'app/Models/',
        'Services\\' => 'app/Services/',
        'Controllers\\' => 'app/Controllers/',
    ] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . '/' . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require APP_ROOT . '/app/Core/functions.php';
require __DIR__ . '/Test.php';

\Core\Config::load();

function split_sql(string $sql): array
{
    $lines = [];
    foreach (preg_split('/\r\n|\n/', $sql) as $line) {
        if (str_starts_with(ltrim($line), '--') || trim($line) === '') {
            continue;
        }
        $lines[] = $line;
    }
    $out = [];
    foreach (preg_split('/;\s*$/m', implode("\n", $lines)) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') {
            $out[] = $stmt;
        }
    }
    return $out;
}

function test_bootstrap_schema(): void
{
    $pdo = \Core\Database::pdo();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($tables as $t) {
        $pdo->exec("DROP TABLE `$t`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    foreach (split_sql((string) file_get_contents(APP_ROOT . '/database/schema.sql')) as $stmt) {
        $pdo->exec($stmt);
    }
    foreach (glob(APP_ROOT . '/database/migrations/*.sql') as $file) {
        foreach (split_sql((string) file_get_contents($file)) as $stmt) {
            $pdo->exec($stmt);
        }
        $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (?)')->execute([basename($file)]);
    }
}

function fixture_png(): string
{
    $path = __DIR__ . '/fixtures/test-clip.png';
    if (!is_file($path)) {
        $img = imagecreatetruecolor(8, 8);
        imagecolorallocate($img, 79, 70, 229);
        imagepng($img, $path);
        imagedestroy($img);
    }
    return $path;
}

function unique_email(string $prefix): string
{
    return $prefix . '-' . bin2hex(random_bytes(4)) . '@example.test';
}
