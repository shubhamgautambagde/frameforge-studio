<?php
declare(strict_types=1);

namespace Core;

use Core\Database as DB;

final class Auth
{
    private static ?array $user = null;
    private static ?array $workspace = null;
    private static ?array $permissions = null;

    public static function bootstrap(): void
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        session_name(config('security.session_name', 'FFSESSID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        // Idle expiry.
        $lifetime = (int) config('security.session_lifetime', 7200);
        if (!empty($_SESSION['_last_seen']) && time() - $_SESSION['_last_seen'] > $lifetime) {
            self::logout(false);
        }
        $_SESSION['_last_seen'] = time();
        Csrf::token();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $uid = $_SESSION['user_id'] ?? null;
        if (!$uid) {
            return null;
        }
        $row = DB::one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL AND status = "active"', [$uid]);
        if (!$row) {
            self::logout(false);
            return null;
        }
        self::$user = $row;
        return $row;
    }

    public static function workspaceId(): ?int
    {
        return (int) ($_SESSION['workspace_id'] ?? self::user()['primary_workspace_id'] ?? null) ?: null;
    }

    public static function workspace(): ?array
    {
        if (self::$workspace !== null) {
            return self::$workspace;
        }
        $wid = self::workspaceId();
        if (!$wid) {
            return null;
        }
        self::$workspace = DB::one('SELECT w.*, p.slug AS plan_slug, p.name AS plan_name, p.* FROM workspaces w LEFT JOIN plans p ON p.id = w.plan_id WHERE w.id = ? AND w.status = "active"', [$wid]);
        return self::$workspace;
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        $perms = [];
        if (self::isPlatformAdmin()) {
            $perms[] = 'admin:*';
        }
        $wid = self::workspaceId();
        $uid = self::id();
        if ($wid && $uid) {
            $rows = DB::all(
                'SELECT DISTINCT p.name FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 JOIN workspace_members wm ON wm.role_id = rp.role_id
                 WHERE wm.workspace_id = ? AND wm.user_id = ?',
                [$wid, $uid]
            );
            foreach ($rows as $r) {
                $perms[] = $r['name'];
            }
        }
        self::$permissions = array_values(array_unique($perms));
        return self::$permissions;
    }

    public static function can(string $permission): bool
    {
        $perms = self::permissions();
        if (in_array('admin:*', $perms, true)) {
            return true;
        }
        if (in_array($permission, $perms, true)) {
            return true;
        }
        // Prefix wildcard, e.g. app:project:* covers app:project:view.
        foreach ($perms as $p) {
            if (str_ends_with($p, ':*') && str_starts_with($permission, substr($p, 0, -1))) {
                return true;
            }
        }
        return false;
    }

    public static function isPlatformAdmin(): bool
    {
        $u = self::user();
        return $u !== null && (int) ($u['is_admin'] ?? 0) === 1;
    }

    public static function attempt(string $email, string $password): ?array
    {
        if (self::throttled($email)) {
            return null;
        }
        $row = DB::one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [mb_strtolower(trim($email))]);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            self::recordFailure($email);
            return null;
        }
        if ($row['status'] !== 'active') {
            self::recordFailure($email);
            return null;
        }
        self::loginUser($row);
        self::clearFailures($email);
        DB::exec('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$row['id']]);
        return $row;
    }

    public static function loginUser(array $user, ?int $workspaceId = null): void
    {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['workspace_id'] = $workspaceId ?? (int) ($user['primary_workspace_id'] ?? null) ?: null;
        $_SESSION['_last_seen'] = time();
        Csrf::token();
        self::$user = $user;
        self::$workspace = null;
        self::$permissions = null;
        $sessionId = DB::insert(
            'INSERT INTO sessions (user_id, workspace_id, ip_hash, user_agent, csrf_token_hash, expires_at, last_seen_at)
             VALUES (?,?,?,?,?,NOW() + INTERVAL ? SECOND, NOW())',
            [
                $user['id'],
                $_SESSION['workspace_id'],
                client_ip_hash(),
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                h(Csrf::token()),
                (int) config('security.session_lifetime', 7200),
            ]
        );
        $_SESSION['db_session_id'] = $sessionId;
    }

    public static function logout(bool $redirect = true): void
    {
        $sid = $_SESSION['db_session_id'] ?? null;
        if ($sid) {
            DB::exec('DELETE FROM sessions WHERE id = ?', [$sid]);
        }
        $_SESSION = [];
        session_destroy();
        self::$user = null;
        self::$workspace = null;
        self::$permissions = null;
        if ($redirect) {
            Response::redirect('/login');
        }
    }

    public static function switchWorkspace(int $workspaceId): bool
    {
        $member = DB::one(
            'SELECT wm.*, w.status FROM workspace_members wm JOIN workspaces w ON w.id = wm.workspace_id
             WHERE wm.workspace_id = ? AND wm.user_id = ? AND w.status = "active"',
            [$workspaceId, self::id()]
        );
        if (!$member) {
            return false;
        }
        $_SESSION['workspace_id'] = $workspaceId;
        self::$workspace = null;
        self::$permissions = null;
        DB::exec('UPDATE sessions SET workspace_id = ? WHERE id = ?', [$workspaceId, $_SESSION['db_session_id'] ?? 0]);
        return true;
    }

    // --- Throttling -----------------------------------------------------

    public static function throttled(string $email): bool
    {
        $row = DB::one(
            'SELECT attempts, locked_until FROM auth_throttles WHERE email_hash = ?',
            [h(mb_strtolower(trim($email)))]
        );
        if (!$row) {
            return false;
        }
        if ($row['locked_until'] !== null && strtotime($row['locked_until']) > time()) {
            return true;
        }
        return false;
    }

    public static function recordFailure(string $email): void
    {
        $max = (int) config('security.login_max_attempts', 5);
        $win = (int) config('security.login_window_sec', 300);
        $hash = h(mb_strtolower(trim($email)));
        DB::exec(
            'INSERT INTO auth_throttles (email_hash, ip_hash, attempts, window_start, locked_until)
             VALUES (?,?,?,NOW(),NULL)
             ON DUPLICATE KEY UPDATE attempts = IF(NOW() < window_start + INTERVAL ? SECOND, attempts + 1, 1),
                 window_start = IF(NOW() < window_start + INTERVAL ? SECOND, window_start, NOW()),
                 locked_until = IF(attempts >= ?, NOW() + INTERVAL 300 SECOND, NULL)',
            [$hash, client_ip_hash(), 1, $win, $win, $max]
        );
    }

    public static function clearFailures(string $email): void
    {
        DB::exec('DELETE FROM auth_throttles WHERE email_hash = ?', [h(mb_strtolower(trim($email)))]);
    }
}
