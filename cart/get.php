<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

require_once '../config/database.php';
$userId = $_SESSION['user']['id'];

try {
    $database = new Database();
    $db = $database->getConnection();

    $query = "SELECT c.product_id, c.quantity, p.name, p.price, p.image 
              FROM cart c 
              JOIN products p ON c.product_id = p.id 
              WHERE c.user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $userId);
    $stmt->execute();

    $items = [];
    $total = 0;
    
    while ($row = $stmt->fetch()) {
        $subtotal = $row['price'] * $row['quantity'];
        $total += $subtotal;
        
        $items[] = [
            "product_id" => (int)$row['product_id'],
            "name" => $row['name'],
            "price" => (float)$row['price'],
            "quantity" => (int)$row['quantity'],
            "image" => $row['image'],
            "subtotal" => $subtotal
        ];
    }

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => [
            "items" => $items,
            "total" => $total
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
