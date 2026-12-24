-- Local starter database. Use a fresh schema.
CREATE DATABASE IF NOT EXISTS stock_market_simulator CHARACTER SET utf8mb4;
USE stock_market_simulator;
CREATE TABLE IF NOT EXISTS stocks (
 id INT AUTO_INCREMENT PRIMARY KEY, trading_code VARCHAR(48) UNIQUE NOT NULL
);
CREATE TABLE IF NOT EXISTS stock_prices (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, trading_code VARCHAR(48) NOT NULL,
 price_date DATE NOT NULL, ltp DECIMAL(16,4), high_price DECIMAL(16,4),
 low_price DECIMAL(16,4), close_price DECIMAL(16,4), ycp DECIMAL(16,4),
 price_change DECIMAL(16,4), trade_count BIGINT, value_mn DECIMAL(20,5),
 volume BIGINT, letter VARCHAR(8), UNIQUE KEY (trading_code,price_date), INDEX (price_date)
);
CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), email VARCHAR(255) UNIQUE,
 password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS watchlist (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, stock_id INT, trading_code VARCHAR(48),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY(user_id,stock_id)
);
CREATE TABLE IF NOT EXISTS portfolio (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, stock_id INT, trading_code VARCHAR(48),
 quantity INT, avg_price DECIMAL(16,4), updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS orders (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, trading_code VARCHAR(48),
 order_type VARCHAR(8), quantity INT, price DECIMAL(16,4), status VARCHAR(24),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
