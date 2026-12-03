<?php
declare(strict_types=1);

function require_login(): void {
    if (!is_authenticated()) {
        header('Location: /auth?next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function require_admin(): void {
    if (!is_admin()) {
        http_response_code(403);
        render('404', ['title' => '403 — Доступ запрещён']);
        exit;
    }
}