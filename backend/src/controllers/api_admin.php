<?php
declare(strict_types=1);

function api_admin_dashboard_data(): void {
    require_admin();
    json_response(['ok' => true, 'data' => admin_get_dashboard_stats()]);
}

function api_admin_products_list(): void {
    require_admin();
    try {
        $q = $_GET['q'] ?? '';
        json_response(['ok' => true, 'products' => admin_products_list($q)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_admin_product_get(int $id): void {
    require_admin();
    $product = admin_product_get($id);
    if ($product) json_response(['ok' => true, 'product' => $product]);
    else json_response(['ok' => false, 'error' => 'Не найден'], 404);
}

function api_admin_product_create(): void {
    require_admin();
    csrf_verify();
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    if (empty($b['title']) || empty($b['price'])) {
        json_response(['ok' => false, 'error' => 'Заполните название и цену'], 400);
    }

    if (!empty($b['category_id']) && empty($b['ignore_warning'])) {
        $warning = admin_detect_category_mismatch($b['title'], (int)$b['category_id']);
        if ($warning) {
            json_response(['ok' => false, 'warning' => $warning]);
        }
    }

    try {
        $id = admin_product_create($b);
        json_response(['ok' => true, 'id' => $id]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_admin_product_update(): void {
    require_admin();
    csrf_verify();
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);
    if (!$id) json_response(['ok' => false, 'error' => 'ID обязателен'], 400);

    if (!empty($b['category_id']) && empty($b['ignore_warning'])) {
        $warning = admin_detect_category_mismatch($b['title'], (int)$b['category_id']);
        if ($warning) {
            json_response(['ok' => false, 'warning' => $warning]);
        }
    }

    try {
        admin_product_update($id, $b);
        json_response(['ok' => true]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

function api_admin_product_delete(): void {
    require_admin();
    csrf_verify();
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);
    if (admin_product_delete($id)) json_response(['ok' => true]);
    else json_response(['ok' => false, 'error' => 'Товар не найден'], 404);
}

function api_admin_brands_list(): void {
    require_admin();
    json_response(['ok' => true, 'brands' => admin_get_brands()]);
}

function api_admin_categories_tree(): void {
    require_admin();
    json_response(['ok' => true, 'categories' => admin_get_categories_tree()]);
}

function api_admin_upload_image(): void {
    require_admin();
    csrf_verify(); 

    if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'error' => 'Файл не загружен'], 400);
    }

    $file = $_FILES['image'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed)) {
        json_response(['ok' => false, 'error' => 'Допустимы только JPG, PNG или WEBP'], 400);
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        json_response(['ok' => false, 'error' => 'Файл слишком большой (макс 5 МБ)'], 400);
    }

    $dir = __DIR__ . '/../../../frontend/public/uploads/products';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filename = 'p_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    
    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        $url = '/uploads/products/' . $filename;
        json_response(['ok' => true, 'url' => $url]);
    } else {
        json_response(['ok' => false, 'error' => 'Ошибка при сохранении файла'], 500);
    }
}

// ПОЛЬЗОВАТЕЛИ

function api_admin_users_list(): void {
    require_admin();
    json_response(['ok' => true, 'users' => admin_users_list()]);
}

function api_admin_user_change_role(): void {
    require_admin();
    csrf_verify();

    if (!is_superadmin()) {
        json_response(['ok' => false, 'error' => 'Только главный администратор может менять роли'], 403);
    }
    
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);
    $role = (string)($b['role'] ?? '');
    
    // Защита: нельзя понизить самого себя
    if ($id === (int)current_user()['id']) {
        json_response(['ok' => false, 'error' => 'Нельзя изменить роль самому себе'], 403);
    }

    try {
        admin_user_change_role($id, $role);
        json_response(['ok' => true]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 400);
    }
}

function api_admin_user_delete(): void {
    require_admin();
    csrf_verify();

    if (!is_superadmin()) {
        json_response(['ok' => false, 'error' => 'Только главный администратор может удалять пользователей'], 403);
    }

    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);

    // Защита: нельзя удалить самого себя
    if ($id === (int)current_user()['id']) {
        json_response(['ok' => false, 'error' => 'Вы не можете удалить свой аккаунт'], 403);
    }

    try {
        admin_user_delete($id);
        json_response(['ok' => true]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

// ЗАКАЗЫ
function api_admin_orders_list(): void {
    require_admin();
    json_response(['ok' => true, 'orders' => admin_orders_list()]);
}

function api_admin_order_status(): void {
    require_admin();
    csrf_verify();
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);
    $status = (string)($b['status'] ?? '');

    try {
        admin_order_change_status($id, $status);
        json_response(['ok' => true]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => $e->getMessage()], 400);
    }
}

function api_admin_order_details(): void {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) json_response(['ok' => false, 'error' => 'ID не указан'], 400);

    $order = admin_order_details($id);
    if ($order) json_response(['ok' => true, 'order' => $order]);
    else json_response(['ok' => false, 'error' => 'Заказ не найден'], 404);
}

function api_admin_reports(): void {
    require_admin();
    json_response(['ok' => true, 'reports' => admin_get_reports()]);
}