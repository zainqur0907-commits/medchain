<?php
// GET  -> database me saved products ki list (off-chain details)
// POST -> naya product ka extra data save karo (frontend blockchain tx ke baad bhejta hai)
require_once __DIR__ . '/../db.php';

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($in['productId'] ?? 0);
        $txHash = $in['txHash'] ?? '';
        if ($id <= 0 || !preg_match('/^0x[0-9a-fA-F]{64}$/', $txHash)) {
            json_out(['error' => 'productId aur valid txHash zaroori hain'], 400);
        }
        $stmt = $pdo->prepare('INSERT OR REPLACE INTO products
            (product_id, name, batch_no, description, price, expiry, tx_hash)
            VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([
            $id,
            substr($in['name'] ?? '', 0, 100),
            substr($in['batchNo'] ?? '', 0, 50),
            substr($in['description'] ?? '', 0, 500),
            substr($in['price'] ?? '', 0, 20),
            substr($in['expiry'] ?? '', 0, 20),
            $txHash,
        ]);
        json_out(['ok' => true]);
    }

    json_out($pdo->query('SELECT * FROM products ORDER BY product_id DESC')->fetchAll(PDO::FETCH_ASSOC));
} catch (Throwable $e) {
    json_out(['error' => $e->getMessage()], 500);
}
