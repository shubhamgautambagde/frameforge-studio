<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Request;
use Core\Response;
use Core\View;

abstract class Controller
{
    protected function render(string $template, array $data = [], string $layout = 'app'): void
    {
        if (isset($data['layout'])) {
            $layout = (string) $data['layout'];
            unset($data['layout']);
        }
        $view = new View();
        $view->share('currentUser', Auth::user());
        $view->share('currentWorkspace', Auth::workspace());
        $view->share('permissions', Auth::permissions());
        $view->share('errors', $_SESSION['_errors'] ?? []);
        unset($_SESSION['_errors']);
        $view->share('old', $_SESSION['_old'] ?? []);
        unset($_SESSION['_old']);
        echo $view->render($template, $data, $layout);
        exit;
    }

    protected function renderPublic(string $template, array $data = []): void
    {
        $view = new View();
        $view->share('currentUser', Auth::user());
        echo $view->render($template, $data, 'public');
        exit;
    }

    protected function backWithErrors(array $errors, array $old = [], string $redirectTo = '/dashboard'): void
    {
        $_SESSION['_errors'] = $errors;
        $_SESSION['_old'] = $old;
        Response::redirect($redirectTo);
    }

    protected function errors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return $errors;
    }

    protected function holdOld(array $keys, Request $request): array
    {
        $old = [];
        foreach ($keys as $k) {
            $old[$k] = $request->input($k, '');
        }
        return $old;
    }

    protected function requireWorkspace(): ?array
    {
        $ws = Auth::workspace();
        if (!$ws) {
            Response::fail('no_workspace', 'No active workspace.', 403);
        }
        return $ws;
    }
}
