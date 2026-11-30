<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Opens the MySQL connection.
 *
 * Queries use prepared statements (the :name style) so a name or a price
 * is never glued into the SQL text. That is what stops SQL injection.
 */
class Database
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function connect(array $config): self
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int) $config['port'],
            $config['name'],
            $config['charset'] ?? 'utf8mb4',
        );

        $pdo = new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Run several queries together.
     * If one of them fails, MySQL undoes the whole group.
     */
    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
