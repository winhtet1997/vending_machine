<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\ProductsController;
use App\Repositories\ProductRepository;
use App\Request;
use App\Route;

final class ProductApiController extends ApiController
{
    public function __construct(
        private ProductsController $products,
        private ProductRepository $repository,
    ) {
    }

    #[Route('GET', '/api/products')]
    public function index(Request $request): void
    {
        if ($this->requireToken($request) === null) {
            return;
        }

        $listing = $this->repository->paginate(
            (int) ($request->query['page'] ?? 1),
            (int) ($request->query['per_page'] ?? 10),
            (string) ($request->query['sort'] ?? 'name'),
            (string) ($request->query['dir'] ?? 'asc'),
        );

        $this->json([
            'data' => $listing['products'],
            'meta' => [
                'page' => $listing['page'],
                'per_page' => $listing['per_page'],
                'total' => $listing['total'],
                'pages' => $listing['pages'],
            ],
        ]);
    }

    #[Route('GET', '/api/products/{id}')]
    public function show(Request $request): void
    {
        if ($this->requireToken($request) === null) {
            return;
        }

        $id = $this->idParam($request);
        if ($id === null) {
            return;
        }

        $product = $this->repository->find($id);
        if ($product === null) {
            $this->json(['error' => 'Product not found.'], 404);
            return;
        }

        $this->json(['data' => $product]);
    }

    #[Route('POST', '/api/products')]
    public function store(Request $request): void
    {
        $user = $this->requireToken($request);
        if ($user === null) {
            return;
        }
        if ($user['role'] !== 'admin') {
            $this->json(['error' => 'Admin only.'], 403);
            return;
        }

        $name = trim((string) ($request->body['name'] ?? ''));
        $errors = $this->products->validateProduct(
            $request->body,
            $name !== '' && $this->repository->nameTaken($name),
        );
        if ($errors !== []) {
            $this->json(['errors' => $errors], 422);
            return;
        }

        $values = $this->products->productValues($request->body);
        $id = $this->repository->create($values['name'], $values['price'], $values['quantity_available']);
        $this->json(['data' => $this->repository->find($id)], 201);
    }

    #[Route('PUT', '/api/products/{id}')]
    public function update(Request $request): void
    {
        $user = $this->requireToken($request);
        if ($user === null) {
            return;
        }
        if ($user['role'] !== 'admin') {
            $this->json(['error' => 'Admin only.'], 403);
            return;
        }

        $id = $this->idParam($request);
        if ($id === null) {
            return;
        }
        if ($this->repository->find($id) === null) {
            $this->json(['error' => 'Product not found.'], 404);
            return;
        }

        $name = trim((string) ($request->body['name'] ?? ''));
        $errors = $this->products->validateProduct(
            $request->body,
            $name !== '' && $this->repository->nameTaken($name, $id),
        );
        if ($errors !== []) {
            $this->json(['errors' => $errors], 422);
            return;
        }

        $values = $this->products->productValues($request->body);
        $this->repository->update($id, $values['name'], $values['price'], $values['quantity_available']);
        $this->json(['data' => $this->repository->find($id)]);
    }

    #[Route('DELETE', '/api/products/{id}')]
    public function destroy(Request $request): void
    {
        $user = $this->requireToken($request);
        if ($user === null) {
            return;
        }
        if ($user['role'] !== 'admin') {
            $this->json(['error' => 'Admin only.'], 403);
            return;
        }

        $id = $this->idParam($request);
        if ($id === null) {
            return;
        }
        if ($this->repository->find($id) === null) {
            $this->json(['error' => 'Product not found.'], 404);
            return;
        }
        if ($this->repository->hasSales($id)) {
            $this->json(['error' => 'This product has sales and cannot be deleted.'], 409);
            return;
        }

        $this->repository->delete($id);
        $this->json(['data' => ['deleted' => true]]);
    }

    #[Route('POST', '/api/products/{id}/buy')]
    public function buy(Request $request): void
    {
        $user = $this->requireToken($request);
        if ($user === null) {
            return;
        }

        $id = $this->idParam($request);
        if ($id === null) {
            return;
        }

        $result = $this->products->purchaseProduct($user['id'], $id, $request->body['quantity'] ?? '');
        if (!$result['ok']) {
            $this->json(['error' => $result['error']], $result['status'] ?? 422);
            return;
        }

        $this->json([
            'data' => [
                'transaction_id' => $result['transaction_id'],
                'product' => $result['product'],
                'quantity' => $result['quantity'],
                'total' => $result['total'],
            ],
        ], 201);
    }

    private function idParam(Request $request): ?int
    {
        $raw = $request->params['id'] ?? '';
        if (!is_string($raw) || !preg_match('/^\d+$/', $raw)) {
            $this->json(['error' => 'Product not found.'], 404);
            return null;
        }

        return (int) $raw;
    }
}
