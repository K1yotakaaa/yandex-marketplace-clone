<?php
declare(strict_types=1);

function api_products_list(): void {
    json_response(products_list([
        'limit'  => (int)($_GET['limit']  ?? 40),
        'offset' => (int)($_GET['offset'] ?? 0),
    ]));
}

function api_product_show(array $p): void {
    $product = product_by_osku($p['id']);
    if (!$product) json_response(['error' => 'Not found'], 404);
    json_response($product);
}

function api_products_by_osku(): void {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $ids  = $body['ids'] ?? [];
    if (!is_array($ids)) json_response(['error' => 'ids must be an array'], 400);
    $ids = array_values(array_filter($ids, 'is_string'));
    json_response(products_by_osku_list($ids));
}