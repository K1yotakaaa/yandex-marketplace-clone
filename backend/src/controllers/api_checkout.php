<?php
declare(strict_types=1);

function api_checkout(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $delivery = (string)($b['delivery_method'] ?? 'courier');
    $address  = (string)($b['address'] ?? '');
    try {
        $uid = (int)current_user()['id'];
        $order = order_create($uid, $delivery, $address);
        json_response(['ok' => true, 'order_number' => $order['order_number']]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}