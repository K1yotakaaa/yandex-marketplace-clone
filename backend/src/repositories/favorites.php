<?php
declare(strict_types=1);

function favorites_list_for_user(int $userId): array {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "SELECT p.osku_id
           FROM favorites f
           JOIN products p ON p.id = f.product_id
          WHERE f.user_id = :uid
          ORDER BY f.created_at DESC"
    );
    $stmt->execute([':uid' => $userId]);
    return array_column($stmt->fetchAll(), 'osku_id');
}

function favorites_count_for_user(int $userId): int {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    return (int)$stmt->fetchColumn();
}

function favorites_add_for_user(int $userId, string $oskuId): void {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "INSERT INTO favorites (user_id, product_id)
         SELECT :uid, p.id FROM products p WHERE p.osku_id = :osku
         ON CONFLICT (user_id, product_id) DO NOTHING"
    );
    $stmt->execute([':uid' => $userId, ':osku' => $oskuId]);
}

function favorites_remove_for_user(int $userId, string $oskuId): void {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "DELETE FROM favorites
          WHERE user_id = :uid
            AND product_id = (SELECT id FROM products WHERE osku_id = :osku)"
    );
    $stmt->execute([':uid' => $userId, ':osku' => $oskuId]);
}

function favorites_toggle_for_user(int $userId, string $oskuId): bool {
    $pdo = get_pdo();
    $exists = $pdo->prepare(
        "SELECT 1 FROM favorites f
          JOIN products p ON p.id = f.product_id
         WHERE f.user_id = :uid AND p.osku_id = :osku LIMIT 1"
    );
    $exists->execute([':uid' => $userId, ':osku' => $oskuId]);
    if ($exists->fetchColumn()) {
        favorites_remove_for_user($userId, $oskuId);
        return false;
    }
    favorites_add_for_user($userId, $oskuId);
    return true;
}

function favorites_migrate_guest(int $userId, array $oskuIds): int {
    $oskuIds = array_values(array_unique(array_map('strval', $oskuIds)));
    if ($oskuIds === []) return 0;

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "INSERT INTO favorites (user_id, product_id)
         SELECT :uid, p.id FROM products p WHERE p.osku_id = :osku
         ON CONFLICT (user_id, product_id) DO NOTHING"
    );
    $inserted = 0;
    foreach ($oskuIds as $osku) {
        $stmt->execute([':uid' => $userId, ':osku' => $osku]);
        $inserted += $stmt->rowCount();
    }
    return $inserted;
}