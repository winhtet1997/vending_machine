<?php

declare(strict_types=1);

namespace Tests;

use App\Repositories\ProductRepository;
use PHPUnit\Framework\TestCase;

final class ProductRepositoryTest extends TestCase
{
    public function testSortOnlyAllowsKnownColumns(): void
    {
        $this->assertSame(['price', 'DESC'], ProductRepository::sort('price', 'desc'));
        $this->assertSame(['name', 'ASC'], ProductRepository::sort('nope', 'sideways'));
    }

    public function testSortRejectsSqlInjection(): void
    {
        $this->assertSame(
            ['name', 'ASC'],
            ProductRepository::sort('name; DROP TABLE products', 'asc; DELETE FROM users')
        );
    }
}
