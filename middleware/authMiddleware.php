<?php
require_once __DIR__ . '/../helpers/jwt_verify.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Authentication Middleware
 * Protects routes by verifying JWT token from Authorization header
 * 
 * @return array|void Returns user data if authenticated, exits with error if not
 */
function authMiddleware() {
    // Get headers
    $headers = getallheaders();

    // Check if Authorization header exists
    if (!isset($headers['Authorization']) && !isset($headers['authorization'])) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Authorization token not provided'
        ]);
        exit;
    }

    // Get the token
    $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : $headers['authorization'];

    // Extract Bearer token
    $arr = explode(" ", $authHeader);

    if (count($arr) !== 2 || $arr[0] !== 'Bearer') {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid authorization format. Use: Bearer <token>'
        ]);
        exit;
    }

    $jwt = $arr[1];

    // Verify JWT
    $decodedToken = verifyJWT($jwt);

    if ($decodedToken === false) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid or expired token'
        ]);
        exit;
    }

    // Session Check: Verify token against session
    // This ensures that only the token issued in the current session is valid.
    // If the user logged in again in the same session, $_SESSION['valid_token'] would have updated.
    
    if (!isset($_SESSION['valid_token']) || $_SESSION['valid_token'] !== $jwt) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Token has been invalidated (Logged in again?)'
        ]);
        exit;
    }

    // Return user data from token
    return $decodedToken;
}
