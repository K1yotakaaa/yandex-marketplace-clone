<?php
declare(strict_types=1);

$getEnv = function (string $key, string $default): string {
    $val = getenv($key);
    return $val !== false && $val !== '' ? $val : $default;
};

return [
    'db' => [
        'dsn'  => 'pgsql:host=' . $getEnv('PGHOST', 'localhost')
                . ';port='      . $getEnv('PGPORT', '5432')
                . ';dbname='    . $getEnv('PGDATABASE', 'marketplace'),
        'user' => $getEnv('PGUSER', 'marketplace'),
        'pass' => $getEnv('PGPASSWORD', 'marketplace_dev'),
    ],
];