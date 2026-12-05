<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE IF NOT EXISTS products (
        product_id INTEGER PRIMARY KEY,   -- blockchain wali id
        name TEXT, batch_no TEXT,
        description TEXT, price TEXT, expiry TEXT,
        tx_hash TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )');
    return $pdo;
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($data);
    exit;
}
