<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['user'])) {
        http_response_code(200);
        echo json_encode(["success" => true, "user" => $_SESSION['user']]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
    }
    exit;
}

require_once '../config/database.php';
$data = json_decode(file_get_contents("php://input"));

if (empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Please complete all fields"]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $query = "SELECT id, full_name, email, password, role FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":email", $data->email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch();
        if (password_verify($data->password, $row['password'])) {
            $_SESSION['user'] = [
                "id" => (int)$row['id'],
                "name" => $row['full_name'],
                "role" => $row['role']
            ];
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "user" => $_SESSION['user']
            ]);
            exit;
        }
    }
    
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid email or password"]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
