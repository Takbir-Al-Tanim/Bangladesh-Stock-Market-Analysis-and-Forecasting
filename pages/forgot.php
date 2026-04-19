<?php
include("../config/db.php");
include("../config/mail.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST['email'];

    $otp = rand(100000, 999999);

    $_SESSION['reset_email'] = $email;
    $_SESSION['otp'] = $otp;

    sendOTP($email, $otp);

    header("Location: reset_password.php");
}
?>

<form method="POST">
    <h2>Forgot Password</h2>
    <input type="email" name="email" required>
    <button>Send OTP</button>
</form>