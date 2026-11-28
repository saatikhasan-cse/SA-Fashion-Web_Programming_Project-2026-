<?php
require "config.php";
require "products_data.php";
header("Content-Type: application/json");

$action = $_GET["action"] ?? $_POST["action"] ?? "";
if (!isset($_SESSION["cart"])) $_SESSION["cart"] = [];

if ($action === "search") {
    $q = strtolower(trim($_GET["q"] ?? ""));
    $found = array_values(array_filter($products, fn($p) => $q === "" || str_contains(strtolower($p["name"]), $q) || str_contains(strtolower($p["category"]), $q)));
    echo json_encode(["products" => $found]);
    exit;
}
if ($action === "add") {
    $id = (int)($_POST["id"] ?? 0);
    $valid = array_filter($products, fn($p) => $p["id"] === $id);
    if (!$valid) {
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }
    $_SESSION["cart"][$id] = ($_SESSION["cart"][$id] ?? 0) + 1;
}
if ($action === "remove") {
    $id = (int)($_POST["id"] ?? 0);
    unset($_SESSION["cart"][$id]);
}
if ($action === "cart") {
    $items = [];
    $total = 0;
    foreach ($products as $p) {
        $qty = $_SESSION["cart"][$p["id"]] ?? 0;
        if ($qty > 0) {
            $p["qty"] = $qty;
            $p["subtotal"] = $qty * $p["price"];
            $total += $p["subtotal"];
            $items[] = $p;
        }
    }
    echo json_encode(["items" => $items, "total" => $total, "count" => array_sum($_SESSION["cart"])]);
    exit;
}
echo json_encode(["success" => true, "message" => "Cart updated."]);
