<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once '../config/db.php';
}

$selectedCode = isset($_GET['code']) ? trim($_GET['code']) : 'BEXIMCO';
$apiUrl = "http://127.0.0.1:5000/predict?code=" . urlencode($selectedCode);

$predictionData = null;
$error = null;
$rawResponse = null;

// API Call
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$response = curl_exec($ch);
$rawResponse = $response;

if (curl_errno($ch)) {
    $error = "API Connection Error: " . curl_error($ch);
} else {
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $predictionData = json_decode($response, true);

    if ($httpCode !== 200) {
        if (is_array($predictionData) && isset($predictionData['error'])) {
            $error = $predictionData['error'];
        } else {
            $error = "API returned HTTP code: " . $httpCode;
        }
    } elseif ($predictionData === null) {
        $error = "Invalid JSON response from API";
    }
}   

// Stock list
$stocks = [];
$sqlStocks = "SELECT trading_code FROM stocks ORDER BY trading_code ASC";
$resultStocks = mysqli_query($conn, $sqlStocks);

if ($resultStocks) {
    while ($row = mysqli_fetch_assoc($resultStocks)) {
        $stocks[] = $row['trading_code'];
    }
}

// Value prep
$latestActual = $predictionData['latest_actual_price'] ?? 0;
$predictedPrice = $predictionData['predicted_price'] ?? 0;
$predictedChange = $predictionData['predicted_change'] ?? 0;
$predictedChangePct = $predictionData['predicted_change_pct'] ?? 0;
$trend = $predictionData['trend_direction'] ?? 'N/A';
$modelName = $predictionData['model_name'] ?? 'XGBoost';
$latestDate = $predictionData['latest_date'] ?? '-';
$predictedNextDate = $predictionData['predicted_next_date'] ?? '-';
$generatedAt = date('Y-m-d h:i A');

$changeClass = ($predictedChange > 0) ? 'text-success' : (($predictedChange < 0) ? 'text-danger' : 'text-secondary');
$trendBadge = 'bg-secondary';
if ($trend === 'UP') $trendBadge = 'bg-success';
if ($trend === 'DOWN') $trendBadge = 'bg-danger';
if ($trend === 'NEUTRAL') $trendBadge = 'bg-warning text-dark';
?>

<style>
    .prediction-page .page-title{
        font-size: 2.3rem;
        font-weight: 700;
        color: #1d2a3a;
    }
    .prediction-page .card-custom{
        border: none;
        border-radius: 18px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    }
    .prediction-page .metric-card{
        border-radius: 16px;
        padding: 20px;
        color: #fff;
        height: 100%;
    }
    .prediction-page .metric-label{
        font-size: 0.95rem;
        opacity: 0.9;
    }
    .prediction-page .metric-value{
        font-size: 1.8rem;
        font-weight: 700;
        margin-top: 8px;
    }
    .prediction-page .gradient-1{ background: linear-gradient(135deg, #0d6efd, #3d8bfd); }
    .prediction-page .gradient-2{ background: linear-gradient(135deg, #198754, #33c481); }
    .prediction-page .gradient-3{ background: linear-gradient(135deg, #dc3545, #ff6b7a); }
    .prediction-page .gradient-4{ background: linear-gradient(135deg, #6f42c1, #9b6bff); }
    .prediction-page .section-title{
        font-size: 1.25rem;
        font-weight: 700;
        color: #1d2a3a;
    }
    .prediction-page .summary-item{
        display: flex;
        justify-content: space-between;
        border-bottom: 1px solid #eef1f5;
        padding: 12px 0;
    }
    .prediction-page .summary-item:last-child{
        border-bottom: none;
    }
    .prediction-page .form-select,
    .prediction-page .btn{
        height: 50px;
        border-radius: 12px;
    }
    .prediction-page .notes-box{
        background: #f8fafc;
        border-radius: 14px;
        padding: 16px;
    }
    .prediction-page .small-muted{
        color: #6c757d;
        font-size: 0.92rem;
    }
    .prediction-page pre.debug-box{
        background: #111827;
        color: #f9fafb;
        padding: 16px;
        border-radius: 12px;
        white-space: pre-wrap;
        word-break: break-word;
    }
</style>

<div class="container py-5 prediction-page">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="page-title mb-1">Stock Prediction</h1>
            <p class="text-muted mb-0">Analytical prediction dashboard for next closing price</p>
        </div>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body p-4">
            <form method="GET" class="row g-3 align-items-end ajax-form" data-page="prediction">
                <input type="hidden" name="view" value="prediction">

                <div class="col-lg-8">
                    <label for="code" class="form-label fw-semibold">Choose Stock</label>
                    <select name="code" id="code" class="form-select">
                        <?php foreach ($stocks as $code): ?>
                            <option value="<?= htmlspecialchars($code) ?>" <?= ($code === $selectedCode) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($code) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-4">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Predict Now</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <strong>Prediction failed:</strong> <?= htmlspecialchars($error) ?>
        </div>

        <?php if ($rawResponse): ?>
            <div class="card card-custom mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-3">Raw API Response</h5>
                    <pre class="debug-box"><?= htmlspecialchars($rawResponse) ?></pre>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($predictionData && !isset($predictionData['error'])): ?>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="metric-card gradient-1">
                    <div class="metric-label">Selected Stock</div>
                    <div class="metric-value"><?= htmlspecialchars($selectedCode) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card gradient-2">
                    <div class="metric-label">Latest Actual Price</div>
                    <div class="metric-value"><?= number_format((float)$latestActual, 2) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card gradient-4">
                    <div class="metric-label">Predicted Next Price</div>
                    <div class="metric-value"><?= number_format((float)$predictedPrice, 2) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card gradient-3">
                    <div class="metric-label">Predicted Change</div>
                    <div class="metric-value"><?= number_format((float)$predictedChange, 2) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card card-custom h-100">
                    <div class="card-body p-4">
                        <h3 class="section-title mb-3"><?= htmlspecialchars($selectedCode) ?> Prediction Summary</h3>

                        <div class="summary-item">
                            <span class="fw-semibold">Latest Market Date</span>
                            <span><?= htmlspecialchars($latestDate) ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Predicted Next Date</span>
                            <span><?= htmlspecialchars($predictedNextDate) ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Latest Actual Price</span>
                            <span><?= number_format((float)$latestActual, 2) ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Predicted Next Price</span>
                            <span><?= number_format((float)$predictedPrice, 2) ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Predicted Change</span>
                            <span class="<?= $changeClass ?> fw-bold">
                                <?= number_format((float)$predictedChange, 2) ?>
                            </span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Predicted Change %</span>
                            <span class="<?= $changeClass ?> fw-bold">
                                <?= number_format((float)$predictedChangePct, 2) ?>%
                            </span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Model Used</span>
                            <span><?= htmlspecialchars($modelName) ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="fw-semibold">Generated Time</span>
                            <span><?= $generatedAt ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-custom h-100">
                    <div class="card-body p-4">
                        <h3 class="section-title mb-3">Trend Direction</h3>

                        <span class="badge <?= $trendBadge ?> fs-6 px-4 py-2 mb-3">
                            <?= htmlspecialchars($trend) ?>
                        </span>

                        <div class="notes-box mt-3">
                            <h6 class="fw-bold mb-2">Model Notes</h6>
                            <p class="small-muted mb-2">
                                Prediction generated using XGBoost regression with historical stock data and technical indicators.
                            </p>
                            <p class="small-muted mb-2">
                                Features include OHLCV values, SMA, EMA, RSI, MACD, lag features, and volume change.
                            </p>
                            <p class="small-muted mb-0">
                                This output is for analysis and simulation purposes only.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="alert alert-info">No prediction data found.</div>
    <?php endif; ?>
</div>