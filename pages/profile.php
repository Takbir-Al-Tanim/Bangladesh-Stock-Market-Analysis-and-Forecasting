<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

/*
|--------------------------------------------------------------------------
| Current / demo user
|--------------------------------------------------------------------------
*/
$demoName = 'Tanim';
$demoEmail = 'rktanim890@gmail.com';
$demoPassword = '1234';

$user_id = 0;
$userData = [
    'name' => $demoName,
    'email' => $demoEmail,
    'phone' => '+1 (555) 123-4567',
    'dob' => 'January 15, 1995',
    'address' => '123 Wall Street, New York, NY 10005',
    'account_id' => 'ACC-2024-0123',
    'status' => 'Active'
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

function moneyShort($amount)
{
    return '৳' . number_format((float)$amount, 0);
}

function signedPercent($percent)
{
    $percent = (float)$percent;
    return ($percent >= 0 ? '+' : '') . number_format($percent, 1) . '%';
}

/*
|--------------------------------------------------------------------------
| Portfolio summary
|--------------------------------------------------------------------------
*/
$totalInvestment = 0;
$portfolioValue = 0;
$profitLoss = 0;
$totalOrders = 0;

$portfolioSql = "
    SELECT 
        p.quantity,
        p.avg_price,
        sp_latest.ltp AS current_price
    FROM portfolio p
    LEFT JOIN (
        SELECT sp1.trading_code, sp1.ltp, sp1.price_date
        FROM stock_prices sp1
        INNER JOIN (
            SELECT trading_code, MAX(price_date) AS max_date
            FROM stock_prices
            GROUP BY trading_code
        ) sp2
        ON sp1.trading_code = sp2.trading_code
        AND sp1.price_date = sp2.max_date
    ) sp_latest
    ON sp_latest.trading_code = p.trading_code
    WHERE p.user_id = $user_id
";

$portfolioResult = mysqli_query($conn, $portfolioSql);
if ($portfolioResult) {
    while ($row = mysqli_fetch_assoc($portfolioResult)) {
        $qty = (int)($row['quantity'] ?? 0);
        $avg = (float)($row['avg_price'] ?? 0);
        $ltp = (float)($row['current_price'] ?? 0);

        $investment = $qty * $avg;
        $valueNow = $qty * $ltp;

        $totalInvestment += $investment;
        $portfolioValue += $valueNow;
    }
}

$profitLoss = $portfolioValue - $totalInvestment;
$portfolioPercent = $totalInvestment > 0 ? (($portfolioValue - $totalInvestment) / $totalInvestment) * 100 : 12.5;
$profitLossPercent = $totalInvestment > 0 ? ($profitLoss / $totalInvestment) * 100 : 17.7;

/*
|--------------------------------------------------------------------------
| Orders summary
|--------------------------------------------------------------------------
*/
$tableExists = false;
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if ($tableCheck && mysqli_num_rows($tableCheck) > 0) {
    $tableExists = true;
}

if ($tableExists) {
    $ordersCountSql = "SELECT COUNT(*) AS total_orders FROM orders WHERE user_id = $user_id";
    $ordersCountResult = mysqli_query($conn, $ordersCountSql);
    if ($ordersCountResult && $row = mysqli_fetch_assoc($ordersCountResult)) {
        $totalOrders = (int)($row['total_orders'] ?? 0);
    }
}
if ($totalOrders === 0) {
    $totalOrders = 47;
}

/*
|--------------------------------------------------------------------------
| Recent activity
|--------------------------------------------------------------------------
*/
$activities = [];

if ($tableExists) {
    $recentOrdersSql = "
        SELECT *
        FROM orders
        WHERE user_id = $user_id
        ORDER BY id DESC
        LIMIT 3
    ";
    $recentOrdersResult = mysqli_query($conn, $recentOrdersSql);

    if ($recentOrdersResult) {
        while ($row = mysqli_fetch_assoc($recentOrdersResult)) {
            $type = strtolower($row['order_type'] ?? ($row['type'] ?? 'buy'));
            $stockCode = $row['trading_code'] ?? $row['stock_code'] ?? 'Stock';
            $quantity = (int)($row['quantity'] ?? 0);

            $activities[] = [
                'text' => ($type === 'sell' ? 'Sold ' : 'Bought ') . $quantity . ' shares of ' . $stockCode,
                'time' => 'Recently'
            ];
        }
    }
}

if (empty($activities)) {
    $activities = [
        ['text' => 'Bought 50 shares of AAPL', 'time' => '2 hours ago'],
        ['text' => 'Added NVDA to watchlist', 'time' => '5 hours ago'],
        ['text' => 'Sold 25 shares of MSFT', 'time' => '1 day ago'],
    ];
}
?>

<style>
    .profile-page {
        max-width: 1220px;
        margin: 0 auto;
    }

    .profile-page .profile-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .profile-page .page-title {
        font-size: 2.15rem;
        font-weight: 800;
        color: #111827;
        margin-bottom: 6px;
        letter-spacing: -0.4px;
    }

    .profile-page .page-subtitle {
        color: #667085;
        font-size: 1rem;
        margin: 0;
    }

    .profile-page .go-back-btn {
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

    .profile-page .go-back-btn:hover {
        color: #1d4ed8;
        border-color: #93c5fd;
    }

    .profile-page .card-box {
        background: #fff;
        border: 1px solid #e6e8ee;
        border-radius: 22px;
        box-shadow: 0 8px 22px rgba(16, 24, 40, 0.05);
        overflow: hidden;
        height: 100%;
    }

    .profile-page .top-grid {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 24px;
        margin-bottom: 24px;
        align-items: stretch;
    }

    .profile-page .hero-card {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
        border-radius: 22px;
        padding: 34px;
        min-height: 260px;
        position: relative;
        box-shadow: 0 12px 28px rgba(37, 99, 235, 0.28);
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .profile-page .status-badge {
        position: absolute;
        top: 30px;
        right: 30px;
        background: #10b981;
        color: #fff;
        border-radius: 999px;
        font-size: 0.95rem;
        font-weight: 700;
        line-height: 1;
        padding: 10px 16px;
    }

    .profile-page .hero-avatar {
        width: 108px;
        height: 108px;
        border-radius: 999px;
        background: rgba(255,255,255,0.16);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3.4rem;
        margin-bottom: 28px;
    }

    .profile-page .hero-name {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.15;
        margin-bottom: 10px;
    }

    .profile-page .hero-email {
        font-size: 1.05rem;
        opacity: 0.95;
        word-break: break-word;
    }

    .profile-page .stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        height: 100%;
    }

    .profile-page .stat-card {
        background: #fff;
        border: 1px solid #e6e8ee;
        border-radius: 20px;
        box-shadow: 0 8px 22px rgba(16, 24, 40, 0.04);
        padding: 26px 22px;
        min-height: 260px;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    .profile-page .stat-label {
        color: #667085;
        font-size: 0.95rem;
        margin-bottom: 16px;
        font-weight: 500;
    }

    .profile-page .stat-value {
        font-size: 2rem;
        line-height: 1.1;
        font-weight: 800;
        color: #111827;
        margin-bottom: 10px;
    }

    .profile-page .stat-sub {
        color: #12b76a;
        font-size: 1rem;
        font-weight: 700;
    }

    .profile-page .content-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }

    .profile-page .bottom-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    .profile-page .section-title {
        font-size: 1.2rem;
        font-weight: 800;
        color: #111827;
        padding: 24px 32px;
        border-bottom: 1px solid #eaecf0;
    }

    .profile-page .info-list,
    .profile-page .activity-list {
        padding: 18px 22px 24px;
    }

    .profile-page .info-item,
    .profile-page .activity-item {
        display: flex;
        gap: 18px;
        align-items: flex-start;
        padding: 14px 10px;
    }

    .profile-page .icon-square {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }

    .profile-page .info-icon {
        background: #f5f7fb;
    }

    .profile-page .activity-icon {
        background: #eef4ff;
    }

    .profile-page .info-label {
        color: #667085;
        font-size: 0.95rem;
        margin-bottom: 4px;
    }

    .profile-page .info-value {
        color: #111827;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.45;
    }

    .profile-page .activity-text {
        color: #111827;
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 4px;
        line-height: 1.4;
    }

    .profile-page .activity-time {
        color: #667085;
        font-size: 0.96rem;
    }

    .profile-page .action-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .profile-page .action-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 22px 22px;
        border-top: 1px solid #eaecf0;
    }

    .profile-page .action-left {
        display: flex;
        align-items: center;
        gap: 18px;
    }

    .profile-page .action-icon {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .profile-page .icon-blue { background: #eef4ff; }
    .profile-page .icon-orange { background: #fff5eb; }
    .profile-page .icon-purple { background: #f5edff; }
    .profile-page .icon-gray { background: #f5f7fb; }

    .profile-page .action-label {
        color: #344054;
        font-size: 1rem;
        font-weight: 700;
    }

    .profile-page .action-arrow {
        color: #98a2b3;
        font-size: 1.15rem;
    }

    .profile-page .management-body {
        padding: 22px 22px 28px;
    }

    .profile-page .logout-box {
        display: flex;
        align-items: center;
        gap: 18px;
        background: #fff1f3;
        border-radius: 18px;
        padding: 22px 20px;
        text-decoration: none;
        color: #f43f5e;
        font-size: 1rem;
        font-weight: 800;
    }

    .profile-page .logout-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .profile-page .version-box {
        text-align: center;
        color: #667085;
        margin-top: 28px;
        line-height: 1.9;
        font-size: 0.98rem;
    }

    @media (max-width: 1199px) {
        .profile-page .top-grid {
            grid-template-columns: 1fr;
        }

        .profile-page .stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .profile-page .stat-card {
            min-height: 150px;
        }
    }

    @media (max-width: 767px) {
        .profile-page .stat-grid,
        .profile-page .content-grid,
        .profile-page .bottom-grid {
            grid-template-columns: 1fr;
        }

        .profile-page .hero-card {
            min-height: auto;
        }

        .profile-page .stat-card {
            min-height: auto;
        }

        .profile-page .section-title {
            padding: 20px 22px;
        }
    }
</style>

<div class="container py-4 py-md-5 profile-page">
    <div class="profile-top">
        <div>
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Manage your account details</p>
        </div>

        <a href="dashboard.php?view=dashboard" class="go-back-btn">
            ⬅️ Go Back
        </a>
    </div>

    <div class="top-grid">
        <div class="hero-card">
            <div class="status-badge"><?= htmlspecialchars($userData['status']) ?></div>
            <div class="hero-avatar">🙎🏻‍♂️</div>
            <div class="hero-name"><?= htmlspecialchars($userData['name']) ?></div>
            <div class="hero-email"><?= htmlspecialchars($userData['email']) ?></div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Total Investment</div>
                <div class="stat-value"><?= moneyShort($totalInvestment) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Portfolio Value</div>
                <div class="stat-value"><?= moneyShort($portfolioValue) ?></div>
                <div class="stat-sub"><?= signedPercent($portfolioPercent) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Profit/Loss</div>
                <div class="stat-value"><?= ($profitLoss >= 0 ? '+' : '-') . moneyShort(abs($profitLoss)) ?></div>
                <div class="stat-sub"><?= signedPercent($profitLossPercent) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value"><?= number_format($totalOrders) ?></div>
            </div>
        </div>
    </div>

    <div class="content-grid">
        <div class="card-box">
            <div class="section-title">Personal Information</div>
            <div class="info-list">
                <div class="info-item">
                    <div class="icon-square info-icon">👤</div>
                    <div>
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= htmlspecialchars($userData['name']) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-square info-icon">✉️</div>
                    <div>
                        <div class="info-label">Email</div>
                        <div class="info-value"><?= htmlspecialchars($userData['email']) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-square info-icon">📞</div>
                    <div>
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?= htmlspecialchars($userData['phone']) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-square info-icon">📅</div>
                    <div>
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= htmlspecialchars($userData['dob']) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-square info-icon">📍</div>
                    <div>
                        <div class="info-label">Address</div>
                        <div class="info-value"><?= htmlspecialchars($userData['address']) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-square info-icon">#️⃣</div>
                    <div>
                        <div class="info-label">Account ID</div>
                        <div class="info-value"><?= htmlspecialchars($userData['account_id']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-box">
            <div class="section-title">Recent Activity</div>
            <div class="activity-list">
                <?php foreach ($activities as $activity): ?>
                    <div class="activity-item">
                        <div class="icon-square activity-icon">🕒</div>
                        <div>
                            <div class="activity-text"><?= htmlspecialchars($activity['text']) ?></div>
                            <div class="activity-time"><?= htmlspecialchars($activity['time']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="card-box">
            <div class="section-title">Account Actions</div>
            <ul class="action-list">
                <li class="action-item">
                    <div class="action-left">
                        <div class="action-icon icon-blue">👤</div>
                        <div class="action-label">Edit Profile</div>
                    </div>
                    <i class="bi bi-chevron-right action-arrow"></i>
                </li>

                <li class="action-item">
                    <div class="action-left">
                        <div class="action-icon icon-orange">🛡️</div>
                        <div class="action-label">Change Password</div>
                    </div>
                    <i class="bi bi-chevron-right action-arrow"></i>
                </li>

                <li class="action-item">
                    <div class="action-left">
                        <div class="action-icon icon-purple">🔔</div>
                        <div class="action-label">Notification Settings</div>
                    </div>
                    <i class="bi bi-chevron-right action-arrow"></i>
                </li>

                <li class="action-item">
                    <div class="action-left">
                        <div class="action-icon icon-gray">⚙️</div>
                        <div class="action-label">Security Settings</div>
                    </div>
                    <i class="bi bi-chevron-right action-arrow"></i>
                </li>
            </ul>
        </div>

        <div class="card-box">
            <div class="section-title">Account Management</div>
            <div class="management-body">
                <a href="logout.php" class="logout-box">
                    <div class="logout-icon">🚪</div>
                    <span>Log Out</span>
                </a>

                <div class="version-box">
                    <div>Version 1.0.0</div>
                    <div>&copy; 2026 StockMarket. All rights reserved.</div>
                </div>
            </div>
        </div>
    </div>
</div>