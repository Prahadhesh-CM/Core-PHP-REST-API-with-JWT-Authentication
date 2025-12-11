<?php
require_once __DIR__ . '/../config/jwt_config.php';

/**
 * Verify JWT Token
 * 
 * @param string $jwt JWT token to verify
 * @return array|bool Returns decoded payload if valid, false if invalid
 */
function verifyJWT($jwt) {
    // Split the JWT into parts
    $tokenParts = explode('.', $jwt);

    if (count($tokenParts) !== 3) {
        return false;
    }

    list($base64UrlHeader, $base64UrlPayload, $base64UrlSignature) = $tokenParts;

    // Decode header and payload
    $header = json_decode(base64UrlDecode($base64UrlHeader), true);
    $payload = json_decode(base64UrlDecode($base64UrlPayload), true);

    // Verify algorithm
    if (!isset($header['alg']) || $header['alg'] !== JWT_ALGORITHM) {
        return false;
    }

    // Recreate signature
    $signature = hash_hmac(
        'sha256',
        $base64UrlHeader . "." . $base64UrlPayload,
        JWT_SECRET_KEY,
        true
    );
    $base64UrlSignatureVerify = base64UrlEncode($signature);

    // Compare signatures
    if ($base64UrlSignature !== $base64UrlSignatureVerify) {
        return false;
    }

    // Check token expiry
    if (!isset($payload['exp']) || $payload['exp'] < time()) {
        return false;
    }

    return $payload;
}

/**
 * Base64 URL Decode
 * 
 * @param string $data Data to decode
 * @return string Decoded data
 */
function base64UrlDecode($data) {
    $base64 = strtr($data, '-_', '+/');
    $padding = 4 - (strlen($base64) % 4);
    if ($padding !== 4) {
        $base64 .= str_repeat('=', $padding);
    }
    return base64_decode($base64);
}

if (!function_exists('base64UrlEncode')) {
    /**
     * Base64 URL Encode (helper for signature verification)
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
