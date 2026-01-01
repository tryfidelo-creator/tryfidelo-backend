<?php

namespace App\Utils;

class Request {
    private static ?array $data = null;

    public static function all(): array {
        return self::parseInput();
    }

    public static function get(string $key, mixed $default = null): mixed {
        return self::parseInput()[$key] ?? $default;
    }

    public static function has(string $key): bool {
        return isset(self::parseInput()[$key]);
    }

    public static function method(): string {
        return $_SERVER['REQUEST_METHOD'];
    }

    public static function header(string $key): ?string {
        $headers = getallheaders();
        return $headers[$key] ?? null;
    }

    public static function bearerToken(): ?string {
        $header = self::header('Authorization');
        if ($header && preg_match('/Bearer\s+(.+)/', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public static function query(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    public static function param(string $key, mixed $default = null): mixed {
        return Router::param($key) ?? $default;
    }

    private static function parseInput(): array {
        if (self::$data !== null) {
            return self::$data;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            self::$data = json_decode($input, true) ?? [];
        } else {
            self::$data = array_merge($_GET, $_POST);
        }

        return self::$data;
    }
}
