<?php
declare(strict_types=1);

namespace Core;

final class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $post;
    private array $json;
    private array $files;
    private array $headers;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
        if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $this->path = '/' . trim($uri, '/');
        if ($this->path === '/') {
            $this->path = '/';
        }
        $this->query = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $this->headers[str_replace('_', '-', strtolower(substr($k, 5)))] = $v;
            }
        }
        $raw = file_get_contents('php://input');
        $this->json = [];
        if ($raw && str_contains(($this->headers['content-type'] ?? ''), 'application/json')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->json = $decoded;
            }
        }
        // Method override for plain HTML forms.
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $this->method = strtoupper((string) $this->post['_method']);
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(string $key = null, $default = null)
    {
        $source = array_merge($this->query, $this->post, $this->json);
        if ($key === null) {
            return $source;
        }
        return $source[$key] ?? $default;
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    public function json(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->json;
        }
        return $this->json[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function header(string $key, $default = null)
    {
        return $this->headers[strtolower($key)] ?? $default;
    }

    public function wantsJson(): bool
    {
        $accept = $this->header('accept', '');
        $xhr = $this->header('x-requested-with', '');
        return stripos($accept, 'application/json') !== false || $xhr === 'XMLHttpRequest';
    }

    public function isSafeMethod(): bool
    {
        return in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true);
    }
}
