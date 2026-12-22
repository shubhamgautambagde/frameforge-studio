<?php
declare(strict_types=1);

namespace Core;

final class Response
{
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        self::securityHeaders();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok(array $extra = [], int $status = 200): void
    {
        self::json(array_merge(['ok' => true], $extra), $status);
    }

    public static function fail(string $code, string $message, int $status = 400, array $fields = []): void
    {
        self::json([
            'ok' => false,
            'error' => ['code' => $code, 'message' => $message, 'fields' => (object) $fields],
        ], $status);
    }

    public static function html(string $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        self::securityHeaders();
        echo $body;
        exit;
    }

    public static function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . $path);
        exit;
    }

    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Opener-Policy: same-origin');
        $csp = "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'self'";
        header('Content-Security-Policy: ' . $csp);
        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /** Stream a private file with access control done by the caller. No directory listing. */
    public static function streamFile(string $absPath, string $mime, string $downloadName, bool $download = true): void
    {
        if (!is_file($absPath)) {
            self::fail('not_found', 'File no longer exists.', 404);
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($absPath));
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . rawurlencode($downloadName) . '"');
        header('X-Accel-Redirect:'); // defeat proxy cache of private files
        header('Cache-Control: private, no-store');
        self::securityHeaders();
        readfile($absPath);
        exit;
    }
}
