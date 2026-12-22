<?php
declare(strict_types=1);

final class T
{
    public static int $pass = 0;
    public static int $fail = 0;
    public static array $messages = [];

    public static function assert(bool $cond, string $message): void
    {
        if ($cond) {
            self::$pass++;
        } else {
            self::$fail++;
            self::$messages[] = 'FAIL: ' . $message;
        }
    }

    public static function eq($expected, $actual, string $message): void
    {
        $ok = $expected === $actual;
        if (!$ok) {
            self::$messages[] = 'FAIL: ' . $message . ' — expected ' . var_export($expected, true) . ', got ' . var_export($actual, true);
            self::$fail++;
        } else {
            self::$pass++;
        }
    }

    public static function ok(string $message): void
    {
        self::$pass++;
    }

    public static function summary(): string
    {
        return 'PASS=' . self::$pass . ' FAIL=' . self::$fail . "\n" . implode("\n", self::$messages) . "\n";
    }
}
