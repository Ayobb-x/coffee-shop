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
$userId = $_SESSION['user']['id'];

try {
    $database = new Database();
    $db = $database->getConnection();

    // Admin custom order direct creation
    $data = json_decode(file_get_contents("php://input"));
    if ($_SESSION['user']['role'] === 'admin' && isset($data->user_id) && isset($data->product_id) && isset($data->quantity)) {
        $pQuery = "SELECT price FROM products WHERE id = :pid LIMIT 1";
        $pStmt = $db->prepare($pQuery);
        $pStmt->execute([':pid' => $data->product_id]);
        $prod = $pStmt->fetch();
        if (!$prod) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Product not found"]);
            exit;
        }
        $total = $prod['price'] * $data->quantity;
        
        $db->beginTransaction();
        
        $orderQuery = "INSERT INTO orders (user_id, total, status) VALUES (:user_id, :total, 'pending')";
        $orderStmt = $db->prepare($orderQuery);
        $orderStmt->execute([
            ':user_id' => $data->user_id,
            ':total' => $total
        ]);
        $orderId = $db->lastInsertId();
        
        $itemQuery = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)";
        $itemStmt = $db->prepare($itemQuery);
        $itemStmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $data->product_id,
            ':quantity' => $data->quantity,
            ':price' => $prod['price']
        ]);
        
        $stockQuery = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
        $stockStmt = $db->prepare($stockQuery);
        $stockStmt->execute([
            ':quantity' => $data->quantity,
            ':product_id' => $data->product_id
        ]);
        
        $db->commit();
        
        http_response_code(201);
        echo json_encode(["success" => true, "message" => "Order created successfully", "order_id" => $orderId, "total" => $total]);
        exit;
    }

    // 1. Get cart items
    $cartQuery = "SELECT c.product_id, c.quantity, p.price 
                  FROM cart c 
                  JOIN products p ON c.product_id = p.id 
                  WHERE c.user_id = :user_id";
    $cartStmt = $db->prepare($cartQuery);
    $cartStmt->bindParam(":user_id", $userId);
    $cartStmt->execute();

    if ($cartStmt->rowCount() === 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Cart is empty"]);
        exit;
    }

    $items = [];
    $total = 0;
    
    while ($row = $cartStmt->fetch()) {
        $items[] = $row;
        $total += ($row['price'] * $row['quantity']);
    }

    // 2. Create order
    $orderQuery = "INSERT INTO orders (user_id, total, status) VALUES (:user_id, :total, 'pending')";
    $orderStmt = $db->prepare($orderQuery);
    $orderStmt->bindParam(":user_id", $userId);
    $orderStmt->bindParam(":total", $total);
    $orderStmt->execute();

    $orderId = $db->lastInsertId();

    // 3. Create order items
    $itemQuery = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)";
    $itemStmt = $db->prepare($itemQuery);

    foreach ($items as $item) {
        $itemStmt->bindParam(":order_id", $orderId);
        $itemStmt->bindParam(":product_id", $item['product_id']);
        $itemStmt->bindParam(":quantity", $item['quantity']);
        $itemStmt->bindParam(":price", $item['price']);
        $itemStmt->execute();
    }

    // 4. Clear cart
    $clearCartQuery = "DELETE FROM cart WHERE user_id = :user_id";
    $clearCartStmt = $db->prepare($clearCartQuery);
    $clearCartStmt->bindParam(":user_id", $userId);
    $clearCartStmt->execute();

    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Order created successfully",
        "order_id" => $orderId,
        "total" => $total
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
