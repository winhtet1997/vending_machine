<?php
/** @var array<string, mixed>|null $product */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
/** @var list<string> $names */

$action = $product === null
    ? url('/products')
    : url('/products/' . $product['id'] . '/update');

$value = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' invalid' : '';
};
?>
<h1><?= $product === null ? 'Add product' : 'Edit product' ?></h1>

<form class="card" method="post" action="<?= e($action) ?>" data-validate="product" data-names="<?= e(json_encode(array_values($names), JSON_UNESCAPED_UNICODE)) ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">

    <label for="name">Name</label>
    <input id="name" name="name" maxlength="100" value="<?= e($value('name')) ?>" class="<?= e($invalid('name')) ?>" <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error" data-error-for="name"><?= e($errors['name'] ?? '') ?></p>

    <label for="price">Price (USD)</label>
    <input id="price" name="price" inputmode="decimal" value="<?= e(money_input($value('price'))) ?>" class="<?= e($invalid('price')) ?>" <?= isset($errors['price']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error" data-error-for="price"><?= e($errors['price'] ?? '') ?></p>

    <label for="quantity_available">Quantity available</label>
    <input id="quantity_available" name="quantity_available" inputmode="numeric" value="<?= e($value('quantity_available')) ?>" class="<?= e($invalid('quantity_available')) ?>" <?= isset($errors['quantity_available']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error" data-error-for="quantity_available"><?= e($errors['quantity_available'] ?? '') ?></p>

    <button type="submit"><?= $product === null ? 'Add product' : 'Save changes' ?></button>
    <a href="<?= e(url('/products')) ?>">Cancel</a>
</form>
