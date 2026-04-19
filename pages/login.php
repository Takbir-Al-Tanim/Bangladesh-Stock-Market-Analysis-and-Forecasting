<?php
include("../config/db.php");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === "rktanim890@gmail.com" && $password === "1234") {
        $_SESSION['user_email'] = $email;
        header("Location: dashboard.php");
        exit;
    } else {
        $message = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Stock Prediction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{
            background: linear-gradient(135deg, #eef4ff, #f8fbff);
            font-family: Arial, sans-serif;
            min-height: 100vh;
        }
        .page-wrap{
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        .login-card{
            border: none;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(0,0,0,0.08);
            background: #fff;
        }
        .left-panel{
            background: linear-gradient(135deg, #0d6efd, #6f42c1);
            color: white;
            padding: 45px 35px;
            height: 100%;
        }
        .left-panel h1{
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .left-panel p{
            opacity: 0.95;
            font-size: 1rem;
            line-height: 1.7;
        }
        .feature-box{
            background: rgba(255,255,255,0.12);
            border-radius: 16px;
            padding: 14px 16px;
            margin-top: 16px;
        }
        .right-panel{
            padding: 45px 35px;
        }
        .form-title{
            font-size: 1.9rem;
            font-weight: 700;
            color: #1d2a3a;
            margin-bottom: 8px;
        }
        .form-subtitle{
            color: #6c757d;
            margin-bottom: 28px;
        }
        .form-control{
            height: 52px;
            border-radius: 14px;
            border: 1px solid #dbe3ef;
            padding-left: 14px;
        }
        .form-control:focus{
            box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.15);
            border-color: #86b7fe;
        }
        .btn-login{
            height: 52px;
            border-radius: 14px;
            font-weight: 600;
            background: linear-gradient(135deg, #0d6efd, #3d8bfd);
            border: none;
        }
        .btn-login:hover{
            background: linear-gradient(135deg, #0b5ed7, #2f7df6);
        }
        .helper-links a{
            text-decoration: none;
            font-weight: 600;
        }
        .small-note{
            font-size: 0.92rem;
            color: #6c757d;
        }
        @media (max-width: 991px){
            .left-panel{
                border-bottom-left-radius: 0;
                border-bottom-right-radius: 0;
            }
        }
    </style>
</head>
<body>

<div class="page-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-11">
                <div class="card login-card">
                    <div class="row g-0">
                        <div class="col-lg-6">
                            <div class="left-panel d-flex flex-column justify-content-center">
                                <h1>STOCKVISION</h1>
                                <p>
                                    Access your prediction dashboard, analyze market trends,
                                    and explore forecast insights with a modern secure login experience.
                                </p>

                                <div class="feature-box">
                                    <strong>Market Insights</strong><br>
                                    View smart stock analysis and prediction summaries.
                                </div>

                                <div class="feature-box">
                                    <strong>Fast Access</strong><br>
                                    Simple login flow with quick access to your dashboard.
                                </div>

                                <div class="feature-box">
                                    <strong>Prediction Ready</strong><br>
                                    Clean UI inspired by your stock prediction page design.
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="right-panel">
                                <h2 class="form-title">Welcome Back</h2>
                                <p class="form-subtitle">Login to continue to your stock prediction dashboard</p>

                                <?php if ($message): ?>
                                    <div class="alert alert-danger rounded-4">
                                        <?= htmlspecialchars($message) ?>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" autocomplete="off">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Email Address</label>
                                        <input
                                            type="email"
                                            name="email"
                                            class="form-control"
                                            placeholder="Enter your email"
                                            required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Password</label>
                                        <input
                                            type="password"
                                            name="password"
                                            class="form-control"
                                            placeholder="Enter your password"
                                            required>
                                    </div>

                                    <div class="d-grid mb-3">
                                        <button type="submit" class="btn btn-primary btn-login">
                                            Login
                                        </button>
                                    </div>
                                </form>

                                <div class="d-flex justify-content-between align-items-center helper-links flex-wrap gap-2">
                                    <a href="forget.php" class="text-warning">Forgot Password?</a>
                                    <a href="registration.php" class="text-primary">Create Account</a>
                                </div>

                                <hr class="my-4">

                                <p class="small-note mb-0 text-center">
                                    Secure access for stock prediction and market analytics.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
     </div>
</div>

</body>
</html>