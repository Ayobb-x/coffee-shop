<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

require_once '../config/database.php';
$data = json_decode(file_get_contents("php://input"));
$userId = $_SESSION['user']['id'];

if (empty($data->product_id) || empty($data->quantity)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Product ID and quantity are required"]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Check if item is already in cart
    $checkQuery = "SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id LIMIT 1";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(":user_id", $userId);
    $checkStmt->bindParam(":product_id", $data->product_id);
    $checkStmt->execute();

    if ($checkStmt->rowCount() > 0) {
        $row = $checkStmt->fetch();
        $newQuantity = $row['quantity'] + $data->quantity;

        $updateQuery = "UPDATE cart SET quantity = :quantity WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(":quantity", $newQuantity);
        $updateStmt->bindParam(":id", $row['id']);
        $updateStmt->execute();
    } else {
        $insertQuery = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(":user_id", $userId);
        $insertStmt->bindParam(":product_id", $data->product_id);
        $insertStmt->bindParam(":quantity", $data->quantity);
        $insertStmt->execute();
    }

    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Product added to cart"]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
