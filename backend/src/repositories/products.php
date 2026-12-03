<?php
declare(strict_types=1);

function products_list(array $opts = []): array {
    $pdo = get_pdo();

    $where = ['p.is_available = TRUE'];
    $args  = [];

    if (!empty($opts['q'])) {
        $where[] = "(p.title ILIKE :q OR b.name ILIKE :q)";
        $args[':q'] = '%' . $opts['q'] . '%';
    }
    if (!empty($opts['category_id'])) {
        $where[] = 'p.category_id = :cat';
        $args[':cat'] = (int)$opts['category_id'];
    }
    if (!empty($opts['brand_id'])) {
        $where[] = 'p.brand_id = :brand';
        $args[':brand'] = (int)$opts['brand_id'];
    }
    if (isset($opts['min_price'])) {
        $where[] = 'p.price >= :min_price';
        $args[':min_price'] = $opts['min_price'];
    }
    if (isset($opts['max_price'])) {
        $where[] = 'p.price <= :max_price';
        $args[':max_price'] = $opts['max_price'];
    }

    $sort = match ($opts['sort'] ?? 'popular') {
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'rating'     => 'p.rating DESC NULLS LAST, p.review_count DESC',
        default      => 'p.sold_count DESC, p.id DESC',
    };

    $limit  = (int)($opts['limit']  ?? 40);
    $offset = (int)($opts['offset'] ?? 0);

    $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name,
                (SELECT json_agg(json_build_object('url', pi.url, 'position', pi.position)
                                 ORDER BY pi.position)
                 FROM product_images pi WHERE pi.product_id = p.id) AS images_json,
                (SELECT json_agg(jsonb_build_object('type', pb.badge_type, 'title', pb.badge_title))
                 FROM product_badges pb WHERE pb.product_id = p.id) AS badges_json
            FROM products p
            LEFT JOIN brands     b  ON b.id = p.brand_id
            LEFT JOIN categories c  ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY $sort
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($args as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['images'] = $r['images_json'] ? json_decode($r['images_json'], true) : [];
        $r['badges'] = $r['badges_json'] ? json_decode($r['badges_json'], true) : [];
        unset($r['images_json'], $r['badges_json']);
    }
    return $rows;
}

function products_count(array $opts = []): int {
    $pdo = get_pdo();
    $where = ['p.is_available = TRUE'];
    $args  = [];
    if (!empty($opts['q'])) {
        $where[] = "(p.title ILIKE :q OR b.name ILIKE :q)";
        $args[':q'] = '%' . $opts['q'] . '%';
    }
    if (!empty($opts['category_id'])) { $where[] = 'p.category_id = :cat'; $args[':cat'] = (int)$opts['category_id']; }
    if (!empty($opts['brand_id']))    { $where[] = 'p.brand_id = :brand';   $args[':brand'] = (int)$opts['brand_id']; }
    if (isset($opts['min_price']))    { $where[] = 'p.price >= :min_price'; $args[':min_price'] = $opts['min_price']; }
    if (isset($opts['max_price']))    { $where[] = 'p.price <= :max_price'; $args[':max_price'] = $opts['max_price']; }

    $sql = "SELECT COUNT(*) FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE " . implode(' AND ', $where);
    $stmt = $pdo->prepare($sql);
    foreach ($args as $k => $v) $stmt->bindValue($k, $v);
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

function product_by_osku(string $oskuId): ?array {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        "SELECT p.*, b.name AS brand_name, c.name AS category_name
         FROM products p
         LEFT JOIN brands     b ON b.id = p.brand_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.osku_id = :osku LIMIT 1"
    );
    $stmt->execute([':osku' => $oskuId]);
    $row = $stmt->fetch();
    if (!$row) return null;

    $imgs = $pdo->prepare("SELECT url, position FROM product_images WHERE product_id = :id ORDER BY position");
    $imgs->execute([':id' => $row['id']]);
    $row['images'] = $imgs->fetchAll();

    $specs = $pdo->prepare("SELECT group_name, label, value FROM product_specs WHERE product_id = :id ORDER BY position");
    $specs->execute([':id' => $row['id']]);
    $row['specs'] = $specs->fetchAll();

    $badges = $pdo->prepare("SELECT badge_type, badge_title FROM product_badges WHERE product_id = :id");
    $badges->execute([':id' => $row['id']]);
    $row['badges'] = $badges->fetchAll();

    return $row;
}

function products_by_osku_list(array $oskuIds): array {
    if (empty($oskuIds)) return [];
    $pdo = get_pdo();
    $placeholders = [];
    $args = [];
    foreach (array_values($oskuIds) as $i => $id) {
        $placeholders[] = ":id{$i}";
        $args[":id{$i}"] = (string)$id;
    }
    $sql = "SELECT p.*, b.name AS brand_name,
                (SELECT json_agg(json_build_object('url', pi.url, 'position', pi.position) ORDER BY pi.position)
                 FROM product_images pi WHERE pi.product_id = p.id) AS images_json,
                (SELECT json_agg(jsonb_build_object('type', pb.badge_type, 'title', pb.badge_title))
                 FROM product_badges pb WHERE pb.product_id = p.id) AS badges_json
            FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE p.osku_id IN (" . implode(',', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    foreach ($args as $k => $v) $stmt->bindValue($k, $v);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['images'] = $r['images_json'] ? json_decode($r['images_json'], true) : [];
        $r['badges'] = $r['badges_json'] ? json_decode($r['badges_json'], true) : [];
        unset($r['images_json'], $r['badges_json']);
    }
    return $rows;
}