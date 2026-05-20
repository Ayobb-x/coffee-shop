<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    $query = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $products = [];
    while ($row = $stmt->fetch()) {
        $products[] = [
            "id" => (int)$row['id'],
            "name" => $row['name'],
            "description" => $row['description'],
            "price" => (float)$row['price'],
            "image" => $row['image'],
            "category_id" => (int)$row['category_id'],
            "category_name" => $row['category_name'],
            "stock" => (int)$row['stock']
        ];
    }

    http_response_code(200);
    echo json_encode(["success" => true, "data" => $products]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
