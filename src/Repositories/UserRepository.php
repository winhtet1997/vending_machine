<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, password_hash, role, created_at FROM users WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, password_hash, role FROM users WHERE email = :email'
        );
        $statement->bindValue(':email', $email);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT id, name, email, role, created_at FROM users ORDER BY id'
        )->fetchAll();
    }

    public function create(string $name, string $email, string $password, string $role = 'user'): int
    {
        if ($role !== 'admin' && $role !== 'user') {
            $role = 'user';
        }

        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)'
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET name = :name, email = :email WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':name', $name);
        $statement->bindValue(':email', $email);
        $statement->execute();
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }
}
