<?php
/** @var list<array<string, mixed>> $purchases */
/** @var bool $showBuyer */
?>
<h1><?= e($title) ?></h1>

<?php if ($purchases === []): ?>
    <p>No purchases yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php if ($showBuyer): ?><th>Buyer</th><?php endif; ?>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Each</th>
                    <th>Total</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($purchases as $purchase): ?>
                    <tr>
                        <?php if ($showBuyer): ?><td><?= e($purchase['user_email']) ?></td><?php endif; ?>
                        <td><?= e($purchase['product_name']) ?></td>
                        <td><?= (int) $purchase['quantity'] ?></td>
                        <td><?= e(money((string) $purchase['unit_price'])) ?></td>
                        <td><?= e(money((string) $purchase['total'])) ?></td>
                        <td><?= e($purchase['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
