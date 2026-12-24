# Bangladesh Stock Market Analysis and Forecasting

Explore historical Dhaka Stock Exchange (DSE) prices, compare the most active stocks in a saved market snapshot, and experiment with an XGBoost model that estimates the next closing price.

![Animated GP closing price and trading volume for 60 sessions from 7 January to 8 April 2025](docs/replay.gif)

**Try the animation first.** Download the project, extract it and open [replay.html](replay.html) in a browser. The replay works offline without PHP, Python or a database. GitHub displays the source when you click an HTML file, so open the downloaded file locally for interactive playback.

[Replay controls](#replay-controls) · [Dashboard setup](#dashboard-setup) · [Forecast API](#forecast-api) · [Dataset](#dataset) · [Project structure](#project-structure) · [Troubleshooting](#troubleshooting)

## Replay controls

Choose **GP**, **BRACBANK**, **SQURPHARMA**, **ROBI** or **BATBC** to explore 60 recorded trading sessions from 7 January through 8 April 2025.

| Control or mark | How to use it |
| --- | --- |
| Pause, Play, Replay | Stop on a session, resume playback or return to the beginning after the last close. |
| Timeline | Drag to a session or focus the slider and use the arrow keys to move one observation at a time. |
| Speed | Select 0.5×, 1× or 2×. |
| Upper line | Follow closing prices in Bangladeshi taka (BDT). The line moves smoothly between recorded closes. |
| Percentage | Compare the displayed close with the first close in the replay. |
| Volume bars | Read the number of shares traded. Teal indicates a flat or higher close than the preceding session and pink indicates a lower close. The first bar sets the baseline. |

The replay starts paused on the final session when reduced motion is enabled. Each symbol has its own vertical scale. Compare percentage changes across symbols rather than the apparent steepness of the lines.

**Example** — GP opens the replay at BDT 326.10 and ends at BDT 320.50, a change of −1.72%. The last day's change in the dashboard is −2.00 BDT because it compares BDT 320.50 with the preceding close of BDT 322.50.

## What the dashboard shows

| View | Main task | Source |
| --- | --- | --- |
| Dashboard | Compare gainers, losers, volume and market breadth. Search by code or switch themes. | Latest date in MySQL, plus a separate historical replay |
| Stocks | Browse prices, daily highs and lows, changes and volume. | MySQL stock prices |
| Watchlist | Add or remove symbols and inspect their latest quotes. | Demo user and stock tables |
| Portfolio | Inspect sample holdings, average entry prices and current valuations. | Seeded demo holdings and stored quotes |
| Orders | Search order history and filter by buy or sell. | Stored orders with a demo fallback |
| Prediction | Select a symbol and compare the model estimate with its latest available price. | Local Flask API |

The simulator uses demo identities and sample records. It does not place brokerage orders. The historical replay is independent of the dashboard search and remains fixed when you refresh the database.

## Dashboard setup

Run the commands below from the extracted directory containing this README. The examples use a macOS or Linux shell. Use a local, isolated development environment.

### 1. Check the prerequisites

- PHP 8.x with MySQLi and cURL
- MySQL 8 and the MySQL command-line client
- A browser with JavaScript enabled and internet access for Bootstrap, Bootstrap Icons and Chart.js
- Python 3.11 as a suggested starting point for forecasting or scraping
- Composer only if you need to restore the bundled PHP dependencies with `composer install`

### 2. Load the starter database

Use a fresh local database instance. The schema creates the database and six tables. The optional second command loads a historical snapshot so the dashboard has data immediately.

```bash
mysql -u root -p < schema.sql
mysql -u root -p < sample.sql
mysql -u root -p -e "SELECT MAX(price_date), COUNT(*) FROM stock_market_simulator.stock_prices;"
```

A fresh sample import should return **2025-04-08** and **419**. The sample uses closing price as a proxy for last traded price (LTP) and calculates change from the previous available close. The source CSV lacks trade count and turnover, so the dashboard displays N/A for those fields. Existing symbol/date pairs are skipped on a repeat import.

### 3. Start the PHP interface

Use a local MySQL account with access to `stock_market_simulator`. Replace the username below with your account. Enter its password at the hidden prompt. Run these environment exports in each terminal that connects to MySQL.

```bash
export DSE_DB_USER="your_mysql_user"
read -rs DSE_DB_PASSWORD
export DSE_DB_PASSWORD
php -S 127.0.0.1:8000
```

Open [the dashboard](http://127.0.0.1:8000/pages/dashboard.php). Search for **GP** and compare the last price with the end of the replay. The dashboard and replay work independently of the forecast API.

### 4. Enable Python features

Open another terminal at the project root, repeat the database environment setup above and run the following commands.

```bash
python3 -m venv .venv
source .venv/bin/activate
python -m pip install -r requirements.txt
python python/app.py
```

The API loads three joblib artifacts at startup. Only load trusted model files. The original training environment was not pinned, so library compatibility may vary. To rebuild the artifacts locally, see [Training and evaluation](#training-and-evaluation).

### 5. Refresh market quotes optionally

With the virtual environment active and database credentials set, run the scraper manually when you need a newer snapshot.

```bash
python python/scrape_to_mysql.py
```

The scraper reads letter-filtered DSE tables and updates rows by trading code and date. It depends on the external site's availability and HTML format. Check the console for failed letters and skipped rows. The script uses the collection date, which can differ from the last trading date. A partial scrape can make the latest dashboard snapshot incomplete. Refreshing MySQL leaves the CSV, replay and trained model unchanged.

## Forecast API

With Flask running, open the Prediction view or query the endpoint directly.

```bash
curl "http://127.0.0.1:5000/predict?code=GP"
```

| JSON fields | Meaning |
| --- | --- |
| `trading_code`, `latest_date` | Symbol and latest observation used by the service |
| `latest_actual_price` | Positive LTP when available, otherwise the close |
| `predicted_price`, `predicted_next_date` | Estimated next close and a calendar-day label |
| `predicted_change`, `predicted_change_pct` | Estimated difference in BDT and percent relative to the latest price |
| `trend_direction`, `model_name` | UP, DOWN or NEUTRAL and the estimator name |

The service reads CSV history for the requested symbol and merges at most one latest database row, replacing a matching CSV date. It uses LTP as the opening-price proxy for that row. Missing sessions between the CSV and a newer quote can distort rolling indicators. The displayed prediction date adds one calendar day and may land on a weekend or holiday.

## Dataset

The bundled `dse_dataset.csv` contains **1,459,331 data rows** and **518 distinct trading codes**. Recorded dates range from **2 January 1999 to 8 April 2025**. Coverage varies by symbol.

| Column | Description |
| --- | --- |
| `Trading_Code` | Instrument identifier |
| `Date` | Observation date in YYYY-MM-DD format |
| `Open`, `High`, `Low`, `Close` | Recorded prices for the session |
| `Volume` | Recorded trading volume |

## Training and evaluation

The training script sorts observations by symbol and date, then shifts each symbol's closing price forward by one observation to construct the target. It builds moving averages, RSI, MACD, lagged prices and volume features. A label encoder represents trading codes, a scaler transforms features and XGBoost fits the regression model.

To retrain, stop Flask and back up `python/models/` if you want to keep the bundled artifacts. This command overwrites all three files.

```bash
python python/train_model.py
python python/app.py
```

The script reports RMSE and R² using a 70/30 row split after sorting by symbol and date. That split can separate companies across the train and test sets. A stronger forecasting evaluation would use shared date cutoffs, rolling test windows and a previous-close baseline. Treat predictions as educational model outputs. The project provides no verified trading performance.

## Project structure

| Path | Responsibility |
| --- | --- |
| `replay.html` | Self-contained canvas animation with embedded observations |
| `docs/replay.gif` | Animated GitHub preview |
| `pages/dashboard.php` | Navigation, AJAX updates, theme, summary cards and charts |
| `pages/` | Stock, watchlist, portfolio, order, prediction and account views |
| `config/db.php`, `config/mail.php` | MySQL and optional SMTP configuration |
| `schema.sql`, `sample.sql` | Local database setup and sample quotes |
| `python/scrape_to_mysql.py` | Quote collection and database updates |
| `python/train_model.py`, `python/app.py` | Model training and Flask inference |
| `python/models/` | XGBoost model, scaler and trading-code encoder |
| `requirements.txt`, `composer.json`, `composer.lock` | Python and PHP dependency definitions |
| `assets/`, `vendor/` | Stylesheet and bundled PHP dependencies |

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Empty dashboard | Run the sample import and check the row count and latest date. |
| Database connection error | Verify MySQL is listening on port 3306 and both server processes inherited the same credentials. |
| Charts or icons missing | Check CDN connectivity. The standalone replay works offline. |
| Forecast request fails | Try the curl command, verify PHP cURL is enabled and inspect Flask output. |
| Model or CSV file missing | Launch Python from the repository root. Relative paths depend on it. |
| Model load error | Rebuild the model, scaler and encoder together in the same environment used by Flask. |
| Symbol has no forecast | Check whether the code appears in the training data and has sufficient history for rolling features. |

## Local demo limitations

Keep the PHP server bound to localhost. The account pages contain fixed demo identities and incomplete registration and reset flows. The optional mail helper reads `SMTP_USER` and `SMTP_PASSWORD`, but the verification and reset destination pages are absent. Leave email disabled for the dashboard demo. Replace demo authentication and implement per-user access controls before any public deployment.
