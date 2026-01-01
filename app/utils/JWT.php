<?php

namespace App\Utils;

class JWT {
    private static string $algorithm = 'HS256';

    public static function encode(array $payload, string $secret): string {
        $header = json_encode(['alg' => self::$algorithm, 'typ' => 'JWT']);
        $payload['iat'] = time();
        $payload['exp'] = time() + (int)($_ENV['JWT_EXPIRY'] ?? 86400);

        $headerEncoded = self::base64UrlEncode($header);
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "$headerEncoded.$payloadEncoded.$signatureEncoded";
    }

    public static function decode(string $token, string $secret): ?array {
        [$headerEncoded, $payloadEncoded, $signatureEncoded] = explode('.', $token);

        $signature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $secret, true);
        $computedSignature = self::base64UrlEncode($signature);

        if ($signatureEncoded !== $computedSignature) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
    }
}
