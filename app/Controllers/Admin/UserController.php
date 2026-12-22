<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\User;
use Services\AuditLogger;

final class UserController extends Controller
{
    public function index(Request $request): void
    {
        $q = (string) $request->query('q', '');
        $status = (string) $request->query('status', '');
        $users = $q !== '' ? User::search($q) : User::list(0, 100, $status);
        $this->render('admin/users', compact('users', 'q', 'status') + ['title' => 'Users', 'layout' => 'admin']);
    }

    public function setStatus(Request $request, array $params): void
    {
        $user = User::find((int) $params['id']);
        if (!$user) {
            Response::fail('not_found', 'User not found.', 404);
        }
        if ((int) $user['id'] === (int) Auth::id()) {
            flash_put('error', 'You cannot change your own status here.');
            Response::redirect('/admin/users');
        }
        $status = $request->input('status') === 'suspended' ? 'suspended' : 'active';
        DB::exec('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $user['id']]);
        AuditLogger::log('admin.user.status', 'users', (int) $user['id'], ['status' => $status]);
        flash_put('success', 'User marked ' . $status . '.');
        Response::redirect('/admin/users');
    }
}
