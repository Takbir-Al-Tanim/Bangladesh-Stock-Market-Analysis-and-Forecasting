<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

/*
|--------------------------------------------------------------------------
| Demo / current user
|--------------------------------------------------------------------------
*/
$demoName = 'Tanim';
$demoEmail = 'rktanim890@gmail.com';
$demoPassword = '1234';

$user_id = 0;
$userData = [
    'name' => $demoName,
    'email' => $demoEmail,
    'theme' => 'Light',
    'language' => 'English',
    'timezone' => 'Asia/Dhaka'
];

$userCheckSql = "SELECT * FROM users WHERE email = '" . mysqli_real_escape_string($conn, $demoEmail) . "' LIMIT 1";
$userCheckResult = mysqli_query($conn, $userCheckSql);

if ($userCheckResult && mysqli_num_rows($userCheckResult) > 0) {
    $userRow = mysqli_fetch_assoc($userCheckResult);
    $user_id = (int)$userRow['id'];
    $userData['name'] = $userRow['name'] ?? $demoName;
    $userData['email'] = $userRow['email'] ?? $demoEmail;
} else {
    $insertUserSql = "
        INSERT INTO users (name, email, password, created_at)
        VALUES (
            '" . mysqli_real_escape_string($conn, $demoName) . "',
            '" . mysqli_real_escape_string($conn, $demoEmail) . "',
            '" . mysqli_real_escape_string($conn, $demoPassword) . "',
            NOW()
        )
    ";
    mysqli_query($conn, $insertUserSql);
    $user_id = (int)mysqli_insert_id($conn);
}

$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userData['name'] = trim($_POST['name'] ?? $userData['name']);
    $userData['email'] = trim($_POST['email'] ?? $userData['email']);
    $userData['theme'] = trim($_POST['theme'] ?? $userData['theme']);
    $userData['language'] = trim($_POST['language'] ?? $userData['language']);
    $userData['timezone'] = trim($_POST['timezone'] ?? $userData['timezone']);

    if ($user_id > 0) {
        $updateSql = "
            UPDATE users 
            SET 
                name = '" . mysqli_real_escape_string($conn, $userData['name']) . "',
                email = '" . mysqli_real_escape_string($conn, $userData['email']) . "'
            WHERE id = $user_id
        ";
        mysqli_query($conn, $updateSql);
    }

    $successMessage = 'Settings updated successfully.';
}
?>

<style>
    .settings-page {
        max-width: 1180px;
        margin: 0 auto;
    }

    .settings-page .settings-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .settings-page .page-title {
        font-size: 2.1rem;
        font-weight: 800;
        color: #111827;
        margin-bottom: 6px;
        letter-spacing: -0.4px;
    }

    .settings-page .page-subtitle {
        color: #667085;
        font-size: 1rem;
        margin: 0;
    }

    .settings-page .go-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #d0d5dd;
        color: #344054;
        text-decoration: none;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(16,24,40,0.05);
    }

    .settings-page .go-back-btn:hover {
        color: #1d4ed8;
        border-color: #93c5fd;
    }

    .settings-page .card-box {
        background: #fff;
        border: 1px solid #e6e8ee;
        border-radius: 22px;
        box-shadow: 0 8px 22px rgba(16, 24, 40, 0.05);
        overflow: hidden;
        height: 100%;
    }

    .settings-page .hero-card {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
        border-radius: 22px;
        padding: 34px;
        min-height: 220px;
        box-shadow: 0 12px 28px rgba(37, 99, 235, 0.28);
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .settings-page .hero-avatar {
        width: 90px;
        height: 90px;
        border-radius: 999px;
        background: rgba(255,255,255,0.16);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        margin-bottom: 22px;
    }

    .settings-page .hero-name {
        font-size: 1.9rem;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .settings-page .hero-email {
        font-size: 1.02rem;
        opacity: 0.95;
        word-break: break-word;
    }

    .settings-page .section-title {
        font-size: 1.2rem;
        font-weight: 800;
        color: #111827;
        padding: 22px 28px;
        border-bottom: 1px solid #eaecf0;
    }

    .settings-page .section-body {
        padding: 24px 28px 28px;
    }

    .settings-page .settings-grid {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }

    .settings-page .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    .settings-page .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .settings-page .form-group.full {
        grid-column: 1 / -1;
    }

    .settings-page label {
        color: #344054;
        font-weight: 700;
        font-size: 0.95rem;
    }

    .settings-page input,
    .settings-page select {
        width: 100%;
        height: 52px;
        border: 1px solid #d0d5dd;
        border-radius: 14px;
        padding: 0 16px;
        outline: none;
        background: #fff;
        color: #111827;
        font-size: 1rem;
    }

    .settings-page input:focus,
    .settings-page select:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59,130,246,0.10);
    }

    .settings-page .save-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-width: 160px;
        height: 50px;
        border: none;
        border-radius: 14px;
        background: #2563eb;
        color: #fff;
        font-weight: 700;
        font-size: 1rem;
        box-shadow: 0 8px 20px rgba(37,99,235,0.22);
    }

    .settings-page .save-btn:hover {
        background: #1d4ed8;
    }

    .settings-page .success-box {
        background: #ecfdf3;
        color: #027a48;
        border: 1px solid #a6f4c5;
        border-radius: 14px;
        padding: 14px 16px;
        margin-bottom: 20px;
        font-weight: 700;
    }

    .settings-page .option-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .settings-page .option-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px;
        border-top: 1px solid #eaecf0;
    }

    .settings-page .option-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .settings-page .option-icon {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        background: #f5f7fb;
    }

    .settings-page .option-label {
        color: #344054;
        font-size: 1rem;
        font-weight: 700;
    }

    .settings-page .option-text {
        color: #667085;
        font-size: 0.94rem;
        margin-top: 2px;
    }

    .settings-page .badge-lite {
        background: #eef4ff;
        color: #2563eb;
        border-radius: 999px;
        padding: 8px 12px;
        font-size: 0.88rem;
        font-weight: 700;
    }

    @media (max-width: 991px) {
        .settings-page .settings-grid {
            grid-template-columns: 1fr;
        }

        .settings-page .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container py-4 py-md-5 settings-page">
    <div class="settings-top">
        <div>
            <h1 class="page-title">Settings</h1>
            <p class="page-subtitle">Manage your account preferences and application settings</p>
        </div>

        <a href="dashboard.php?view=dashboard" class="go-back-btn">
            ⬅️ Go Back
        </a>
    </div>

    <div class="settings-grid">
        <div class="hero-card">
            <div class="hero-avatar">⚙️</div>
            <div class="hero-name"><?= htmlspecialchars($userData['name']) ?></div>
            <div class="hero-email"><?= htmlspecialchars($userData['email']) ?></div>
        </div>

        <div class="card-box">
            <div class="section-title">General Settings</div>
            <div class="section-body">
                <?php if ($successMessage !== ''): ?>
                    <div class="success-box"><?= htmlspecialchars($successMessage) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">👤 Full Name</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($userData['name']) ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">✉️ Email</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($userData['email']) ?>">
                        </div>

                        <div class="form-group">
                            <label for="theme">🎨 Theme</label>
                            <select id="theme" name="theme">
                                <option value="Light" <?= $userData['theme'] === 'Light' ? 'selected' : '' ?>>Light</option>
                                <option value="Dark" <?= $userData['theme'] === 'Dark' ? 'selected' : '' ?>>Dark</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="language">🌐 Language</label>
                            <select id="language" name="language">
                                <option value="English" <?= $userData['language'] === 'English' ? 'selected' : '' ?>>English</option>
                                <option value="Bangla" <?= $userData['language'] === 'Bangla' ? 'selected' : '' ?>>Bangla</option>
                            </select>
                        </div>

                        <div class="form-group full">
                            <label for="timezone">🕒 Timezone</label>
                            <select id="timezone" name="timezone">
                                <option value="Asia/Dhaka" <?= $userData['timezone'] === 'Asia/Dhaka' ? 'selected' : '' ?>>Asia/Dhaka</option>
                                <option value="UTC" <?= $userData['timezone'] === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                <option value="America/New_York" <?= $userData['timezone'] === 'America/New_York' ? 'selected' : '' ?>>America/New_York</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="save-btn">💾 Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card-box">
        <div class="section-title">Quick Options</div>
        <ul class="option-list">
            <li class="option-item">
                <div class="option-left">
                    <div class="option-icon">🔔</div>
                    <div>
                        <div class="option-label">Notification Settings</div>
                        <div class="option-text">Manage email and in-app notifications</div>
                    </div>
                </div>
                <div class="badge-lite">Enabled</div>
            </li>

            <li class="option-item">
                <div class="option-left">
                    <div class="option-icon">🔒</div>
                    <div>
                        <div class="option-label">Security</div>
                        <div class="option-text">Password and account protection settings</div>
                    </div>
                </div>
                <div class="badge-lite">Protected</div>
            </li>

            <li class="option-item">
                <div class="option-left">
                    <div class="option-icon">📊</div>
                    <div>
                        <div class="option-label">Market Preferences</div>
                        <div class="option-text">Choose your default market dashboard preferences</div>
                    </div>
                </div>
                <div class="badge-lite">Custom</div>
            </li>
        </ul>
    </div>
</div>