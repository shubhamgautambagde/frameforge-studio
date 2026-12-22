<?php
declare(strict_types=1);

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        $v = getenv($key);
        if ($v === false || $v === '') {
            return $default;
        }
        if (in_array(strtolower($v), ['true', 'false'], true)) {
            return strtolower($v) === 'true';
        }
        return $v;
    }
}

if (!function_exists('e')) {
    /** HTML-escape for text/attribute context. */
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, $default = null)
    {
        return \Core\Config::get($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \Core\Csrf::token();
    }
}

if (!function_exists('old')) {
    function old(string $key, $default = ''): string
    {
        $old = $_SESSION['_old'] ?? [];
        return e($old[$key] ?? $default);
    }
}

if (!function_exists('flash')) {
    function flash(?string $key = null)
    {
        if ($key === null) {
            $m = $_SESSION['_flash'] ?? [];
            unset($_SESSION['_flash']);
            return $m;
        }
        $v = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $v;
    }
}

if (!function_exists('flash_put')) {
    function flash_put(string $key, $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, int $status = 302): void
    {
        \Core\Response::redirect($path, $status);
    }
}

if (!function_exists('random_token')) {
    function random_token(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }
}

if (!function_exists('h')) {
    /** Constant-time hash for tokens/secrets stored in DB. */
    function h(string $secret): string
    {
        return hash('sha256', $secret);
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');
        return $base . '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = rtrim((string) config('app.url'), '/');
        if ($path === '/' || $path === '') {
            return $base ?: '/';
        }
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = [], string $layout = 'public'): string
    {
        return (new \Core\View())->render($template, $data, $layout);
    }
}

if (!function_exists('now_utc')) {
    function now_utc(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('is_post')) {
    function is_post(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('client_ip_hash')) {
    function client_ip_hash(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return hash('sha256', $ip . (string) config('app.key'));
    }
}
