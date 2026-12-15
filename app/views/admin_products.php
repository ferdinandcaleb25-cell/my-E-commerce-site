<div class="wrap block"><?php require __DIR__ . '/admin_nav.php' ?>
  <p><a class="button" href="/admin/product">Add a product</a></p>
  <?php foreach ($products as $p): ?><p class="panel"><a href="/admin/product?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a> · <?= naira((int)$p['price']) ?> · <?= $p['is_published'] ? 'Published' : 'Draft' ?></p><?php endforeach ?>
</div>
