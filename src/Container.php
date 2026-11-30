<?php

declare(strict_types=1);

namespace App;

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\ProductApiController;
use App\Controllers\AuthController;
use App\Controllers\ProductsController;
use App\Controllers\PurchasesController;
use App\Repositories\ProductRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;

/**
 * Builds each object once and passes in the other objects it needs.
 * That is dependency injection: a class receives what it uses,
 * instead of reaching out and creating it. Tests can pass in fakes.
 */
final class Container
{
    /** @var array<string, object> */
    private array $instances = [];

    public function set(string $class, object $instance): void
    {
        $this->instances[$class] = $instance;
    }

    public function get(string $class): object
    {
        if (!isset($this->instances[$class])) {
            $this->instances[$class] = $this->make($class);
        }

        return $this->instances[$class];
    }

    private function make(string $class): object
    {
        $database = fn (): Database => $this->get(Database::class);

        return match ($class) {
            Database::class => Database::connect(config('db')),
            ProductRepository::class => new ProductRepository($database()->pdo()),
            UserRepository::class => new UserRepository($database()->pdo()),
            TransactionRepository::class => new TransactionRepository($database()->pdo()),
            ProductsController::class => new ProductsController(
                $this->get(ProductRepository::class),
                $this->get(TransactionRepository::class),
                $database(),
            ),
            AuthController::class => new AuthController($this->get(UserRepository::class)),
            PurchasesController::class => new PurchasesController($this->get(TransactionRepository::class)),
            AuthApiController::class => new AuthApiController($this->get(UserRepository::class)),
            ProductApiController::class => new ProductApiController(
                $this->get(ProductsController::class),
                $this->get(ProductRepository::class),
            ),
            default => throw new \RuntimeException('Unknown class: ' . $class),
        };
    }
}
