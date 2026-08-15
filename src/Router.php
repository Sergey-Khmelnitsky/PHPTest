<?php

declare(strict_types=1);

namespace App;

use App\Http\JsonResponse;
use PDO;
use Smarty;

final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method' => 'GET',
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri, Smarty $smarty, PDO $pdo): void
    {
        $path = $this->normalizePath($uri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }

            $regex = $this->patternToRegex($route['pattern']);
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            ($route['handler'])($smarty, $pdo, $params);
            return;
        }

        $this->notFound($path, $smarty);
    }

    /**
     * Match a path against registered GET routes without invoking handlers.
     * Useful for unit tests.
     *
     * @return array{pattern: string, params: array<string, string>}|null
     */
    public function match(string $method, string $uri): ?array
    {
        $path = $this->normalizePath($uri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }

            $regex = $this->patternToRegex($route['pattern']);
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            return [
                'pattern' => $route['pattern'],
                'params' => $params,
            ];
        }

        return null;
    }

    public function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    private function notFound(string $path, Smarty $smarty): void
    {
        if (str_starts_with($path, '/api')) {
            JsonResponse::error('not_found', 'Resource not found.', 404);
            return;
        }

        http_response_code(404);
        $smarty->assign('page_title', '404 — Not Found');
        $smarty->assign('content_template', '404.tpl');
        $smarty->display('layouts/main.tpl');
    }

    private function patternToRegex(string $pattern): string
    {
        $pattern = '/' . trim($pattern, '/');
        if ($pattern !== '/') {
            $pattern = rtrim($pattern, '/');
        }

        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[a-z0-9\-]+)', $pattern);
        if ($regex === null) {
            $regex = $pattern;
        }

        return '#^' . $regex . '$#';
    }
}
