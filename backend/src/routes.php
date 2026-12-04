<?php
declare(strict_types=1);

final class Router {
    private array $routes = [];
    public function get(string $p, callable $h): void  { $this->add('GET', $p, $h); }
    public function post(string $p, callable $h): void { $this->add('POST', $p, $h); }
    private function add(string $m, string $p, callable $h): void {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $p) . '$#';
        $this->routes[] = ['method' => $m, 'regex' => $regex, 'handler' => $h];
    }
    public function match(string $method, string $path): ?callable {
        foreach ($this->routes as $r) {
            if ($r['method'] !== $method) continue;
            if (preg_match($r['regex'], $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                return fn() => $r['handler']($params);
            }
        }
        return null;
    }
}

$router = new Router();

/* Health */
$router->get('/api/health', function () {
    $pdo = get_pdo();
    $tables = ['products','categories','brands','users','orders','banners',
               'category_strip','product_images','product_specs','product_badges',
               'cart_items','favorites','order_items','reviews','sessions','audit_log'];
    $counts = [];
    foreach ($tables as $t) $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    json_response(['ok' => true, 'db' => 'marketplace', 'counts' => $counts]);
});

/* JSON API */
$router->get('/api/products',         fn() => api_products_list());
$router->get('/api/products/{id}',    fn($p) => api_product_show($p));
$router->post('/api/products/by-osku', fn() => api_products_by_osku());
$router->get('/api/categories',       fn() => api_categories_departments());
$router->get('/api/categories/strip', fn() => api_categories_strip());
$router->get('/api/banners',          fn() => api_banners_list());
$router->get('/api/search',           fn() => api_search_suggest());
$router->get('/api/search/results',   fn() => api_search_results());

/* Auth */
$router->post('/api/auth/register',        fn() => api_auth_register());
$router->post('/api/auth/login',           fn() => api_auth_login());
$router->post('/api/auth/logout',          fn() => api_auth_logout());
$router->get ('/api/auth/me',              fn() => api_auth_me());
$router->post('/api/auth/avatar',          fn() => api_auth_avatar_upload());
$router->post('/api/auth/avatar/remove',   fn() => api_auth_avatar_remove());

/* Favorites */
$router->get ('/api/favorites/list',   fn() => api_favorites_list());
$router->post('/api/favorites/toggle', fn() => api_favorites_toggle());
$router->post('/api/favorites/migrate',fn() => api_favorites_migrate());

/* Cart */
$router->get ('/api/cart',           fn() => api_cart_get());
$router->get ('/api/cart/count',     fn() => api_cart_count());
$router->post('/api/cart/add',       fn() => api_cart_add());
$router->post('/api/cart/set-qty',   fn() => api_cart_set_qty());
$router->post('/api/cart/remove',    fn() => api_cart_remove());
$router->post('/api/cart/clear',     fn() => api_cart_clear());
$router->post('/api/cart/migrate',   fn() => api_cart_migrate());

/* Orders */
$router->get('/api/orders', fn() => api_orders_list());

/* Checkout */
$router->post('/api/checkout',       fn() => api_checkout());

/* Pages */
$router->get('/', function () {
    render('main', [
        'title'      => 'Яндекс Маркет',
        'products'   => products_list(['limit' => 24]),
        'strip'      => category_strip(),
        'banners'    => banners_active(),
        'departments'=> categories_departments(),
    ]);
});

$router->get('/search', function () {
    $filters = normalize_search_filters($_GET);
    $result  = search_products($filters);
    $facets  = search_facets($filters['q']);
    $schema  = detect_search_schema($filters['q']);

    $title = 'Поиск';
    if ($filters['q'] !== '') $title = 'Поиск — ' . $filters['q'];

    render('search', [
        'title' => $title, 'filters' => $filters,
        'result' => $result, 'facets' => $facets, 'schema' => $schema,
    ]);
});

$router->get('/product/{id}', function (array $p) {
    $product = product_by_osku($p['id']);
    if (!$product) {
        http_response_code(404);
        render('404', ['title' => 'Товар не найден']);
        return;
    }
    render('product', ['title' => $product['title'], 'product' => $product]);
});

$router->get('/cart', function () {
    require_login();
    render('cart', ['title' => 'Корзина']);
});

$router->get('/favorites', fn() => render('favorites', ['title' => 'Избранное']));

$router->get('/orders', function () {
    require_login();
    render('orders', ['title' => 'Мои заказы']);
});
$router->get('/checkout/success', function () {
    render('checkout-success', ['title' => 'Заказ оформлен', 'orderNumber' => $_GET['n'] ?? '']);
});

$router->get('/auth', function () {
    if (is_authenticated()) {
        header('Location: /profile');
        exit;
    }
    render('auth', ['title' => 'Вход', 'showHeader' => false, 'showFooter' => false]);
});

$router->get('/profile', function () {
    require_login();
    $user = current_user();
    $dt = new DateTime(substr((string)$user['created_at'], 0, 10));
    $months = ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
    $memberSince = $dt->format('j') . ' ' . $months[(int)$dt->format('n') - 1] . ' ' . $dt->format('Y');
    render('profile', ['title' => 'Профиль', 'user' => $user, 'memberSince' => $memberSince]);
});

$router->get('/about', fn() => render('about', ['title' => 'О компании']));

/* Admin API */
$router->get('/admin/api/dashboard', fn() => api_admin_dashboard_data());
$router->get('/admin/api/products', fn() => api_admin_products_list());
$router->get('/admin/api/products/create', fn() => api_admin_product_create());
$router->post('/admin/api/products/create', fn() => api_admin_product_create());
$router->get('/admin/api/brands', fn() => api_admin_brands_list());
$router->get('/admin/api/categories', fn() => api_admin_categories_tree());
$router->get('/admin/api/products/{id}', fn($p) => api_admin_product_get((int)$p['id']));
$router->post('/admin/api/products/update', fn() => api_admin_product_update());
$router->post('/admin/api/products/delete', fn() => api_admin_product_delete());
$router->post('/admin/api/upload-image', fn() => api_admin_upload_image());
$router->get('/admin/api/users', fn() => api_admin_users_list());
$router->post('/admin/api/users/role', fn() => api_admin_user_change_role());
$router->post('/admin/api/users/delete', fn() => api_admin_user_delete());
$router->get('/admin/api/orders', fn() => api_admin_orders_list());
$router->post('/admin/api/orders/status', fn() => api_admin_order_status());
$router->get('/admin/api/orders/details', fn() => api_admin_order_details());
$router->get('/admin/api/reports', fn() => api_admin_reports());

/* Admin Pages */
$router->get('/admin', function () {
    require_admin();
    render('admin/dashboard', ['title' => 'Админ-панель', 'js' => 'admin']);
});
$router->get('/admin/products', function () {
    require_admin();
    render('admin/products', ['title' => 'Товары', 'js' => 'admin']);
});
$router->get('/admin/products/create', function () {
    require_admin();
    render('admin/product-edit', ['title' => 'Новый товар', 'js' => 'admin']);
});
$router->get('/admin/products/{id}/edit', function ($p) {
    require_admin();
    render('admin/product-edit', ['title' => 'Редактирование', 'productId' => $p['id'], 'js' => 'admin']);
});
$router->get('/admin/orders', function () {
    require_admin();
    render('admin/orders', ['title' => 'Заказы', 'js' => 'admin']);
});
$router->get('/admin/users', function () {
    require_admin();
    render('admin/users', ['title' => 'Пользователи', 'js' => 'admin']);
});

return $router;