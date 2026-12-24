<?php
use PHPMailer\PHPMailer\PHPMailer;

require '../vendor/autoload.php';

function sendOTP($email, $otp)
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = getenv('SMTP_USER') ?: '';
    $mail->Password = getenv('SMTP_PASSWORD') ?: '';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom($mail->Username, 'DSE Simulator');
    $mail->addAddress($email);

    $mail->Subject = "Your Verification Code";
    $mail->Body = "Your OTP Code is: $otp";

    $mail->send();
}