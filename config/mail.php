<?php
use PHPMailer\PHPMailer\PHPMailer;

require '../vendor/autoload.php';

function sendOTP($email, $otp)
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'YOUR_GMAIL@gmail.com';
    $mail->Password = 'APP_PASSWORD'; // gmail app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('YOUR_GMAIL@gmail.com', 'Stock App');
    $mail->addAddress($email);

    $mail->Subject = "Your Verification Code";
    $mail->Body = "Your OTP Code is: $otp";

    $mail->send();
}