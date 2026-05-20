<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit;
    }
    $data = json_decode(file_get_contents("php://input"));
    if (empty($data->id)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "User ID is required"]);
        exit;
    }
    require_once '../config/database.php';
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $check = $db->prepare("SELECT role FROM users WHERE id = :id");
        $check->bindParam(":id", $data->id);
        $check->execute();
        $user = $check->fetch();
        if ($user && $user['role'] === 'admin') {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Cannot delete admin account"]);
            exit;
        }

        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $data->id);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Customer deleted"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Failed to delete customer"]);
        }
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit;
    }
    require_once '../config/database.php';
    try {
        $database = new Database();
        $db = $database->getConnection();
        $query = "SELECT id, full_name, email, role FROM users WHERE role != 'admin'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $users = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = [
                "id" => (int)$row['id'],
                "full_name" => $row['full_name'],
                "email" => $row['email'],
                "role" => $row['role']
            ];
        }
        http_response_code(200);
        echo json_encode(["success" => true, "data" => $users]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
        exit;
    }
}

require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (empty($data->full_name) || empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please complete all fields"
    ]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Check if email exists
    $checkQuery = "SELECT id FROM users WHERE email = :email LIMIT 1";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(":email", $data->email);
    $checkStmt->execute();

    if ($checkStmt->rowCount() > 0) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Email is already registered"
        ]);
        exit;
    }

    // Insert user
    $query = "INSERT INTO users (full_name, email, password, role) VALUES (:full_name, :email, :password, :role)";
    $stmt = $db->prepare($query);

    $hashed_password = password_hash($data->password, PASSWORD_DEFAULT);
    $role = isset($data->role) ? $data->role : 'user';

    $stmt->bindParam(":full_name", $data->full_name);
    $stmt->bindParam(":email", $data->email);
    $stmt->bindParam(":password", $hashed_password);
    $stmt->bindParam(":role", $role);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            "success" => true,
            "message" => "Registered successfully"
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to register user"
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database error: " . $e->getMessage()
    ]);
}
