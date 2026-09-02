<?php

declare(strict_types=1);

namespace App;

use App\Middleware\AuthMiddleware;

/**
 * Minimal, dependency-free front controller router.
 */
class Router
{
    private array $routes = [];

    public function get(string $uri, array $handler, array $middleware = []): void
    {
        $this->add('GET', $uri, $handler, $middleware);
    }

    public function post(string $uri, array $handler, array $middleware = []): void
    {
        $this->add('POST', $uri, $handler, $middleware);
    }

    public function add(string $method, string $uri, array $handler, array $middleware = []): void
    {
        // {splat} captures one or more segments (slashes included)
        $pattern = str_replace('{splat}', '(?P<splat>.+)', $uri);
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);
        $pattern = '/' . ltrim($pattern, '/');
        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => '#^' . $pattern . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $uri): void
    {
        $path = '/' . trim(parse_url($uri, PHP_URL_PATH) ?? '/', '/');
        if ($path === '/index.php') {
            $path = '/';
        }
        $method = request_method();

        // Handle method override for forms that need PUT/DELETE
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper((string) $_POST['_method']);
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                continue;
            }
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            // Resolve middleware chain
            foreach ($route['middleware'] as $m) {
                if (is_array($m)) {
                    // [Middleware::class, 'permission', 'perm.slug']
                    $class = $m['class'];
                    $methodName = $m['method'] ?? 'handle';
                    $args = $m['args'] ?? [];
                } else {
                    $class = $m;
                    $methodName = 'handle';
                    $args = [];
                }
                (new $class())->{$methodName}(...$args);
            }

            [$controllerClass, $action] = $route['handler'];
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $controller = new $controllerClass();
            $controller->{$action}($params);
            return;
        }

        abort(404, 'Page not found.');
    }
}