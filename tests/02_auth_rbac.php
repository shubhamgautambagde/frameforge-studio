<?php
declare(strict_types=1);

use Core\Database as DB;
use Models\Role;
use Services\AuthService;

$result = AuthService::register([
    'name' => 'E2E Owner',
    'email' => unique_email('owner'),
    'password' => 'StrongPass123!',
    'workspace_name' => 'E2E Studio',
]);
T::assert($result['user_id'] > 0, 'registration creates user');
T::assert($result['workspace_id'] > 0, 'registration creates workspace');

$user = Models\User::find($result['user_id']);
T::assert(password_verify('StrongPass123!', $user['password_hash']), 'password stored with password_hash');

$member = DB::one('SELECT r.name role_name FROM workspace_members wm JOIN roles r ON r.id = wm.role_id WHERE wm.user_id = ? AND wm.workspace_id = ?',
    [$result['user_id'], $result['workspace_id']]);
T::eq('workspace_owner', $member['role_name'] ?? null, 'registrant receives owner role');

// Permission matrix: owner can review clips; viewer cannot create projects.
$ownerRole = Role::byName('workspace_owner');
$viewerRole = Role::byName('workspace_viewer');
$ownerPerms = array_column(DB::all('SELECT p.name FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$ownerRole['id']]), 'name');
$viewerPerms = array_column(DB::all('SELECT p.name FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$viewerRole['id']]), 'name');
T::assert(in_array('app:clip:review', $ownerPerms, true), 'owner has clip review permission');
T::assert(in_array('app:project:view', $viewerPerms, true), 'viewer has project view permission');
T::assert(!in_array('app:project:create', $viewerPerms, true), 'viewer lacks project create permission');
T::assert(!in_array('app:clip:review', $viewerPerms, true), 'viewer lacks clip review permission');

// Throttling: five failures lock; successful clear resets.
for ($i = 0; $i < 5; $i++) {
    \Core\Auth::recordFailure('throttle@example.test');
}
T::assert(\Core\Auth::throttled('throttle@example.test'), 'login throttle locks after max attempts');
\Core\Auth::clearFailures('throttle@example.test');
T::assert(!\Core\Auth::throttled('throttle@example.test'), 'throttle cleared after success path');

// Password reset token flow creates an unusable-invalid hash row.
\Services\AuthService::requestPasswordReset($user['email']);
$row = DB::one('SELECT * FROM password_reset_tokens WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user['id']]);
T::assert($row && $row['token_hash'] !== '' && $row['expires_at'] > date('Y-m-d H:i:s'), 'reset token has hash and future expiry');
