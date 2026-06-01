<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $pattern, array|callable $handler): void
    {
        $this->routes['GET'][$pattern] = $handler;
    }

    public function post(string $pattern, array|callable $handler): void
    {
        $this->routes['POST'][$pattern] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'HEAD') $method = 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $path = trim($uri, '/');

        if (!isset($this->routes[$method])) {
            $this->notAllowed();
            return;
        }

        foreach ($this->routes[$method] as $pattern => $handler) {
            $regex = $this->compile($pattern);
            if (preg_match($regex, $path, $m)) {
                array_shift($m);
                $params = array_values(array_filter($m, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY));
                $named = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

                if ($method === 'POST') {
                    Csrf::requireValid();
                }

                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    call_user_func_array([$controller, $action], array_values($named));
                } else {
                    call_user_func_array($handler, array_values($named));
                }
                return;
            }
        }

        $this->notFound();
    }

    private function compile(string $pattern): string
    {
        $pattern = trim($pattern, '/');
        $regex = preg_replace_callback('/\{(\w+)(?::([^}]+))?\}/', function ($m) {
            $name = $m[1];
            $sub = $m[2] ?? '[^/]+';
            return '(?P<' . $name . '>' . $sub . ')';
        }, $pattern);
        return '#^' . $regex . '$#';
    }

    private function notFound(): void
    {
        http_response_code(404);
        if (is_file(APP_PATH . '/Views/errors/404.php')) {
            require APP_PATH . '/Views/errors/404.php';
        } else {
            echo 'Not found.';
        }
    }

    private function notAllowed(): void
    {
        http_response_code(405);
        echo 'Method not allowed.';
    }
}
