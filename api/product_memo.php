<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true);
$seasonId = (int)($input['season_id'] ?? 0);
$productId = (int)($input['product_id'] ?? 0);
$memo = trim((string)($input['memo'] ?? ''));

if ($seasonId <= 0 || $productId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'パラメータが不足しています。'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($memo) > 100) {
    echo json_encode(['ok' => false, 'error' => 'メモは100文字以内にしてください。'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = get_pdo();
    if ($memo === '') {
        $stmt = $pdo->prepare("DELETE FROM product_memos WHERE season_id = :season_id AND product_id = :product_id");
        $stmt->execute(['season_id' => $seasonId, 'product_id' => $productId]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO product_memos (season_id, product_id, memo)
            VALUES (:season_id, :product_id, :memo1)
            ON DUPLICATE KEY UPDATE memo = :memo2
        ");
        $stmt->execute(['season_id' => $seasonId, 'product_id' => $productId, 'memo1' => $memo, 'memo2' => $memo]);
    }
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}