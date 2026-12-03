<?php
declare(strict_types=1);

function categories_departments(): array {
    return get_pdo()->query(
        "SELECT id, name, slug FROM categories
         WHERE is_department = TRUE ORDER BY position, name"
    )->fetchAll();
}

function category_strip(): array {
    return get_pdo()->query(
        "SELECT id, name, label, variant FROM category_strip
         WHERE is_active = TRUE ORDER BY position"
    )->fetchAll();
}