import os
from flask import Flask, request, jsonify
import pandas as pd
import numpy as np
import joblib
import pymysql
import warnings
from datetime import timedelta

warnings.filterwarnings("ignore")

app = Flask(__name__)

# =========================
# FILE PATHS
# =========================
MODEL_PATH = "python/models/xgb_model.pkl"
SCALER_PATH = "python/models/scaler.pkl"
ENCODER_PATH = "python/models/label_encoder.pkl"
CSV_PATH = "dse_dataset.csv"

# =========================
# LOAD TRAINED FILES
# =========================
model = joblib.load(MODEL_PATH)
scaler = joblib.load(SCALER_PATH)
label_encoder = joblib.load(ENCODER_PATH)

# =========================
# DATABASE CONFIG
# =========================
DB_CONFIG = {
    "host": "localhost",
    "user": os.getenv("DSE_DB_USER", "root"),
    "password": os.getenv("DSE_DB_PASSWORD", ""),
    "database": "stock_market_simulator",
    "cursorclass": pymysql.cursors.DictCursor
}

# =========================
# FEATURE LIST
# =========================
FEATURES = [
    "Open", "High", "Low", "Close", "Volume",
    "SMA7", "SMA14", "EMA7", "EMA14",
    "RSI14", "MACD", "MACD_signal", "MACD_hist",
    "Lag1", "Lag3", "Lag7",
    "Vol_Change", "Vol_lag1",
    "Stock_ID"
]

# =========================
# INDICATOR FUNCTIONS
# =========================
def SMA(series, n):
    return series.rolling(n).mean()

def EMA(series, n):
    return series.ewm(span=n, adjust=False).mean()

def RSI(series, n=14):
    delta = series.diff()
    gain = delta.clip(lower=0)
    loss = -delta.clip(upper=0)
    avg_gain = gain.rolling(n).mean()
    avg_loss = loss.rolling(n).mean()
    rs = avg_gain / (avg_loss + 1e-9)
    return 100 - (100 / (1 + rs))

def MACD_values(x):
    macd_line = x.ewm(span=12, adjust=False).mean() - x.ewm(span=26, adjust=False).mean()
    signal = macd_line.ewm(span=9, adjust=False).mean()
    hist = macd_line - signal
    return macd_line, signal, hist

# =========================
# CSV HISTORY
# =========================
def get_stock_history_from_csv(trading_code):
    try:
        df = pd.read_csv(CSV_PATH)
    except Exception as e:
        print("CSV LOAD ERROR:", e)
        return pd.DataFrame()

    df["Trading_Code"] = df["Trading_Code"].astype(str).str.upper().str.strip()
    df = df[df["Trading_Code"] == trading_code].copy()

    if df.empty:
        return pd.DataFrame()

    needed_cols = ["Trading_Code", "Date", "Open", "High", "Low", "Close", "Volume"]
    df = df[needed_cols]
    df["Date"] = pd.to_datetime(df["Date"], errors="coerce")
    df = df.dropna(subset=["Date"])
    df = df.sort_values("Date").reset_index(drop=True)

    return df

# =========================
# DB LATEST ROW
# live data তে LTP থাকে, তাই আলাদা করে রাখলাম
# =========================
def get_latest_stock_row_from_db(trading_code):
    conn = None
    try:
        conn = pymysql.connect(**DB_CONFIG)

        query = """
            SELECT
                UPPER(TRIM(trading_code)) AS Trading_Code,
                price_date AS Date,
                ltp AS LTP,
                ltp AS Open,
                high_price AS High,
                low_price AS Low,
                close_price AS Close,
                volume AS Volume
            FROM stock_prices
            WHERE UPPER(TRIM(trading_code)) = UPPER(TRIM(%s))
            ORDER BY price_date DESC
            LIMIT 1
        """

        with conn.cursor() as cursor:
            cursor.execute(query, (trading_code,))
            row = cursor.fetchone()

        if not row:
            return pd.DataFrame()

        df = pd.DataFrame([row])
        df["Date"] = pd.to_datetime(df["Date"], errors="coerce")
        df = df.dropna(subset=["Date"]).reset_index(drop=True)

        return df

    except Exception as e:
        print("DB FETCH ERROR:", e)
        return pd.DataFrame()

    finally:
        if conn:
            conn.close()

# =========================
# COMBINE CSV + DB
# =========================
def build_prediction_dataset(trading_code):
    csv_df = get_stock_history_from_csv(trading_code)
    db_df = get_latest_stock_row_from_db(trading_code)

    if csv_df.empty and db_df.empty:
        return pd.DataFrame()

    if csv_df.empty:
        return db_df.copy()

    if db_df.empty:
        return csv_df.copy()

    db_row = db_df.iloc[0].copy()
    db_date = db_row["Date"]

    # same date থাকলে CSV row remove
    csv_df = csv_df[csv_df["Date"] != db_date].copy()

    combined_df = pd.concat([csv_df, pd.DataFrame([db_row])], ignore_index=True)
    combined_df["Date"] = pd.to_datetime(combined_df["Date"], errors="coerce")
    combined_df = combined_df.dropna(subset=["Date"])
    combined_df = combined_df.sort_values("Date").reset_index(drop=True)

    return combined_df

# =========================
# FEATURE ENGINEERING
# live row তে Close = 0 হলে LTP/Open use করবো
# =========================
def prepare_features(df):
    df = df.copy()
    df["Date"] = pd.to_datetime(df["Date"], errors="coerce")
    df = df.dropna(subset=["Date"])
    df = df.sort_values(["Trading_Code", "Date"]).reset_index(drop=True)

    # ensure LTP column exists
    if "LTP" not in df.columns:
        df["LTP"] = np.nan

    for col in ["Open", "High", "Low", "Close", "Volume", "LTP"]:
        if col in df.columns:
            df[col] = pd.to_numeric(df[col], errors="coerce")

    # live DB rows এ close_price অনেক সময় 0 আসে
    # তাই Close invalid হলে LTP / Open দিয়ে fallback
    df["Close"] = np.where(
        (df["Close"].isna()) | (df["Close"] <= 0),
        np.where(df["LTP"].notna() & (df["LTP"] > 0), df["LTP"], df["Open"]),
        df["Close"]
    )

    # Open missing হলে LTP use
    df["Open"] = np.where(
        df["Open"].isna() | (df["Open"] <= 0),
        df["LTP"],
        df["Open"]
    )

    df = df.dropna(subset=["Open", "High", "Low", "Close", "Volume"]).reset_index(drop=True)

    df["SMA7"] = df.groupby("Trading_Code")["Close"].transform(lambda x: SMA(x, 7))
    df["SMA14"] = df.groupby("Trading_Code")["Close"].transform(lambda x: SMA(x, 14))
    df["EMA7"] = df.groupby("Trading_Code")["Close"].transform(lambda x: EMA(x, 7))
    df["EMA14"] = df.groupby("Trading_Code")["Close"].transform(lambda x: EMA(x, 14))
    df["RSI14"] = df.groupby("Trading_Code")["Close"].transform(lambda x: RSI(x))

    df["MACD"] = df.groupby("Trading_Code")["Close"].transform(lambda x: MACD_values(x)[0])
    df["MACD_signal"] = df.groupby("Trading_Code")["Close"].transform(lambda x: MACD_values(x)[1])
    df["MACD_hist"] = df.groupby("Trading_Code")["Close"].transform(lambda x: MACD_values(x)[2])

    df["Lag1"] = df.groupby("Trading_Code")["Close"].shift(1)
    df["Lag3"] = df.groupby("Trading_Code")["Close"].shift(3)
    df["Lag7"] = df.groupby("Trading_Code")["Close"].shift(7)

    df["Volume"] = df["Volume"].replace(0, np.nan)
    df["Vol_Change"] = df.groupby("Trading_Code")["Volume"].pct_change(fill_method=None)
    df["Vol_Change"] = df["Vol_Change"].replace([np.inf, -np.inf], np.nan)
    df["Vol_lag1"] = df.groupby("Trading_Code")["Volume"].shift(1)

    fill_cols = [
        "SMA7", "SMA14", "EMA7", "EMA14", "RSI14",
        "MACD", "MACD_signal", "MACD_hist",
        "Lag1", "Lag3", "Lag7",
        "Vol_Change", "Vol_lag1"
    ]
    df[fill_cols] = df[fill_cols].ffill().bfill()

    return df

# =========================
# API ROUTE
# =========================
@app.route("/predict", methods=["GET"])
def predict():
    try:
        trading_code = request.args.get("code", "").strip().upper()

        if not trading_code:
            return jsonify({"error": "Stock code is required"}), 400

        df = build_prediction_dataset(trading_code)

        if df.empty:
            return jsonify({"error": f"No historical data found for {trading_code}"}), 404

        df = prepare_features(df)

        if df.empty:
            return jsonify({"error": "Dataset became empty after feature preparation"}), 400

        try:
            stock_id = label_encoder.transform([trading_code])[0]
        except Exception:
            return jsonify({"error": f"Stock code '{trading_code}' not found in trained encoder"}), 404

        df["Stock_ID"] = stock_id
        df = df.replace([np.inf, -np.inf], np.nan)
        df = df.dropna(subset=["Date", "Close"]).reset_index(drop=True)

        for col in FEATURES:
            if col not in df.columns:
                return jsonify({"error": f"Missing feature column: {col}"}), 500

        latest_row = df.iloc[[-1]].copy()
        latest_row[FEATURES] = latest_row[FEATURES].ffill().bfill()

        if latest_row[FEATURES].isnull().sum().sum() > 0:
            return jsonify({"error": "Latest row still contains missing feature values"}), 400

        latest_date = pd.to_datetime(latest_row["Date"].values[0])
        predicted_next_date = (latest_date + timedelta(days=1)).strftime("%Y-%m-%d")

        # display price logic:
        # live row তে actual current price হিসেবে LTP prefer করবো
        ltp_value = None
        if "LTP" in latest_row.columns:
            try:
                ltp_value = float(latest_row["LTP"].values[0])
            except Exception:
                ltp_value = None

        close_value = float(latest_row["Close"].values[0])

        if ltp_value is not None and ltp_value > 0:
            latest_actual_price = ltp_value
        else:
            latest_actual_price = close_value

        X_latest = latest_row[FEATURES]
        X_latest_scaled = scaler.transform(X_latest)
        predicted_price = float(model.predict(X_latest_scaled)[0])

        predicted_change = predicted_price - latest_actual_price
        predicted_change_pct = (
            (predicted_change / latest_actual_price) * 100
            if latest_actual_price and latest_actual_price > 0
            else 0
        )

        trend = "NEUTRAL"
        if predicted_price > latest_actual_price:
            trend = "UP"
        elif predicted_price < latest_actual_price:
            trend = "DOWN"

        return jsonify({
            "trading_code": trading_code,
            "latest_date": latest_date.strftime("%Y-%m-%d"),
            "predicted_next_date": predicted_next_date,
            "latest_actual_price": round(latest_actual_price, 2),
            "predicted_price": round(predicted_price, 2),
            "predicted_change": round(predicted_change, 2),
            "predicted_change_pct": round(predicted_change_pct, 2),
            "trend_direction": trend,
            "model_name": "XGBoost"
        })

    except Exception as e:
        return jsonify({"error": f"Internal server error: {str(e)}"}), 500

if __name__ == "__main__":
    app.run(debug=False, port=5000)