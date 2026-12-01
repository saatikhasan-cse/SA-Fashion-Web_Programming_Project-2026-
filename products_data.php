<?php
require_once "config.php";

$products = [];
$stmt = $conn->query("SELECT id, name, category, selling_price AS price, image FROM products ORDER BY CASE category WHEN 'Men''s' THEN 1 WHEN 'Women''s' THEN 2 WHEN 'Child''s' THEN 3 WHEN 'New Arrivals' THEN 4 ELSE 5 END, id ASC");

if ($stmt) {
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}