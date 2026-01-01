<?php

namespace App\Utils;

class Router {
    private static array $routes = [];
    private static array $params = [];

    public static function get(string $path, callable|string $handler): void {
        self::register('GET', $path, $handler);
    }

    public static function post(string $path, callable|string $handler): void {
        self::register('POST', $path, $handler);
    }

    public static function put(string $path, callable|string $handler): void {
        self::register('PUT', $path, $handler);
    }

    public static function delete(string $path, callable|string $handler): void {
        self::register('DELETE', $path, $handler);
    }

    public static function patch(string $path, callable|string $handler): void {
        self::register('PATCH', $path, $handler);
    }

    private static function register(string $method, string $path, callable|string $handler): void {
        $path = preg_replace_callback('/{(\w+)}/', fn($m) => "(?P<{$m[1]}>[^/]+)", $path);
        self::$routes[$method][$path] = $handler;
    }

    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $basePath = '/api';
        
        if (strpos($path, $basePath) === 0) {
            $path = substr($path, strlen($basePath));
        }

        $path = rtrim($path, '/') ?: '/';

        foreach (self::$routes[$method] ?? [] as $pattern => $handler) {
            if (preg_match("#^$pattern$#", $path, $matches)) {
                self::$params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                if (is_string($handler)) {
                    [$controller, $method] = explode('@', $handler);
                    $controller = "App\\Controllers\\$controller";
                    (new $controller())->$method();
                } else {
                    call_user_func($handler);
                }

                return;
            }
        }

        Response::notFound('Endpoint not found');
    }

    public static function param(string $name): ?string {
        return self::$params[$name] ?? null;
    }

    public static function params(): array {
        return self::$params;
    }
}
