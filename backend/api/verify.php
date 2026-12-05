<?php
// GET api/verify.php?id=1
// Blockchain se asli data + history padhta hai, database se extra details jodta hai.
// Customer / inspector isi se medicine asli hone ki tasdeeq karta hai.
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../chain.php';

try {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) json_out(['error' => 'id do, e.g. ?id=1'], 400);

    $product = Chain::getProduct($id);
    $history = Chain::getHistory($id);

    $stmt = db()->prepare('SELECT description, price, expiry, tx_hash FROM products WHERE product_id = ?');
    $stmt->execute([$id]);
    $extra = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    json_out(['verified' => true, 'product' => $product, 'history' => $history, 'details' => $extra]);
} catch (Throwable $e) {
    json_out(['verified' => false, 'error' => $e->getMessage()], 404);
}
