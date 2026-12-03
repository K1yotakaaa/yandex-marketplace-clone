<?php
declare(strict_types=1);

function api_orders_list(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $uid = (int)current_user()['id'];
    json_response(['ok' => true, 'orders' => orders_list_for_user($uid)]);
}