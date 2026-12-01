<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function get(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    private function addRoute(string $method, string $path, array $handler, array $middlewares): void
    {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }

                foreach ($route['middlewares'] as $middleware) {
                    $this->runMiddleware($middleware);
                }

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass($this->config);
                call_user_func_array([$controller, $action], array_values($params));
                return;
            }
        }

        http_response_code(404);
        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Endpoint not found.',
                'data' => (object) [],
            ]);
            return;
        }

        echo View::render(
            'errors/404',
            [
                'title' => '404 Not Found',
                'message' => 'The requested URL was not found on this server.',
                'config' => $this->config,
                'currentUser' => Auth::user(),
                'flashes' => Auth::consumeFlashes(),
            ],
            Auth::check() ? 'app' : 'guest'
        );
    }

    private function runMiddleware(string $middleware): void
    {
        if ($middleware === 'auth') {
            (new Middleware\AuthMiddleware())->handle();
            return;
        }

        if ($middleware === 'csrf') {
            (new Middleware\CsrfMiddleware())->handle();
            return;
        }

        if (str_starts_with($middleware, 'role:')) {
            $roles = explode(',', substr($middleware, 5));
            (new Middleware\RoleMiddleware($roles))->handle();
            return;
        }
    }
}
