<?php
/** @var array<string, mixed> $product */
/** @var array<string, string> $errors */
/** @var string $quantity */
$stock = (int) $product['quantity_available'];
?>
<h1>Buy <?= e($product['name']) ?></h1>
<p><?= e(money((string) $product['price'])) ?> each. <?= $stock ?> in stock.</p>

<?php if ($stock < 1): ?>
    <p>This item is sold out.</p>
    <p><a href="<?= e(url('/products')) ?>">Back to products</a></p>
<?php else: ?>
    <form
        class="card"
        method="post"
        action="<?= e(url('/products/' . $product['id'] . '/buy')) ?>"
        data-validate="purchase"
        data-stock="<?= $stock ?>"
        data-price="<?= e((string) $product['price']) ?>"
        novalidate
    >
        <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">

        <label for="quantity">How many?</label>
        <input
            id="quantity"
            name="quantity"
            inputmode="numeric"
            value="<?= e($quantity) ?>"
            class="<?= isset($errors['quantity']) ? 'invalid' : '' ?>"
            <?= isset($errors['quantity']) ? 'aria-invalid="true"' : '' ?>
        >
        <p class="field-error" data-error-for="quantity"><?= e($errors['quantity'] ?? '') ?></p>
        <p class="total" id="total-preview"></p>

        <button type="submit">Pay</button>
        <a href="<?= e(url('/products')) ?>">Cancel</a>
    </form>
<?php endif; ?>
