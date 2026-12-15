<div class="wrap block narrow-page"><h1>Receipt #<?= (int)$o['id'] ?></h1>
<?php if ($o['status'] === 'refunded'): ?><p><strong>REFUNDED</strong></p><?php endif ?>
<p><strong><?= e(brand('name')) ?></strong><br><?= e(brand('address')) ?><br><?= e(brand('email')) ?> <?= e(brand('phone')) ?></p>
<p>To: <?= e($o['name']) ?> (<?= e($o['email']) ?>)<br>Paid: <?= e($o['paid_at']) ?> UTC</p>
<table class="table"><tr><th>Item</th><th>Qty</th><th>Amount</th></tr>
<?php foreach ($items as $i): ?><tr><td><?= e($i['title']) ?></td><td><?= (int)$i['quantity'] ?></td><td><?= naira($i['unit_price'] * $i['quantity']) ?></td></tr><?php endforeach ?></table>
<p>Subtotal: <?= naira((int)$o['subtotal']) ?><br>
<?php if ($o['discount']): ?>Discount: -<?= naira((int)$o['discount']) ?><br><?php endif ?>
<?php if ($o['points_used']): ?>Points: -<?= naira($o['points_used'] * 100) ?><br><?php endif ?>
<?php if ($o['gift_used']): ?>Gift card: -<?= naira((int)$o['gift_used']) ?><br><?php endif ?>
<?php if ($o['shipping']): ?>Delivery: <?= naira((int)$o['shipping']) ?><br><?php endif ?><strong>Total paid: <?= naira((int)$o['total']) ?></strong></p>
<button class="print">Print or save as PDF</button></div>
