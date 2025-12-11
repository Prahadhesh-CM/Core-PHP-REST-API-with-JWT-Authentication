<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include headers configuration
require_once __DIR__ . '/../helpers/EnvLoader.php';
// Load environment variables
try {
    EnvLoader::load(__DIR__ . '/../.env');
} catch (Exception $e) {
    die($e->getMessage());
}

require_once __DIR__ . '/../config/headers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/PatientController.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get request method and URI
// Get request method and URI
$method = $_SERVER['REQUEST_METHOD'];
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Get script directory
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

// Ensure scriptDir doesn't end with slash unless it's just /
if ($scriptDir !== '/') {
    $scriptDir = rtrim($scriptDir, '/');
}

// Remove script dir from URI
if (strpos($uri, $scriptDir) === 0) {
    $uri = substr($uri, strlen($scriptDir));
}

// Remove /index.php if present (e.g. if scriptDir didn't cover it or rewrites are off)
$uri = str_replace('/index.php', '', $uri);
$uri = rtrim($uri, '/');

// If URI is empty, set to root
if (empty($uri)) {
    $uri = '/';
}

/**
 * Route Handler
 */
try {
    // Root endpoint
    if ($uri === '/' && $method === 'GET') {
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'REST API with JWT Authentication',
            'version' => '1.0.0',
            'endpoints' => [
                'auth' => [
                    'POST /auth/signup' => 'Register a new user',
                    'POST /auth/signin' => 'Login and get JWT token'
                ],
                'patients' => [
                    'GET /patients' => 'Get all patients (Protected)',
                    'GET /patients/{id}' => 'Get single patient (Protected)',
                    'POST /patients' => 'Create new patient (Protected)',
                    'PUT /patients/{id}' => 'Update patient (Protected)',
                    'DELETE /patients/{id}' => 'Delete patient (Protected)'
                ]
            ]
        ]);
        exit;
    }

    // AUTH ROUTES
    // Sign Up
    if ($uri === '/auth/signup' && $method === 'POST') {
        $controller = new AuthController($db);
        $controller->signUp();
        exit;
    }

    // Sign In
    if ($uri === '/auth/signin' && $method === 'POST') {
        $controller = new AuthController($db);
        $controller->signIn();
        exit;
    }

    // PATIENT ROUTES (All Protected)
    // Get all patients
    if ($uri === '/patients' && $method === 'GET') {
        $controller = new PatientController($db);
        $controller->getAllPatients();
        exit;
    }

    // Create patient
    if ($uri === '/patients' && $method === 'POST') {
        $controller = new PatientController($db);
        $controller->createPatient();
        exit;
    }

    // Get, Update, Delete single patient by ID
    if (preg_match('/^\/patients\/(\d+)$/', $uri, $matches)) {
        $id = $matches[1];
        $controller = new PatientController($db);

        switch ($method) {
            case 'GET':
                $controller->getPatient($id);
                break;
            case 'PUT':
                $controller->updatePatient($id);
                break;
            case 'DELETE':
                $controller->deletePatient($id);
                break;
            default:
                http_response_code(405);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Method not allowed'
                ]);
        }
        exit;
    }

    // Route not found
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'message' => 'Route not found',
        'requested_uri' => $uri,
        'method' => $method
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}
