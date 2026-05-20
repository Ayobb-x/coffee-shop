<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Admin access required"]);
        exit;
    }
    $data = json_decode(file_get_contents("php://input"));
    if (empty($data->id) || empty($data->status)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID and status are required"]);
        exit;
    }
    try {
        $database = new Database();
        $db = $database->getConnection();
        $query = "UPDATE orders SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":status", $data->status);
        $stmt->bindParam(":id", $data->id);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Order status updated"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Failed to update order"]);
        }
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Admin access required"]);
        exit;
    }
    $data = json_decode(file_get_contents("php://input"));
    if (empty($data->id)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Order ID is required"]);
        exit;
    }
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $db->prepare("DELETE FROM order_items WHERE order_id = :id")->execute([':id' => $data->id]);
        
        $query = "DELETE FROM orders WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $data->id);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Order deleted"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Failed to delete order"]);
        }
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
        exit;
    }
}

$userId = $_SESSION['user']['id'];

try {
    $database = new Database();
    $db = $database->getConnection();

    // If user is admin, fetch all orders, else fetch only their own orders
    if ($_SESSION['user']['role'] === 'admin') {
        $query = "SELECT o.id, o.total, o.status, o.created_at, u.full_name as user_name 
                  FROM orders o 
                  LEFT JOIN users u ON o.user_id = u.id 
                  ORDER BY o.created_at DESC";
        $stmt = $db->prepare($query);
    } else {
        $query = "SELECT id, total, status, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $userId);
    }
    $stmt->execute();

    $orders = [];
    while ($row = $stmt->fetch()) {
        $orders[] = [
            "id" => (int)$row['id'],
            "total" => (float)$row['total'],
            "status" => $row['status'],
            "created_at" => $row['created_at'],
            "user_name" => isset($row['user_name']) ? $row['user_name'] : 'User'
        ];
    }

    http_response_code(200);
    echo json_encode(["success" => true, "data" => $orders]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
