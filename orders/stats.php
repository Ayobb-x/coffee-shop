<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access required"]);
    exit;
}

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    $p = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $o = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $u = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();

    $sumQuery = $db->query("SELECT SUM(total) FROM orders")->fetchColumn();
    $rev = $sumQuery ? $sumQuery : 0;

    echo json_encode([
        "success" => true,
        "total_products" => (int)$p,
        "total_orders" => (int)$o,
        "total_users" => (int)$u,
        "total_revenue" => (float)$rev
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error"]);
}
