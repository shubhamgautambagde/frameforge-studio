<?php
declare(strict_types=1);

namespace Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION[config('security.csrf_key', 'csrf_token')])) {
            $_SESSION[config('security.csrf_key', 'csrf_token')] = random_token(32);
        }
        return (string) $_SESSION[config('security.csrf_key', 'csrf_token')];
    }

    public static function check(?string $sent): bool
    {
        $key = config('security.csrf_key', 'csrf_token');
        $expected = $_SESSION[$key] ?? '';
        return is_string($sent) && $expected !== '' && hash_equals($expected, $sent);
    }

    public static function verify(Request $request): void
    {
        if ($request->isSafeMethod()) {
            return;
        }
        $sent = $request->input('_csrf') ?: $request->header('x-csrf-token');
        if (!self::check($sent)) {
            if ($request->wantsJson()) {
                Response::fail('csrf_invalid', 'Security token expired or invalid. Reload and retry.', 403);
            }
            http_response_code(403);
            echo view('errors/403', ['title' => 'Forbidden'], 'public');
            exit;
        }
    }
}
