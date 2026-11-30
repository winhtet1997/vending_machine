<?php

declare(strict_types=1);

/**
 * Creates the database, the tables, and the demo drinks.
 * Run from the project folder: php database/install.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require dirname(__DIR__) . '/src/helpers.php';

if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "PHP is missing pdo_mysql. In php.ini, enable extension=pdo_mysql and run this again.\n");
    exit(1);
}

/** @var array{host: string, port: int, name: string, user: string, pass: string, charset?: string} $db */
$db = config('db');
$name = (string) $db['name'];

if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    fwrite(STDERR, "The database name in config.php can only use letters, numbers, and underscore.\n");
    exit(1);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], (int) $db['port'], $db['charset'] ?? 'utf8mb4'),
    (string) $db['user'],
    (string) $db['pass'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$pdo->exec(
    "CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
);
$pdo->exec("USE `{$name}`");

foreach (['schema.sql', 'seed.sql'] as $file) {
    run_sql_file($pdo, __DIR__ . '/' . $file);
}

echo "Database \"{$name}\" is ready.\n";
echo "Admin:    admin@vending.test  / password\n";
echo "Customer: user@vending.test   / password\n";

function run_sql_file(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $path);
    }

    $lines = [];
    foreach (preg_split("/\R/", $sql) ?: [] as $line) {
        if (str_starts_with(ltrim($line), '--')) {
            continue;
        }
        $lines[] = $line;
    }

    foreach (explode(';', implode("\n", $lines)) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}
