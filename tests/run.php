<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

echo "== Building clean test database ==\n";
test_bootstrap_schema();

$files = [
    '01_schema.php',
    '02_auth_rbac.php',
    '03_workflow_e2e.php',
    '04_quota_billing.php',
    '05_security.php',
    '06_provider_disabled.php',
];
foreach ($files as $file) {
    echo "== $file ==\n";
    $beforeP = T::$pass;
    $beforeF = T::$fail;
    try {
        require __DIR__ . '/' . $file;
    } catch (\Throwable $e) {
        T::$fail++;
        $trace = '';
        foreach (array_slice($e->getTrace(), 0, 5) as $frame) {
            if (isset($frame['file'])) {
                $trace .= ' @ ' . basename($frame['file']) . ':' . ($frame['line'] ?? '');
            }
        }
        T::$messages[] = 'EXCEPTION in ' . $file . ': ' . $e->getMessage() . $trace;
    }
    printf("   -> pass=%d fail=%d\n", T::$pass - $beforeP, T::$fail - $beforeF);
}

echo "\n" . T::summary();
exit(T::$fail > 0 ? 1 : 0);
