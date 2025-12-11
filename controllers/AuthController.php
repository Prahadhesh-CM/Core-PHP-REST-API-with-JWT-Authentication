<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/jwt_generate.php';

class AuthController {
    private $conn;
    private $table = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Sign Up - Register a new user
     */
    public function signUp() {
        // Get posted data
        $data = json_decode(file_get_contents("php://input"));

        // Validate input
        if (empty($data->name) || empty($data->email) || empty($data->password)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Name, email and password are required'
            ]);
            return;
        }

        // Validate email format
        if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid email format'
            ]);
            return;
        }

        // Check if email already exists
        $query = "SELECT id FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $data->email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            http_response_code(409);
            echo json_encode([
                'status' => 'error',
                'message' => 'Email already exists'
            ]);
            return;
        }

        // Hash password
        $hashedPassword = password_hash($data->password, PASSWORD_BCRYPT);

        // Insert user
        $query = "INSERT INTO " . $this->table . " 
                  (name, email, password, created_at, updated_at) 
                  VALUES (:name, :email, :password, NOW(), NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $data->name);
        $stmt->bindParam(':email', $data->email);
        $stmt->bindParam(':password', $hashedPassword);

        if ($stmt->execute()) {
            $userId = $this->conn->lastInsertId();
            
            // Generate JWT for immediate login
            $payload = [
                'user_id' => $userId,
                'email' => $data->email,
                'name' => $data->name
            ];

            $token = generateJWT($payload);

            // Store token in Session (Single Session per Client Logic)
            $_SESSION['valid_token'] = $token;

            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => 'User registered successfully',
                'data' => [
                    'user' => [
                        'id' => $userId,
                        'name' => $data->name,
                        'email' => $data->email
                    ],
                    'token' => $token,
                    'expires_in' => JWT_EXPIRY_TIME . ' seconds'
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'User registration failed'
            ]);
        }
    }

    /**
     * Sign In - Authenticate user and return JWT token
     */
    public function signIn() {
        // Get posted data
        $data = json_decode(file_get_contents("php://input"));

        // Validate input
        if (empty($data->email) || empty($data->password)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Email and password are required'
            ]);
            return;
        }

        // Get user by email
        $query = "SELECT id, name, email, password FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $data->email);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if user exists
        if (!$row) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid email or password'
            ]);
            return;
        }

        // Verify password
        if (password_verify($data->password, $row['password'])) {
            
            // Generate JWT
            $payload = [
                'user_id' => $row['id'],
                'email' => $row['email'],
                'name' => $row['name']
            ];

            $token = generateJWT($payload);

            // Store token in Session (Single Session per Client Logic)
            // This overwrites any previous token for this session
            $_SESSION['valid_token'] = $token;

            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $row['id'],
                        'name' => $row['name'],
                        'email' => $row['email']
                    ],
                    'token' => $token,
                    'expires_in' => JWT_EXPIRY_TIME . ' seconds'
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid email or password'
            ]);
        }
    }
}
// End of file

