<?php
declare(strict_types=1);

function api_favorites_list(): void {
    if (is_authenticated()) {
        $list = favorites_list_for_user((int)current_user()['id']);
    } else {
        $list = $_SESSION['guest_favorites'] ?? [];
        if (!is_array($list)) $list = [];
    }
    json_response(['items' => $list]);
}

function api_favorites_toggle(): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $osku = (string)($b['osku_id'] ?? '');
    if ($osku === '') json_response(['ok' => false, 'error' => 'osku_id required'], 400);

    try {
        if (is_authenticated()) {
            $uid = (int)current_user()['id'];
            $active = favorites_toggle_for_user($uid, $osku);
            $count  = favorites_count_for_user($uid);
        } else {
            $list = $_SESSION['guest_favorites'] ?? [];
            if (!is_array($list)) $list = [];
            if (in_array($osku, $list, true)) {
                $list = array_values(array_filter($list, fn($x) => $x !== $osku));
                $active = false;
            } else {
                $list[] = $osku;
                $active = true;
            }
            $_SESSION['guest_favorites'] = $list;
            $count = count($list);
        }
        json_response(['ok' => true, 'active' => $active, 'count' => $count]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_favorites_migrate(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Auth required'], 401);
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $ids = $b['ids'] ?? [];
    if (!is_array($ids)) json_response(['ok' => false, 'error' => 'ids must be array'], 400);

    try {
        $uid = (int)current_user()['id'];
        favorites_migrate_guest($uid, $ids);
        json_response(['ok' => true, 'count' => favorites_count_for_user($uid)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}