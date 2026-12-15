<?php $price = (int)($p['sale_price'] ?: $p['price']); $out = $p['type'] === 'physical' && $p['stock'] < 1; $wanum = setting('whatsapp_number'); ?>
<div class="wrap block">
  <div class="two">
    <div><div class="thumb big"><?php if ($p['image']): ?><img src="/uploads/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>"><?php else: ?><span><?= e($p['title']) ?></span><?php endif ?></div>
    <?php if ($images): ?><div class="gallery"><?php foreach ($images as $i): ?><a href="/uploads/<?= e($i['filename']) ?>"><img src="/uploads/<?= e($i['filename']) ?>" alt="More of <?= e($p['title']) ?>" loading="lazy"></a><?php endforeach ?></div><?php endif ?></div>
    <div>
      <p class="category"><?= e($p['category']) ?> · <?= $p['type'] === 'physical' ? 'Physical product' : 'Digital download' ?></p>
      <h1><?= e($p['title']) ?></h1>
      <?php if ($p['author']): ?><p>By <?= e($p['author']) ?></p><?php endif ?>
      <p class="price big"><?= naira($price) ?> <?php if ($p['sale_price']): ?><s><?= naira((int)$p['price']) ?></s><?php endif ?></p>
      <p><?= $p['type'] !== 'physical' ? ($p['is_service'] ? 'A service: we contact you after payment.' : ($p['gift_value'] ? 'The code is emailed after payment.' : 'Available in your account after payment is confirmed.')) : ($out ? 'Out of stock.' : 'In stock. Delivery fee is shown in your cart.') ?></p>
      <?php if (!$out): ?><form method="post" action="/cart"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button name="action" value="add">Add to cart</button> <button class="accent" name="action" value="add">Buy now</button></form><?php endif ?>
      <?php if ($out): ?><form method="post" action="/alert"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><label>Tell me when it is back<input type="email" name="email" placeholder="Your email" required></label><button class="ghost">Notify me</button></form><?php endif ?>
      <?php if ($wanum !== ''): ?><p><a class="button ghost" target="_blank" rel="noopener" href="https://wa.me/<?= e($wanum) ?>?text=<?= rawurlencode('Hello, I have a question about ' . $p['title']) ?>">Ask about this on WhatsApp</a></p><?php endif ?>
      <?php if ($p['preview']): ?><p><a class="button ghost" href="/uploads/<?= e($p['preview']) ?>" target="_blank">Read a free sample</a></p><?php endif ?>
      <?php if ($inside): ?><h2>In this bundle</h2><ul><?php foreach ($inside as $x): ?><li><?= e($x['title']) ?></li><?php endforeach ?></ul><?php endif ?>
      <p><?= nl2br(e($p['description'])) ?></p>
      <p><a href="https://wa.me/?text=<?= rawurlencode($p['title'] . ' ' . config('site_url') . '/product/' . $p['slug']) ?>" target="_blank" rel="noopener">Share on WhatsApp</a></p>
    </div>
  </div>
  <?php if ($also): $main = $p; ?><section class="block"><h2>Students also bought</h2><div class="grid"><?php foreach ($also as $p) require __DIR__ . '/card.php'; $p = $main; ?></div></section><?php endif ?>
  <section class="block"><h2>Reviews from buyers</h2>
    <?php if (!$reviews): ?><p>No reviews yet.</p><?php endif ?>
    <?php foreach ($reviews as $r): ?><p class="panel"><?= str_repeat('★', (int)$r['rating']) ?> <strong><?= e($r['name']) ?></strong> <small>Verified purchase</small><br><?= e($r['body']) ?></p><?php endforeach ?>
    <form method="post" class="narrow"><?= csrf() ?>
      <label>Rating<select name="rating"><?php for ($n = 5; $n; $n--): ?><option value="<?= $n ?>"><?= $n ?> stars</option><?php endfor ?></select></label>
      <label>Your review<textarea name="body" maxlength="2000" rows="3"></textarea></label><button>Submit review</button>
    </form>
  </section>
  <?php if ($related): ?><section class="block"><h2>Related products</h2><div class="grid"><?php foreach ($related as $p) require __DIR__ . '/card.php' ?></div></section><?php endif ?>
</div>
