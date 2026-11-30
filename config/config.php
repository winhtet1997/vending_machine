<?php

declare(strict_types=1);

return [
    'debug' => true,
    'timezone' => 'Asia/Yangon',
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'vending',
        'user' => 'root',
        'pass' => 'vending',
        'charset' => 'utf8mb4',
    ],
    'jwt_secret' => 'dev-only-change-me-before-deploy-7f3a9c2e',
    'jwt_ttl' => 3600,
];
