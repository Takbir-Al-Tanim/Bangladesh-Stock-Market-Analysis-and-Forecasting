import pandas as pd
import numpy as np
import joblib
import os

from sklearn.preprocessing import StandardScaler, LabelEncoder
from sklearn.metrics import mean_squared_error, r2_score
from xgboost import XGBRegressor

import warnings
warnings.filterwarnings("ignore")

# =========================
# 📌 1. LOAD DATA
# =========================
df = pd.read_csv("dse_dataset.csv")  # <-- CHANGE PATH

# =========================
# 📌 2. CLEAN & SORT
# =========================
df['Date'] = pd.to_datetime(df['Date'], errors='coerce')
df = df.dropna(subset=['Date'])
df = df.sort_values(["Trading_Code", "Date"]).reset_index(drop=True)

# =========================
# 📌 3. TARGET (NEXT CLOSE)
# =========================
df['Target'] = df.groupby('Trading_Code')['Close'].shift(-1)

# =========================
# 📌 4. FEATURE FUNCTIONS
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
# 📌 5. FEATURE ENGINEERING
# =========================
df['SMA7'] = df.groupby('Trading_Code')['Close'].transform(lambda x: SMA(x, 7))
df['SMA14'] = df.groupby('Trading_Code')['Close'].transform(lambda x: SMA(x, 14))
df['EMA7'] = df.groupby('Trading_Code')['Close'].transform(lambda x: EMA(x, 7))
df['EMA14'] = df.groupby('Trading_Code')['Close'].transform(lambda x: EMA(x, 14))

df['RSI14'] = df.groupby('Trading_Code')['Close'].transform(lambda x: RSI(x))

df['MACD'] = df.groupby("Trading_Code")['Close'].transform(lambda x: MACD_values(x)[0])
df['MACD_signal'] = df.groupby("Trading_Code")['Close'].transform(lambda x: MACD_values(x)[1])
df['MACD_hist'] = df.groupby("Trading_Code")['Close'].transform(lambda x: MACD_values(x)[2])

df["Lag1"] = df.groupby("Trading_Code")["Close"].shift(1)
df["Lag3"] = df.groupby("Trading_Code")["Close"].shift(3)
df["Lag7"] = df.groupby("Trading_Code")["Close"].shift(7)

df["Vol_Change"] = df.groupby("Trading_Code")["Volume"].pct_change()
df["Vol_lag1"] = df.groupby("Trading_Code")["Volume"].shift(1)

# =========================
# 📌 6. ENCODE STOCK
# =========================
le = LabelEncoder()
df['Stock_ID'] = le.fit_transform(df['Trading_Code'])

# =========================
# 📌 7. CLEAN DATA
# =========================
df = df.replace([np.inf, -np.inf], np.nan)
df = df.dropna().reset_index(drop=True)

# =========================
# 📌 8. FEATURES & TARGET
# =========================
features = [
    'Open', 'High', 'Low', 'Close', 'Volume',
    'SMA7', 'SMA14', 'EMA7', 'EMA14',
    'RSI14', 'MACD', 'MACD_signal', 'MACD_hist',
    'Lag1', 'Lag3', 'Lag7',
    'Vol_Change', 'Vol_lag1',
    'Stock_ID'
]

X = df[features]
y = df["Target"]

# =========================
# 📌 9. TRAIN TEST SPLIT
# =========================
split = int(len(df) * 0.7)

X_train = X.iloc[:split]
X_test = X.iloc[split:]

y_train = y.iloc[:split]
y_test = y.iloc[split:]

# =========================
# 📌 10. SCALE DATA
# =========================
scaler = StandardScaler()
X_train_scaled = scaler.fit_transform(X_train)
X_test_scaled = scaler.transform(X_test)

# =========================
# 📌 11. TRAIN MODEL
# =========================
model = XGBRegressor(
    n_estimators=600,
    learning_rate=0.03,
    max_depth=8,
    subsample=0.8,
    colsample_bytree=0.8,
    objective='reg:squarederror'
)

model.fit(X_train_scaled, y_train)

# =========================
# 📌 12. EVALUATION
# =========================
preds = model.predict(X_test_scaled)

rmse = np.sqrt(mean_squared_error(y_test, preds))
r2 = r2_score(y_test, preds)

print("RMSE:", rmse)
print("R2:", r2)

# =========================
# 📌 13. SAVE MODEL
# =========================
os.makedirs("python/models", exist_ok=True)

joblib.dump(model, "python/models/xgb_model.pkl")
joblib.dump(scaler, "python/models/scaler.pkl")
joblib.dump(le, "python/models/label_encoder.pkl")

print("✅ Model saved successfully!")