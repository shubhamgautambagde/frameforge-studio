<?php
declare(strict_types=1);

namespace Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;

final class AdminOnly
{
    public function handle(Request $request, ?string $arg = null): void
    {
        if (!Auth::check()) {
            Response::redirect('/login');
        }
        if (!Auth::isPlatformAdmin()) {
            if ($request->wantsJson()) {
                Response::fail('forbidden', 'Administrator access required.', 403);
            }
            http_response_code(403);
            echo (new \Core\View())->render('errors/403', ['title' => 'Forbidden'], 'public');
            exit;
        }
    }
}
