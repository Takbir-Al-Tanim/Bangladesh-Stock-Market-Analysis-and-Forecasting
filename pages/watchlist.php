<?php
require_once '../config/db.php';

$user_id = 1; // demo/static user

$success = '';
$error = '';

// =========================
// ADD STOCK TO WATCHLIST
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_watchlist'])) {
    $stock_id = (int) $_POST['stock_id'];

    $stockQuery = "SELECT id, trading_code FROM stocks WHERE id = $stock_id LIMIT 1";
    $stockResult = mysqli_query($conn, $stockQuery);
    $stock = mysqli_fetch_assoc($stockResult);

    if ($stock) {
        $trading_code = mysqli_real_escape_string($conn, $stock['trading_code']);

        $checkQuery = "SELECT id FROM watchlist WHERE user_id = $user_id AND stock_id = $stock_id LIMIT 1";
        $checkResult = mysqli_query($conn, $checkQuery);

        if (mysqli_num_rows($checkResult) > 0) {
            $error = "This stock is already in your watchlist.";
        } else {
            $insertQuery = "
                INSERT INTO watchlist (user_id, stock_id, trading_code)
                VALUES ($user_id, $stock_id, '$trading_code')
            ";

            if (mysqli_query($conn, $insertQuery)) {
                $success = "Stock added to watchlist successfully.";
            } else {
                $error = "Failed to add stock.";
            }
        }
    } else {
        $error = "Invalid stock selected.";
    }
}

// =========================
// REMOVE STOCK
// =========================
if (isset($_GET['remove'])) {
    $remove_id = (int) $_GET['remove'];

    $deleteQuery = "DELETE FROM watchlist WHERE id = $remove_id AND user_id = $user_id";
    if (mysqli_query($conn, $deleteQuery)) {
        $success = "Stock removed from watchlist.";
    } else {
        $error = "Failed to remove stock.";
    }
}

// =========================
// STOCK DROPDOWN DATA
// =========================
$stocks = [];
$stocksQuery = "SELECT id, trading_code FROM stocks ORDER BY trading_code ASC";
$stocksResult = mysqli_query($conn, $stocksQuery);

while ($row = mysqli_fetch_assoc($stocksResult)) {
    $stocks[] = $row;
}

// =========================
// WATCHLIST DATA WITH LATEST PRICE
// =========================
$watchlist = [];

$watchlistQuery = "
    SELECT 
        w.id AS watchlist_id,
        w.trading_code,
        s.id AS stock_id,
        sp.ltp,
        sp.high_price,
        sp.low_price,
        sp.close_price,
        sp.price_change,
        sp.volume,
        sp.price_date
    FROM watchlist w
    LEFT JOIN stocks s ON w.stock_id = s.id
    LEFT JOIN stock_prices sp 
        ON sp.trading_code = w.trading_code
    WHERE w.user_id = $user_id
    ORDER BY w.created_at DESC
";

$watchlistResult = mysqli_query($conn, $watchlistQuery);

while ($row = mysqli_fetch_assoc($watchlistResult)) {
    $watchlist[] = $row;
}

// =========================
// SUMMARY
// =========================
$total_watchlisted = count($watchlist);
$positive_count = 0;
$negative_count = 0;

foreach ($watchlist as $item) {
    if ((float)$item['price_change'] > 0) $positive_count++;
    if ((float)$item['price_change'] < 0) $negative_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watchlist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{
            background: #f4f7fb;
            font-family: Arial, sans-serif;
        }
        .page-title{
            font-size: 2.2rem;
            font-weight: 700;
            color: #1d2a3a;
        }
        .card-custom{
            border: none;
            border-radius: 18px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }
        .summary-card{
            border-radius: 18px;
            color: #fff;
            padding: 24px;
        }
        .gradient-1{ background: linear-gradient(135deg, #0d6efd, #4a90ff); }
        .gradient-2{ background: linear-gradient(135deg, #198754, #3bc37a); }
        .gradient-3{ background: linear-gradient(135deg, #dc3545, #ff6b7a); }
        .summary-label{
            font-size: 0.95rem;
            opacity: 0.9;
        }
        .summary-value{
            font-size: 2rem;
            font-weight: 700;
            margin-top: 8px;
        }
        .table thead th{
            background: #0d6efd;
            color: #fff;
            border: none;
        }
        .badge-up{
            background: #d1f7df;
            color: #198754;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 600;
        }
        .badge-down{
            background: #fde2e5;
            color: #dc3545;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 600;
        }
        .badge-neutral{
            background: #e9ecef;
            color: #6c757d;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="mb-4">
        <h1 class="page-title">My Watchlist</h1>
        <p class="text-muted mb-0">Track your favorite stocks with latest market updates.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Add Stock Form -->
    <div class="card card-custom mb-4">
        <div class="card-body p-4">
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label class="form-label fw-semibold">Add Stock to Watchlist</label>
                    <select name="stock_id" class="form-select" required>
                        <option value="">Select Stock</option>
                        <?php foreach ($stocks as $stock): ?>
                            <option value="<?php echo $stock['id']; ?>">
                                <?php echo htmlspecialchars($stock['trading_code']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="add_watchlist" class="btn btn-primary w-100">
                        Add to Watchlist
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="summary-card gradient-1">
                <div class="summary-label">Total Watchlisted Stocks</div>
                <div class="summary-value"><?php echo $total_watchlisted; ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card gradient-2">
                <div class="summary-label">Positive Movers</div>
                <div class="summary-value"><?php echo $positive_count; ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card gradient-3">
                <div class="summary-label">Negative Movers</div>
                <div class="summary-value"><?php echo $negative_count; ?></div>
            </div>
        </div>
    </div>

    <!-- Watchlist Table -->
    <div class="card card-custom">
        <div class="card-body p-4">
            <h4 class="mb-3">Watchlisted Stocks</h4>

            <?php if (count($watchlist) > 0): ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Trading Code</th>
                                <th>LTP</th>
                                <th>Close</th>
                                <th>High</th>
                                <th>Low</th>
                                <th>Change</th>
                                <th>Volume</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($watchlist as $item): ?>
                                <?php
                                    $change = (float)$item['price_change'];
                                    if ($change > 0) {
                                        $badge = '<span class="badge-up">+' . number_format($change, 2) . '</span>';
                                    } elseif ($change < 0) {
                                        $badge = '<span class="badge-down">' . number_format($change, 2) . '</span>';
                                    } else {
                                        $badge = '<span class="badge-neutral">0.00</span>';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <a href="stock_details.php?code=<?php echo urlencode($item['trading_code']); ?>" class="fw-semibold text-decoration-none">
                                            <?php echo htmlspecialchars($item['trading_code']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo number_format((float)$item['ltp'], 2); ?></td>
                                    <td><?php echo number_format((float)$item['close_price'], 2); ?></td>
                                    <td><?php echo number_format((float)$item['high_price'], 2); ?></td>
                                    <td><?php echo number_format((float)$item['low_price'], 2); ?></td>
                                    <td><?php echo $badge; ?></td>
                                    <td><?php echo number_format((float)$item['volume']); ?></td>
                                    <td><?php echo htmlspecialchars($item['price_date']); ?></td>
                                    <td>
                                        <a href="stock_details.php?code=<?php echo urlencode($item['trading_code']); ?>" class="btn btn-sm btn-outline-primary">
                                            Details
                                        </a>
                                        <a href="watchlist.php?remove=<?php echo $item['watchlist_id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Remove this stock from watchlist?')">
                                            Remove
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">
                    No stocks in your watchlist yet.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Optional Alert Placeholder -->
    <div class="card card-custom mt-4">
        <div class="card-body p-4">
            <h5 class="mb-2">Alert Placeholder</h5>
            <p class="text-muted mb-0">
                Future feature: price alerts, movement alerts, and watchlist notifications can be shown here.
            </p>
        </div>
    </div>
</div>

</body>
</html>