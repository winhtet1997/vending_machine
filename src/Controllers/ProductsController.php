<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Database;
use App\Repositories\ProductRepository;
use App\Repositories\TransactionRepository;
use App\Request;
use App\Route;
use App\View;

/**
 * Pages for the product list, the admin forms, and buying a drink.
 * The constructor receives the database objects it needs. It does not create them.
 */
final class ProductsController
{
    private const PER_PAGE = 10;

    public function __construct(
        private ProductRepository $products,
        private TransactionRepository $transactions,
        private Database $database,
    ) {
    }

    #[Route('GET', '/')]
    public function home(Request $request): void
    {
        redirect(url('/products'));
    }

    #[Route('GET', '/products')]
    public function index(Request $request): void
    {
        $listing = $this->products->paginate(
            (int) ($request->query['page'] ?? 1),
            self::PER_PAGE,
            (string) ($request->query['sort'] ?? 'name'),
            (string) ($request->query['dir'] ?? 'asc'),
        );

        View::render('products/index', [
            'title' => 'Products',
            ...$listing,
        ]);
    }

    #[Route('GET', '/products/create')]
    public function createForm(Request $request): void
    {
        Auth::requireRole('admin');
        $this->renderForm(null, [], [
            'name' => '',
            'price' => '',
            'quantity_available' => '',
        ]);
    }

    #[Route('POST', '/products')]
    public function store(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request);

        $errors = $this->validateProduct($request->body, $this->nameIsTaken($request->body));
        if ($errors !== []) {
            $this->renderForm(null, $errors, $request->body);
            return;
        }

        $values = $this->productValues($request->body);
        $this->products->create($values['name'], $values['price'], $values['quantity_available']);
        flash($values['name'] . ' was added.');
        redirect(url('/products'));
    }

    #[Route('GET', '/products/{id}/edit')]
    public function editForm(Request $request): void
    {
        Auth::requireRole('admin');
        $product = $this->findOr404($request);
        $this->renderForm($product, [], $product);
    }

    #[Route('POST', '/products/{id}/update')]
    public function update(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request);
        $product = $this->findOr404($request);

        $errors = $this->validateProduct(
            $request->body,
            $this->nameIsTaken($request->body, (int) $product['id']),
        );
        if ($errors !== []) {
            $this->renderForm($product, $errors, $request->body);
            return;
        }

        $values = $this->productValues($request->body);
        $this->products->update((int) $product['id'], $values['name'], $values['price'], $values['quantity_available']);
        flash($values['name'] . ' was updated.');
        redirect(url('/products'));
    }

    #[Route('POST', '/products/{id}/delete')]
    public function destroy(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request);
        $product = $this->findOr404($request);
        $id = (int) $product['id'];

        if ($this->products->hasSales($id)) {
            flash('This product has sales, so it stays in the list. Set the quantity to 0 to stop selling it.', 'error');
            redirect(url('/products'));
        }

        $this->products->delete($id);
        flash($product['name'] . ' was deleted.');
        redirect(url('/products'));
    }

    #[Route('GET', '/products/{id}/buy')]
    public function showBuy(Request $request): void
    {
        Auth::requireLogin();
        $product = $this->findOr404($request);
        $this->renderPurchase($product, [], '1');
    }

    /**
     * Purchase action. The address is /products/1/buy.
     * Stock goes down and a transaction row is written, or neither happens.
     */
    #[Route('POST', '/products/{id}/buy')]
    public function buy(Request $request): void
    {
        Auth::requireLogin();
        Csrf::verify($request);
        $product = $this->findOr404($request);

        $result = $this->purchaseProduct(
            (int) Auth::id(),
            (int) $product['id'],
            $request->body['quantity'] ?? '',
        );

        if (!$result['ok']) {
            $this->renderPurchase($product, ['quantity' => $result['error']], (string) ($request->body['quantity'] ?? ''));
            return;
        }

        flash('You bought ' . $result['quantity'] . ' ' . $result['product'] . ' for ' . money($result['total']) . '.');
        redirect(url('/purchases'));
    }

    /**
     * Check the product form.
     * Every field is required. Price must be greater than 0.
     * Quantity must be a whole number, 0 or more.
     *
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public function validateProduct(array $input, bool $nameTaken = false): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        } elseif ($nameTaken) {
            $errors['name'] = 'That name is already used.';
        }

        $price = trim((string) ($input['price'] ?? ''));
        if ($price === '') {
            $errors['price'] = 'Price is required.';
        } elseif (!preg_match('/^(0|[1-9]\d{0,6})(\.\d{1,3})?$/', $price) || (float) $price <= 0) {
            $errors['price'] = 'Price must be greater than 0.';
        }

        if (!array_key_exists('quantity_available', $input) || trim((string) $input['quantity_available']) === '') {
            $errors['quantity_available'] = 'Quantity is required.';
        } else {
            $quantity = trim((string) $input['quantity_available']);
            // 0 is allowed. 023 is not, because that is not the number 23 written plainly.
            if (!preg_match('/^(0|[1-9]\d*)$/', $quantity)) {
                $errors['quantity_available'] = 'Quantity must be a whole number, 0 or more.';
            } elseif ((int) $quantity > 100000) {
                $errors['quantity_available'] = 'Quantity is too large.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{name: string, price: string, quantity_available: int}
     */
    public function productValues(array $input): array
    {
        $price = trim((string) $input['price']);
        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');

        return [
            'name' => trim((string) $input['name']),
            'price' => $whole . '.' . str_pad(substr($fraction, 0, 3), 3, '0'),
            'quantity_available' => (int) $input['quantity_available'],
        ];
    }

    /**
     * Sell one product to one user.
     * Lowers the stock and writes the sale. If there is not enough stock, nothing is saved.
     *
     * @return array{ok: bool, error?: string, status?: int, transaction_id?: int, total?: string, product?: string, quantity?: int}
     */
    public function purchaseProduct(int $userId, int $productId, mixed $quantity): array
    {
        if (is_int($quantity)) {
            $quantityText = (string) $quantity;
        } elseif (is_string($quantity)) {
            $quantityText = trim($quantity);
        } else {
            $quantityText = '';
        }

        if ($quantityText === '' || !preg_match('/^[1-9]\d*$/', $quantityText)) {
            return ['ok' => false, 'error' => 'Enter a whole number of items.'];
        }

        $qty = (int) $quantityText;
        if ($qty < 1) {
            return ['ok' => false, 'error' => 'Quantity must be at least 1.'];
        }
        if ($qty > 100) {
            return ['ok' => false, 'error' => 'You can buy at most 100 at a time.'];
        }

        $product = $this->products->find($productId);
        if ($product === null) {
            return ['ok' => false, 'error' => 'That product does not exist.', 'status' => 404];
        }
        if ($qty > (int) $product['quantity_available']) {
            return ['ok' => false, 'error' => 'Not enough items in stock.'];
        }

        $unitPrice = (string) $product['price'];
        $total = money_multiply($unitPrice, $qty);

        $transactionId = $this->database->transaction(
            function () use ($productId, $qty, $userId, $unitPrice, $total) {
                if (!$this->products->decreaseStock($productId, $qty)) {
                    return null;
                }

                return $this->transactions->create($userId, $productId, $qty, $unitPrice, $total);
            }
        );

        if ($transactionId === null) {
            return ['ok' => false, 'error' => 'Not enough items in stock.'];
        }

        return [
            'ok' => true,
            'transaction_id' => $transactionId,
            'total' => $total,
            'product' => (string) $product['name'],
            'quantity' => $qty,
        ];
    }

    private function findOr404(Request $request): array
    {
        $raw = $request->params['id'] ?? '';
        if (!is_string($raw) || !preg_match('/^\d+$/', $raw)) {
            $this->missingProduct();
        }

        $product = $this->products->find((int) $raw);
        if ($product === null) {
            $this->missingProduct();
        }

        return $product;
    }

    private function missingProduct(): never
    {
        http_response_code(404);
        View::render('errors/notfound', [
            'title' => 'Product not found',
            'message' => 'That product is not in the machine.',
        ]);
        exit;
    }

    private function nameIsTaken(array $input, ?int $exceptId = null): bool
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        return $this->products->nameTaken($name, $exceptId);
    }

    private function renderForm(?array $product, array $errors, array $old): void
    {
        View::render('products/form', [
            'title' => $product === null ? 'Add product' : 'Edit product',
            'product' => $product,
            'errors' => $errors,
            'old' => $old,
            'names' => $this->products->names($product === null ? null : (int) $product['id']),
        ]);
    }

    private function renderPurchase(array $product, array $errors, string $quantity): void
    {
        View::render('products/purchase', [
            'title' => 'Buy ' . $product['name'],
            'product' => $product,
            'errors' => $errors,
            'quantity' => $quantity,
        ]);
    }
}
