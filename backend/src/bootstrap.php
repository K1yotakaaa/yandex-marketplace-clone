<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers/html.php';
require_once __DIR__ . '/helpers/icons.php';
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/helpers/csrf.php';
require_once __DIR__ . '/helpers/validate.php';
require_once __DIR__ . '/middleware/auth.php';

require_once __DIR__ . '/repositories/products.php';
require_once __DIR__ . '/repositories/categories.php';
require_once __DIR__ . '/repositories/banners.php';
require_once __DIR__ . '/repositories/search.php';
require_once __DIR__ . '/repositories/users.php';
require_once __DIR__ . '/repositories/cart.php';
require_once __DIR__ . '/repositories/orders.php';
require_once __DIR__ . '/repositories/favorites.php';
require_once __DIR__ . '/repositories/admin.php';

require_once __DIR__ . '/controllers/api_products.php';
require_once __DIR__ . '/controllers/api_categories.php';
require_once __DIR__ . '/controllers/api_banners.php';
require_once __DIR__ . '/controllers/api_search.php';
require_once __DIR__ . '/controllers/api_auth.php';
require_once __DIR__ . '/controllers/api_cart.php';
require_once __DIR__ . '/controllers/api_checkout.php';
require_once __DIR__ . '/controllers/api_orders.php';
require_once __DIR__ . '/controllers/api_favorites.php';
require_once __DIR__ . '/controllers/api_admin.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}