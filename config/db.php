<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "127.0.0.1";
$user = getenv('DSE_DB_USER') ?: 'root';
$password = getenv('DSE_DB_PASSWORD') ?: '';
$database = "stock_market_simulator";
$port = 3306;

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>