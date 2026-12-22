<?php
declare(strict_types=1);

namespace Services;

/**
 * Minimal mail abstraction. Default driver "log" appends to storage/logs/mail.log
 * so the reset/verification flow works in development without SMTP. Configure an
 * SMTP transport before production (known limitation; see docs/01-scope.md).
 */
final class MailService
{
    public static function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $driver = (string) env('MAIL_DRIVER', 'log');
        if ($driver === 'log') {
            $line = sprintf(
                "[%s] TO=%s SUBJECT=%s\nHEADERS: %s\nBODY:\n%s\n%s",
                date('c'),
                $to,
                $subject,
                json_encode($headers, JSON_UNESCAPED_UNICODE),
                $body,
                str_repeat('-', 60) . "\n"
            );
            $dir = config('paths.logs');
            @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
            return true;
        }
        // SMTP driver placeholder: not activated until owner supplies transport config.
        return false;
    }
}
