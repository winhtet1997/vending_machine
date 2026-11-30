<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class ProductRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, price, quantity_available FROM products WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Only these columns may be used for sorting.
     * The column name cannot be a bound parameter, so it has to be checked
     * against a list before it is placed in the SQL.
     *
     * @return array{0: string, 1: string}
     */
    public static function sort(string $column, string $direction): array
    {
        $allowed = ['name', 'price', 'quantity_available'];
        $column = in_array($column, $allowed, true) ? $column : 'name';
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        return [$column, $direction];
    }

    public function paginate(int $page, int $perPage, string $sort, string $direction): array
    {
        $perPage = min(20, max(1, $perPage));
        [$sort, $direction] = self::sort($sort, $direction);

        $total = (int) $this->db->query('SELECT COUNT(*) FROM products')->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, $page));
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            "SELECT id, name, price, quantity_available
             FROM products
             ORDER BY {$sort} {$direction}, id ASC
             LIMIT :limit OFFSET :offset"
        );
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'products' => $statement->fetchAll(),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'pages' => $pages,
            'sort' => $sort,
            'dir' => strtolower($direction),
        ];
    }

    public function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE LOWER(name) = LOWER(:name)';
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
        }
        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->bindValue(':name', $name);
        if ($exceptId !== null) {
            $statement->bindValue(':id', $exceptId, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    /** @return list<string> */
    public function names(?int $exceptId = null): array
    {
        $sql = 'SELECT name FROM products';
        if ($exceptId !== null) {
            $sql .= ' WHERE id <> :id';
        }
        $sql .= ' ORDER BY name';

        $statement = $this->db->prepare($sql);
        if ($exceptId !== null) {
            $statement->bindValue(':id', $exceptId, PDO::PARAM_INT);
        }
        $statement->execute();

        return array_map(static fn (array $row): string => (string) $row['name'], $statement->fetchAll());
    }

    public function create(string $name, string $price, int $quantity): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO products (name, price, quantity_available)
             VALUES (:name, :price, :quantity)'
        );
        $statement->bindValue(':name', $name);
        $statement->bindValue(':price', $price);
        $statement->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $statement->execute();

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $price, int $quantity): void
    {
        $statement = $this->db->prepare(
            'UPDATE products
             SET name = :name, price = :price, quantity_available = :quantity
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':name', $name);
        $statement->bindValue(':price', $price);
        $statement->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $statement->execute();
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function hasSales(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM transactions WHERE product_id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    /**
     * Subtract stock only when enough items are left.
     * The check and the update are one statement, so two buyers
     * cannot both take the last item.
     */
    public function decreaseStock(int $id, int $quantity): bool
    {
        // MySQL wants each :name used once. :sold and :needed are the same number.
        $statement = $this->db->prepare(
            'UPDATE products
             SET quantity_available = quantity_available - :sold
             WHERE id = :id AND quantity_available >= :needed'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':sold', $quantity, PDO::PARAM_INT);
        $statement->bindValue(':needed', $quantity, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }
}
