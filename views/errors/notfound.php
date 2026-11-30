<h1><?= e($title) ?></h1>
<p><?= e($message ?? 'That page does not exist.') ?></p>
<p><a href="<?= e(url('/products')) ?>">Back to products</a></p>
