<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Request;
use Core\Response;
use Models\Notification;

final class NotificationController extends Controller
{
    public function index(Request $request): void
    {
        $items = Notification::forUser((int) Auth::id(), false, 50);
        $this->render('notifications/index', compact('items') + ['title' => 'Notifications']);
    }

    public function markRead(Request $request, array $params): void
    {
        \Core\Database::exec(
            'UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ?',
            [(int) $params['id'], (int) Auth::id()]
        );
        if ($request->wantsJson()) {
            Response::ok();
        }
        Response::redirect('/notifications');
    }
}
