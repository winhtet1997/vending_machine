<?php
/** @var string $title */
/** @var string $content */
/** @var array<string, mixed>|null $currentUser */
/** @var array{message: string, type: string}|null $flash */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Vending Machine</title>
    <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
</head>
<body>
    <a class="skip" href="#content">Skip to content</a>
    <header class="top">
        <a class="brand" href="<?= e(url('/products')) ?>">Vending Machine</a>
        <nav>
            <a href="<?= e(url('/products')) ?>">Products</a>
            <?php if ($currentUser): ?>
                <a href="<?= e(url('/purchases')) ?>"><?= $currentUser['role'] === 'admin' ? 'Sales' : 'My purchases' ?></a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="<?= e(url('/products/create')) ?>">Add product</a>
                <?php endif; ?>
                <span class="who"><?= e($currentUser['name']) ?> (<?= e($currentUser['role']) ?>)</span>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <input type="hidden" name="csrf" value="<?= e(\App\Csrf::token()) ?>">
                    <button type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>">Log in</a>
                <a href="<?= e(url('/register')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <main id="content">
        <?php if ($flash): ?>
            <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <script src="<?= e(url('/assets/app.js')) ?>"></script>
</body>
</html>
