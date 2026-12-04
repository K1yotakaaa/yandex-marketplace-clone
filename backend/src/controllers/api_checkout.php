<?php
declare(strict_types=1);

function api_checkout(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $delivery = (string)($b['delivery_method'] ?? 'courier');
    $address  = trim((string)($b['address'] ?? ''));
    $phone    = trim((string)($b['phone'] ?? ''));

    // Валидация
    if (mb_strlen($address) < 5) {
        json_response(['ok' => false, 'error' => 'Пожалуйста, укажите полный адрес доставки'], 400);
    }
    if (!preg_match('/^\+?[0-9\s\-\(\)]{10,20}$/', $phone)) {
        json_response(['ok' => false, 'error' => 'Укажите корректный номер телефона'], 400);
    }

    try {
        $uid = (int)current_user()['id'];
        $order = order_create($uid, $delivery, $address, $phone);
        json_response(['ok' => true, 'order_number' => $order['order_number']]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}