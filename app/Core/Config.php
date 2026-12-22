<?php
declare(strict_types=1);

namespace Core;

final class Config
{
    private static array $cache = [];
    private static bool $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        foreach (['app', 'database', 'roles'] as $file) {
            $path = APP_ROOT . '/config/' . $file . '.php';
            if (is_file($path)) {
                $data = require $path;
                self::$cache[$file] = $data;          // file-level access, e.g. config('database')
                self::$cache = array_merge(self::$cache, $data); // flattened dot access, e.g. config('limits.x')
            }
        }
        self::$loaded = true;
    }

    /** Dot notation: config('security.password_min') */
    public static function get(string $key, $default = null)
    {
        self::load();
        $parts = explode('.', $key);
        $value = self::$cache;
        foreach ($parts as $p) {
            if (is_array($value) && array_key_exists($p, $value)) {
                $value = $value[$p];
            } else {
                return $default;
            }
        }
        return $value;
    }
}
