<?php
declare(strict_types=1);

function e(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function asset(string $path): string {
    $abs = __DIR__ . '/../../../frontend/public' . $path;
    $v   = is_file($abs) ? filemtime($abs) : 0;
    return $path . ($v ? '?v=' . $v : '');
}

function render(string $view, array $vars = []): void {
    $viewFile = __DIR__ . '/../../../frontend/views/pages/' . $view . '.php';
    if (!is_file($viewFile)) {
        http_response_code(404);
        $viewFile = __DIR__ . '/../../../frontend/views/pages/404.php';
    }
    $css = $vars['css'] ?? $view;
    $js  = $vars['js']  ?? $view;
    $vars['view'] = $view;
    extract($vars);
    require __DIR__ . '/../../../frontend/views/layout.php';
}

function json_response(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}