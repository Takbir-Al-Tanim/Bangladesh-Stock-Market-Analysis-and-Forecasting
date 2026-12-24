import os
import string
import time
from datetime import date
import requests
import mysql.connector
from bs4 import BeautifulSoup

BASE_URL = "https://dsebd.org/latest_share_price_alpha.php?letter={letter}"
HEADERS = {"User-Agent": "Mozilla/5.0"}

DB_CONFIG = {
    "host": "localhost",
    "user": os.getenv("DSE_DB_USER", "root"),
    "password": os.getenv("DSE_DB_PASSWORD", ""),
    "database": "stock_market_simulator"
}


def safe_float(value):
    """Convert string to float. Return None for invalid values like '--'."""
    if value is None:
        return None
    value = value.strip().replace(",", "")
    if value in ("", "--", "-"):
        return None
    try:
        return float(value)
    except ValueError:
        return None


def safe_int(value):
    """Convert string to int. Return None for invalid values like '--'."""
    if value is None:
        return None
    value = value.strip().replace(",", "")
    if value in ("", "--", "-"):
        return None
    try:
        return int(float(value))
    except ValueError:
        return None


def find_target_table(soup):
    """Find the stock data table by matching expected headers."""
    tables = soup.find_all("table")

    for table in tables:
        rows = table.find_all("tr")
        if not rows:
            continue

        header_cells = [
            cell.get_text(" ", strip=True).upper()
            for cell in rows[0].find_all(["th", "td"])
        ]

        if (
            "TRADING CODE" in header_cells
            and "LTP*" in header_cells
            and "CLOSEP*" in header_cells
            and "VOLUME" in header_cells
        ):
            return table

    return None


def scrape_letter(letter, cursor):
    """Scrape and store stock data for a single letter."""
    url = BASE_URL.format(letter=letter)
    print(f"Scraping {letter}...")

    response = requests.get(url, headers=HEADERS, timeout=30)
    response.raise_for_status()

    soup = BeautifulSoup(response.text, "html.parser")
    target_table = find_target_table(soup)

    if target_table is None:
        print(f"No valid table found for {letter}")
        return

    rows = target_table.find_all("tr")
    inserted_count = 0
    skipped_count = 0

    for row in rows[1:]:
        cols = [cell.get_text(" ", strip=True) for cell in row.find_all(["td", "th"])]

        if len(cols) != 11:
            skipped_count += 1
            continue

        if not cols[0].isdigit():
            skipped_count += 1
            continue

        if not cols[1]:
            skipped_count += 1
            continue

        trading_code = cols[1]
        ltp = safe_float(cols[2])
        high_price = safe_float(cols[3])
        low_price = safe_float(cols[4])
        close_price = safe_float(cols[5])
        ycp = safe_float(cols[6])
        price_change = safe_float(cols[7])
        trade_count = safe_int(cols[8])
        value_mn = safe_float(cols[9])
        volume = safe_int(cols[10])

        # Skip row only if essential fields are missing
        if trading_code is None or ltp is None:
            print(f"Skipping row for {letter} - {trading_code}: invalid numeric data")
            skipped_count += 1
            continue

        try:
            cursor.execute(
                "INSERT IGNORE INTO stocks (trading_code) VALUES (%s)",
                (trading_code,)
            )

            cursor.execute("""
                INSERT INTO stock_prices
                (
                    trading_code, ltp, high_price, low_price, close_price,
                    ycp, price_change, trade_count, value_mn, volume,
                    letter, price_date
                )
                VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
                ON DUPLICATE KEY UPDATE
                    ltp = VALUES(ltp),
                    high_price = VALUES(high_price),
                    low_price = VALUES(low_price),
                    close_price = VALUES(close_price),
                    ycp = VALUES(ycp),
                    price_change = VALUES(price_change),
                    trade_count = VALUES(trade_count),
                    value_mn = VALUES(value_mn),
                    volume = VALUES(volume),
                    letter = VALUES(letter)
            """, (
                trading_code, ltp, high_price, low_price, close_price,
                ycp, price_change, trade_count, value_mn, volume,
                letter, date.today()
            ))

            inserted_count += 1

        except Exception as row_error:
            print(f"Database error for {trading_code} ({letter}): {row_error}")
            skipped_count += 1
            continue

    print(f"Done {letter} | Inserted/Updated: {inserted_count} | Skipped: {skipped_count}")


def main():
    conn = None
    cursor = None

    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        for letter in string.ascii_uppercase:
            try:
                scrape_letter(letter, cursor)
                conn.commit()
                time.sleep(1)
            except Exception as letter_error:
                print(f"Error while scraping {letter}: {letter_error}")
                conn.rollback()

        print("All data inserted successfully.")

    except mysql.connector.Error as db_error:
        print(f"Database connection error: {db_error}")

    finally:
        if cursor is not None:
            cursor.close()
        if conn is not None and conn.is_connected():
            conn.close()


if __name__ == "__main__":
    main()