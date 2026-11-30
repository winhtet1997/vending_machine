<h1><?= e($title) ?></h1>
<p><?= e($message ?? 'You cannot open this page.') ?></p>
<p><a href="<?= e(url('/products')) ?>">Back to products</a></p>
