<?php
require "config.php";
header("Content-Type: application/json");

$email = filter_var($_POST["email"] ?? "", FILTER_VALIDATE_EMAIL);
if (!$email) {
    echo json_encode(["success" => false, "message" => "Enter a valid email address."]);
    exit;
}

$otp = (string) random_int(100000, 999999);
$_SESSION["email_otp"] = $otp;
$_SESSION["otp_email"] = $email;
$_SESSION["otp_expiry"] = time() + 300; // OTP is valid for 5 minutes.

// PHPMailer is installed with: composer require phpmailer/phpmailer
if (!file_exists(__DIR__ . "/vendor/autoload.php")) {
    echo json_encode(["success" => false, "message" => "Email library is missing. Run composer install in this folder."]);
    exit;
}
require __DIR__ . "/vendor/autoload.php";

$mail = new PHPMailer\PHPMailer\PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = "smtp.gmail.com";
    $mail->SMTPAuth   = true;
    $mail->Username   = "saatikhasan502@gmail.com";
    $mail->Password   = "zjyt xvlt jnqb izyg";
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom("saatikhasan502@gmail.com", "SA Fashion");
    $mail->addAddress($email);
    $mail->Subject = "Your SA Fashion verification code";
    $mail->Body = "Your 6-digit verification code is: $otp\nIt expires in 5 minutes.";
    $mail->send();
    echo json_encode(["success" => true, "message" => "OTP sent. Check your email."]);
} catch (Exception $e) {
    unset($_SESSION["email_otp"], $_SESSION["otp_email"], $_SESSION["otp_expiry"]);
    echo json_encode(["success" => false, "message" => "Email could not be sent. Check your SMTP settings."]);
}
