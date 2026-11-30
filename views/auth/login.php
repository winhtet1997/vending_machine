<?php
/** @var array<string, string> $errors */
/** @var string $email */
?>
<h1>Log in</h1>
<?php if (!empty($errors['form'])): ?>
    <p class="form-error"><?= e($errors['form']) ?></p>
<?php endif; ?>

<form class="card" method="post" action="<?= e(url('/login')) ?>">
    <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required>
    <p class="field-error"></p>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <p class="field-error"></p>

    <button type="submit">Log in</button>
</form>

<p class="muted">Demo admin: admin@vending.test<br>Demo customer: user@vending.test<br>Password for both: password</p>
