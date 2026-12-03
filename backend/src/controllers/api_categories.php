<?php
declare(strict_types=1);

function api_categories_departments(): void {
    json_response(categories_departments());
}

function api_categories_strip(): void {
    json_response(category_strip());
}