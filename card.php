<?php /* one product card; expects $p */
$out = $p['type'] === 'physical' && $p['stock'] < 1; ?>
<article class="card">
  <a class="thumb" href="/product/<?= e($p['slug']) ?>">
    <?php if ($p['image']): ?><img src="/uploads/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy"><?php else: ?><span><?= e($p['title']) ?></span><?php endif ?>
  </a>
  <div class="card-body">
    <small class="category"><?= e($p['category']) ?></small>
    <h3><a href="/product/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></h3>
    <small><?= $p['rating_count'] ? '★ ' . number_format((float)$p['rating_avg'], 1) . " ({$p['rating_count']})" : 'No reviews yet' ?></small>
    <p class="price"><?= naira((int)($p['sale_price'] ?: $p['price'])) ?> <?php if ($p['sale_price']): ?><s><?= naira((int)$p['price']) ?></s><?php endif ?></p>
    <small><?= $out ? 'Out of stock' : ($p['type'] === 'physical' ? 'In stock' : 'Digital download') ?></small>
    <div class="card-actions">
      <form method="post" action="/cart"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button name="action" value="add" <?= $out ? 'disabled' : '' ?>>Add to cart</button></form>
      <form method="post" action="/wishlist"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="ghost" aria-label="Wishlist">♡</button></form>
    </div>
    <details><summary>Quick view</summary><p><?= e(mb_substr((string)$p['description'], 0, 140)) ?></p><a href="/product/<?= e($p['slug']) ?>">Full details</a></details>
  </div>
</article>
