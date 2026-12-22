<?php
declare(strict_types=1);

namespace Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;
use Core\View;

final class RequireAuth
{
    public function handle(Request $request, ?string $arg = null): void
    {
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                Response::fail('unauthenticated', 'Please sign in to continue.', 401);
            }
            flash_put('redirect_after_login', $request->path());
            Response::redirect('/login');
        }
    }
}
