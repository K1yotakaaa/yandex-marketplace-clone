<?php
declare(strict_types=1);

// ДАШБОРД

function admin_get_dashboard_stats(): array {
    $pdo = get_pdo();
    $stats = $pdo->query("
        SELECT 
            COALESCE(SUM(total), 0) AS total_revenue,
            COUNT(id) AS total_orders,
            (SELECT COUNT(*) FROM users WHERE role = 'user') AS total_users
        FROM orders
        WHERE status != 'cancelled'
    ")->fetch();

    $chart = $pdo->query("
        SELECT DATE(created_at) AS date, SUM(total) AS revenue
        FROM orders
        WHERE created_at >= NOW() - INTERVAL '14 days' AND status != 'cancelled'
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ")->fetchAll();

    $top_products = $pdo->query("
        SELECT p.title, SUM(oi.qty) AS total_sold
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        JOIN orders o ON o.id = oi.order_id
        WHERE o.status != 'cancelled'
        GROUP BY p.id, p.title
        ORDER BY total_sold DESC
        LIMIT 5
    ")->fetchAll();

    $top_users = $pdo->query("
        SELECT u.username, COUNT(o.id) AS orders_count, SUM(o.total) AS total_spent
        FROM users u
        JOIN orders o ON o.user_id = u.id
        GROUP BY u.id, u.username
        ORDER BY total_spent DESC
        LIMIT 5
    ")->fetchAll();

    return compact('stats', 'chart', 'top_products', 'top_users');
}

// CRUD ТОВАРОВ

function admin_products_list(string $q = '', int $limit = 50, int $offset = 0): array {
    $pdo = get_pdo();
    $where = ['1=1'];
    $args = [];
    
    if ($q !== '') {
        $where[] = "(p.title ILIKE :q OR p.osku_id ILIKE :q)";
        $args[':q'] = '%' . $q . '%';
    }
    
    $sql = "SELECT p.id, p.osku_id, p.title, p.price, p.is_available, p.created_at, b.name AS brand_name 
            FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.id DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            
    $stmt = $pdo->prepare($sql);
    foreach ($args as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function admin_product_create(array $data): int {
    $pdo = get_pdo();
    $pdo->beginTransaction();
    try {
        // Генерация числового SKU, если не передан
        $osku = trim($data['osku_id'] ?? '');
        if ($osku === '') {
            $osku = '103' . rand(100000000, 999999999);
            // На всякий случай проверяем уникальность (хоть шанс и мал)
            while (admin_get_product_by_osku($osku)) {
                $osku = '103' . rand(100000000, 999999999);
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO products (
                osku_id, title, price, description, is_available, 
                brand_id, category_id, color, material, warranty, 
                rating, review_count, sold_count,
                is_express, is_cross_border, attributes
            ) VALUES (
                :osku, :title, :price, :desc, :avail,
                :brand_id, :category_id, :color, :material, :warranty, 
                0, 0, 0,
                :is_express, :is_cross, :attrs
            ) RETURNING id
        ");
        
        $stmt->execute([
            ':osku'       => $osku,
            ':title'      => $data['title'],
            ':price'      => $data['price'],
            ':desc'       => $data['description'] ?? null,
            ':avail'      => $data['is_available'] ? 't' : 'f',
            ':brand_id'   => !empty($data['brand_id']) ? (int)$data['brand_id'] : null,
            ':category_id'=> !empty($data['category_id']) ? (int)$data['category_id'] : null,
            ':color'      => $data['color'] ?? null,
            ':material'   => $data['material'] ?? null,
            ':warranty'   => $data['warranty'] ?? null,
            ':is_express' => !empty($data['is_express']) ? 't' : 'f',
            ':is_cross'   => !empty($data['is_cross_border']) ? 't' : 'f',
            ':attrs'      => json_encode($data['attributes'] ?? new stdClass()),
        ]);
        $productId = (int)$stmt->fetchColumn();

        if (!empty($data['images']) && is_array($data['images'])) {
            $imgStmt = $pdo->prepare("INSERT INTO product_images (product_id, url, position) VALUES (:pid, :url, :pos)");
            foreach ($data['images'] as $pos => $url) {
                if (trim($url) === '') continue;
                $imgStmt->execute([':pid' => $productId, ':url' => $url, ':pos' => $pos]);
            }
        }

        if (!empty($data['specs']) && is_array($data['specs'])) {
            $specStmt = $pdo->prepare("
                INSERT INTO product_specs (product_id, group_name, label, value, position) 
                VALUES (:pid, :group, :label, :val, :pos)
            ");
            $pos = 0;
            foreach ($data['specs'] as $group) {
                if (!empty($group['group']) && !empty($group['items'])) {
                    foreach ($group['items'] as $item) {
                        if (!empty($item[0]) && !empty($item[1])) {
                            $specStmt->execute([
                                ':pid' => $productId,
                                ':group' => $group['group'],
                                ':label' => $item[0],
                                ':val' => $item[1],
                                ':pos' => $pos++
                            ]);
                        }
                    }
                }
            }
        }

        $pdo->commit();
        return $productId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function admin_product_update(int $id, array $data): void {
    $pdo = get_pdo();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            UPDATE products SET 
                title = :title, price = :price, description = :desc, is_available = :avail,
                brand_id = :brand_id, category_id = :category_id, 
                color = :color, material = :material, warranty = :warranty,
                is_express = :is_express, is_cross_border = :is_cross, attributes = :attrs
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':title'      => $data['title'],
            ':price'      => $data['price'],
            ':desc'       => $data['description'] ?? null,
            ':avail'      => $data['is_available'] ? 't' : 'f',
            ':brand_id'   => !empty($data['brand_id']) ? (int)$data['brand_id'] : null,
            ':category_id'=> !empty($data['category_id']) ? (int)$data['category_id'] : null,
            ':color'      => $data['color'] ?? null,
            ':material'   => $data['material'] ?? null,
            ':warranty'   => $data['warranty'] ?? null,
            ':is_express' => !empty($data['is_express']) ? 't' : 'f',
            ':is_cross'   => !empty($data['is_cross_border']) ? 't' : 'f',
            ':attrs'      => json_encode($data['attributes'] ?? new stdClass()),
            ':id'         => $id
        ]);

        if (isset($data['images']) && is_array($data['images'])) {
            $pdo->prepare("DELETE FROM product_images WHERE product_id = :id")->execute([':id' => $id]);
            $imgStmt = $pdo->prepare("INSERT INTO product_images (product_id, url, position) VALUES (:pid, :url, :pos)");
            foreach ($data['images'] as $pos => $url) {
                if (trim($url) === '') continue;
                $imgStmt->execute([':pid' => $id, ':url' => $url, ':pos' => $pos]);
            }
        }

        if (isset($data['specs']) && is_array($data['specs'])) {
            $pdo->prepare("DELETE FROM product_specs WHERE product_id = :id")->execute([':id' => $id]);
            $specStmt = $pdo->prepare("
                INSERT INTO product_specs (product_id, group_name, label, value, position) 
                VALUES (:pid, :group, :label, :val, :pos)
            ");
            $pos = 0;
            foreach ($data['specs'] as $group) {
                if (!empty($group['group']) && !empty($group['items'])) {
                    foreach ($group['items'] as $item) {
                        if (!empty($item[0]) && !empty($item[1])) {
                            $specStmt->execute([
                                ':pid' => $id,
                                ':group' => $group['group'],
                                ':label' => $item[0],
                                ':val' => $item[1],
                                ':pos' => $pos++
                            ]);
                        }
                    }
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function admin_get_product_by_osku(string $osku): ?array {
    $stmt = get_pdo()->prepare("SELECT id FROM products WHERE osku_id = :osku");
    $stmt->execute([':osku' => $osku]);
    return $stmt->fetch() ?: null;
}

function admin_product_get(int $id): ?array {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
    if (!$product) return null;

    $imgStmt = $pdo->prepare("SELECT url FROM product_images WHERE product_id = :id ORDER BY position");
    $imgStmt->execute([':id' => $id]);
    $product['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

    $specStmt = $pdo->prepare("SELECT group_name, label, value FROM product_specs WHERE product_id = :id ORDER BY position");
    $specStmt->execute([':id' => $id]);
    $product['specs'] = $specStmt->fetchAll();

    $product['attributes'] = json_decode($product['attributes'] ?? '{}', true);
    
    return $product;
}

function admin_product_delete(int $id): bool {
    $stmt = get_pdo()->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}

function admin_get_brands(): array {
    return get_pdo()->query("SELECT id, name FROM brands ORDER BY name")->fetchAll();
}

function admin_get_categories_tree(): array {
    // Достаем все категории
    $cats = get_pdo()->query("SELECT id, parent_id, name, is_department FROM categories ORDER BY name")->fetchAll();
    
    // Строим дерево
    $tree = [];
    $byParent = [];
    foreach ($cats as $c) {
        $byParent[$c['parent_id'] ?? 0][] = $c;
    }
    
    $build = function($parentId, $level = 0) use (&$build, $byParent) {
        $result = [];
        if (!isset($byParent[$parentId])) return $result;
        foreach ($byParent[$parentId] as $cat) {
            $cat['level'] = $level;
            $result[] = $cat;
            $result = array_merge($result, $build($cat['id'], $level + 1));
        }
        return $result;
    };
    
    return $build(0);
}

function admin_detect_category_mismatch(string $title, int $categoryId): ?string {
    $pdo = get_pdo();
    
    // 1. Достаем выбранную категорию и её департамент (корень)
    $stmt = $pdo->prepare("
        WITH RECURSIVE cat_tree AS (
            SELECT id, name, parent_id FROM categories WHERE id = :cid
            UNION ALL
            SELECT c.id, c.name, c.parent_id 
            FROM categories c
            JOIN cat_tree ct ON c.id = ct.parent_id
        )
        SELECT name FROM cat_tree ORDER BY parent_id ASC LIMIT 1
    ");
    $stmt->execute([':cid' => $categoryId]);
    $selectedDept = $stmt->fetchColumn();
    if (!$selectedDept) return null;

    // 2. Карта ключевых слов (можно расширять)
    $keywords = [
        'Электроника' => ['смартфон', 'телефон', 'iphone', 'наушники', 'ноутбук', 'часы', 'камера', 'xiaomi', 'samsung', 'apple', 'power bank', 'аккумулятор'],
        'Одежда'      => ['футболка', 'джинсы', 'куртка', 'платье', 'обувь', 'кроссовки', 'рюкзак', 'сумка', 'шапка'],
        'Дом'         => ['лампа', 'чайник', 'ковер', 'кресло', 'стол', 'постельное', 'посуда', 'холодильник'],
        'Детям'       => ['конструктор', 'игрушка', 'кукла', 'машинка', 'пазл'],
        'Красота'     => ['крем', 'шампунь', 'помада', 'духи', 'маска'],
        'Продукты'    => ['еда', 'кофе', 'чай', 'шоколад', 'печенье', 'напиток'],
    ];

    // 3. Ищем совпадения в названии
    $lowerTitle = mb_strtolower($title);
    foreach ($keywords as $deptName => $words) {
        foreach ($words as $word) {
            if (mb_strpos($lowerTitle, $word) !== false) {
                if ($selectedDept !== $deptName) {
                    return "Товар похож на категорию «{$deptName}» (найдено слово «{$word}»), но выбрана «{$selectedDept}». Вы уверены?";
                }
                return null;
            }
        }
    }
    return null;
}


function admin_users_list(): array {
    $stmt = get_pdo()->query("
        SELECT id, username, email, role, created_at,
               (SELECT COUNT(*) FROM orders WHERE user_id = users.id) AS orders_count
        FROM users 
        ORDER BY id DESC
    ");
    return $stmt->fetchAll();
}

function admin_user_change_role(int $id, string $role): void {
    if (!in_array($role, ['user', 'admin'])) {
        throw new RuntimeException('Недопустимая роль');
    }
    $stmt = get_pdo()->prepare("UPDATE users SET role = :role WHERE id = :id");
    $stmt->execute([':role' => $role, ':id' => $id]);
}

function admin_user_delete(int $id): void {
    $stmt = get_pdo()->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
}

//ЗАКАЗЫ
function admin_orders_list(): array {
    $stmt = get_pdo()->query("
        SELECT o.id, o.order_number, o.status, o.total, o.created_at,
               u.username, u.email
        FROM orders o
        JOIN users u ON u.id = o.user_id
        ORDER BY o.created_at DESC
    ");
    return $stmt->fetchAll();
}

function admin_order_change_status(int $id, string $newStatus): void {
    $pdo = get_pdo();
    
    // Получаем текущий статус
    $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $currentStatus = $stmt->fetchColumn();
    
    if (!$currentStatus) {
        throw new RuntimeException('Заказ не найден');
    }

    // Матрица разрешенных переходов (State Machine)
    $allowed = [
        'processing' => ['shipped', 'cancelled'],
        'shipped'    => ['delivered', 'cancelled'],
        'delivered'  => [],
        'cancelled'  => []
    ];

    if (!isset($allowed[$currentStatus]) || !in_array($newStatus, $allowed[$currentStatus], true)) {
        throw new RuntimeException("Нельзя перевести заказ из «{$currentStatus}» в «{$newStatus}»");
    }

    $upd = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
    $upd->execute([':status' => $newStatus, ':id' => $id]);
}

function admin_order_details(int $orderId): array {
    $pdo = get_pdo();
    
    // 1. Информация о заказе (с данными юзера)
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o
        JOIN users u ON u.id = o.user_id
        WHERE o.id = :id
    ");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
    
    if (!$order) return [];

    // 2. Товары в заказе (используем снапшоты цен, чтобы сохранить историю)
    $itemsStmt = $pdo->prepare("
        SELECT oi.title_snapshot AS title, oi.price_snapshot AS price, oi.qty,
               p.osku_id, 
               (SELECT url FROM product_images WHERE product_id = p.id LIMIT 1) AS image
        FROM order_items oi
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = :id
    ");
    $itemsStmt->execute([':id' => $orderId]);
    $order['items'] = $itemsStmt->fetchAll();

    return $order;
}

function admin_get_reports(): array {
    $pdo = get_pdo();
    
    // 1. Выручка по категориям
    $sales_by_category = $pdo->query("
        SELECT c.name AS category, COALESCE(SUM(oi.qty * oi.price_snapshot), 0) AS revenue
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled'
        WHERE c.is_department = FALSE
        GROUP BY c.id, c.name
        HAVING SUM(oi.qty * oi.price_snapshot) > 0
        ORDER BY revenue DESC LIMIT 7
    ")->fetchAll();

    // 2. Заказы по статусам
    $orders_by_status = $pdo->query("
        SELECT status, COUNT(*) AS count, SUM(total) AS total_value
        FROM orders
        GROUP BY status
    ")->fetchAll();

    // 3. Средний чек по дням (с количеством заказов)
    $avg_check_daily = $pdo->query("
        SELECT DATE(created_at) AS date, AVG(total) AS avg_check, COUNT(*) AS orders_count
        FROM orders
        WHERE status != 'cancelled' AND created_at >= NOW() - INTERVAL '14 days'
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ")->fetchAll();

    // 4. Товары с нулевыми продажами
    $zero_sales = $pdo->query("
        SELECT p.title, p.price
        FROM products p
        LEFT JOIN order_items oi ON oi.product_id = p.id
        WHERE oi.id IS NULL
        LIMIT 5
    ")->fetchAll();

    return [
        'sales_by_category' => $sales_by_category,
        'orders_by_status' => $orders_by_status,
        'avg_check_daily' => $avg_check_daily,
        'zero_sales' => $zero_sales,
    ];
}