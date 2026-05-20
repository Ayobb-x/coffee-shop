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

if (empty($data->id) || empty($data->name) || empty($data->price)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "ID, name, and price are required"]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $query = "UPDATE products SET name=:name, description=:description, price=:price, image=:image, category_id=:category_id, stock=:stock WHERE id=:id";
    $stmt = $db->prepare($query);

    $desc = isset($data->description) ? $data->description : "";
    $img = isset($data->image) ? $data->image : "default.jpg";
    $cat = isset($data->category_id) ? $data->category_id : 1;
    $stock = isset($data->stock) ? $data->stock : 0;

    $stmt->bindParam(":id", $data->id);
    $stmt->bindParam(":name", $data->name);
    $stmt->bindParam(":description", $desc);
    $stmt->bindParam(":price", $data->price);
    $stmt->bindParam(":image", $img);
    $stmt->bindParam(":category_id", $cat);
    $stmt->bindParam(":stock", $stock);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Product updated"]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Failed to update product"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
