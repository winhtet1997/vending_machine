<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\ProductsController;
use App\Database;
use App\Repositories\ProductRepository;
use App\Repositories\TransactionRepository;
use PHPUnit\Framework\TestCase;

final class ProductsControllerTest extends TestCase
{
    private function controller(
        ?ProductRepository $products = null,
        ?TransactionRepository $transactions = null,
    ): ProductsController {
        $products ??= $this->createMock(ProductRepository::class);
        $transactions ??= $this->createMock(TransactionRepository::class);

        $database = $this->createMock(Database::class);
        $database->method('transaction')->willReturnCallback(
            static fn (callable $work) => $work()
        );

        return new ProductsController($products, $transactions, $database);
    }

    public function testNameIsRequired(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => '   ',
            'price' => '1.00',
            'quantity_available' => '1',
        ]);

        $this->assertSame('Name is required.', $errors['name']);
    }

    public function testPriceMustBeGreaterThanZero(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '-1',
            'quantity_available' => '1',
        ]);

        $this->assertSame('Price must be greater than 0.', $errors['price']);
    }

    public function testPriceRejectsZero(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '0',
            'quantity_available' => '1',
        ]);

        $this->assertArrayHasKey('price', $errors);
    }

    public function testPriceRejectsMoreThanThreeDecimals(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '1.9999',
            'quantity_available' => '1',
        ]);

        $this->assertArrayHasKey('price', $errors);
    }

    public function testQuantityIsRequired(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '3.99',
        ]);

        $this->assertSame('Quantity is required.', $errors['quantity_available']);
    }

    public function testDuplicateNameIsRejected(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '3.99',
            'quantity_available' => '1',
        ], true);

        $this->assertSame('That name is already used.', $errors['name']);
    }

    public function testQuantityRejectsALeadingZero(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '3.99',
            'quantity_available' => '023',
        ]);

        $this->assertSame('Quantity must be a whole number, 0 or more.', $errors['quantity_available']);
    }

    public function testPriceRejectsALeadingZero(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '023',
            'quantity_available' => '1',
        ]);

        $this->assertArrayHasKey('price', $errors);
    }

    public function testQuantityCannotBeNegative(): void
    {
        $errors = $this->controller()->validateProduct([
            'name' => 'Coke',
            'price' => '3.99',
            'quantity_available' => '-5',
        ]);

        $this->assertSame('Quantity must be a whole number, 0 or more.', $errors['quantity_available']);
    }

    public function testZeroQuantityIsAllowed(): void
    {
        $controller = $this->controller();
        $input = [
            'name' => 'Pepsi',
            'price' => '6.885',
            'quantity_available' => '0',
        ];

        $this->assertSame([], $controller->validateProduct($input));
        $this->assertSame([
            'name' => 'Pepsi',
            'price' => '6.885',
            'quantity_available' => 0,
        ], $controller->productValues($input));
    }

    public function testPurchaseRejectsALeadingZero(): void
    {
        $products = $this->createMock(ProductRepository::class);
        $products->expects($this->never())->method('find');

        $result = $this->controller($products)->purchaseProduct(1, 1, '023');

        $this->assertFalse($result['ok']);
    }

    public function testPurchaseRejectsZeroQuantity(): void
    {
        $result = $this->controller()->purchaseProduct(1, 1, '0');

        $this->assertFalse($result['ok']);
    }

    public function testPurchaseRejectsAMissingProduct(): void
    {
        $products = $this->createMock(ProductRepository::class);
        $products->method('find')->willReturn(null);

        $result = $this->controller($products)->purchaseProduct(1, 99, 1);

        $this->assertFalse($result['ok']);
        $this->assertSame(404, $result['status']);
    }

    public function testPurchaseRejectsWhenStockIsTooLow(): void
    {
        $products = $this->createMock(ProductRepository::class);
        $transactions = $this->createMock(TransactionRepository::class);
        $products->method('find')->willReturn([
            'id' => 1,
            'name' => 'Water',
            'price' => '0.500',
            'quantity_available' => 1,
        ]);
        $products->expects($this->never())->method('decreaseStock');
        $transactions->expects($this->never())->method('create');

        $result = $this->controller($products, $transactions)->purchaseProduct(4, 1, 2);

        $this->assertFalse($result['ok']);
    }

    public function testPurchaseDoesNotLogASaleWhenStockUpdateFails(): void
    {
        $products = $this->createMock(ProductRepository::class);
        $transactions = $this->createMock(TransactionRepository::class);
        $products->method('find')->willReturn([
            'id' => 1,
            'name' => 'Coke',
            'price' => '3.990',
            'quantity_available' => 5,
        ]);
        $products->method('decreaseStock')->willReturn(false);
        $transactions->expects($this->never())->method('create');

        $result = $this->controller($products, $transactions)->purchaseProduct(4, 1, 1);

        $this->assertFalse($result['ok']);
    }

    public function testPurchaseDecreasesStockAndLogsTheSale(): void
    {
        $products = $this->createMock(ProductRepository::class);
        $transactions = $this->createMock(TransactionRepository::class);
        $products->method('find')->willReturn([
            'id' => 2,
            'name' => 'Pepsi',
            'price' => '6.885',
            'quantity_available' => 5,
        ]);
        $products->expects($this->once())->method('decreaseStock')->with(2, 2)->willReturn(true);
        $transactions->expects($this->once())
            ->method('create')
            ->with(7, 2, 2, '6.885', '13.770')
            ->willReturn(15);

        $result = $this->controller($products, $transactions)->purchaseProduct(7, 2, 2);

        $this->assertTrue($result['ok']);
        $this->assertSame(15, $result['transaction_id']);
        $this->assertSame('13.770', $result['total']);
        $this->assertSame('Pepsi', $result['product']);
        $this->assertSame(2, $result['quantity']);
    }
}
