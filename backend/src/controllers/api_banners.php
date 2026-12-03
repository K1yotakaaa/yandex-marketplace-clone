<?php
declare(strict_types=1);

function api_banners_list(): void {
    json_response(banners_active());
}