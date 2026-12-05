<?php
require 'config.php';

// if form is submitted, process the login
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json");
    
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || empty($password)) {
        echo json_encode(["success" => false, "message" => "Enter a valid email and password."]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
    // if ($user && $password === $user['password']) {    
        $roleSql = "SHOW COLUMNS FROM users LIKE 'role'";
        $roleColumn = $conn->query($roleSql)->fetch();
        
        $roleStat = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $roleStat->execute([$user['id']]);
        $role = $roleStat->fetchColumn() ?: 'user';

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $role;

        echo json_encode([
            "success" => true,
            "message" => "Login successful.",
            "role" => $role,
            "redirect" => $role === "admin" ? "admin_panel.php" : "home.php"
        ]);
        exit;
    } else {
        echo json_encode(["success" => false, "message" => "Email or password is incorrect."]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f4f4f9; }
        .login-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { margin-bottom: 20px; color: #333; text-align: center; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #666; }
        input[type="email"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background-color: #5c67f2; border: none; border-radius: 4px; color: white; font-size: 16px; cursor: pointer; }
        button:hover { background-color: #4a54e1; }
        #message { margin-top: 15px; text-align: center; font-weight: bold; }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Login</h2>
    <form id="loginForm">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Sign in</button>
    </form>
    <div id="message"></div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const msgDiv = document.getElementById('message');
        if (data.success) {
            msgDiv.style.color = 'green';
            msgDiv.innerText = data.message;
            setTimeout(() => {
                window.location.href = data.redirect;
            }, 1000);
        } else {
            msgDiv.style.color = 'red';
            msgDiv.innerText = data.message;
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});
</script>

</body>
</html>