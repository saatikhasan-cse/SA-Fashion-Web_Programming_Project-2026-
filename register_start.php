<?php
require "config.php";
header("Content-Type: application/json");

$name = trim($_POST["name"] ?? "");
$email = filter_var($_POST["email"] ?? "", FILTER_VALIDATE_EMAIL);
$password = $_POST["password"] ?? "";

if ($name === "" || !$email || strlen($password) < 6) {
    echo json_encode(["success" => false, "message" => "Enter a name, valid email and password (at least 6 characters)."]);
    exit;
}
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    echo json_encode(["success" => false, "message" => "This email is already registered."]);
    exit;
}
$_SESSION["pending_name"] = $name;
$_SESSION["pending_password"] = password_hash($password, PASSWORD_DEFAULT);

$_POST["email"] = $email;
require "send_otp.php";
