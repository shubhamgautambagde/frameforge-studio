<?php
declare(strict_types=1);

namespace Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;

final class RequireGuest
{
    public function handle(Request $request, ?string $arg = null): void
    {
        if (Auth::check()) {
            Response::redirect('/dashboard');
        }
    }
}
