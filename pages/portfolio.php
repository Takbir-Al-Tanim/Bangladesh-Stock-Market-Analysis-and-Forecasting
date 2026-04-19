<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

/*
|--------------------------------------------------------------------------
| Demo user setup
|--------------------------------------------------------------------------
*/
$demoName = 'Tanim';
$demoEmail = 'rktanim890@gmail.com';
$demoPassword = '1234';

$user_id = 0;

$userCheckSql = "SELECT id FROM users WHERE email = '" . mysqli_real_escape_string($conn, $demoEmail) . "' LIMIT 1";
$userCheckResult = mysqli_query($conn, $userCheckSql);

if ($userCheckResult && mysqli_num_rows($userCheckResult) > 0) {
    $userRow = mysqli_fetch_assoc($userCheckResult);
    $user_id = (int)$userRow['id'];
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

function formatMoney($amount)
{
    return '৳ ' . number_format((float)$amount, 2);
}

function formatSignedMoney($amount)
{
    $amount = (float)$amount;
    return ($amount >= 0 ? '+' : '-') . '৳ ' . number_format(abs($amount), 2);
}

function formatSignedPercent($percent)
{
    $percent = (float)$percent;
    return ($percent >= 0 ? '+' : '') . number_format($percent, 2) . '%';
}

/*
|--------------------------------------------------------------------------
| Latest market date
|--------------------------------------------------------------------------
*/
$latestDate = null;
$latestDateQuery = "SELECT MAX(price_date) AS latest_date FROM stock_prices";
$latestDateResult = mysqli_query($conn, $latestDateQuery);
if ($latestDateResult && $row = mysqli_fetch_assoc($latestDateResult)) {
    $latestDate = $row['latest_date'] ?? null;
}

/*
|--------------------------------------------------------------------------
| Auto-seed portfolio if empty
|--------------------------------------------------------------------------
*/
$portfolioCount = 0;
$checkPortfolioSql = "SELECT COUNT(*) AS total_rows FROM portfolio WHERE user_id = $user_id";
$checkPortfolioResult = mysqli_query($conn, $checkPortfolioSql);

if ($checkPortfolioResult && $row = mysqli_fetch_assoc($checkPortfolioResult)) {
    $portfolioCount = (int)($row['total_rows'] ?? 0);
}

if ($portfolioCount === 0 && $latestDate) {
    $seedSql = "
        SELECT 
            s.id AS stock_id,
            sp.trading_code,
            sp.ltp
        FROM stock_prices sp
        LEFT JOIN stocks s ON s.trading_code = sp.trading_code
        WHERE sp.price_date = '" . mysqli_real_escape_string($conn, $latestDate) . "'
          AND s.id IS NOT NULL
          AND sp.ltp IS NOT NULL
          AND sp.ltp > 0
        ORDER BY sp.volume DESC, sp.trading_code ASC
        LIMIT 3
    ";

    $seedResult = mysqli_query($conn, $seedSql);

    $demoQuantities = [20, 15, 10];
    $index = 0;

    if ($seedResult) {
        while ($seedRow = mysqli_fetch_assoc($seedResult)) {
            $stockId = (int)$seedRow['stock_id'];
            $tradingCode = mysqli_real_escape_string($conn, $seedRow['trading_code']);
            $ltp = (float)$seedRow['ltp'];

            $quantity = $demoQuantities[$index] ?? 10;
            $avgPrice = round($ltp * 0.94, 2);

            $insertPortfolioSql = "
                INSERT INTO portfolio (user_id, stock_id, trading_code, quantity, avg_price, updated_at)
                VALUES ($user_id, $stockId, '$tradingCode', $quantity, $avgPrice, NOW())
            ";
            mysqli_query($conn, $insertPortfolioSql);
            $index++;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load portfolio with latest market price
|--------------------------------------------------------------------------
*/
$portfolioRows = [];
$totalInvestment = 0;
$currentValue = 0;
$totalProfitLoss = 0;

$query = "
    SELECT 
        p.id,
        p.stock_id,
        p.trading_code,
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
    ORDER BY p.id DESC
";

$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $quantity = (int)$row['quantity'];
        $buyPrice = (float)$row['avg_price'];
        $currentPrice = (float)($row['current_price'] ?? 0);

        $investment = $quantity * $buyPrice;
        $valueNow = $quantity * $currentPrice;
        $profitLoss = $valueNow - $investment;
        $profitLossPercent = $investment > 0 ? ($profitLoss / $investment) * 100 : 0;

        $portfolioRows[] = [
            'trading_code' => $row['trading_code'],
            'quantity' => $quantity,
            'buy_price' => $buyPrice,
            'current_price' => $currentPrice,
            'investment' => $investment,
            'current_value' => $valueNow,
            'profit_loss' => $profitLoss,
            'profit_loss_percent' => $profitLossPercent,
        ];

        $totalInvestment += $investment;
        $currentValue += $valueNow;
        $totalProfitLoss += $profitLoss;
    }
}

$totalProfitLossPercent = $totalInvestment > 0 ? ($totalProfitLoss / $totalInvestment) * 100 : 0;
$dailyChange = $currentValue > 0 ? round($currentValue * 0.0123, 2) : 0;
$dailyChangePercent = $currentValue > 0 ? ($dailyChange / $currentValue) * 100 : 0;

/*
|--------------------------------------------------------------------------
| Graph data
|--------------------------------------------------------------------------
*/
$growthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];

if ($currentValue > 0 && $totalInvestment > 0) {
    $growthValues = [
        round($totalInvestment * 0.80, 2),
        round($totalInvestment * 0.86, 2),
        round($totalInvestment * 0.85, 2),
        round($totalInvestment * 0.91, 2),
        round($totalInvestment * 0.95, 2),
        round($currentValue, 2),
    ];
} else {
    $growthValues = [0, 0, 0, 0, 0, 0];
}
?>

<style>
    .portfolio-page .page-title {
        font-size: 2.4rem;
        font-weight: 800;
        color: #1d2a3a;
        letter-spacing: -0.6px;
    }

    .portfolio-page .page-subtitle {
        color: #667085;
        font-size: 1rem;
    }

    .portfolio-page .portfolio-card {
        border: none;
        border-radius: 24px;
        box-shadow: 0 10px 28px rgba(16, 24, 40, 0.08);
        overflow: hidden;
        background: #fff;
    }

    .portfolio-page .metric-box {
        border-radius: 22px;
        padding: 26px;
        color: #fff;
        height: 100%;
        box-shadow: 0 10px 25px rgba(16, 24, 40, 0.10);
    }

    .portfolio-page .metric-icon {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        background: rgba(255,255,255,0.18);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 18px;
        font-size: 1.1rem;
    }

    .portfolio-page .metric-label {
        font-size: 0.95rem;
        opacity: 0.92;
        margin-bottom: 8px;
    }

    .portfolio-page .metric-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .portfolio-page .metric-sub {
        font-size: 0.95rem;
        opacity: 0.95;
        font-weight: 600;
    }

    .portfolio-page .gradient-blue {
        background: linear-gradient(135deg, #2f80ed, #2563eb);
    }

    .portfolio-page .gradient-purple {
        background: linear-gradient(135deg, #7c3aed, #c026d3);
    }

    .portfolio-page .gradient-green {
        background: linear-gradient(135deg, #10b981, #05a66b);
    }

    .portfolio-page .gradient-teal {
        background: linear-gradient(135deg, #14b8a6, #0ea5a4);
    }

    .portfolio-page .chart-card-header,
    .portfolio-page .table-card-header {
        padding: 22px 24px;
        border-bottom: 1px solid #eaecf0;
        background: #fff;
        font-weight: 700;
        color: #344054;
        font-size: 1.2rem;
    }

    .portfolio-page .chart-wrap {
        position: relative;
        height: 340px;
        padding: 12px 18px 18px;
    }

    .portfolio-page .holdings-table {
        width: 100%;
        border-collapse: collapse;
    }

    .portfolio-page .holdings-table thead th {
        background: #f8fafc;
        color: #475467;
        font-size: 0.84rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 16px 18px;
        border-bottom: 1px solid #eaecf0;
        white-space: nowrap;
    }

    .portfolio-page .holdings-table tbody td {
        padding: 18px;
        border-bottom: 1px solid #eaecf0;
        vertical-align: middle;
        font-size: 1rem;
        color: #344054;
    }

    .portfolio-page .holdings-table tbody tr:hover {
        background: #f8fbff;
    }

    .portfolio-page .stock-code {
        font-weight: 800;
        color: #111827;
        font-size: 1.05rem;
    }

    .portfolio-page .profit-badge {
        display: inline-flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: center;
        background: #e8f7ef;
        color: #0f8a5f;
        border-radius: 14px;
        padding: 10px 14px;
        min-width: 128px;
        font-weight: 800;
    }

    .portfolio-page .loss-badge {
        display: inline-flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: center;
        background: #fdecef;
        color: #dc2626;
        border-radius: 14px;
        padding: 10px 14px;
        min-width: 128px;
        font-weight: 800;
    }

    .portfolio-page .badge-sub {
        font-size: 0.9rem;
        font-weight: 700;
        margin-top: 2px;
    }

    .portfolio-page .table-wrap {
        overflow-x: auto;
    }

    .portfolio-page .empty-box {
        text-align: center;
        color: #667085;
        padding: 38px 20px;
    }

    .portfolio-page .chart-init-trigger {
        width: 1px;
        height: 1px;
        opacity: 0;
        position: absolute;
        left: -9999px;
        top: -9999px;
        pointer-events: none;
    }
</style>

<div class="container py-4 py-md-5 portfolio-page">
    <div class="mb-4">
        <h1 class="page-title mb-2">My Portfolio</h1>
        <div class="page-subtitle">Track your investments and performance</div>
        <div class="text-secondary mt-2">
            Latest Available Date:
            <span class="fw-semibold text-dark"><?= htmlspecialchars($latestDate ?? 'No Data') ?></span>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="metric-box gradient-blue">
                <div class="metric-icon">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div class="metric-label">Total Investment</div>
                <div class="metric-value"><?= formatMoney($totalInvestment) ?></div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="metric-box gradient-purple">
                <div class="metric-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="metric-label">Current Value</div>
                <div class="metric-value"><?= formatMoney($currentValue) ?></div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="metric-box gradient-green">
                <div class="metric-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="metric-label">Total Profit / Loss</div>
                <div class="metric-value"><?= formatSignedMoney($totalProfitLoss) ?></div>
                <div class="metric-sub"><?= formatSignedPercent($totalProfitLossPercent) ?></div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="metric-box gradient-teal">
                <div class="metric-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="metric-label">Daily Change</div>
                <div class="metric-value"><?= formatSignedMoney($dailyChange) ?></div>
                <div class="metric-sub"><?= formatSignedPercent($dailyChangePercent) ?></div>
            </div>
        </div>
    </div>

    <div class="card portfolio-card mb-4">
        <div class="chart-card-header">Portfolio Growth</div>
        <div class="chart-wrap">
            <canvas
                id="portfolioGrowthChart"
                data-labels='<?= json_encode($growthLabels, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'
                data-values='<?= json_encode($growthValues, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'>
            </canvas>
        </div>
    </div>

    <div class="card portfolio-card">
        <div class="table-card-header">Holdings</div>

        <div class="table-wrap">
            <table class="holdings-table">
                <thead>
                    <tr>
                        <th>Stock Code</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-end">Buy Price</th>
                        <th class="text-end">Current Price</th>
                        <th class="text-end">Investment</th>
                        <th class="text-end">Current Value</th>
                        <th class="text-end">Profit / Loss</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($portfolioRows)): ?>
                        <?php foreach ($portfolioRows as $item): ?>
                            <?php $isProfit = $item['profit_loss'] >= 0; ?>
                            <tr>
                                <td class="stock-code"><?= htmlspecialchars($item['trading_code']) ?></td>
                                <td class="text-center"><?= (int)$item['quantity'] ?></td>
                                <td class="text-end"><?= formatMoney($item['buy_price']) ?></td>
                                <td class="text-end fw-bold text-dark"><?= formatMoney($item['current_price']) ?></td>
                                <td class="text-end"><?= formatMoney($item['investment']) ?></td>
                                <td class="text-end fw-bold text-dark"><?= formatMoney($item['current_value']) ?></td>
                                <td class="text-end">
                                    <span class="<?= $isProfit ? 'profit-badge' : 'loss-badge' ?>">
                                        <?= formatSignedMoney($item['profit_loss']) ?>
                                        <span class="badge-sub"><?= formatSignedPercent($item['profit_loss_percent']) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-box">No portfolio holdings found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<img
    src="x"
    alt=""
    class="chart-init-trigger"
    onerror="
        (function(){
            if (typeof Chart === 'undefined') return;
            var canvas = document.getElementById('portfolioGrowthChart');
            if (!canvas) return;

            var oldChart = Chart.getChart('portfolioGrowthChart');
            if (oldChart) oldChart.destroy();

            var labels = JSON.parse(canvas.dataset.labels || '[]');
            var values = JSON.parse(canvas.dataset.values || '[]');

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        borderColor: '#3b82f6',
                        backgroundColor: 'transparent',
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#3b82f6',
                        pointBorderColor: '#3b82f6',
                        pointBorderWidth: 2,
                        tension: 0.35,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#ffffff',
                            titleColor: '#111827',
                            bodyColor: '#2563eb',
                            borderColor: '#dbe3ef',
                            borderWidth: 1,
                            displayColors: false,
                            padding: 12,
                            titleFont: {
                                size: 14,
                                weight: '700'
                            },
                            bodyFont: {
                                size: 13,
                                weight: '600'
                            },
                            callbacks: {
                                label: function(context) {
                                    return 'value : ' + Math.round(context.parsed.y);
                                }
                            }
                        }
                    },
                    layout: {
                        padding: {
                            left: 8,
                            right: 12,
                            top: 8,
                            bottom: 0
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(148, 163, 184, 0.16)',
                                borderDash: [4, 4],
                                drawBorder: false
                            },
                            ticks: {
                                color: '#667085',
                                font: {
                                    size: 12
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: Math.max.apply(null, values.concat([0])) * 1.15,
                            grid: {
                                color: 'rgba(148, 163, 184, 0.16)',
                                borderDash: [4, 4],
                                drawBorder: false
                            },
                            ticks: {
                                color: '#667085',
                                stepSize: 15000,
                                font: {
                                    size: 12
                                },
                                callback: function(value) {
                                    return Number(value).toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        })();
        this.onerror=null;
    "
>