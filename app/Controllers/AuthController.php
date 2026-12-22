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

final class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        $this->renderPublic('auth/login', ['title' => 'Sign in', 'error' => flash('error')]);
    }

    public function login(Request $request): void
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        if (Auth::throttled($email)) {
            flash_put('error', 'Too many attempts. Wait a few minutes and try again.');
            Response::redirect('/login');
        }
        $user = Auth::attempt($email, $password);
        if (!$user) {
            flash_put('error', 'Invalid email or password, or the account is suspended.');
            Response::redirect('/login');
        }
        $redirect = $_SESSION['redirect_after_login'] ?? '/dashboard';
        unset($_SESSION['redirect_after_login']);
        Response::redirect($redirect);
    }

    public function logout(Request $request): void
    {
        Auth::logout();
    }

    public function showRegister(Request $request): void
    {
        $this->renderPublic('auth/register', ['title' => 'Create your account', 'errors' => [], 'old' => []]);
    }

    public function register(Request $request): void
    {
        $data = [
            'name' => trim((string) $request->input('name', '')),
            'email' => trim((string) $request->input('email', '')),
            'password' => (string) $request->input('password', ''),
            'workspace_name' => trim((string) $request->input('workspace_name', '')),
        ];
        $v = Validator::make($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:191',
            'password' => 'required|min:' . (int) config('security.password_min', 10),
            'workspace_name' => 'max:120',
        ]);
        if ($v->fails()) {
            $this->renderPublic('auth/register', ['title' => 'Create your account', 'errors' => $v->errors(), 'old' => $data]);
        }
        if (User::findByEmail($data['email'])) {
            $this->renderPublic('auth/register', [
                'title' => 'Create your account',
                'errors' => ['email' => 'An account with this email already exists.'],
                'old' => $data,
            ]);
        }
        $result = AuthService::register($data);
        $user = User::find($result['user_id']);
        Auth::loginUser($user, $result['workspace_id']);
        Response::redirect('/dashboard');
    }

    public function showForgot(Request $request): void
    {
        $this->renderPublic('auth/forgot', ['title' => 'Reset password', 'sent' => false]);
    }

    public function sendForgot(Request $request): void
    {
        $email = trim((string) $request->input('email', ''));
        AuthService::requestPasswordReset($email);
        // Always show the same neutral response to avoid email enumeration.
        $this->renderPublic('auth/forgot', ['title' => 'Reset password', 'sent' => true]);
    }

    public function showReset(Request $request, array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        $valid = \Models\PasswordResetToken::validFor(h($token)) !== null;
        $this->renderPublic('auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'valid' => $valid, 'errors' => []]);
    }

    public function doReset(Request $request, array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');
        $v = Validator::make(compact('password', 'confirm'), [
            'password' => 'required|min:' . (int) config('security.password_min', 10),
            'confirm' => 'required|same:password',
        ]);
        if ($v->fails()) {
            $this->renderPublic('auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'valid' => true, 'errors' => $v->errors()]);
        }
        $ok = AuthService::resetPassword($token, $password);
        if (!$ok) {
            $this->renderPublic('auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'valid' => false, 'errors' => ['password' => 'This reset link is invalid or expired. Request a new one.']]);
        }
        flash_put('success', 'Password updated. Sign in with your new password.');
        Response::redirect('/login');
    }
}
