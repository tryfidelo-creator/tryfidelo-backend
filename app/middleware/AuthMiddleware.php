<?php

namespace App\Middleware;

use App\Utils\Response;
use App\Utils\JWT;

class AuthMiddleware {
    public static function verify(): ?array {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? null;

        if (!$authHeader || strpos($authHeader, 'Bearer ') === false) {
            Response::unauthorized('Missing or invalid authorization header');
        }

        $token = str_replace('Bearer ', '', $authHeader);
        $secret = $_ENV['JWT_SECRET'] ?? 'your_jwt_secret_key_here';

        $payload = JWT::decode($token, $secret);

        if (!$payload) {
            Response::unauthorized('Invalid or expired token');
        }

        return $payload;
    }
}
