<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\Plan;
use Models\Role;
use Models\User;
use Models\Workspace;
use Models\WorkspaceMember;
use Models\PasswordResetToken;

final class AuthService
{
    public static function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $plan = Plan::freePlan();
            $slug = self::uniqueSlug($data['workspace_name'] ?? $data['name']);
            $workspaceId = DB::insert(
                'INSERT INTO workspaces (name, slug, owner_user_id, plan_id, currency, locale, timezone, status, credits_balance, created_at, updated_at)
                 VALUES (?,?,?,?,?,?,?,"active",?,NOW(),NOW())',
                [
                    $data['workspace_name'] ?? $data['name'] . ' Workspace',
                    $slug,
                    null,
                    $plan['id'] ?? null,
                    $plan['currency'] ?? 'INR',
                    config('brand.locale_default', 'en'),
                    'UTC',
                    (int) ($plan['render_credits_monthly'] ?? config('limits.default_credits_free', 10)),
                ]
            );
            $userId = DB::insert(
                'INSERT INTO users (email, password_hash, full_name, status, locale, timezone, primary_workspace_id, created_at, updated_at)
                 VALUES (?,?,?,"active",?,?,?,NOW(),NOW())',
                [
                    mb_strtolower(trim($data['email'])),
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['name'],
                    config('brand.locale_default', 'en'),
                    'UTC',
                    $workspaceId,
                ]
            );
            DB::exec('UPDATE workspaces SET owner_user_id = ? WHERE id = ?', [$userId, $workspaceId]);
            $ownerRole = Role::byName('workspace_owner');
            WorkspaceMember::create([
                'workspace_id' => $workspaceId,
                'user_id' => $userId,
                'role_id' => $ownerRole['id'] ?? null,
            ]);
            DB::insert(
                'INSERT INTO subscriptions (workspace_id, plan_id, status, provider, current_period_start, current_period_end, created_at, updated_at)
                 VALUES (?,?,?,"none",NOW(), NOW() + INTERVAL 1 MONTH, NOW(), NOW())',
                [$workspaceId, $plan['id'] ?? null, 'trialing']
            );
            AuditLogger::log('auth.register', 'user', $userId, ['workspace_id' => $workspaceId], $workspaceId);
            return ['user_id' => $userId, 'workspace_id' => $workspaceId];
        });
    }

    public static function requestPasswordReset(string $email): bool
    {
        $user = User::findByEmail($email);
        if (!$user) {
            return false; // generic response either way
        }
        $raw = random_token(32);
        DB::insert(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL ? SECOND),NOW())',
            [$user['id'], h($raw), (int) config('security.reset_token_ttl', 3600)]
        );
        $link = url('/password/reset/' . $raw);
        $body = "Reset your password for " . config('app.name') . "\n\n" . $link . "\n\nThis link expires in "
            . (int) config('security.reset_token_ttl', 3600) . " seconds.\n";
        MailService::send($user['email'], 'Password reset requested', $body);
        return true;
    }

    public static function resetPassword(string $rawToken, string $newPassword): bool
    {
        $row = PasswordResetToken::validFor(h($rawToken));
        if (!$row) {
            return false;
        }
        DB::transaction(function () use ($row, $newPassword) {
            DB::exec('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?',
                [password_hash($newPassword, PASSWORD_DEFAULT), $row['user_id']]);
            DB::exec('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?', [$row['id']]);
            DB::exec('DELETE FROM password_reset_tokens WHERE user_id = ? AND used_at IS NOT NULL', [$row['user_id']]);
            DB::exec('DELETE FROM sessions WHERE user_id = ?', [$row['user_id']]);
        });
        AuditLogger::log('auth.password_reset', 'user', $row['user_id']);
        return true;
    }

    public static function changePassword(int $userId, string $current, string $new): bool
    {
        $user = User::find($userId);
        if (!$user || !password_verify($current, $user['password_hash'])) {
            return false;
        }
        DB::exec('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?',
            [password_hash($new, PASSWORD_DEFAULT), $userId]);
        DB::exec('DELETE FROM sessions WHERE user_id = ? AND id <> ?', [$userId, $_SESSION['db_session_id'] ?? 0]);
        AuditLogger::log('auth.password_changed', 'user', $userId);
        return true;
    }

    public static function sessions(int $userId): array
    {
        return DB::all('SELECT * FROM sessions WHERE user_id = ? ORDER BY last_seen_at DESC', [$userId]);
    }

    public static function revokeSession(int $userId, int $sessionId): bool
    {
        return DB::exec('DELETE FROM sessions WHERE id = ? AND user_id = ?', [$sessionId, $userId]) > 0;
    }

    public static function deleteAccount(int $userId, string $password): bool
    {
        $user = User::find($userId);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        DB::exec('UPDATE users SET status = "closed", deleted_at = NOW(), email = CONCAT("deleted-", id, "@deleted.invalid"), full_name = "Deleted user" WHERE id = ?', [$userId]);
        DB::exec('DELETE FROM sessions WHERE user_id = ?', [$userId]);
        AuditLogger::log('auth.account_deleted', 'user', $userId);
        return true;
    }

    private static function uniqueSlug(string $name): string
    {
        $base = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower(trim($name))) ?: 'workspace';
        $base = trim($base, '-');
        $slug = $base;
        $i = 1;
        while (Workspace::findBySlug($slug)) {
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }
}
