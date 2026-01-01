<?php

namespace App\Middleware;

use App\Utils\Response;

class CorsMiddleware {
    public static function handle(): void {
        $frontendUrl = $_ENV['FRONTEND_URL'] ?? 'http://localhost:5173';

        header('Access-Control-Allow-Origin: ' . $frontendUrl);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 3600');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}
