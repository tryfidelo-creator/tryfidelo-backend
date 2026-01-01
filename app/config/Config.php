<?php

namespace App\Config;

class Config {
    private static array $config = [];

    public static function load(): void {
        // Try loading .env.local first, then .env
        $envFile = file_exists(__DIR__ . '/../../.env.local') 
            ? __DIR__ . '/../../.env.local'
            : __DIR__ . '/../../.env';
            
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && $line[0] !== '#') {
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    $_ENV[$key] = $value;
                    self::$config[$key] = $value;
                }
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed {
        return $_ENV[$key] ?? self::$config[$key] ?? $default;
    }

    public static function all(): array {
        return self::$config;
    }
}
