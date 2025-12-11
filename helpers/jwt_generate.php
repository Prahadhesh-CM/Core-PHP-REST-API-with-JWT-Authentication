<?php
require_once __DIR__ . '/../config/jwt_config.php';

/**
 * Generate JWT Token
 * 
 * @param array $payload User data to encode in token
 * @return string JWT token
 */
function generateJWT($payload) {
    // Header
    $header = [
        'typ' => 'JWT',
        'alg' => JWT_ALGORITHM
    ];

    // Add standard claims to payload
    $payload['iat'] = time(); // Issued at time
    $payload['exp'] = time() + JWT_EXPIRY_TIME; // Expiry time

    // Encode header and payload
    $base64UrlHeader = base64UrlEncode(json_encode($header));
    $base64UrlPayload = base64UrlEncode(json_encode($payload));

    // Create signature
    $signature = hash_hmac(
        'sha256',
        $base64UrlHeader . "." . $base64UrlPayload,
        JWT_SECRET_KEY,
        true
    );
    $base64UrlSignature = base64UrlEncode($signature);

    // Create JWT
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

    return $jwt;
}

if (!function_exists('base64UrlEncode')) {
    /**
     * Base64 URL Encode
     * 
     * @param string $data Data to encode
     * @return string Encoded data
     */
    function base64UrlEncode($data) {
        $base64 = base64_encode($data);
        $base64Url = strtr($base64, '+/', '-_');
        return rtrim($base64Url, '=');
    }
}
