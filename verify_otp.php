<?php
require "config.php";
header("Content-Type: application/json");

$entered = trim($_POST["otp"] ?? "");
if (
    empty($_SESSION["email_otp"]) ||
    empty($_SESSION["otp_email"]) ||
    empty($_SESSION["otp_expiry"]) ||
    time() > $_SESSION["otp_expiry"]
) {
    echo json_encode(["success" => false, "message" => "OTP expired. Please register again."]);
    exit;
}
if (!preg_match('/^[0-9]{6}$/', $entered) || !hash_equals($_SESSION["email_otp"], $entered)) {
    echo json_encode(["success" => false, "message" => "Incorrect OTP. Try again."]);
    exit;
}

$name = $_SESSION["pending_name"] ?? "";
$email = $_SESSION["otp_email"];
$passwordHash = $_SESSION["pending_password"] ?? "";

if (!$name || !$passwordHash) {
    echo json_encode(["success" => false, "message" => "Registration session expired. Please register again."]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
try {
    $stmt->execute([$name, $email, $passwordHash]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "This email may already be registered."]);
    exit;
}
$_SESSION["user_id"] = (int)$conn->lastInsertId();
$_SESSION["user_name"] = $name;
$_SESSION["user_email"] = $email;
$_SESSION["role"] = "user";
foreach (["email_otp", "otp_email", "otp_expiry", "pending_name", "pending_password"] as $key) unset($_SESSION[$key]);

echo json_encode(["success" => true, "message" => "Email verified. Welcome to SA Fashion!", "redirect" => "home.php"]);
