<?php
require "config.php";
header("Content-Type: application/json");

$email = filter_var($_POST["email"] ?? "", FILTER_VALIDATE_EMAIL);
$password = $_POST["password"] ?? "";
if (!$email || $password === "") {
    echo json_encode(["success" => false, "message" => "Enter a valid email and password."]);
    exit;
}
$stmt = $pdo->prepare("SELECT id, name, password FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user["password"])) {
    echo json_encode(["success" => false, "message" => "Email or password is incorrect."]);
    exit;
}
session_regenerate_id(true);
$_SESSION["user_id"] = (int)$user["id"];
$_SESSION["user_name"] = $user["name"];
echo json_encode(["success" => true, "message" => "Login successful."]);
