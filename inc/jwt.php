<?php

function base64UrlEncode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function generateJwt(array $payload, string $secretKey, int $expiresIn = 3600): string {
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);

    $payload['iat'] = time();
    $payload['exp'] = time() + $expiresIn;

    $base64Header  = base64UrlEncode($header);
    $base64Payload = base64UrlEncode(json_encode($payload));

    $signature = hash_hmac('sha256', $base64Header . '.' . $base64Payload, $secretKey, true);

    return $base64Header . '.' . $base64Payload . '.' . base64UrlEncode($signature);
}

function verifyJwt(string $token, string $secretKey) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }

    [$base64Header, $base64Payload, $receivedSignature] = $parts;

    $expectedSignature = base64UrlEncode(
        hash_hmac('sha256', $base64Header . '.' . $base64Payload, $secretKey, true)
    );

    if (!hash_equals($expectedSignature, $receivedSignature)) {
        return false;
    }

    $payload = json_decode(base64UrlDecode($base64Payload), true);
    if (!is_array($payload)) {
        return false;
    }

    if (!isset($payload['exp']) || $payload['exp'] < time()) {
        return false;
    }

    return $payload;
}

function extractBearerToken() {
    $authHeader = null;

    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) {
            $authHeader = trim($headers['Authorization']);
        }
    }

    if ($authHeader && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        return $matches[1];
    }

    return null;
}