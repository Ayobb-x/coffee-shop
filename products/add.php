<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access required"]);
    exit;
}

require_once '../config/database.php';
$data = json_decode(file_get_contents("php://input"));

if (empty($data->name) || empty($data->price)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Name and price are required"]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $query = "INSERT INTO products (name, description, price, image, category_id, stock) VALUES (:name, :description, :price, :image, :category_id, :stock)";
    $stmt = $db->prepare($query);

    $desc = isset($data->description) ? $data->description : "";
    $img = isset($data->image) ? $data->image : "default.jpg";
    $cat = isset($data->category_id) ? $data->category_id : 1;
    $stock = isset($data->stock) ? $data->stock : 0;

    $stmt->bindParam(":name", $data->name);
    $stmt->bindParam(":description", $desc);
    $stmt->bindParam(":price", $data->price);
    $stmt->bindParam(":image", $img);
    $stmt->bindParam(":category_id", $cat);
    $stmt->bindParam(":stock", $stock);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(["success" => true, "message" => "Product added"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Failed to add product"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
