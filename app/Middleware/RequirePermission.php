<?php
declare(strict_types=1);

namespace Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;

final class RequirePermission
{
    public function handle(Request $request, ?string $permission = null): void
    {
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                Response::fail('unauthenticated', 'Please sign in.', 401);
            }
            Response::redirect('/login');
        }
        if ($permission && !Auth::can($permission)) {
            if ($request->wantsJson()) {
                Response::fail('forbidden', 'You do not have permission for this action.', 403);
            }
            http_response_code(403);
            echo (new \Core\View())->render('errors/403', ['title' => 'Forbidden'], 'public');
            exit;
        }
    }
}
