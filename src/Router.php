<?php

declare(strict_types=1);

namespace App;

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
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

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
