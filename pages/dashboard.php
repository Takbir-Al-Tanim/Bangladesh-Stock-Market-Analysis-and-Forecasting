<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../config/db.php");

function formatChange($value)
{
    $num = (float)$value;
    return $num > 0 ? '+' . number_format($num, 2) : number_format($num, 2);
}

function renderDashboard($conn)
{
    $latestDateQuery = "SELECT MAX(price_date) AS latest_date FROM stock_prices";
    $latestDateResult = $conn->query($latestDateQuery);
    $latestDateRow = $latestDateResult->fetch_assoc();
    $latestDate = $latestDateRow['latest_date'] ?? null;

    $search = $_GET['search'] ?? '';
    $search = trim($search);

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;

    $limit = 10;
    $offset = ($page - 1) * $limit;

    $totalStocksQuery = "SELECT COUNT(DISTINCT trading_code) AS total_stocks
                         FROM stock_prices
                         WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)";
    $totalStocksResult = $conn->query($totalStocksQuery);
    $totalStocks = $totalStocksResult->fetch_assoc()['total_stocks'] ?? 0;

    $topGainerQuery = "SELECT trading_code, price_change, ltp
                       FROM stock_prices
                       WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                       ORDER BY price_change DESC
                       LIMIT 1";
    $topGainerResult = $conn->query($topGainerQuery);
    $topGainer = $topGainerResult->fetch_assoc();

    $topLoserQuery = "SELECT trading_code, price_change, ltp
                      FROM stock_prices
                      WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                      ORDER BY price_change ASC
                      LIMIT 1";
    $topLoserResult = $conn->query($topLoserQuery);
    $topLoser = $topLoserResult->fetch_assoc();

    $totalVolumeQuery = "SELECT SUM(volume) AS total_volume
                         FROM stock_prices
                         WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)";
    $totalVolumeResult = $conn->query($totalVolumeQuery);
    $totalVolume = $totalVolumeResult->fetch_assoc()['total_volume'] ?? 0;

    $totalValueQuery = "SELECT SUM(value_mn) AS total_value
                        FROM stock_prices
                        WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)";
    $totalValueResult = $conn->query($totalValueQuery);
    $totalValue = $totalValueResult->fetch_assoc()["total_value"] ?? null;

    $gainersQuery = "SELECT trading_code, ltp, price_change
                     FROM stock_prices
                     WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                     ORDER BY price_change DESC
                     LIMIT 5";
    $gainersResult = $conn->query($gainersQuery);

    $losersQuery = "SELECT trading_code, ltp, price_change
                    FROM stock_prices
                    WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                    ORDER BY price_change ASC
                    LIMIT 5";
    $losersResult = $conn->query($losersQuery);

    $activeQuery = "SELECT trading_code, volume, trade_count
                    FROM stock_prices
                    WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                    ORDER BY volume DESC
                    LIMIT 5";
    $activeResult = $conn->query($activeQuery);

    $top10GainersQuery = "SELECT trading_code, price_change
                          FROM stock_prices
                          WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                          ORDER BY price_change DESC
                          LIMIT 10";
    $top10GainersResult = $conn->query($top10GainersQuery);
    $gainerLabels = [];
    $gainerValues = [];
    while ($row = $top10GainersResult->fetch_assoc()) {
        $gainerLabels[] = $row['trading_code'];
        $gainerValues[] = (float)$row['price_change'];
    }

    $top10VolumeQuery = "SELECT trading_code, volume
                         FROM stock_prices
                         WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                         ORDER BY volume DESC
                         LIMIT 10";
    $top10VolumeResult = $conn->query($top10VolumeQuery);
    $volumeLabels = [];
    $volumeValues = [];
    while ($row = $top10VolumeResult->fetch_assoc()) {
        $volumeLabels[] = $row['trading_code'];
        $volumeValues[] = (float)$row['volume'];
    }

    $marketBreadthQuery = "SELECT
        SUM(CASE WHEN price_change > 0 THEN 1 ELSE 0 END) AS positive_count,
        SUM(CASE WHEN price_change < 0 THEN 1 ELSE 0 END) AS negative_count,
        SUM(CASE WHEN price_change = 0 THEN 1 ELSE 0 END) AS unchanged_count
        FROM stock_prices
        WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)";
    $marketBreadthResult = $conn->query($marketBreadthQuery);
    $marketBreadth = $marketBreadthResult->fetch_assoc();

    $positiveCount = (int)($marketBreadth['positive_count'] ?? 0);
    $negativeCount = (int)($marketBreadth['negative_count'] ?? 0);
    $unchangedCount = (int)($marketBreadth['unchanged_count'] ?? 0);

    if ($search !== '') {
        $safeSearch = $conn->real_escape_string($search);

        $countQuery = "SELECT COUNT(*) AS total_rows
                       FROM stock_prices
                       WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                         AND trading_code LIKE '%$safeSearch%'";
        $countResult = $conn->query($countQuery);
        $totalRows = (int)($countResult->fetch_assoc()['total_rows'] ?? 0);

        $mainTableQuery = "SELECT trading_code, ltp, high_price, low_price, close_price, price_change, volume
                           FROM stock_prices
                           WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                             AND trading_code LIKE '%$safeSearch%'
                           ORDER BY trading_code ASC
                           LIMIT $limit OFFSET $offset";
    } else {
        $countQuery = "SELECT COUNT(*) AS total_rows
                       FROM stock_prices
                       WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)";
        $countResult = $conn->query($countQuery);
        $totalRows = (int)($countResult->fetch_assoc()['total_rows'] ?? 0);

        $mainTableQuery = "SELECT trading_code, ltp, high_price, low_price, close_price, price_change, volume
                           FROM stock_prices
                           WHERE price_date = (SELECT MAX(price_date) FROM stock_prices)
                           ORDER BY trading_code ASC
                           LIMIT $limit OFFSET $offset";
    }

    $mainTableResult = $conn->query($mainTableQuery);
    $totalPages = max(1, ceil($totalRows / $limit));
    if ($page > $totalPages) $page = $totalPages;

    $baseParams = [];
    if ($search !== '') {
        $baseParams['search'] = $search;
    }

    ob_start();
    ?>
    <div class="container py-4 py-md-5 page-section">
        <div class="row align-items-center g-3 mb-4">
            <div class="col-lg-6">
                <h1 class="dashboard-title mb-2">Stock Market Dashboard</h1>
                <div class="text-secondary">
                    Latest Available Date:
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($latestDate ?? 'No Data') ?></span>
                </div>
            </div>

            <div class="col-lg-6">
                <form method="GET" class="search-tools ajax-form" data-page="dashboard">
                    <div class="input-group">
                        <input type="hidden" name="view" value="dashboard">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search trading code..."
                            value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary px-4" type="submit">Search</button>
                        <?php if ($search !== ''): ?>
                            <a href="?view=dashboard" class="btn btn-outline-secondary ajax-link" data-page="dashboard">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <iframe src="../replay.html" title="Historical DSE closing prices and volume"
            class="w-100 mb-4 rounded-4 border-0 d-block" height="402" style="background:#081422"></iframe>
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl">
                <div class="card summary-card h-100">
                    <div class="card-body">
                        <div class="muted-label mb-2">Total Stocks</div>
                        <h3 class="mb-1"><?= number_format((int)$totalStocks) ?></h3>
                        <div class="text-secondary small">Listed companies shown</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl">
                <div class="card summary-card h-100 border-start border-4 border-success">
                    <div class="card-body">
                        <div class="muted-label mb-2">Top Gainer</div>
                        <h5 class="mb-1"><?= htmlspecialchars($topGainer['trading_code'] ?? '-') ?></h5>
                        <div class="text-success fw-semibold"><?= isset($topGainer['price_change']) ? formatChange($topGainer['price_change']) : '-' ?></div>
                        <div class="text-secondary small">LTP <?= isset($topGainer['ltp']) ? number_format((float)$topGainer['ltp'], 2) : '-' ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl">
                <div class="card summary-card h-100 border-start border-4 border-danger">
                    <div class="card-body">
                        <div class="muted-label mb-2">Top Loser</div>
                        <h5 class="mb-1"><?= htmlspecialchars($topLoser['trading_code'] ?? '-') ?></h5>
                        <div class="text-danger fw-semibold"><?= isset($topLoser['price_change']) ? formatChange($topLoser['price_change']) : '-' ?></div>
                        <div class="text-secondary small">LTP <?= isset($topLoser['ltp']) ? number_format((float)$topLoser['ltp'], 2) : '-' ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl">
                <div class="card summary-card h-100">
                    <div class="card-body">
                        <div class="muted-label mb-2">Total Volume</div>
                        <h4 class="mb-1"><?= number_format((float)$totalVolume) ?></h4>
                        <div class="text-secondary small">Shares traded</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl">
                <div class="card summary-card h-100">
                    <div class="card-body">
                        <div class="muted-label mb-2">Total Traded Value</div>
                        <h4 class="mb-1"><?= $totalValue === null ? "N/A" : number_format((float)$totalValue, 2) ?></h4>
                        <div class="text-secondary small">Value (mn)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card chart-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Top 10 Gainers</h5>
                        <div class="chart-wrap">
                            <canvas
                                id="gainersChart"
                                data-labels='<?= json_encode($gainerLabels, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'
                                data-values='<?= json_encode($gainerValues, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card chart-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Top 10 Volume Stocks</h5>
                        <div class="chart-wrap">
                            <canvas
                                id="volumeChart"
                                data-labels='<?= json_encode($volumeLabels, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'
                                data-values='<?= json_encode($volumeValues, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT) ?>'></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card chart-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Market Breadth</h5>
                        <div class="chart-wrap">
                            <canvas
                                id="breadthChart"
                                data-positive="<?= $positiveCount ?>"
                                data-negative="<?= $negativeCount ?>"
                                data-unchanged="<?= $unchangedCount ?>"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card section-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Top 5 Gainers</h5>
                        <div class="table-responsive">
                            <table class="table mini-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>LTP</th>
                                        <th>Change</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($gainersResult && $gainersResult->num_rows > 0): ?>
                                        <?php while ($row = $gainersResult->fetch_assoc()): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($row['trading_code']) ?></td>
                                                <td><?= number_format((float)$row['ltp'], 2) ?></td>
                                                <td><span class="badge badge-soft-success rounded-pill px-3 py-2"><?= formatChange($row['price_change']) ?></span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3">No data found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card section-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Top 5 Losers</h5>
                        <div class="table-responsive">
                            <table class="table mini-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>LTP</th>
                                        <th>Change</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($losersResult && $losersResult->num_rows > 0): ?>
                                        <?php while ($row = $losersResult->fetch_assoc()): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($row['trading_code']) ?></td>
                                                <td><?= number_format((float)$row['ltp'], 2) ?></td>
                                                <td><span class="badge badge-soft-danger rounded-pill px-3 py-2"><?= formatChange($row['price_change']) ?></span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3">No data found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card section-card h-100">
                    <div class="card-body">
                        <h5 class="mb-3">Most Active Stocks</h5>
                        <div class="table-responsive">
                            <table class="table mini-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Volume</th>
                                        <th>Trades</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($activeResult && $activeResult->num_rows > 0): ?>
                                        <?php while ($row = $activeResult->fetch_assoc()): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($row['trading_code']) ?></td>
                                                <td><?= number_format((float)$row['volume']) ?></td>
                                                <td><?= $row["trade_count"] === null ? "N/A" : number_format((float)$row["trade_count"]) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3">No data found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card table-card">
            <div class="card-body p-0">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center px-4 py-3 border-bottom bg-white gap-2">
                    <div>
                        <h4 class="mb-0">All Stocks</h4>
                        <small class="text-secondary">
                            <?= $search !== '' ? 'Filtered results for: ' . htmlspecialchars($search) : 'Latest market data' ?>
                        </small>
                    </div>
                    <div class="text-secondary small">
                        Showing <?= min($offset + 1, $totalRows) ?> to <?= min($offset + $limit, $totalRows) ?> of <?= $totalRows ?> stocks
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Trading Code</th>
                                <th>LTP</th>
                                <th>High</th>
                                <th>Low</th>
                                <th>Close</th>
                                <th>Change</th>
                                <th>Volume</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($mainTableResult && $mainTableResult->num_rows > 0): ?>
                                <?php while ($row = $mainTableResult->fetch_assoc()): ?>
                                    <?php $isPositive = ((float)$row['price_change'] >= 0); ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['trading_code']) ?></td>
                                        <td><?= number_format((float)$row['ltp'], 2) ?></td>
                                        <td><?= number_format((float)$row['high_price'], 2) ?></td>
                                        <td><?= number_format((float)$row['low_price'], 2) ?></td>
                                        <td><?= number_format((float)$row['close_price'], 2) ?></td>
                                        <td class="<?= $isPositive ? 'text-success fw-semibold' : 'text-danger fw-semibold' ?>">
                                            <?= formatChange($row['price_change']) ?>
                                        </td>
                                        <td><?= number_format((float)$row['volume']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">No stock data found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-3 bg-white border-top">
                    <nav>
                        <ul class="pagination mb-0 justify-content-end flex-wrap">
                            <?php
                            $prevPage = max(1, $page - 1);
                            $nextPage = min($totalPages, $page + 1);

                            $prevParams = $baseParams;
                            $prevParams['view'] = 'dashboard';
                            $prevParams['page'] = $prevPage;

                            $nextParams = $baseParams;
                            $nextParams['view'] = 'dashboard';
                            $nextParams['page'] = $nextPage;
                            ?>
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link ajax-link" href="?<?= http_build_query($prevParams) ?>" data-page="dashboard">Previous</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php
                                if ($i == 1 || $i == $totalPages || abs($i - $page) <= 1):
                                    $pageParams = $baseParams;
                                    $pageParams['view'] = 'dashboard';
                                    $pageParams['page'] = $i;
                                ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link ajax-link" href="?<?= http_build_query($pageParams) ?>" data-page="dashboard"><?= $i ?></a>
                                    </li>
                                <?php elseif ($i == 2 && $page > 4): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php elseif ($i == $totalPages - 1 && $page < $totalPages - 3): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link ajax-link" href="?<?= http_build_query($nextParams) ?>" data-page="dashboard">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function getNotifications()
{
    return [
        ['id' => 'stock-alert', 'title' => 'New stock alert', 'message' => 'A new stock movement alert is available.', 'page' => 'stocks', 'url' => '?view=stocks'],
        ['id' => 'portfolio-updated', 'title' => 'Portfolio updated', 'message' => 'Your portfolio summary has been refreshed.', 'page' => 'portfolio', 'url' => '?view=portfolio'],
        ['id' => 'order-completed', 'title' => 'Order completed', 'message' => 'One of your recent orders has been completed.', 'page' => 'orders', 'url' => '?view=orders']
    ];
}

function loadPartial($fileName)
{
    global $conn;

    ob_start();
    if (file_exists($fileName)) {
        include $fileName;
    } else {
        echo '<div class="container py-4 py-md-5"><div class="alert alert-warning">' . htmlspecialchars($fileName) . ' file not found.</div></div>';
    }
    return ob_get_clean();
}

$view = $_GET['view'] ?? 'dashboard';
$notifications = getNotifications();

switch ($view) {
    case 'stocks':
        $pageContent = loadPartial('stocks.php');
        break;

    case 'watchlist':
        $pageContent = loadPartial('watchlist.php');
        break;

    case 'portfolio':
        $pageContent = loadPartial('portfolio.php');
        break;

    case 'orders':
        $pageContent = loadPartial('orders.php');
        break;

    case 'prediction':
        $pageContent = loadPartial('prediction.php');
        break;

    case 'dashboard':
    default:
        $view = 'dashboard';
        $pageContent = renderDashboard($conn);
        break;
}

if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    echo $pageContent;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Market Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --bg-body: #f4f7fb;
            --bg-surface: #ffffff;
            --bg-surface-2: #f8fafc;
            --text-main: #212529;
            --text-muted: #6c757d;
            --border-color: rgba(15, 23, 42, 0.08);
            --shadow-color: rgba(16, 24, 40, 0.08);
            --table-stripe: #f8fbff;
            --hover-bg: rgba(13, 110, 253, 0.06);
            --dropdown-bg: #ffffff;
            --dropdown-hover: #f1f5f9;
            --input-bg: #ffffff;
            --navbar-bg: #0d6efd;
            --icon-btn-bg: rgba(255, 255, 255, 0.14);
            --icon-btn-hover: rgba(255, 255, 255, 0.24);
        }

        body.dark-mode {
            --bg-body: #06111f;
            --bg-surface: #0f172a;
            --bg-surface-2: #111c34;
            --text-main: #e5edf7;
            --text-muted: #9fb0c7;
            --border-color: rgba(148, 163, 184, 0.18);
            --shadow-color: rgba(2, 6, 23, 0.55);
            --table-stripe: #0c1629;
            --hover-bg: rgba(96, 165, 250, 0.12);
            --dropdown-bg: #0f172a;
            --dropdown-hover: #16233b;
            --input-bg: #0b1529;
            --navbar-bg: #0b5ed7;
            --icon-btn-bg: rgba(255, 255, 255, 0.10);
            --icon-btn-hover: rgba(255, 255, 255, 0.18);
        }

        body {
            background: var(--bg-body);
            color: var(--text-main);
            transition: background 0.25s ease, color 0.25s ease;
        }

        a {
            text-decoration: none;
        }

        .navbar {
            background: var(--navbar-bg) !important;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .dashboard-title {
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .summary-card,
        .section-card,
        .table-card,
        .chart-card {
            border: 1px solid var(--border-color);
            border-radius: 18px;
            box-shadow: 0 8px 24px var(--shadow-color);
            background: var(--bg-surface);
            color: var(--text-main);
        }

        .card,
        .dropdown-menu,
        .modal-content {
            background: var(--bg-surface);
            color: var(--text-main);
            border-color: var(--border-color);
        }

        .table-card {
            overflow: hidden;
        }

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-main);
            --bs-table-striped-bg: var(--table-stripe);
            --bs-table-striped-color: var(--text-main);
            --bs-table-hover-bg: var(--hover-bg);
            --bs-table-hover-color: var(--text-main);
            margin-bottom: 0;
        }

        .table thead th {
            background: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
            white-space: nowrap;
        }

        .table td,
        .table th,
        .border-bottom,
        .border-top {
            border-color: var(--border-color) !important;
        }

        .badge-soft-success {
            background: rgba(25, 135, 84, 0.12);
            color: #198754;
        }

        .badge-soft-danger {
            background: rgba(220, 53, 69, 0.12);
            color: #dc3545;
        }

        body.dark-mode .badge-soft-success {
            background: rgba(34, 197, 94, 0.18);
            color: #86efac;
        }

        body.dark-mode .badge-soft-danger {
            background: rgba(248, 113, 113, 0.18);
            color: #fca5a5;
        }

        .mini-table td,
        .mini-table th {
            padding: 0.65rem 0.75rem;
            font-size: 0.95rem;
        }

        .muted-label,
        .text-secondary,
        .small.text-secondary,
        small.text-secondary {
            color: var(--text-muted) !important;
        }

        .chart-wrap {
            position: relative;
            height: 320px;
        }

        .search-tools .form-control,
        .search-tools .btn {
            height: 48px;
        }

        .form-control,
        .form-select {
            background: var(--input-bg);
            color: var(--text-main);
            border-color: var(--border-color);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .form-control:focus,
        .form-select:focus {
            background: var(--input-bg);
            color: var(--text-main);
        }

        .bg-white {
            background: var(--bg-surface) !important;
        }

        .page-link {
            background: var(--bg-surface);
            color: var(--text-main);
            border-color: var(--border-color);
        }

        .page-item.active .page-link {
            background: #0d6efd;
            border-color: #0d6efd;
        }

        .page-item.disabled .page-link {
            background: var(--bg-surface-2);
            color: var(--text-muted);
            border-color: var(--border-color);
        }

        #main-content {
            min-height: 70vh;
        }

        .navbar-icons .icon-btn,
        .navbar-icons .nav-icon-link {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            background: var(--icon-btn-bg);
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .navbar-icons .icon-btn:hover,
        .navbar-icons .nav-icon-link:hover {
            background: var(--icon-btn-hover);
            transform: translateY(-1px);
            color: #fff;
        }

        .navbar-icons .btn-link {
            text-decoration: none;
        }

        #themeToggle {
            border: 0;
        }

        .notification-menu {
            min-width: 340px;
            padding: 0;
            overflow: hidden;
            border-radius: 16px;
        }

        .notification-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-surface);
        }

        .notification-list {
            max-height: 320px;
            overflow-y: auto;
            background: var(--dropdown-bg);
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border: 0;
            border-bottom: 1px solid var(--border-color);
            background: transparent;
            width: 100%;
            text-align: left;
            color: var(--text-main);
        }

        .notification-item:hover {
            background: var(--dropdown-hover);
        }

        .notification-item.unread .notification-dot {
            background: #dc3545;
        }

        .notification-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: transparent;
            margin-top: 7px;
            flex-shrink: 0;
        }

        .notification-title {
            font-weight: 600;
            line-height: 1.2;
            margin-bottom: 3px;
        }

        .notification-message {
            font-size: 0.88rem;
            color: var(--text-muted);
        }

        .notification-actions {
            margin-left: auto;
            display: flex;
            align-items: center;
        }

        .notification-close {
            border: 0;
            background: transparent;
            color: var(--text-muted);
            padding: 2px 6px;
            border-radius: 8px;
        }

        .notification-close:hover {
            background: var(--dropdown-hover);
            color: var(--text-main);
        }

        .notification-empty {
            padding: 20px 16px;
            text-align: center;
            color: var(--text-muted);
        }

        .dropdown-item {
            color: var(--text-main);
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            background: var(--dropdown-hover);
            color: var(--text-main);
        }

        body.dark-mode .text-dark {
            color: var(--text-main) !important;
        }

        canvas {
            max-width: 100%;
        }
    @media (prefers-reduced-motion: no-preference) {
            @keyframes enterPanel {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            #main-content .card { animation: enterPanel .38s ease-out backwards; }
            #main-content .row > :nth-child(2) .card { animation-delay: 55ms; }
            #main-content .row > :nth-child(3) .card { animation-delay: 110ms; }
            #main-content .row > :nth-child(n+4) .card { animation-delay: 165ms; }
        }
        @media (prefers-reduced-motion: reduce) {
            body, #main-content *, .navbar * { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand ajax-link" href="?view=dashboard" data-page="dashboard">Dhaka Stock Market Analysis</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'dashboard' ? 'active' : '' ?> ajax-link" href="?view=dashboard" data-page="dashboard">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'stocks' ? 'active' : '' ?> ajax-link" href="?view=stocks" data-page="stocks">Stocks</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'watchlist' ? 'active' : '' ?> ajax-link" href="?view=watchlist" data-page="watchlist">Watchlist</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'portfolio' ? 'active' : '' ?> ajax-link" href="?view=portfolio" data-page="portfolio">Portfolio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'orders' ? 'active' : '' ?> ajax-link" href="?view=orders" data-page="orders">Orders</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $view == 'prediction' ? 'active' : '' ?> ajax-link" href="?view=prediction" data-page="prediction">Prediction</a>
                </li>
            </ul>

            <div class="d-flex align-items-center ms-lg-3 gap-3 navbar-icons">
                <button class="btn btn-link p-0 fs-5 icon-btn" id="themeToggle" title="Toggle Theme" type="button">
                    <i class="bi bi-moon-fill" id="themeIcon"></i>
                </button>

                <div class="dropdown">
                    <a href="#" class="nav-icon-link position-relative fs-5" id="notificationToggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell-fill"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationBadge"><?= count($notifications) ?></span>
                    </a>

                    <div class="dropdown-menu dropdown-menu-end shadow notification-menu">
                        <div class="notification-header d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">Notifications</div>
                                <small class="text-secondary">Your recent updates</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="markAllReadBtn">Mark all as read</button>
                        </div>

                        <div class="notification-list" id="notificationList">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item unread"
                                     data-id="<?= htmlspecialchars($notification['id']) ?>"
                                     data-page="<?= htmlspecialchars($notification['page']) ?>"
                                     data-url="<?= htmlspecialchars($notification['url']) ?>">
                                    <div class="notification-dot"></div>

                                    <div class="flex-grow-1 notification-open" role="button" tabindex="0">
                                        <div class="notification-title"><?= htmlspecialchars($notification['title']) ?></div>
                                        <div class="notification-message"><?= htmlspecialchars($notification['message']) ?></div>
                                    </div>

                                    <div class="notification-actions">
                                        <button type="button" class="notification-close" aria-label="Dismiss notification">&times;</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="notification-empty d-none" id="notificationEmpty">
                            No notifications left.
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <a href="#" class="nav-icon-link fs-4" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                        <li><a class="dropdown-item" href="settings.php">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<div id="main-content">
    <?= $pageContent ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const THEME_KEY = 'dsm-dashboard-theme';
const NOTIFICATION_STATE_KEY = 'dsm-dashboard-notifications';

function getStoredTheme() {
    return localStorage.getItem(THEME_KEY) || 'light';
}

function setTheme(theme) {
    const body = document.body;
    const themeIcon = document.getElementById('themeIcon');

    if (theme === 'dark') {
        body.classList.add('dark-mode');
        if (themeIcon) {
            themeIcon.className = 'bi bi-sun-fill';
        }
    } else {
        body.classList.remove('dark-mode');
        if (themeIcon) {
            themeIcon.className = 'bi bi-moon-fill';
        }
    }

    localStorage.setItem(THEME_KEY, theme);
    initCharts();
}

function toggleTheme() {
    const currentTheme = document.body.classList.contains('dark-mode') ? 'dark' : 'light';
    setTheme(currentTheme === 'dark' ? 'light' : 'dark');
}

function initializeTheme() {
    setTheme(getStoredTheme());
}

function getDefaultNotifications() {
    return [
        {
            id: 'stock-alert',
            title: 'New stock alert',
            message: 'A new stock movement alert is available.',
            page: 'stocks',
            url: '?view=stocks',
            read: false
        },
        {
            id: 'portfolio-updated',
            title: 'Portfolio updated',
            message: 'Your portfolio summary has been refreshed.',
            page: 'portfolio',
            url: '?view=portfolio',
            read: false
        },
        {
            id: 'order-completed',
            title: 'Order completed',
            message: 'One of your recent orders has been completed.',
            page: 'orders',
            url: '?view=orders',
            read: false
        }
    ];
}

function loadNotificationState() {
    try {
        const saved = JSON.parse(localStorage.getItem(NOTIFICATION_STATE_KEY));
        if (Array.isArray(saved)) {
            return saved;
        }
    } catch (error) {
        console.warn('Could not parse notification state:', error);
    }
    return getDefaultNotifications();
}

function saveNotificationState(notifications) {
    localStorage.setItem(NOTIFICATION_STATE_KEY, JSON.stringify(notifications));
}

function renderNotifications() {
    const list = document.getElementById('notificationList');
    const empty = document.getElementById('notificationEmpty');
    const badge = document.getElementById('notificationBadge');

    if (!list || !empty || !badge) return;

    const notifications = loadNotificationState();
    list.innerHTML = '';

    if (notifications.length === 0) {
        empty.classList.remove('d-none');
        badge.classList.add('d-none');
        return;
    }

    empty.classList.add('d-none');

    const unreadCount = notifications.filter(item => !item.read).length;
    if (unreadCount > 0) {
        badge.textContent = unreadCount;
        badge.classList.remove('d-none');
    } else {
        badge.classList.add('d-none');
    }

    notifications.forEach(notification => {
        const item = document.createElement('div');
        item.className = `notification-item ${notification.read ? '' : 'unread'}`;
        item.dataset.id = notification.id;
        item.dataset.page = notification.page;
        item.dataset.url = notification.url;

        item.innerHTML = `
            <div class="notification-dot"></div>
            <div class="flex-grow-1 notification-open" role="button" tabindex="0">
                <div class="notification-title">${escapeHtml(notification.title)}</div>
                <div class="notification-message">${escapeHtml(notification.message)}</div>
            </div>
            <div class="notification-actions">
                <button type="button" class="notification-close" aria-label="Dismiss notification">&times;</button>
            </div>
        `;

        list.appendChild(item);
    });
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
}

function markNotificationAsRead(id) {
    const notifications = loadNotificationState().map(item => {
        if (item.id === id) {
            item.read = true;
        }
        return item;
    });
    saveNotificationState(notifications);
    renderNotifications();
}

function dismissNotification(id) {
    const notifications = loadNotificationState().filter(item => item.id !== id);
    saveNotificationState(notifications);
    renderNotifications();
}

function markAllNotificationsRead() {
    const notifications = loadNotificationState().map(item => ({
        ...item,
        read: true
    }));
    saveNotificationState(notifications);
    renderNotifications();
}

function bindNotificationEvents() {
    renderNotifications();

    const list = document.getElementById('notificationList');
    const markAllReadBtn = document.getElementById('markAllReadBtn');

    if (markAllReadBtn) {
        markAllReadBtn.onclick = function() {
            markAllNotificationsRead();
        };
    }

    if (!list) return;

    list.onclick = function(event) {
        const closeBtn = event.target.closest('.notification-close');
        if (closeBtn) {
            const item = closeBtn.closest('.notification-item');
            if (item) {
                dismissNotification(item.dataset.id);
            }
            event.stopPropagation();
            return;
        }

        const openArea = event.target.closest('.notification-open');
        if (openArea) {
            const item = openArea.closest('.notification-item');
            if (item) {
                markNotificationAsRead(item.dataset.id);
                loadPage(item.dataset.url, item.dataset.page, true);

                const toggle = document.getElementById('notificationToggle');
                if (toggle) {
                    const dropdown = bootstrap.Dropdown.getOrCreateInstance(toggle);
                    dropdown.hide();
                }
            }
        }
    };

    list.onkeydown = function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            const openArea = event.target.closest('.notification-open');
            if (openArea) {
                event.preventDefault();
                openArea.click();
            }
        }
    };
}

function getChartColors() {
    const isDark = document.body.classList.contains('dark-mode');

    return {
        textColor: isDark ? '#dbe7f5' : '#1f2937',
        gridColor: isDark ? 'rgba(148, 163, 184, 0.15)' : 'rgba(15, 23, 42, 0.08)',
        gainersBg: isDark ? 'rgba(34, 197, 94, 0.72)' : 'rgba(25, 135, 84, 0.75)',
        volumeBg: isDark ? 'rgba(96, 165, 250, 0.78)' : 'rgba(13, 110, 253, 0.75)',
        breadthColors: isDark
            ? ['rgba(34, 197, 94, 0.85)', 'rgba(248, 113, 113, 0.85)', 'rgba(148, 163, 184, 0.85)']
            : ['rgba(25, 135, 84, 0.8)', 'rgba(220, 53, 69, 0.8)', 'rgba(108, 117, 125, 0.8)']
    };
}

function setActiveNav(page) {
    document.querySelectorAll('.nav-link.ajax-link').forEach(link => {
        link.classList.remove('active');
        if (link.dataset.page === page) {
            link.classList.add('active');
        }
    });
}

function initCharts() {
    if (typeof Chart === 'undefined') return;

    const gainersCanvas = document.getElementById('gainersChart');
    const volumeCanvas = document.getElementById('volumeChart');
    const breadthCanvas = document.getElementById('breadthChart');

    if (!gainersCanvas || !volumeCanvas || !breadthCanvas) return;

    const oldGainers = Chart.getChart('gainersChart');
    if (oldGainers) oldGainers.destroy();

    const oldVolume = Chart.getChart('volumeChart');
    if (oldVolume) oldVolume.destroy();

    const oldBreadth = Chart.getChart('breadthChart');
    if (oldBreadth) oldBreadth.destroy();

    const gainerLabels = JSON.parse(gainersCanvas.dataset.labels || '[]');
    const gainerValues = JSON.parse(gainersCanvas.dataset.values || '[]');
    const volumeLabels = JSON.parse(volumeCanvas.dataset.labels || '[]');
    const volumeValues = JSON.parse(volumeCanvas.dataset.values || '[]');

    const positiveCount = parseInt(breadthCanvas.dataset.positive || '0', 10);
    const negativeCount = parseInt(breadthCanvas.dataset.negative || '0', 10);
    const unchangedCount = parseInt(breadthCanvas.dataset.unchanged || '0', 10);

    const colors = getChartColors();

    new Chart(gainersCanvas, {
        type: 'bar',
        data: {
            labels: gainerLabels,
            datasets: [{
                label: 'Price Change',
                data: gainerValues,
                backgroundColor: colors.gainersBg,
                borderRadius: 8
            }]
        },
        options: {
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches
                ? false : { duration: 720, easing: 'easeOutQuart' },
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    titleColor: colors.textColor,
                    bodyColor: colors.textColor
                }
            },
            scales: {
                x: {
                    ticks: { color: colors.textColor },
                    grid: { color: colors.gridColor }
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: colors.textColor },
                    grid: { color: colors.gridColor }
                }
            }
        }
    });

    new Chart(volumeCanvas, {
        type: 'bar',
        data: {
            labels: volumeLabels,
            datasets: [{
                label: 'Volume',
                data: volumeValues,
                backgroundColor: colors.volumeBg,
                borderRadius: 8
            }]
        },
        options: {
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches
                ? false : { duration: 720, easing: 'easeOutQuart' },
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    titleColor: colors.textColor,
                    bodyColor: colors.textColor
                }
            },
            scales: {
                x: {
                    ticks: { color: colors.textColor },
                    grid: { color: colors.gridColor }
                },
                y: {
                    ticks: { color: colors.textColor },
                    grid: { color: colors.gridColor }
                }
            }
        }
    });

    new Chart(breadthCanvas, {
        type: 'doughnut',
        data: {
            labels: ['Positive', 'Negative', 'Unchanged'],
            datasets: [{
                data: [positiveCount, negativeCount, unchangedCount],
                backgroundColor: colors.breadthColors,
                borderWidth: 1
            }]
        },
        options: {
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches
                ? false : { duration: 720, easing: 'easeOutQuart' },
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: colors.textColor
                    }
                },
                tooltip: {
                    titleColor: colors.textColor,
                    bodyColor: colors.textColor
                }
            }
        }
    });
}

function disposeCharts() {
    if (typeof Chart === 'undefined') return;
    document.querySelectorAll('#main-content canvas').forEach(canvas => Chart.getChart(canvas)?.destroy());
}

function loadPage(url, pageName, pushState = true) {
    const ajaxUrl = url + (url.includes('?') ? '&ajax=1' : '?ajax=1');

    fetch(ajaxUrl)
        .then(response => response.text())
        .then(html => {
            disposeCharts();
            document.getElementById('main-content').innerHTML = html;
            setActiveNav(pageName);
            initCharts();

            if (pushState) {
                history.pushState({ url, page: pageName }, '', url);
            }

            bindAjaxLinks();
            bindAjaxForms();
            bindNotificationEvents();
        })
        .catch(error => {
            console.error('Error loading page:', error);
        });
}

function bindAjaxLinks() {
    document.querySelectorAll('.ajax-link').forEach(link => {
        link.onclick = function(e) {
            e.preventDefault();
            const url = this.getAttribute('href');
            const page = this.dataset.page || 'dashboard';
            loadPage(url, page, true);
        };
    });
}

function bindAjaxForms() {
    document.querySelectorAll('.ajax-form').forEach(form => {
        form.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const params = new URLSearchParams(formData);
            const url = '?' + params.toString();
            const page = formData.get('view') || this.dataset.page || 'dashboard';
            loadPage(url, page, true);
        };
    });
}

window.addEventListener('popstate', function(event) {
    if (event.state) {
        loadPage(event.state.url, event.state.page, false);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    initializeTheme();

    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }

    bindAjaxLinks();
    bindAjaxForms();
    bindNotificationEvents();
});
</script>

</body>
</html>