<?php
/** @var array<string, string> $errors */
/** @var array{name: string, email: string} $old */
?>
<h1>Create account</h1>
<p class="muted">New accounts can buy drinks. They cannot manage products.</p>

<form class="card" method="post" action="<?= e(url('/register')) ?>">
    <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">

    <label for="name">Name</label>
    <input id="name" name="name" maxlength="100" autocomplete="name" value="<?= e($old['name']) ?>" <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error"><?= e($errors['name'] ?? '') ?></p>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="255" autocomplete="username" value="<?= e($old['email']) ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error"><?= e($errors['email'] ?? '') ?></p>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
    <p class="field-error"><?= e($errors['password'] ?? '') ?></p>

    <button type="submit">Create account</button>
</form>
