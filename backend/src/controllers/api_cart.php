<?php
declare(strict_types=1);

function api_cart_get(): void {
    if (!is_authenticated()) json_response(['items' => [], 'total' => 0]);
    $uid = (int)current_user()['id'];
    json_response(['items' => cart_get_items($uid), 'total' => cart_count($uid)]);
}

function api_cart_count(): void {
    if (!is_authenticated()) json_response(['count' => 0]);
    json_response(['count' => cart_count((int)current_user()['id'])]);
}

function api_cart_add(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $osku = (string)($b['osku_id'] ?? '');
    $qty  = max(1, (int)($b['qty'] ?? 1));
    if ($osku === '') json_response(['ok' => false, 'error' => 'osku_id required'], 400);
    try {
        $uid = (int)current_user()['id'];
        cart_add_item($uid, $osku, $qty);
        json_response(['ok' => true, 'total' => cart_count($uid)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_cart_set_qty(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $osku = (string)($b['osku_id'] ?? '');
    $qty  = (int)($b['qty'] ?? 0);
    if ($osku === '') json_response(['ok' => false, 'error' => 'osku_id required'], 400);
    try {
        $uid = (int)current_user()['id'];
        cart_set_qty($uid, $osku, $qty);
        json_response(['ok' => true, 'total' => cart_count($uid)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_cart_remove(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $osku = (string)($b['osku_id'] ?? '');
    if ($osku === '') json_response(['ok' => false, 'error' => 'osku_id required'], 400);
    try {
        $uid = (int)current_user()['id'];
        cart_remove_item($uid, $osku);
        json_response(['ok' => true, 'total' => cart_count($uid)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_cart_clear(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    try {
        $uid = (int)current_user()['id'];
        cart_clear($uid);
        json_response(['ok' => true, 'total' => 0]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_cart_migrate(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $items = $b['items'] ?? [];
    if (!is_array($items)) json_response(['ok' => false, 'error' => 'items must be array'], 400);
    try {
        $uid = (int)current_user()['id'];
        cart_migrate($uid, $items);
        json_response(['ok' => true, 'total' => cart_count($uid)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}