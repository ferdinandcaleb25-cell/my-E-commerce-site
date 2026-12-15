<div class="wrap block"><?php require __DIR__ . '/admin_nav.php' ?>
  <div class="grid"><?php foreach ($stats as $k => $v): ?><p class="panel"><small><?= e($k) ?></small><br><strong class="price"><?= e($v) ?></strong></p><?php endforeach ?></div>
  <?php if ($low): ?><h2>Low stock</h2><?php foreach ($low as $l): ?><p><?= e($l['title']) ?>: <?= (int)$l['stock'] ?> left</p><?php endforeach ?><?php endif ?>
  <h2>Monthly revenue</h2><?php foreach ($months as $m): ?><p><?= e($m['month']) ?>: <?= naira((int)$m['total']) ?></p><?php endforeach ?>
  <h2>Best sellers</h2><?php foreach ($best as $b): ?><p><?= e($b['title']) ?>: <?= (int)$b['sales_count'] ?> sold</p><?php endforeach ?>
  <h2>Recent transactions</h2><?php foreach ($recent as $r): ?><p>#<?= (int)$r['id'] ?> · <?= e($r['paid_at']) ?> · <?= naira((int)$r['total']) ?> · <?= e($r['status']) ?></p><?php endforeach ?>
</div>
