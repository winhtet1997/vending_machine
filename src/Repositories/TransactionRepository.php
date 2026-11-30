<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * A sale is written once and then only read.
 * Old sales are not edited, because that would change the money record.
 */
class TransactionRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT t.id, t.user_id, t.product_id, t.quantity, t.unit_price, t.total, t.created_at,
                    p.name AS product_name, u.email AS user_email
             FROM transactions t
             INNER JOIN products p ON p.id = t.product_id
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function create(
        int $userId,
        int $productId,
        int $quantity,
        string $unitPrice,
        string $total,
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO transactions (user_id, product_id, quantity, unit_price, total)
             VALUES (:user_id, :product_id, :quantity, :unit_price, :total)'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $statement->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $statement->bindValue(':unit_price', $unitPrice);
        $statement->bindValue(':total', $total);
        $statement->execute();

        return (int) $this->db->lastInsertId();
    }

    public function forUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT t.id, t.quantity, t.unit_price, t.total, t.created_at, p.name AS product_name
             FROM transactions t
             INNER JOIN products p ON p.id = t.product_id
             WHERE t.user_id = :user_id
             ORDER BY t.id DESC'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT t.id, t.quantity, t.unit_price, t.total, t.created_at,
                    p.name AS product_name, u.email AS user_email
             FROM transactions t
             INNER JOIN products p ON p.id = t.product_id
             INNER JOIN users u ON u.id = t.user_id
             ORDER BY t.id DESC'
        )->fetchAll();
    }
}
