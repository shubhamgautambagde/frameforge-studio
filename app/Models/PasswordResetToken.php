<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class PasswordResetToken extends Model
{
    protected static string $table = 'password_reset_tokens';

    public static function validFor(string $tokenHash): ?array
    {
        return DB::one(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1',
            [$tokenHash]
        );
    }
}
