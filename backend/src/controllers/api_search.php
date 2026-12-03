<?php
declare(strict_types=1);

function api_search_suggest(): void {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        json_response(['items' => [], 'total' => 0]);
    }
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "SELECT p.osku_id, p.title, p.price,
                (SELECT url FROM product_images pi WHERE pi.product_id = p.id ORDER BY position LIMIT 1) AS image
         FROM products p
         WHERE p.is_available = TRUE AND p.title ILIKE :q
         ORDER BY p.sold_count DESC
         LIMIT 8"
    );
    $stmt->execute([':q' => '%' . $q . '%']);
    $items = $stmt->fetchAll();
    json_response(['items' => $items, 'total' => count($items), 'q' => $q]);
}

function api_search_results(): void {
    $filters = normalize_search_filters($_GET);
    $result  = search_products($filters);

    ob_start();
    foreach ($result['items'] as $product) {
        require __DIR__ . '/../../../frontend/views/partials/result-row.php';
    }
    $html = ob_get_clean();

    json_response([
        'html'        => $html,
        'total'       => $result['total'],
        'page'        => $result['page'],
        'total_pages' => $result['total_pages'],
    ]);
}