<?php
declare(strict_types=1);

function order_create(int $userId, string $deliveryMethod, string $address): array {
    $pdo = get_pdo();

    $items = $pdo->prepare("
        SELECT ci.qty, p.id AS product_id, p.title, p.price
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.user_id = :uid
    ");
    $items->execute([':uid' => $userId]);
    $rows = $items->fetchAll();
    if (!$rows) throw new RuntimeException('Cart is empty');

    $total = 0;
    foreach ($rows as $r) $total += (float)$r['price'] * (int)$r['qty'];

    $pdo->beginTransaction();
    try {
        $insOrder = $pdo->prepare("
            INSERT INTO orders (order_number, user_id, status, total, delivery_method, address)
            VALUES (:num, :uid, 'processing', :total, :dm, :addr)
            RETURNING id
        ");
        $orderNumber = 'ord_' . strtoupper(bin2hex(random_bytes(3)));
        $insOrder->execute([
            ':num'   => $orderNumber,
            ':uid'   => $userId,
            ':total' => $total,
            ':dm'    => $deliveryMethod,
            ':addr'  => $address !== '' ? $address : null,
        ]);
        $orderId = (int)$insOrder->fetchColumn();

        $insItem = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, title_snapshot, price_snapshot, qty)
            VALUES (:oid, :pid, :title, :price, :qty)
        ");
        foreach ($rows as $r) {
            $insItem->execute([
                ':oid'   => $orderId,
                ':pid'   => $r['product_id'],
                ':title' => $r['title'],
                ':price' => $r['price'],
                ':qty'   => $r['qty'],
            ]);
        }

        $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid")
            ->execute([':uid' => $userId]);

        $pdo->commit();
        return ['order_number' => $orderNumber, 'total' => $total];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function orders_list_for_user(int $userId, int $limit = 50): array {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "SELECT o.id, o.order_number, o.status, o.total, o.delivery_method,
                o.address, o.created_at,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
           FROM orders o
          WHERE o.user_id = :uid
          ORDER BY o.created_at DESC
          LIMIT :lim"
    );
    $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}