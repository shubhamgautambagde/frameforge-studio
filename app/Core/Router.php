<?php
declare(strict_types=1);

namespace Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, string $handler, array $middleware = []): void
    {
        $this->routes[] = compact('method', 'path', 'handler', 'middleware');
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();
        $allowed = [];

        foreach ($this->routes as $route) {
            $pattern = $this->toRegex($route['path']);
            if (!preg_match($pattern, $path, $params)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($params, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($route['middleware'] as $mw) {
                [$class, $arg] = array_pad(explode(':', (string) $mw, 2), 2, null);
                (new $class())->handle($request, $arg);
            }
            [$controller, $action] = explode('@', $route['handler']);
            $controller = 'Controllers\\' . $controller;
            $instance = new $controller();
            $instance->$action($request, $params);
            return;
        }

        if ($allowed) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            if ($request->wantsJson()) {
                Response::fail('method_not_allowed', 'Method not allowed.', 405);
            }
            echo view('errors/405', ['title' => 'Method not allowed'], 'public');
            return;
        }
        http_response_code(404);
        if ($request->wantsJson()) {
            Response::fail('not_found', 'Resource not found.', 404);
        }
        echo view('errors/404', ['title' => 'Page not found'], 'public');
    }

    private function toRegex(string $path): string
    {
        $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '(?<$1>[^/]+)', $path);
        return '#^' . $regex . '$#';
    }
}
