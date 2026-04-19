<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

function formatStockChange($value)
{
    $num = (float)$value;
    return ($num > 0 ? '+' : '') . number_format($num, 2) . '%';
}

$latestDate = null;
$latestDateQuery = "SELECT MAX(price_date) AS latest_date FROM stock_prices";
$latestDateResult = mysqli_query($conn, $latestDateQuery);
if ($latestDateResult && $row = mysqli_fetch_assoc($latestDateResult)) {
    $latestDate = $row['latest_date'] ?? null;
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$allowedFilters = ['all', 'gainers', 'losers', 'high_volume'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$totalStocks = 0;
$topGainer = null;
$topLoser = null;

if ($latestDate) {
    $totalStocksQuery = "
        SELECT COUNT(DISTINCT trading_code) AS total_stocks
        FROM stock_prices
        WHERE price_date = '$latestDate'
    ";
    $totalStocksResult = mysqli_query($conn, $totalStocksQuery);
    if ($totalStocksResult && $row = mysqli_fetch_assoc($totalStocksResult)) {
        $totalStocks = (int)($row['total_stocks'] ?? 0);
    }

    $topGainerQuery = "
        SELECT trading_code, ltp, price_change
        FROM stock_prices
        WHERE price_date = '$latestDate'
        ORDER BY price_change DESC
        LIMIT 1
    ";
    $topGainerResult = mysqli_query($conn, $topGainerQuery);
    if ($topGainerResult) {
        $topGainer = mysqli_fetch_assoc($topGainerResult);
    }

    $topLoserQuery = "
        SELECT trading_code, ltp, price_change
        FROM stock_prices
        WHERE price_date = '$latestDate'
        ORDER BY price_change ASC
        LIMIT 1
    ";
    $topLoserResult = mysqli_query($conn, $topLoserQuery);
    if ($topLoserResult) {
        $topLoser = mysqli_fetch_assoc($topLoserResult);
    }
}

$whereParts = [];
if ($latestDate) {
    $whereParts[] = "price_date = '$latestDate'";
}

if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $whereParts[] = "trading_code LIKE '%$safeSearch%'";
}

$orderBy = "ORDER BY trading_code ASC";

if ($filter === 'gainers') {
    $whereParts[] = "price_change > 0";
    $orderBy = "ORDER BY price_change DESC";
} elseif ($filter === 'losers') {
    $whereParts[] = "price_change < 0";
    $orderBy = "ORDER BY price_change ASC";
} elseif ($filter === 'high_volume') {
    $orderBy = "ORDER BY volume DESC";
}

$whereSql = '';
if (!empty($whereParts)) {
    $whereSql = 'WHERE ' . implode(' AND ', $whereParts);
}

$stocksQuery = "
    SELECT trading_code, ltp, high_price, low_price, close_price, price_change, volume
    FROM stock_prices
    $whereSql
    $orderBy
";
$stocksResult = mysqli_query($conn, $stocksQuery);

$stocks = [];
if ($stocksResult) {
    while ($row = mysqli_fetch_assoc($stocksResult)) {
        $stocks[] = $row;
    }
}
?>

<style>
    .stocks-page .page-title {
        font-size: 2.2rem;
        font-weight: 800;
        color: #1d2a3a;
        letter-spacing: -0.6px;
    }

    .stocks-page .page-subtitle {
        color: #667085;
        font-size: 1rem;
    }

    .stocks-page .card-custom {
        border: none;
        border-radius: 22px;
        box-shadow: 0 8px 24px rgba(16, 24, 40, 0.08);
        background: #fff;
    }

    .stocks-page .metric-card {
        border: 1px solid rgba(148, 163, 184, 0.15);
        border-radius: 22px;
        padding: 24px;
        background: #fff;
        height: 100%;
    }

    .stocks-page .metric-icon {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: #f3f4f6;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 18px;
        color: #475467;
        font-size: 1.1rem;
    }

    .stocks-page .metric-label {
        font-size: 0.95rem;
        color: #667085;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .stocks-page .metric-value {
        font-size: 1.9rem;
        font-weight: 800;
        color: #111827;
        line-height: 1.2;
    }

    .stocks-page .metric-subvalue {
        margin-top: 6px;
        color: #667085;
        font-size: 1rem;
    }

    .stocks-page .up-text {
        color: #059669;
    }

    .stocks-page .down-text {
        color: #e11d48;
    }

    .stocks-page .toolbar-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: center;
        justify-content: space-between;
    }

    .stocks-page .search-box {
        flex: 1 1 420px;
        position: relative;
    }

    .stocks-page .search-box input {
        width: 100%;
        height: 54px;
        border: 1px solid #d0d5dd;
        border-radius: 16px;
        padding: 0 18px 0 46px;
        font-size: 1rem;
        outline: none;
        background: #fff;
    }

    .stocks-page .search-box i {
        position: absolute;
        top: 50%;
        left: 16px;
        transform: translateY(-50%);
        color: #98a2b3;
    }

    .stocks-page .filter-group {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .stocks-page .filter-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 112px;
        height: 54px;
        border-radius: 16px;
        text-decoration: none;
        font-weight: 700;
        color: #475467;
        background: #f2f4f7;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }

    .stocks-page .filter-btn.active {
        background: #2563eb;
        color: #fff;
    }

    .stocks-page .filter-btn:hover {
        color: #1d4ed8;
    }

    .stocks-page .filter-btn.active:hover {
        color: #fff;
    }

    .stocks-page .stocks-table {
        width: 100%;
        border-collapse: collapse;
    }

    .stocks-page .stocks-table thead th {
        background: #f8fafc;
        color: #475467;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 16px 18px;
        white-space: nowrap;
        border-bottom: 1px solid #eaecf0;
    }

    .stocks-page .stocks-table tbody td {
        padding: 18px;
        border-bottom: 1px solid #eaecf0;
        vertical-align: middle;
        color: #344054;
        font-size: 1rem;
    }

    .stocks-page .stocks-table tbody tr:hover {
        background: #f8fbff;
    }

    .stocks-page .code-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 700;
        color: #111827;
    }

    .stocks-page .code-badge {
        width: 40px;
        height: 40px;
        border-radius: 14px;
        background: #f2f4f7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #475467;
        font-size: 0.95rem;
    }

    .stocks-page .value-strong {
        font-weight: 700;
        color: #111827;
    }

    .stocks-page .table-wrap {
        overflow-x: auto;
    }

    .stocks-page .top-meta {
        color: #667085;
        font-size: 0.95rem;
    }

    .stocks-page .empty-box {
        padding: 36px 20px;
        text-align: center;
        color: #667085;
    }
</style>

<div class="container py-4 py-md-5 stocks-page">
    <div class="mb-4">
        <h1 class="page-title mb-2">Stocks Market</h1>
        <div class="page-subtitle">Explore real-time stock data and performance</div>
        <div class="top-meta mt-2">
            Latest Available Date:
            <span class="fw-semibold text-dark"><?= htmlspecialchars($latestDate ?? 'No Data') ?></span>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="metric-card">
                <div class="metric-icon">
                    <i class="bi bi-bar-chart-line"></i>
                </div>
                <div class="metric-label">Total Stocks</div>
                <div class="metric-value"><?= number_format($totalStocks) ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-card">
                <div class="metric-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="metric-label">Top Gainer</div>
                <div class="metric-value up-text">
                    <?= htmlspecialchars($topGainer['trading_code'] ?? '-') ?>
                    <?php if (isset($topGainer['price_change'])): ?>
                        <?= formatStockChange($topGainer['price_change']) ?>
                    <?php endif; ?>
                </div>
                <div class="metric-subvalue">
                    <?= isset($topGainer['ltp']) ? number_format((float)$topGainer['ltp'], 2) : '-' ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-card">
                <div class="metric-icon">
                    <i class="bi bi-graph-down-arrow"></i>
                </div>
                <div class="metric-label">Top Loser</div>
                <div class="metric-value down-text">
                    <?= htmlspecialchars($topLoser['trading_code'] ?? '-') ?>
                    <?php if (isset($topLoser['price_change'])): ?>
                        <?= formatStockChange($topLoser['price_change']) ?>
                    <?php endif; ?>
                </div>
                <div class="metric-subvalue">
                    <?= isset($topLoser['ltp']) ? number_format((float)$topLoser['ltp'], 2) : '-' ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-body p-4">
            <div class="toolbar-wrap mb-4">
                <form method="GET" class="search-box ajax-form" data-page="stocks">
                    <input type="hidden" name="view" value="stocks">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <i class="bi bi-search"></i>
                    <input
                        type="text"
                        name="search"
                        placeholder="Search trading code..."
                        value="<?= htmlspecialchars($search) ?>">
                </form>

                <div class="filter-group">
                    <a class="filter-btn ajax-link <?= $filter === 'all' ? 'active' : '' ?>"
                       href="?view=stocks&filter=all<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="stocks">All Stocks</a>

                    <a class="filter-btn ajax-link <?= $filter === 'gainers' ? 'active' : '' ?>"
                       href="?view=stocks&filter=gainers<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="stocks">Gainers</a>

                    <a class="filter-btn ajax-link <?= $filter === 'losers' ? 'active' : '' ?>"
                       href="?view=stocks&filter=losers<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="stocks">Losers</a>

                    <a class="filter-btn ajax-link <?= $filter === 'high_volume' ? 'active' : '' ?>"
                       href="?view=stocks&filter=high_volume<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="stocks">High Volume</a>
                </div>
            </div>

            <div class="table-wrap">
                <table class="stocks-table">
                    <thead>
                        <tr>
                            <th>Trading Code</th>
                            <th class="text-end">LTP</th>
                            <th class="text-end">High</th>
                            <th class="text-end">Low</th>
                            <th class="text-end">Close</th>
                            <th class="text-end">Change</th>
                            <th class="text-end">Volume</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($stocks)): ?>
                            <?php foreach ($stocks as $stock): ?>
                                <?php $change = (float)$stock['price_change']; ?>
                                <tr>
                                    <td>
                                        <div class="code-cell">
                                            <span class="code-badge">
                                                <i class="bi bi-activity"></i>
                                            </span>
                                            <span><?= htmlspecialchars($stock['trading_code']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-end value-strong"><?= number_format((float)$stock['ltp'], 2) ?></td>
                                    <td class="text-end"><?= number_format((float)$stock['high_price'], 2) ?></td>
                                    <td class="text-end"><?= number_format((float)$stock['low_price'], 2) ?></td>
                                    <td class="text-end"><?= number_format((float)$stock['close_price'], 2) ?></td>
                                    <td class="text-end <?= $change >= 0 ? 'up-text' : 'down-text' ?>">
                                        <?= formatStockChange($change) ?>
                                    </td>
                                    <td class="text-end"><?= number_format((float)$stock['volume']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-box">No stock data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>