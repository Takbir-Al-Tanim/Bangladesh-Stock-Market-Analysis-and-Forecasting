<?php
include("../config/db.php");
include("../config/mail.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST['email'];
    $password = $_POST['password'];

    $otp = rand(100000, 999999);

    $_SESSION['reg_email'] = $email;
    $_SESSION['reg_password'] = password_hash($password, PASSWORD_DEFAULT);
    $_SESSION['otp'] = $otp;

    sendOTP($email, $otp);

    header("Location: verify_register.php");
}
?>

<form method="POST">
    <h2>Register</h2>
    <input type="email" name="email" required><br>
    <input type="password" name="password" required><br>
    <button type="submit">Register</button>
</form>