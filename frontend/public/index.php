<?php
declare(strict_types=1);

require __DIR__ . '/../../backend/src/bootstrap.php';

$router = require __DIR__ . '/../../backend/src/routes.php';

$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

$handler = $router->match($method, $path);
if ($handler === null) {
    http_response_code(404);
    render('404', ['title' => 'Не найдено']);
    exit;
}

try {
    $handler();
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo '<pre style="color:#ff5c52;background:#1a1a1a;padding:24px">'
       . e($e->getMessage()) . '</pre>';
}