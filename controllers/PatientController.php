<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/authMiddleware.php';

class PatientController {
    private $conn;
    private $table = "patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get All Patients (Protected Route)
     */
    public function getAllPatients() {
        // Authenticate user
        $user = authMiddleware();

        // Query to get all patients
        $query = "SELECT * FROM " . $this->table . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'Patients retrieved successfully',
            'count' => count($patients),
            'data' => $patients
        ]);
    }

    /**
     * Create Patient (Protected Route)
     */
    public function createPatient() {
        // Authenticate user
        $user = authMiddleware();

        // Get posted data
        $data = json_decode(file_get_contents("php://input"));

        // Validate input
        if (empty($data->name) || empty($data->age) || empty($data->gender) || empty($data->phone)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Name, age, gender and phone are required'
            ]);
            return;
        }

        // Validate age
        if (!is_numeric($data->age) || $data->age < 0 || $data->age > 150) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid age'
            ]);
            return;
        }

        // Validate gender
        $validGenders = ['male', 'female', 'other'];
        if (!in_array(strtolower($data->gender), $validGenders)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Gender must be male, female, or other'
            ]);
            return;
        }

        // Set address to empty string if not provided
        $address = isset($data->address) ? $data->address : '';

        // Insert patient
        $query = "INSERT INTO " . $this->table . " 
                  (name, age, gender, phone, address, created_at, updated_at) 
                  VALUES (:name, :age, :gender, :phone, :address, NOW(), NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':name', $data->name);
        $stmt->bindValue(':age', $data->age);
        $stmt->bindValue(':gender', strtolower($data->gender));
        $stmt->bindValue(':phone', $data->phone);
        $stmt->bindValue(':address', $address);

        if ($stmt->execute()) {
            $patientId = $this->conn->lastInsertId();

            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => 'Patient created successfully',
                'data' => [
                    'id' => $patientId,
                    'name' => $data->name,
                    'age' => $data->age,
                    'gender' => strtolower($data->gender),
                    'phone' => $data->phone,
                    'address' => $address
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient creation failed'
            ]);
        }
    }

    /**
     * Update Patient (Protected Route)
     */
    public function updatePatient($id) {
        // Authenticate user
        $user = authMiddleware();

        // Get posted data
        $data = json_decode(file_get_contents("php://input"));

        // Check if patient exists
        $checkQuery = "SELECT id FROM " . $this->table . " WHERE id = :id";
        $checkStmt = $this->conn->prepare($checkQuery);
        $checkStmt->bindParam(':id', $id);
        $checkStmt->execute();

        if ($checkStmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient not found'
            ]);
            return;
        }

        // Build update query dynamically based on provided fields
        $updateFields = [];
        $params = [':id' => $id];

        if (isset($data->name)) {
            $updateFields[] = "name = :name";
            $params[':name'] = $data->name;
        }
        if (isset($data->age)) {
            if (!is_numeric($data->age) || $data->age < 0 || $data->age > 150) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid age'
                ]);
                return;
            }
            $updateFields[] = "age = :age";
            $params[':age'] = $data->age;
        }
        if (isset($data->gender)) {
            $validGenders = ['male', 'female', 'other'];
            if (!in_array(strtolower($data->gender), $validGenders)) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Gender must be male, female, or other'
                ]);
                return;
            }
            $updateFields[] = "gender = :gender";
            $params[':gender'] = strtolower($data->gender);
        }
        if (isset($data->phone)) {
            $updateFields[] = "phone = :phone";
            $params[':phone'] = $data->phone;
        }
        if (isset($data->address)) {
            $updateFields[] = "address = :address";
            $params[':address'] = $data->address;
        }

        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'No fields to update'
            ]);
            return;
        }

        $updateFields[] = "updated_at = NOW()";

        $query = "UPDATE " . $this->table . " SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        if ($stmt->execute($params)) {
            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'message' => 'Patient updated successfully'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient update failed'
            ]);
        }
    }

    /**
     * Delete Patient (Protected Route)
     */
    public function deletePatient($id) {
        // Authenticate user
        $user = authMiddleware();

        // Check if patient exists
        $checkQuery = "SELECT id FROM " . $this->table . " WHERE id = :id";
        $checkStmt = $this->conn->prepare($checkQuery);
        $checkStmt->bindParam(':id', $id);
        $checkStmt->execute();

        if ($checkStmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient not found'
            ]);
            return;
        }

        // Delete patient
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'message' => 'Patient deleted successfully'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient deletion failed'
            ]);
        }
    }

    /**
     * Get Single Patient (Protected Route)
     */
    public function getPatient($id) {
        // Authenticate user
        $user = authMiddleware();

        // Query to get patient by ID
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($patient) {
            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'message' => 'Patient retrieved successfully',
                'data' => $patient
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Patient not found'
            ]);
        }
    }
}
