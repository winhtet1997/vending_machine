<?php
/** @var list<array<string, mixed>> $products */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var string $sort */
/** @var string $dir */

$sortLink = static function (string $column) use ($sort, $dir): string {
    $next = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';

    return url_with('/products', ['sort' => $column, 'dir' => $next]);
};

$marker = static function (string $column) use ($sort, $dir): string {
    if ($sort !== $column) {
        return '';
    }

    return $dir === 'desc' ? ' ↓' : ' ↑';
};
?>
<div class="page-head">
    <h1>Products</h1>
    <?php if (!empty($currentUser) && $currentUser['role'] === 'admin'): ?>
        <a class="button" href="<?= e(url('/products/create')) ?>">Add product</a>
    <?php endif; ?>
</div>
<p class="muted"><?= (int) $total ?> drinks. Prices are in USD.</p>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><a href="<?= e($sortLink('name')) ?>">Name<?= e($marker('name')) ?></a></th>
                <th><a href="<?= e($sortLink('price')) ?>">Price<?= e($marker('price')) ?></a></th>
                <th><a href="<?= e($sortLink('quantity_available')) ?>">Stock<?= e($marker('quantity_available')) ?></a></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($products === []): ?>
                <tr><td colspan="4">No products yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= e($product['name']) ?></td>
                    <td><?= e(money((string) $product['price'])) ?></td>
                    <td><?= (int) $product['quantity_available'] ?></td>
                    <td>
                        <div class="actions">
                            <?php if ((int) $product['quantity_available'] > 0): ?>
                                <a class="button" href="<?= e(url('/products/' . $product['id'] . '/buy')) ?>">Buy</a>
                            <?php else: ?>
                                <span class="muted">Sold out</span>
                            <?php endif; ?>
                            <?php if (!empty($currentUser) && $currentUser['role'] === 'admin'): ?>
                                <a class="button secondary" href="<?= e(url('/products/' . $product['id'] . '/edit')) ?>">Edit</a>
                                <form method="post" action="<?= e(url('/products/' . $product['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this product?')">
                                    <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">
                                    <button class="danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
        <?php if ($page > 1): ?>
            <a href="<?= e(url_with('/products', ['page' => $page - 1, 'sort' => $sort, 'dir' => $dir])) ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="<?= e(url_with('/products', ['page' => $page + 1, 'sort' => $sort, 'dir' => $dir])) ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
