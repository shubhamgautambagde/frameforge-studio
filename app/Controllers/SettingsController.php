<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Core\Validator;
use Models\User;
use Services\AuthService;

final class SettingsController extends Controller
{
    public function profile(Request $request): void
    {
        $this->render('settings/profile', ['title' => 'Profile', 'errors' => [], 'old' => []]);
    }

    public function saveProfile(Request $request): void
    {
        $user = Auth::user();
        $data = [
            'full_name' => trim((string) $request->input('full_name', '')),
            'locale' => trim((string) $request->input('locale', 'en')),
            'timezone' => trim((string) $request->input('timezone', 'UTC')),
        ];
        $v = Validator::make($data, ['full_name' => 'required|min:2|max:120', 'locale' => 'max:10', 'timezone' => 'max:64']);
        if ($v->fails()) {
            $this->render('settings/profile', ['title' => 'Profile', 'errors' => $v->errors(), 'old' => $data]);
        }
        DB::exec('UPDATE users SET full_name = ?, locale = ?, timezone = ?, updated_at = NOW() WHERE id = ?',
            [$data['full_name'], $data['locale'], $data['timezone'], $user['id']]);
        \Services\AuditLogger::log('settings.profile', 'users', (int) $user['id']);
        flash_put('success', 'Profile saved.');
        Response::redirect('/settings/profile');
    }

    public function security(Request $request): void
    {
        $sessions = AuthService::sessions((int) Auth::id());
        $this->render('settings/security', ['title' => 'Security', 'sessions' => $sessions, 'errors' => []]);
    }

    public function savePassword(Request $request): void
    {
        $user = Auth::user();
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('new_password_confirm', '');
        $v = Validator::make(['new' => $new, 'confirm' => $confirm], [
            'new' => 'required|min:' . (int) config('security.password_min', 10),
            'confirm' => 'required|same:new',
        ]);
        if ($v->fails()) {
            $sessions = AuthService::sessions((int) $user['id']);
            $this->render('settings/security', ['title' => 'Security', 'sessions' => $sessions, 'errors' => $v->errors()]);
        }
        $ok = AuthService::changePassword((int) $user['id'], $current, $new);
        if (!$ok) {
            $sessions = AuthService::sessions((int) $user['id']);
            $this->render('settings/security', ['title' => 'Security', 'sessions' => $sessions, 'errors' => ['current_password' => 'Current password is not correct.']]);
        }
        flash_put('success', 'Password changed. Other sessions were signed out.');
        Response::redirect('/settings/security');
    }

    public function revokeSession(Request $request, array $params): void
    {
        AuthService::revokeSession((int) Auth::id(), (int) $params['id']);
        flash_put('success', 'Session revoked.');
        Response::redirect('/settings/security');
    }

    public function deleteAccount(Request $request): void
    {
        $password = (string) $request->input('password_confirm', '');
        $ok = AuthService::deleteAccount((int) Auth::id(), $password);
        if (!$ok) {
            flash_put('error', 'Password confirmation was incorrect; account kept open.');
            Response::redirect('/settings/security');
        }
        Auth::logout();
    }
}
