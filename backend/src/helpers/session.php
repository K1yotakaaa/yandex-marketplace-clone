<?php
declare(strict_types=1);

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function is_authenticated(): bool {
    return isset($_SESSION['user']);
}
function is_admin(): bool {
    return is_authenticated() && ($_SESSION['user']['role'] ?? '') === 'admin';
}
function b(bool $v): string { return $v ? 't' : 'f'; }

function is_superadmin(): bool {
    return is_authenticated() && ($_SESSION['user']['username'] ?? '') === 'admin';
}