<?php
declare(strict_types=1);

function cart_get_items(int $userId): array {
    $stmt = get_pdo()->prepare("
        SELECT ci.qty, p.osku_id
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.user_id = :uid
        ORDER BY ci.created_at DESC
    ");
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

function cart_add_item(int $userId, string $oskuId, int $qty): void {
    $pdo = get_pdo();
    $prod = $pdo->prepare("SELECT id FROM products WHERE osku_id = :o");
    $prod->execute([':o' => $oskuId]);
    $pid = $prod->fetchColumn();
    if (!$pid) throw new RuntimeException('Product not found');
    $pdo->prepare("
        INSERT INTO cart_items (user_id, product_id, qty)
        VALUES (:uid, :pid, :qty)
        ON CONFLICT (user_id, product_id)
        DO UPDATE SET qty = cart_items.qty + EXCLUDED.qty
    ")->execute([':uid' => $userId, ':pid' => $pid, ':qty' => $qty]);
}

function cart_set_qty(int $userId, string $oskuId, int $qty): void {
    $pdo = get_pdo();
    $prod = $pdo->prepare("SELECT id FROM products WHERE osku_id = :o");
    $prod->execute([':o' => $oskuId]);
    $pid = $prod->fetchColumn();
    if (!$pid) return;

    if ($qty <= 0) {
        $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid")
            ->execute([':uid' => $userId, ':pid' => $pid]);
    } else {
        $pdo->prepare("UPDATE cart_items SET qty = :qty WHERE user_id = :uid AND product_id = :pid")
            ->execute([':qty' => $qty, ':uid' => $userId, ':pid' => $pid]);
    }
}

function cart_remove_item(int $userId, string $oskuId): void {
    $pdo = get_pdo();
    $prod = $pdo->prepare("SELECT id FROM products WHERE osku_id = :o");
    $prod->execute([':o' => $oskuId]);
    $pid = $prod->fetchColumn();
    if (!$pid) return;
    $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid")
        ->execute([':uid' => $userId, ':pid' => $pid]);
}

function cart_clear(int $userId): void {
    get_pdo()->prepare("DELETE FROM cart_items WHERE user_id = :uid")
        ->execute([':uid' => $userId]);
}

function cart_migrate(int $userId, array $items): void {
    foreach ($items as $item) {
        $osku = isset($item['osku_id']) ? (string)$item['osku_id'] : '';
        $qty  = isset($item['qty'])     ? (int)$item['qty']        : 0;
        if ($osku === '' || $qty <= 0) continue;
        try { cart_add_item($userId, $osku, $qty); }
        catch (Throwable $e) {}
    }
}

function cart_count(int $userId): int {
    $stmt = get_pdo()->prepare("SELECT COALESCE(SUM(qty),0) FROM cart_items WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    return (int)$stmt->fetchColumn();
}