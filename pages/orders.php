<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

$search = trim($_GET['search'] ?? '');
$filter = strtolower(trim($_GET['filter'] ?? 'all'));
if (!in_array($filter, ['all', 'buy', 'sell'], true)) {
    $filter = 'all';
}

$demoEmail = 'rktanim890@gmail.com';
$user_id = 0;

$userCheckSql = "SELECT id FROM users WHERE email = '" . mysqli_real_escape_string($conn, $demoEmail) . "' LIMIT 1";
$userCheckResult = mysqli_query($conn, $userCheckSql);
if ($userCheckResult && mysqli_num_rows($userCheckResult) > 0) {
    $userRow = mysqli_fetch_assoc($userCheckResult);
    $user_id = (int)$userRow['id'];
}

function formatMoney($amount)
{
    return '৳ ' . number_format((float)$amount, 2);
}

function formatOrderType($type)
{
    $type = strtolower(trim((string)$type));
    return $type === 'sell' ? 'Sell' : 'Buy';
}

function formatOrderStatus($status)
{
    $status = strtolower(trim((string)$status));
    if ($status === 'completed') return 'Completed';
    if ($status === 'pending') return 'Pending';
    if ($status === 'cancelled') return 'Cancelled';
    return ucfirst($status ?: 'Pending');
}

function formatOrderDate($dateStr)
{
    if (!$dateStr) return '-';
    $ts = strtotime($dateStr);
    return $ts ? date('M j, Y', $ts) : $dateStr;
}

$orders = [];
$useDatabaseOrders = false;

/*
|--------------------------------------------------------------------------
| Check if orders table exists
|--------------------------------------------------------------------------
*/
$tableExists = false;
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
if ($tableCheck && mysqli_num_rows($tableCheck) > 0) {
    $tableExists = true;
}

/*
|--------------------------------------------------------------------------
| Load real orders if table exists
|--------------------------------------------------------------------------
*/
if ($tableExists) {
    $dbOrdersSql = "
        SELECT *
        FROM orders
        " . ($user_id > 0 ? "WHERE user_id = $user_id" : "") . "
        ORDER BY id DESC
    ";

    $dbOrdersResult = mysqli_query($conn, $dbOrdersSql);
    if ($dbOrdersResult && mysqli_num_rows($dbOrdersResult) > 0) {
        $useDatabaseOrders = true;

        while ($row = mysqli_fetch_assoc($dbOrdersResult)) {
            $type = formatOrderType($row['order_type'] ?? ($row['type'] ?? 'buy'));
            $qty = (int)($row['quantity'] ?? 0);
            $price = (float)($row['price'] ?? $row['order_price'] ?? 0);
            $total = (float)($row['total_amount'] ?? ($qty * $price));

            $orders[] = [
                'order_id' => $row['order_id'] ?? ('ORD-' . str_pad((string)($row['id'] ?? 0), 4, '0', STR_PAD_LEFT)),
                'stock_code' => $row['trading_code'] ?? $row['stock_code'] ?? '-',
                'type' => $type,
                'quantity' => $qty,
                'price' => $price,
                'total' => $total,
                'status' => formatOrderStatus($row['status'] ?? 'pending'),
                'date' => formatOrderDate($row['created_at'] ?? $row['order_date'] ?? null),
            ];
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fallback demo orders if DB empty / no table
|--------------------------------------------------------------------------
*/
if (!$useDatabaseOrders) {
    $latestDate = null;
    $latestDateRes = mysqli_query($conn, "SELECT MAX(price_date) AS latest_date FROM stock_prices");
    if ($latestDateRes && $r = mysqli_fetch_assoc($latestDateRes)) {
        $latestDate = $r['latest_date'] ?? null;
    }

    $stocksForDemo = [];
    if ($latestDate) {
        $demoStockSql = "
            SELECT trading_code, ltp
            FROM stock_prices
            WHERE price_date = '" . mysqli_real_escape_string($conn, $latestDate) . "'
              AND ltp IS NOT NULL
              AND ltp > 0
            ORDER BY volume DESC, trading_code ASC
            LIMIT 6
        ";
        $demoStockRes = mysqli_query($conn, $demoStockSql);
        if ($demoStockRes) {
            while ($row = mysqli_fetch_assoc($demoStockRes)) {
                $stocksForDemo[] = $row;
            }
        }
    }

    if (empty($stocksForDemo)) {
        $stocksForDemo = [
            ['trading_code' => 'ACI', 'ltp' => 198.30],
            ['trading_code' => 'ALIF', 'ltp' => 5.10],
            ['trading_code' => 'ACMEPL', 'ltp' => 21.00],
            ['trading_code' => 'ABBANK', 'ltp' => 5.90],
            ['trading_code' => 'AAMRANET', 'ltp' => 17.10],
            ['trading_code' => 'AMBEEPHA', 'ltp' => 786.50],
        ];
    }

    $demoQuantities = [40, 100, 50, 25, 10, 35];
    $demoTypes = ['Buy', 'Buy', 'Buy', 'Sell', 'Buy', 'Sell'];
    $demoStatuses = ['Pending', 'Pending', 'Completed', 'Completed', 'Completed', 'Completed'];

    foreach ($stocksForDemo as $i => $stock) {
        $qty = $demoQuantities[$i] ?? 20;
        $type = $demoTypes[$i] ?? 'Buy';
        $status = $demoStatuses[$i] ?? 'Completed';
        $price = (float)$stock['ltp'];

        if ($type === 'Buy') {
            $price = round($price * 0.97, 2);
        } else {
            $price = round($price * 1.01, 2);
        }

        $orders[] = [
            'order_id' => 'ORD-' . str_pad((string)(1001 + $i), 4, '0', STR_PAD_LEFT),
            'stock_code' => $stock['trading_code'],
            'type' => $type,
            'quantity' => $qty,
            'price' => $price,
            'total' => $qty * $price,
            'status' => $status,
            'date' => date('M j, Y', strtotime('-' . $i . ' days')),
        ];
    }
}

/*
|--------------------------------------------------------------------------
| Search + filter
|--------------------------------------------------------------------------
*/
$filteredOrders = array_values(array_filter($orders, function ($order) use ($search, $filter) {
    $matchesFilter = $filter === 'all' || strtolower($order['type']) === $filter;

    if ($search === '') {
        return $matchesFilter;
    }

    $q = strtolower($search);
    $matchesSearch =
        strpos(strtolower($order['order_id']), $q) !== false ||
        strpos(strtolower($order['stock_code']), $q) !== false;

    return $matchesFilter && $matchesSearch;
}));
?>

<style>
    .orders-page .page-title {
        font-size: 2.3rem;
        font-weight: 800;
        color: #1d2a3a;
        letter-spacing: -0.6px;
    }

    .orders-page .page-subtitle {
        color: #667085;
        font-size: 1rem;
    }

    .orders-page .card-custom {
        border: none;
        border-radius: 24px;
        box-shadow: 0 10px 28px rgba(16, 24, 40, 0.08);
        background: #fff;
    }

    .orders-page .toolbar-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: center;
        justify-content: space-between;
    }

    .orders-page .search-form {
        flex: 1 1 520px;
    }

    .orders-page .search-box {
        position: relative;
    }

    .orders-page .search-box i {
        position: absolute;
        left: 18px;
        top: 50%;
        transform: translateY(-50%);
        color: #98a2b3;
        font-size: 1.1rem;
    }

    .orders-page .search-box input {
        width: 100%;
        height: 54px;
        border: 1px solid #d0d5dd;
        border-radius: 16px;
        padding: 0 18px 0 46px;
        font-size: 1rem;
        outline: none;
        background: #fff;
    }

    .orders-page .filter-group {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .orders-page .filter-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 92px;
        height: 54px;
        border-radius: 16px;
        text-decoration: none;
        font-weight: 700;
        color: #475467;
        background: #f2f4f7;
        border: 1px solid transparent;
        transition: all 0.2s ease;
        padding: 0 18px;
    }

    .orders-page .filter-btn.active {
        background: #2563eb;
        color: #fff;
    }

    .orders-page .orders-table {
        width: 100%;
        border-collapse: collapse;
    }

    .orders-page .orders-table thead th {
        background: #f8fafc;
        color: #475467;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 16px 18px;
        border-bottom: 1px solid #eaecf0;
        white-space: nowrap;
    }

    .orders-page .orders-table tbody td {
        padding: 18px;
        border-bottom: 1px solid #eaecf0;
        font-size: 1rem;
        color: #344054;
        vertical-align: middle;
    }

    .orders-page .orders-table tbody tr:hover {
        background: #f8fbff;
    }

    .orders-page .order-id {
        color: #475467;
    }

    .orders-page .stock-code {
        font-weight: 800;
        color: #111827;
        font-size: 1.05rem;
    }

    .orders-page .type-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 66px;
        height: 32px;
        border-radius: 12px;
        font-size: 0.98rem;
        font-weight: 700;
        padding: 0 14px;
    }

    .orders-page .type-buy {
        background: #eef5ff;
        color: #2563eb;
        border: 1px solid #bfd6ff;
    }

    .orders-page .type-sell {
        background: #fff1f3;
        color: #e11d48;
        border: 1px solid #fecdd3;
    }

    .orders-page .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 96px;
        height: 32px;
        border-radius: 12px;
        font-size: 0.96rem;
        font-weight: 700;
        padding: 0 14px;
    }

    .orders-page .status-completed {
        background: #e8f7ef;
        color: #0f8a5f;
        border: 1px solid #a7f3d0;
    }

    .orders-page .status-pending {
        background: #fff8e6;
        color: #b7791f;
        border: 1px solid #f6d365;
    }

    .orders-page .status-cancelled {
        background: #fdecef;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .orders-page .empty-box {
        text-align: center;
        color: #667085;
        padding: 42px 20px;
    }

    .orders-page .table-wrap {
        overflow-x: auto;
    }
</style>

<div class="container py-4 py-md-5 orders-page">
    <div class="mb-4">
        <h1 class="page-title mb-2">Order History</h1>
        <div class="page-subtitle">View all your buy and sell transactions</div>
    </div>

    <div class="card card-custom">
        <div class="card-body p-4">
            <div class="toolbar-wrap mb-4">
                <form method="GET" class="search-form ajax-form" data-page="orders">
                    <input type="hidden" name="view" value="orders">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search by order ID or stock code..."
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                </form>

                <div class="filter-group">
                    <a class="filter-btn ajax-link <?= $filter === 'all' ? 'active' : '' ?>"
                       href="?view=orders&filter=all<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="orders">
                        <i class="bi bi-funnel me-2"></i>All Orders
                    </a>

                    <a class="filter-btn ajax-link <?= $filter === 'buy' ? 'active' : '' ?>"
                       href="?view=orders&filter=buy<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="orders">Buy</a>

                    <a class="filter-btn ajax-link <?= $filter === 'sell' ? 'active' : '' ?>"
                       href="?view=orders&filter=sell<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                       data-page="orders">Sell</a>
                </div>
            </div>

            <div class="table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Stock Code</th>
                            <th>Type</th>
                            <th class="text-end">Quantity</th>
                            <th class="text-end">Price</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($filteredOrders)): ?>
                            <?php foreach ($filteredOrders as $order): ?>
                                <tr>
                                    <td class="order-id"><?= htmlspecialchars($order['order_id']) ?></td>
                                    <td class="stock-code"><?= htmlspecialchars($order['stock_code']) ?></td>
                                    <td>
                                        <span class="type-badge <?= strtolower($order['type']) === 'sell' ? 'type-sell' : 'type-buy' ?>">
                                            <?= htmlspecialchars($order['type']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end"><?= number_format((int)$order['quantity']) ?></td>
                                    <td class="text-end"><?= formatMoney($order['price']) ?></td>
                                    <td class="text-end fw-bold text-dark"><?= formatMoney($order['total']) ?></td>
                                    <td>
                                        <?php
                                        $statusClass = 'status-pending';
                                        if (strtolower($order['status']) === 'completed') $statusClass = 'status-completed';
                                        if (strtolower($order['status']) === 'cancelled') $statusClass = 'status-cancelled';
                                        ?>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= htmlspecialchars($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($order['date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-box">No order history found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>