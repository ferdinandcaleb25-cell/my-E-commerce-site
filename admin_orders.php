<div class="wrap block"><?php require __DIR__ . '/admin_nav.php' ?>
  <p>Marking an order “refunded” removes digital access but does <strong>not</strong> send money back. Refund it in your Paystack dashboard too.</p>
  <?php foreach ($orders as $o): ?>
    <div class="panel"><strong>#<?= (int)$o['id'] ?> · <?= naira((int)$o['total']) ?> · <?= e($o['status']) ?></strong>
      <?php if ($o['attention']): ?><p class="flash error"><?= e($o['attention']) ?></p><?php endif ?>
      <p><?= e($o['name']) ?> (<?= e($o['email']) ?>)<br><?= e(implode(', ', array_map(fn($i) => "{$i['title']} × {$i['quantity']}", $o['items']))) ?><br><?= e($o['ship_to']) ?></p>
      <?php $num = preg_replace('/\D/', '', (string)$o['phone']); if (str_starts_with($num, '0')) $num = '234' . substr($num, 1); ?>
      <p><?php if ($o['paid_at']): ?><a href="/receipt?id=<?= (int)$o['id'] ?>">Receipt</a><?php endif ?><?php if ($num !== ''): ?> · <a target="_blank" rel="noopener" href="https://wa.me/<?= e($num) ?>?text=<?= rawurlencode("Hello {$o['name']}, your order #{$o['id']} is {$o['status']}. " . $o['tracking']) ?>">Message on WhatsApp</a><?php endif ?></p>
      <form method="post" class="inline"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
        <?= field('status', 'New status', '', 'select', ['' => 'No change', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'refunded' => 'Refunded']) ?>
        <?= field('tracking', 'Courier and tracking number', $o['tracking']) ?><button>Update</button></form>
    </div>
  <?php endforeach ?>
</div>
