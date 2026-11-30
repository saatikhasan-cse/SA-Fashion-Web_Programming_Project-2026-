<?php
// Database and session settings. Change these values to match your XAMPP setup.
if (session_status() === PHP_SESSION_NONE) session_start();

$host = "localhost";
$db   = "sa_fashion";
$user = "root";
$pass = ""; // Default XAMPP password is empty.

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    exit("Database connection failed. Check config.php and import database.sql.");
}
