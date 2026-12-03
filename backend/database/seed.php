<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';

$pdo = get_pdo();
$dataDir = __DIR__ . '/data/';

function readJson(string $path): array {
    if (!is_file($path)) throw new RuntimeException("Missing: $path");
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data)) throw new RuntimeException("Bad JSON in $path");
    return $data;
}

function slugify(string $text): string {
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z',
        'и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r',
        'с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh',
        'щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $text = mb_strtolower($text, 'UTF-8');
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item';
}

$usedSlugs = [];
function uniqueSlug(string $base): string {
    global $usedSlugs;
    $slug = $base; $i = 2;
    while (isset($usedSlugs[$slug])) { $slug = $base . '-' . $i++; }
    $usedSlugs[$slug] = true;
    return $slug;
}

try {
    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
    );
    $insertUser->execute(['admin', 'admin@marketplace.dev', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin']);
    $insertUser->execute(['testuser', 'user@marketplace.dev',  password_hash('User1234!', PASSWORD_DEFAULT), 'user']);
    echo "✓ 2 users (admin, testuser)\n";

    $insertCat = $pdo->prepare(
        "INSERT INTO categories (parent_id, name, slug, navnode_id, hid, is_department, position)
         VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id"
    );
    $findCat = $pdo->prepare(
        "SELECT id FROM categories WHERE COALESCE(parent_id, -1) = COALESCE(?, -1) AND name = ?"
    );

    $departments = readJson($dataDir . 'categories.json');
    $deptIds = [];
    foreach ($departments as $pos => $d) {
        $slug = uniqueSlug($d['slug'] ?? slugify($d['name']));
        $insertCat->execute([null, $d['name'], $slug, $d['navnodeId'] ?? null, $d['hid'] ?? null, 't', $pos]);
        $deptIds[$d['name']] = (int)$insertCat->fetchColumn();
    }
    echo "✓ " . count($departments) . " departments\n";

    $products = readJson($dataDir . 'products.json');
    $brands = [];
    foreach ($products as $p) {
        if (!empty($p['brand']) && !isset($brands[$p['brand']])) {
            $brands[$p['brand']] = true;
        }
    }
    $insertBrand = $pdo->prepare("INSERT INTO brands (name, slug) VALUES (?, ?) RETURNING id");
    $brandIds = [];
    foreach (array_keys($brands) as $name) {
        $insertBrand->execute([$name, uniqueSlug(slugify($name))]);
        $brandIds[$name] = (int)$insertBrand->fetchColumn();
    }
    echo "✓ " . count($brandIds) . " brands\n";

    $insertProduct = $pdo->prepare("
        INSERT INTO products (
            osku_id, market_sku, ware_id, model_id, omodel_id,
            title, description, price, ya_bank_price,
            brand_id, category_id, rating, review_count, sold_count,
            color, material, warranty, vat, delivery_methods,
            is_express, is_ultima, is_cross_border, is_available, is_sponsored,
            attributes
        ) VALUES (?,?,?,?,?, ?,?,?,?, ?,?,?,?,?, ?,?,?,?,?::jsonb, ?,?,?,?,?, ?::jsonb)
        RETURNING id
    ");
    $insertImage = $pdo->prepare(
        "INSERT INTO product_images (product_id, url, position) VALUES (?, ?, ?)"
    );
    $insertSpec = $pdo->prepare(
        "INSERT INTO product_specs (product_id, group_name, label, value, position) VALUES (?, ?, ?, ?, ?)"
    );
    $insertBadge = $pdo->prepare(
        "INSERT INTO product_badges (product_id, badge_type, badge_title) VALUES (?, ?, ?)"
    );

    $subCatCount = 0;
    foreach ($products as $p) {
        $categoryId = null;
        $breadcrumbs = $p['breadcrumbs'] ?? [];
        if (!empty($breadcrumbs) && isset($deptIds[$breadcrumbs[0]])) {
            $parentId = $deptIds[$breadcrumbs[0]];
            for ($i = 1; $i < count($breadcrumbs); $i++) {
                $name = $breadcrumbs[$i];
                $findCat->execute([$parentId, $name]);
                $found = $findCat->fetchColumn();
                if ($found !== false) {
                    $parentId = (int)$found;
                } else {
                    $insertCat->execute([$parentId, $name, uniqueSlug(slugify($name)), null, null, 'f', 0]);
                    $parentId = (int)$insertCat->fetchColumn();
                    $subCatCount++;
                }
            }
            $categoryId = $parentId;
        }

        $yaBank = null;
        foreach ($p['additionalPrices'] ?? [] as $ap) {
            if (($ap['priceType'] ?? '') === 'yaBank') $yaBank = $ap['priceValue'];
        }

        $insertProduct->execute([
            $p['oskuId'],
            $p['marketSku']     ?? null,
            $p['wareId']        ?? null,
            $p['modelId']       ?? null,
            $p['omodelId']      ?? null,
            $p['title'],
            $p['description']   ?? null,
            $p['price'],
            $yaBank,
            $brandIds[$p['brand'] ?? ''] ?? null,
            $categoryId,
            $p['rating']        ?? null,
            $p['reviewCount']   ?? 0,
            $p['soldCount']     ?? 0,
            $p['color']         ?? null,
            $p['material']      ?? null,
            $p['warranty']      ?? null,
            $p['vat']           ?? null,
            json_encode($p['deliveryMethods'] ?? [], JSON_UNESCAPED_UNICODE),
            !empty($p['isExpress'])     ? 't' : 'f',
            !empty($p['isUltima'])      ? 't' : 'f',
            (($p['isCrossBorder'] ?? 'false') === 'true') ? 't' : 'f',
            !empty($p['isAvailable'])   ? 't' : 'f',
            !empty($p['sponsored'])     ? 't' : 'f',
            json_encode($p['attributes'] ?? (object)[], JSON_UNESCAPED_UNICODE),
        ]);
        $productId = (int)$insertProduct->fetchColumn();

        $images = $p['images'] ?? (!empty($p['image']) ? [$p['image']] : []);
        foreach ($images as $pos => $url) {
            $insertImage->execute([$productId, $url, $pos]);
        }

        $specPos = 0;
        foreach ($p['specs'] ?? [] as $group) {
            foreach ($group['items'] as [$label, $value]) {
                $insertSpec->execute([$productId, $group['group'], $label, (string)$value, $specPos++]);
            }
        }

        foreach ($p['featureBadges'] ?? [] as $b) {
            $insertBadge->execute([$productId, $b['badgeType'], $b['badgeTitle']]);
        }
    }
    echo "✓ " . count($products) . " products (+$subCatCount subcategories from breadcrumbs)\n";

    $banners = readJson($dataDir . 'banners.json');
    $insertBanner = $pdo->prepare(
        "INSERT INTO banners (title, subtitle, image_url, background, accent, position) VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($banners as $pos => $b) {
        $insertBanner->execute([
            $b['title'],
            $b['subtitle']   ?? null,
            $b['image']      ?? null,
            $b['background'] ?? null,
            $b['accent']     ?? null,
            $pos,
        ]);
    }
    echo "✓ " . count($banners) . " banners\n";

    $strip = readJson($dataDir . 'category-strip.json');
    $insertStrip = $pdo->prepare(
        "INSERT INTO category_strip (name, label, variant, position) VALUES (?, ?, ?, ?)"
    );
    foreach ($strip as $pos => $s) {
        $insertStrip->execute([$s['id'], $s['label'], $s['variant'] ?? null, $pos]);
    }
    echo "✓ " . count($strip) . " category-strip items\n";

    $pdo->commit();
    echo "\nSeed complete.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . "\n");
    exit(1);
}