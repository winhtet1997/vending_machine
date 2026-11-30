<?php

declare(strict_types=1);

/**
 * Settings for this app.
 *
 * On your computer, these values talk to MySQL on this PC.
 * On a free host, change the database host, name, user, and password
 * to the ones the host gives you. Set debug to false, and replace
 * jwt_secret with a long random string.
 */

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
    // Signs API login tokens. Anyone who knows this can pretend to be a user.
    'jwt_secret' => 'dev-only-change-me-before-deploy-7f3a9c2e',
    'jwt_ttl' => 3600,
];
