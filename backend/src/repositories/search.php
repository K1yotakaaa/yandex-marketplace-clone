<?php
declare(strict_types=1);

function normalize_search_filters(array $get): array {
    $arr = fn($v) => is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    return [
        'q'            => (string)($get['q'] ?? ''),
        'min_price'    => (string)($get['min_price'] ?? ''),
        'max_price'    => (string)($get['max_price'] ?? ''),
        'brands'       => $arr($get['brands'] ?? []),
        'colors'       => $arr($get['colors'] ?? []),
        'materials'    => $arr($get['materials'] ?? []),
        'min_rating'   => (string)($get['min_rating'] ?? ''),
        'badges'       => $arr($get['badges'] ?? []),
        'services'     => $arr($get['services'] ?? []),
        'cross_border' => !empty($get['cross_border']),
        'delivery'     => $arr($get['delivery'] ?? []),
        'attributes'   => is_array($get['attributes'] ?? null) ? $get['attributes'] : [],
        'sort'         => (string)($get['sort'] ?? 'popular'),
        'page'         => max(1, (int)($get['page'] ?? 1)),
    ];
}

function search_build_where(array $filters, array &$args): array {
    $where = ['p.is_available = TRUE'];

    if (!empty($filters['q'])) {
        $words = preg_split('/\s+/', trim($filters['q']));
        $clauses = [];
        foreach ($words as $i => $w) {
            if ($w === '') continue;
            $key = ":q{$i}";
            $clauses[] = "(p.title ILIKE {$key} OR b.name ILIKE {$key})";
            $args[$key] = '%' . $w . '%';
        }
        if ($clauses) $where[] = '(' . implode(' AND ', $clauses) . ')';
    }

    if ($filters['min_price'] !== '') {
        $where[] = 'p.price >= :min_price';
        $args[':min_price'] = (float)$filters['min_price'];
    }
    if ($filters['max_price'] !== '') {
        $where[] = 'p.price <= :max_price';
        $args[':max_price'] = (float)$filters['max_price'];
    }
    if (!empty($filters['brands'])) {
        $keys = [];
        foreach ($filters['brands'] as $i => $b) { $keys[] = ":br{$i}"; $args[":br{$i}"] = $b; }
        $where[] = 'b.name IN (' . implode(',', $keys) . ')';
    }
    if (!empty($filters['colors'])) {
        $keys = [];
        foreach ($filters['colors'] as $i => $c) { $keys[] = ":cl{$i}"; $args[":cl{$i}"] = $c; }
        $where[] = 'p.color IN (' . implode(',', $keys) . ')';
    }
    if (!empty($filters['materials'])) {
        $keys = [];
        foreach ($filters['materials'] as $i => $m) { $keys[] = ":mt{$i}"; $args[":mt{$i}"] = $m; }
        $where[] = 'p.material IN (' . implode(',', $keys) . ')';
    }
    if ($filters['min_rating'] !== '') {
        $where[] = 'p.rating >= :min_rating';
        $args[':min_rating'] = (float)$filters['min_rating'];
    }
    if (in_array('original', $filters['badges'], true)) {
        $where[] = "EXISTS (SELECT 1 FROM product_badges pb WHERE pb.product_id = p.id AND pb.badge_type = 'Original')";
    }
    if (in_array('discount', $filters['badges'], true)) {
        $where[] = "EXISTS (SELECT 1 FROM product_badges pb WHERE pb.product_id = p.id AND pb.badge_type = 'SIMPLEDiscountTokenType')";
    }
    if (in_array('express', $filters['services'], true)) $where[] = 'p.is_express = TRUE';
    if (in_array('ultima',  $filters['services'], true)) $where[] = 'p.is_ultima  = TRUE';
    if ($filters['cross_border']) $where[] = 'p.is_cross_border = TRUE';

    if (!empty($filters['delivery'])) {
        $clauses = [];
        foreach ($filters['delivery'] as $i => $m) {
            $clauses[] = "p.delivery_methods @> :dl{$i}::jsonb";
            $args[":dl{$i}"] = json_encode([$m]);
        }
        $where[] = '(' . implode(' OR ', $clauses) . ')';
    }

    foreach ($filters['attributes'] as $key => $vals) {
        if (!is_array($vals) || empty($vals)) continue;
        $safeKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$key);
        if ($safeKey === '') continue;
        $clauses = [];
        foreach ($vals as $i => $v) {
            if (!is_string($v)) continue;
            $p = ":at_{$safeKey}_{$i}";
            $clauses[] = "p.attributes->>'{$safeKey}' = {$p}";
            $args[$p] = $v;
        }
        if ($clauses) $where[] = '(' . implode(' OR ', $clauses) . ')';
    }

    return $where;
}

function search_products(array $filters): array {
    $pdo  = get_pdo();
    $args = [];
    $where = search_build_where($filters, $args);
    $whereSql = implode(' AND ', $where);

    $sort = match ($filters['sort']) {
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        default      => 'p.sold_count DESC, p.id DESC',
    };

    $perPage = 24;
    $page    = max(1, (int)$filters['page']);
    $offset  = ($page - 1) * $perPage;

    $countStmt = $pdo->prepare("
        SELECT COUNT(*) FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE $whereSql
    ");
    foreach ($args as $k => $v) $countStmt->bindValue($k, $v);
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT p.*, b.name AS brand_name,
            (SELECT json_agg(json_build_object('url', pi.url, 'position', pi.position) ORDER BY pi.position)
             FROM product_images pi WHERE pi.product_id = p.id) AS images_json,
            (SELECT json_agg(jsonb_build_object('type', pb.badge_type, 'title', pb.badge_title))
             FROM product_badges pb WHERE pb.product_id = p.id) AS badges_json
        FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE $whereSql
        ORDER BY $sort
        LIMIT :limit OFFSET :offset
    ");
    foreach ($args as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();

    $items = $stmt->fetchAll();
    foreach ($items as &$r) {
        $r['images']           = $r['images_json'] ? json_decode($r['images_json'], true) : [];
        $r['badges']           = $r['badges_json'] ? json_decode($r['badges_json'], true) : [];
        $r['delivery_methods'] = $r['delivery_methods'] ? json_decode($r['delivery_methods'], true) : [];
        $r['attributes']       = $r['attributes'] ? json_decode($r['attributes'], true) : [];
        unset($r['images_json'], $r['badges_json']);
    }

    return [
        'items'       => $items,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int)ceil($total / $perPage),
    ];
}

function search_facets(string $q): array {
    $pdo  = get_pdo();
    $args = [];
    $where = ['p.is_available = TRUE'];
    if ($q !== '') {
        $words = preg_split('/\s+/', trim($q));
        $clauses = [];
        foreach ($words as $i => $w) {
            if ($w === '') continue;
            $clauses[] = "(p.title ILIKE :q{$i} OR b.name ILIKE :q{$i})";
            $args[":q{$i}"] = '%' . $w . '%';
        }
        if ($clauses) $where[] = '(' . implode(' AND ', $clauses) . ')';
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(json_agg(DISTINCT b.name) FILTER (WHERE b.name IS NOT NULL), '[]'::json)     AS brands_json,
            COALESCE(json_agg(DISTINCT p.color) FILTER (WHERE p.color IS NOT NULL), '[]'::json)   AS colors_json,
            COALESCE(json_agg(DISTINCT p.material) FILTER (WHERE p.material IS NOT NULL), '[]'::json) AS materials_json
        FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE $whereSql
    ");
    foreach ($args as $k => $v) $stmt->bindValue($k, $v);
    $stmt->execute();
    $row = $stmt->fetch();

    $deliveryStmt = $pdo->prepare("
        SELECT p.delivery_methods FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE $whereSql
    ");
    foreach ($args as $k => $v) $deliveryStmt->bindValue($k, $v);
    $deliveryStmt->execute();
    $deliverySet = [];
    foreach ($deliveryStmt->fetchAll() as $r) {
        $methods = json_decode($r['delivery_methods'] ?? '[]', true) ?: [];
        foreach ($methods as $m) $deliverySet[$m] = true;
    }

    $attrStmt = $pdo->prepare("
        SELECT p.attributes FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE $whereSql
    ");
    foreach ($args as $k => $v) $attrStmt->bindValue($k, $v);
    $attrStmt->execute();
    $attrs = [];
    foreach ($attrStmt->fetchAll() as $r) {
        $a = json_decode($r['attributes'] ?? '{}', true) ?: [];
        foreach ($a as $k => $v) {
            if (!isset($attrs[$k])) $attrs[$k] = [];
            $attrs[$k][(string)$v] = true;
        }
    }
    $attrOut = [];
    foreach ($attrs as $k => $vals) {
        $sorted = array_keys($vals);
        sort($sorted, SORT_NATURAL | SORT_FLAG_CASE);
        $attrOut[$k] = $sorted;
    }

    return [
        'brands'           => json_decode($row['brands_json'] ?? '[]', true)    ?: [],
        'colors'           => json_decode($row['colors_json'] ?? '[]', true)    ?: [],
        'materials'        => json_decode($row['materials_json'] ?? '[]', true) ?: [],
        'delivery_methods' => array_keys($deliverySet),
        'attributes'       => $attrOut,
    ];
}

function detect_search_schema(string $q): ?array {
    if ($q === '') return null;
    $ql = mb_strtolower($q);

    $schemas = [
        'phones' => [
            'match' => ['смартфон', 'телефон', 'iphone', 'айфон', 'samsung', 'galaxy', 'honor', 'xiaomi', 'mobile'],
            'fields' => [
                ['key' => 'memory',         'label' => 'Встроенная память'],
                ['key' => 'ram',            'label' => 'Оперативная память'],
                ['key' => 'screenDiagonal', 'label' => 'Диагональ экрана'],
                ['key' => 'os',             'label' => 'Операционная система'],
                ['key' => 'simType',        'label' => 'SIM-карты'],
            ],
        ],
        'backpacks' => [
            'match' => ['рюкзак', 'backpack', 'сумка', 'ранец'],
            'fields' => [
                ['key' => 'volume',     'label' => 'Объём'],
                ['key' => 'purpose',    'label' => 'Назначение'],
                ['key' => 'waterproof', 'label' => 'Водонепроницаемый'],
            ],
        ],
        'electronics' => [
            'match' => ['наушники', 'часы', 'аккумулятор', 'power bank', 'повербанк', 'bluetooth', 'audio'],
            'fields' => [
                ['key' => 'connection', 'label' => 'Тип соединения'],
                ['key' => 'battery',    'label' => 'Время работы'],
            ],
        ],
        'home' => [
            'match' => ['дом', 'кухня', 'спальня', 'ковер', 'ковёр', 'лампа', 'чайник', 'постельное', 'панель'],
            'fields' => [
                ['key' => 'room', 'label' => 'Комната'],
                ['key' => 'type', 'label' => 'Тип товара'],
            ],
        ],
        'kids' => [
            'match' => ['детям', 'конструктор', 'игрушка', 'детск'],
            'fields' => [
                ['key' => 'ageGroup', 'label' => 'Возраст'],
                ['key' => 'pieces',   'label' => 'Количество деталей'],
            ],
        ],
        'software' => [
            'match' => ['подписка', 'google', 'программное', 'софт'],
            'fields' => [
                ['key' => 'period',   'label' => 'Период'],
                ['key' => 'platform', 'label' => 'Платформа'],
            ],
        ],
    ];

    foreach ($schemas as $id => $s) {
        foreach ($s['match'] as $kw) {
            if (mb_strpos($ql, $kw) !== false) {
                return ['id' => $id, 'fields' => $s['fields']];
            }
        }
    }
    return null;
}