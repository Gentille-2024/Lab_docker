<?php
declare(strict_types=1);

namespace App\Core;

/** Minimal router: maps "METHOD /path/{id}" to [Controller, action]. */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        // {token} = 20-character signed code, any other {name} = numeric id
        $pattern = preg_replace_callback(
            '#\{(\w+)\}#',
            fn($m) => $m[1] === 'token' ? '([a-f0-9]{20})' : '(\d+)',
            rtrim($path, '/') ?: '/'
        );
        $pattern = '#^' . $pattern . '$#';
        $this->routes[] = [$method, $pattern, $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';

        foreach ($this->routes as [$routeMethod, $pattern, [$class, $action]]) {
            if ($routeMethod === $method && preg_match($pattern, $path, $matches)) {
                if ($method === 'POST' && !verify_csrf()) {
                    http_response_code(419);
                    flash('danger', __('flash.csrf'));
                    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'));
                    exit;
                }
                $params = array_map(fn($p) => ctype_digit($p) ? (int)$p : $p, array_slice($matches, 1));
                (new $class())->$action(...$params);
                return;
            }
        }

        http_response_code(404);
        view('errors/404', ['title' => __('errors.404_title')], auth() ? 'app' : 'guest');
    }
}
