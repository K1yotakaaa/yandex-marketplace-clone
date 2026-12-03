<?php
declare(strict_types=1);

function banners_active(): array {
    return get_pdo()->query(
        "SELECT id, title, subtitle, image_url, background, accent
         FROM banners WHERE is_active = TRUE ORDER BY position"
    )->fetchAll();
}